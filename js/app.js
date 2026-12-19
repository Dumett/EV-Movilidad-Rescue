/* ==========================================================================
   LÓGICA PRINCIPAL DEL CONDUCTOR (js/app.js)
   Proyecto: EV-Movilidad Rescue
   Función: Gestiona la navegación por pestañas, carga de modelos y síntomas
            desde la API, evaluación del semáforo de seguridad (Verde/Rojo),
            captura de ubicación GPS, envío de solicitudes de auxilio,
            registro del Service Worker (modo offline) y cierre de sesión.
   ========================================================================== */

// Almacena en memoria la lista de vehículos recibidos desde api/modelos.php
// para mostrar los detalles (batería 12V y guaya) sin volver a consultar la API
let modelosCache = [];

// Guarda las coordenadas GPS actuales capturadas por el navegador del usuario
let gpsActual = { lat: null, lng: null };

/**
 * EVENTO PRINCIPAL: Se ejecuta automáticamente cuando el HTML termina de cargar.
 * Inicializa la carga de datos y registra el Service Worker para el modo offline.
 */
document.addEventListener('DOMContentLoaded', () => {
  verificarSesionUsuario();
  cargarModelos();
  cargarSintomas();

  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js').catch(() => {});
  }
});

/**
 * Cambia la pestaña visible en la pantalla principal sin recargar la página.
 * @param {string} nombre - Nombre de la sección ('diagnostico', 'recarga' o 'asistencia').
 * @param {HTMLElement} boton - Botón de la barra de navegación presionado por el usuario.
 */
function mostrarTab(nombre, boton) {
  // Oculta todas las secciones de contenido y quita el estado activo de todos los botones
  document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));

  // Muestra únicamente la sección seleccionada y resalta su botón
  document.getElementById('tab-' + nombre).classList.add('active');
  if (boton) boton.classList.add('active');

  // Si el usuario abre la pestaña 'recarga' y existe la función iniciarMapa() en js/mapa.js,
  // la ejecuta con un pequeño retraso (150 ms) para que Leaflet calcule bien el tamaño del contenedor
  if (nombre === 'recarga' && typeof iniciarMapa === 'function') {
    setTimeout(iniciarMapa, 150);
  }
}

/**
 * Consulta los modelos de vehículos (BYD y FAW Bestune) desde api/modelos.php
 * y llena el <select id="select-modelo">. También configura el evento para
 * mostrar la ubicación de la batería de 12V y la guaya de carga.
 */
/**
 * Consulta los modelos de vehículos (BYD y FAW Bestune) desde api/modelos.php
 * y llena el <select id="select-modelo">. Guarda una copia en localStorage
 * para que siga funcionando si el usuario abre la app sin internet.
 */
async function cargarModelos() {
  const select = document.getElementById('select-modelo');

  try {
    // 1. Intenta descargar los modelos desde el servidor PHP (CON internet)
    const res = await fetch('api/modelos.php');
    const json = await res.json();
    modelosCache = json.datos || [];

    // >>> NUEVO: Guarda una copia de la lista en la memoria del navegador (localStorage)
    localStorage.setItem('ev_modelos', JSON.stringify(modelosCache));

    // Llena el desplegable con los modelos recibidos
    select.innerHTML = '<option value="">-- Elige tu modelo --</option>';
    modelosCache.forEach(m => {
      const opt = document.createElement('option');
      opt.value = m.id;
      opt.textContent = `${m.marca} ${m.modelo} (${m.anio_referencia})`;
      select.appendChild(opt);
    });

  } catch (err) {
    // 2. Si NO hay internet o el servidor falla, lee la copia guardada en localStorage
    // >>> NUEVO: Recupera los modelos guardados anteriormente (o un arreglo vacío si nunca hubo red)
    modelosCache = JSON.parse(localStorage.getItem('ev_modelos') || '[]');

    select.innerHTML = modelosCache.length
      ? '<option value="">-- Elige tu modelo (offline) --</option>'
      : '<option value="">Sin conexión (abre la app una vez con red)</option>';

    modelosCache.forEach(m => {
      const opt = document.createElement('option');
      opt.value = m.id;
      opt.textContent = `${m.marca} ${m.modelo} (${m.anio_referencia})`;
      select.appendChild(opt);
    });
  }

  // Evento que muestra la ubicación de la batería 12V y la guaya al elegir un modelo
  select.addEventListener('change', () => {
    const info = document.getElementById('info-modelo');
    const m = modelosCache.find(item => item.id == select.value);
    if (!m) {
      info.classList.add('hidden');
      return;
    }
    info.innerHTML = `
      <strong>Batería 12V:</strong> ${m.ubicacion_bateria_12v}<br>
      <strong>Guaya de carga:</strong> ${m.ubicacion_guaya_carga}
    `;
    info.classList.remove('hidden');
  });
}
/**
 * Consulta la lista de síntomas o testigos desde api/diagnostico.php
 * y llena el <select id="select-sintoma"> indicando su nivel con un emoji (🟢 / 🔴).
 */
