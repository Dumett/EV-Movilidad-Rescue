/* ==========================================================================
   LÓGICA DEL MAPA DE PUNTOS DE RECARGA (js/mapa.js)
   Proyecto: EV-Movilidad Rescue
   Función: Renderiza el mapa interactivo de Cartagena con Leaflet.js,
            consulta las estaciones de carga desde la API (api/recarga.php)
            y dibuja tanto los marcadores como la lista informativa.
   ========================================================================== */

// Variable global para guardar la instancia del mapa y evitar crearlo dos veces
let mapaInstancia = null;

/**
 * Inicializa el mapa interactivo y carga los puntos de recarga desde la API.
 * Se ejecuta cuando el usuario abre la pestaña "Puntos de Recarga".
 */
async function iniciarMapa() {
  // Si el mapa ya fue creado previamente, solo recalcula su tamaño
  // (útil porque al estar dentro de una pestaña oculta puede desajustarse)
  if (mapaInstancia) {
    mapaInstancia.invalidateSize();
    return;
  }

  // Crea el mapa en el <div id="mapa"> centrado en las coordenadas de Cartagena de Indias
  // [latitud: 10.4225, longitud: -75.5468] con un nivel de zoom inicial de 12
  mapaInstancia = L.map('mapa').setView([10.4225, -75.5468], 12);

  // Carga la capa visual (los mosaicos/calles del mapa) desde OpenStreetMap
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap'
  }).addTo(mapaInstancia);

  // Referencia al contenedor HTML donde se imprimirá el listado en texto de las estaciones
  const lista = document.getElementById('lista-recarga');

  try {
    // Petición HTTP GET a la API para obtener las estaciones almacenadas en SQLite
    const res = await fetch('api/recarga.php');
    
    // Convierte la respuesta JSON del servidor a un objeto JavaScript
    const json = await res.json();
    
    // Extrae el arreglo de estaciones (o un arreglo vacío si no hay datos)
    const estaciones = json.datos || [];

    // Limpia el contenido previo del listado antes de insertar los nuevos elementos
    lista.innerHTML = '';

    // Recorre cada estación devuelta por la base de datos
    estaciones.forEach(est => {
      // 1. Agrega un pin (marcador) en el mapa según latitud y longitud de la estación
      L.marker([est.latitud, est.longitud])
        .addTo(mapaInstancia)
        // Asocia una ventana emergente (popup) al hacer clic sobre el marcador
        .bindPopup(`<strong>${est.nombre}</strong><br>${est.tipo_conector} · ${est.potencia_kw}`);

      // 2. Crea dinámicamente un elemento <div> para mostrar la ficha de la estación debajo del mapa
      const item = document.createElement('div');
      item.className = 'estacion-item';
      item.innerHTML = `
        <strong>⚡ ${est.nombre}</strong><br>
        ${est.direccion}<br>
        <span class="texto-muted">${est.tipo_conector} · ${est.potencia_kw} · Estado: ${est.estado}</span>
      `;
      
      // Inserta la ficha recién creada dentro del contenedor #lista-recarga
      lista.appendChild(item);
    });
  } catch (err) {
    // Se ejecuta si falla la conexión con la API o el servidor PHP está apagado
    lista.innerHTML = '<p class="texto-muted">No se pudieron cargar las estaciones.</p>';
  }
}