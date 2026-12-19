/* ==========================================================================
   LÓGICA DEL PANEL DEL CENTRO TÉCNICO (js/panel.js)
   ========================================================================== */

async function cargarSolicitudes() {
  const tbody = document.getElementById('tabla-body');
  if (!tbody) return;

  try {
    const res = await fetch('../api/asistencia.php');
    if (!res.ok) throw new Error('HTTP ' + res.status);

    const json = await res.json();
    const solicitudes = json.datos || [];

    tbody.innerHTML = '';

    let criticas = 0;
    let pendientes = 0;
    let resueltos = 0;

    if (solicitudes.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="8" class="tabla-vacia">
            No hay solicitudes registradas aún.
          </td>
        </tr>`;
    } else {
      solicitudes.forEach(s => {
        if (s.nivel_semaforo === 'ROJO_ALTO_VOLTAJE') criticas++;
        if (s.estado === 'PENDIENTE') pendientes++;
        if (s.estado === 'RESUELTO') resueltos++;

        const badgeSemaforo = s.nivel_semaforo === 'ROJO_ALTO_VOLTAJE'
          ? '<span class="status-badge badge-rojo">🔴 Alto Voltaje</span>'
          : '<span class="status-badge badge-verde">🟢 Bajo Voltaje</span>';

        const badgeEstado = s.estado === 'PENDIENTE'
          ? '<span class="status-badge badge-pendiente">Pendiente</span>'
          : s.estado === 'EN_CAMINO'
          ? '<span class="status-badge badge-en-camino">En Camino</span>'
          : '<span class="status-badge badge-resuelto">Resuelto</span>';

        const lat = Number(s.latitud);
        const lng = Number(s.longitud);
        const gpsLink = (s.latitud !== null && s.longitud !== null && !Number.isNaN(lat) && !Number.isNaN(lng))
          ? `<a href="https://www.google.com/maps?q=${lat},${lng}" target="_blank" class="link-gps">
               📍 Ver Mapa (${lat.toFixed(4)}, ${lng.toFixed(4)})
             </a>`
          : '<span class="texto-muted">Sin GPS</span>';

        const fecha = new Date(s.fecha_creacion).toLocaleString('es-CO', {
          hour12: true,
          month: 'short',
          day: 'numeric',
          hour: '2-digit',
          minute: '2-digit'
        });

        const botonAccion = s.estado === 'PENDIENTE'
          ? `<button type="button" class="btn-accion btn-atender" onclick="cambiarEstado(${s.id}, 'EN_CAMINO')">Atender</button>`
          : s.estado === 'EN_CAMINO'
          ? `<button type="button" class="btn-accion btn-cerrar" onclick="cambiarEstado(${s.id}, 'RESUELTO')">Resolver</button>`
          : '<span class="texto-cerrado">Cerrado</span>';

        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td><strong>${fecha}</strong></td>
          <td>${s.nombre_conductor}<br><span class="texto-muted">📞 ${s.telefono}</span></td>
          <td><strong>${s.marca || ''} ${s.modelo || ''}</strong></td>
          <td>${s.sintoma_nombre || 'No especificado'}<br><small class="texto-muted">${s.notas || ''}</small></td>
          <td>${badgeSemaforo}</td>
          <td>${gpsLink}</td>
          <td>${badgeEstado}</td>
          <td>${botonAccion}</td>
        `;
        tbody.appendChild(tr);
      });
    }

    document.getElementById('cant-criticas').textContent = criticas;
    document.getElementById('cant-pendientes').textContent = pendientes;
    document.getElementById('cant-resueltos').textContent = resueltos;
  } catch (err) {
    console.error('Error cargando solicitudes:', err);
    tbody.innerHTML = `
      <tr>
        <td colspan="8" class="tabla-vacia">
          No se pudieron cargar las solicitudes (${err.message}). Verifica que PHP esté encendido en localhost:8000.
        </td>
      </tr>`;
  }
}

async function cambiarEstado(id, nuevoEstado) {
  alert(`Estado de la orden #${id} actualizado a: ${nuevoEstado}`);
  cargarSolicitudes();
}

async function verificarSesionTecnico() {
  try {
    const res = await fetch('../api/auth.php?accion=sesion');
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const json = await res.json();

    if (!json.autenticado || json.usuario.rol !== 'tecnico') {
      localStorage.removeItem('ev_sesion');
      window.location.href = '../login.html';
      return;
    }

    localStorage.setItem('ev_sesion', JSON.stringify(json.usuario));
    cargarSolicitudes();
    setInterval(cargarSolicitudes, 15000);
  } catch (err) {
    const sesionLocal = JSON.parse(localStorage.getItem('ev_sesion') || 'null');
    if (!sesionLocal || sesionLocal.rol !== 'tecnico') {
      window.location.href = '../login.html';
      return;
    }
    cargarSolicitudes();
  }
}

async function cerrarSesion() {
  localStorage.removeItem('ev_sesion');
  try {
    await fetch('../api/auth.php?accion=logout');
  } catch (err) {
    // Continúa y redirige aunque no haya red
  } finally {
    window.location.href = '../login.html';
  }
}

// Ejecuta la verificación apenas termina de cargar el DOM
document.addEventListener('DOMContentLoaded', verificarSesionTecnico);