async function cargarSintomas() {
  const select = document.getElementById('select-sintoma');
  try {
    const res = await fetch('api/diagnostico.php');
    const json = await res.json();
    const sintomas = json.datos || [];

    select.innerHTML = '<option value="">-- Elige el síntoma o testigo --</option>';
    sintomas.forEach(s => {
      // Asigna icono visual según el nivel del semáforo de seguridad
      const icono = s.nivel_semaforo === 'VERDE_AUTOGESTION' ? '🟢' : '🔴';
      const opt = document.createElement('option');
      opt.value = s.id;
      opt.textContent = `${icono} ${s.nombre}`;
      select.appendChild(opt);
    });
  } catch (err) {
    select.innerHTML = '<option value="">Error cargando síntomas</option>';
  }
}

/**
 * Evalúa el síntoma seleccionado consultando api/diagnostico.php?sintoma_id=ID.
 * - Si es VERDE_AUTOGESTION: muestra la guía segura paso a paso.
 * - Si es ROJO_ALTO_VOLTAJE: muestra una alerta bloqueante con botón de auxilio.
 */
async function consultarDiagnostico() {
  const sintomaId = document.getElementById('select-sintoma').value;
  const contenedor = document.getElementById('resultado-diagnostico');

  // Validación: exige elegir un síntoma antes de consultar
  if (!sintomaId) {
    contenedor.innerHTML = '<div class="card">Selecciona primero un síntoma.</div>';
    return;
  }

  try {
    const res = await fetch(`api/diagnostico.php?sintoma_id=${sintomaId}`);
    const json = await res.json();
    const s = json.sintoma;

    // Caso 1: Nivel Verde (Baja tensión / Autogestión segura)
    if (s.nivel_semaforo === 'VERDE_AUTOGESTION') {
      let html = `
        <div class="card alerta-verde">
          <h3>🟢 NIVEL 1: Autogestión Segura</h3>
          <p style="margin:6px 0;"><strong>${s.nombre}</strong></p>
          <p class="texto-muted">⚠️ ${s.advertencia_seguridad}</p>
      `;
      // Construye dinámicamente cada tarjeta de paso ordenado
      (json.pasos || []).forEach(p => {
        html += `
          <div class="paso-item">
            <strong>Paso ${p.orden_paso}: ${p.titulo_paso}</strong>
            <p>${p.instruccion}</p>
          </div>
        `;
      });
      html += `</div>`;
      contenedor.innerHTML = html;
    } else {
      // Caso 2: Nivel Rojo (Alto voltaje / Peligro crítico)
      contenedor.innerHTML = `
        <div class="card alerta-roja">
          <h3>🔴 NIVEL 2: PELIGRO ALTO VOLTAJE</h3>
          <p style="margin:6px 0;"><strong>${s.nombre}</strong></p>
          <p>${s.advertencia_seguridad}</p>
          <button class="btn-danger" onclick="mostrarTab('asistencia', document.querySelectorAll('.tab-btn')[2])">
            Pedir Asistencia Técnica Inmediata
          </button>
        </div>
      `;
    }
  } catch (err) {
    contenedor.innerHTML = '<div class="card alerta-roja">No se pudo conectar con la API.</div>';
  }
}

/**
 * Utiliza la API de Geolocalización del navegador para capturar la latitud y longitud
 * actual del conductor y guardarla en la variable global gpsActual.
 */
function obtenerGPS() {
  const estado = document.getElementById('estado-gps');

  // Verifica si el navegador del dispositivo soporta GPS
  if (!navigator.geolocation) {
    estado.textContent = 'Tu navegador no soporta GPS.';
    return;
  }

  estado.textContent = 'Obteniendo coordenadas...';

  // Solicita la posición actual al usuario
  navigator.geolocation.getCurrentPosition(
    pos => {
      // Éxito: guarda coordenadas y las muestra con 5 decimales
      gpsActual.lat = pos.coords.latitude;
      gpsActual.lng = pos.coords.longitude;
      estado.textContent = `GPS listo: ${gpsActual.lat.toFixed(5)}, ${gpsActual.lng.toFixed(5)}`;
    },
    () => {
      // Error: ocurre si el usuario niega el permiso o si no se usa HTTPS en el celular
      estado.textContent = 'No se pudo obtener GPS. Permite el acceso a la ubicación.';
    }
  );
}

/**
 * Envía el formulario de solicitud de auxilio mediante POST a api/asistencia.php
 * para que quede registrado en la base de datos y visible en el panel técnico.
 * @param {Event} e - Evento de envío del formulario.
 */
async function enviarAsistencia(e) {
  // Evita que la página se recargue al enviar el formulario
  e.preventDefault();
  const respDiv = document.getElementById('respuesta-asistencia');

  // Empaqueta todos los datos del conductor, vehículo, falla y coordenadas GPS
  const payload = {
    modelo_id: document.getElementById('select-modelo').value || null,
    sintoma_id: document.getElementById('select-sintoma').value || null,
    nombre_conductor: document.getElementById('input-nombre').value,
    telefono: document.getElementById('input-telefono').value,
    latitud: gpsActual.lat,
    longitud: gpsActual.lng,
    notas: document.getElementById('input-notas').value
  };

  try {
    const res = await fetch('api/asistencia.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const json = await res.json();

    if (json.ok) {
      // Muestra confirmación con el número de ticket asignado por SQLite
      respDiv.innerHTML = `<div class="alerta-verde" style="margin-top:12px;">✅ ${json.mensaje} (Ticket #${json.id})</div>`;
      // Limpia los campos del formulario para una nueva solicitud
      document.getElementById('form-asistencia').reset();
    } else {
      respDiv.innerHTML = `<div class="alerta-roja" style="margin-top:12px;">Error: ${json.error}</div>`;
    }
  } catch (err) {
    respDiv.innerHTML = `<div class="alerta-roja" style="margin-top:12px;">Sin conexión con el servidor.</div>`;
  }
}

/**
 * Comprueba en api/auth.php si existe una sesión PHP activa.
 * Si no está autenticado, redirige al usuario a login.html.
 */
async function verificarSesionUsuario() {
  try {
    const res = await fetch('api/auth.php?accion=sesion');
    const json = await res.json();
    if (!json.autenticado) {
      window.location.href = 'login.html';
      return;
    }
  } catch (err) {
    // Si está en modo offline, no bloqueamos las guías ya cacheadas
  }
}

/**
 * Cierra la sesión actual en el servidor (api/auth.php?accion=logout)
 * y redirige al usuario a la pantalla de inicio de sesión.
 */
async function cerrarSesion() {
  await fetch('api/auth.php?accion=logout');
  window.location.href = 'login.html';
}