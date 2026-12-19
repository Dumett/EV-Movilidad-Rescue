/* ==========================================================================
   SERVICE WORKER (sw.js) - MODO ONLINE Y OFFLINE (PWA)
   ========================================================================== */

const CACHE_NAME = 'ev-rescue-v2';

const ARCHIVOS_CACHE = [
  './',
  './login.html',
  './index.html',
  './admin/panel.html',
  './manifest.json',
  './css/estilos.css',
  './js/scripts.js',
  './js/app.js',
  './js/mapa.js',
  './js/panel.js'
];

// 1. Instalación: descarga y guarda todos los archivos base
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => cache.addAll(ARCHIVOS_CACHE))
  );
  self.skipWaiting();
});

// 2. Activación: borra cachés de versiones anteriores (ej. v1)
self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys =>
      Promise.all(
        keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key))
      )
    )
  );
  self.clients.claim();
});

// 3. Interceptación de peticiones: Network First con respaldo en caché
self.addEventListener('fetch', event => {
  // Solo cacheamos peticiones GET (los POST de login/asistencia se manejan en JS)
  if (event.request.method !== 'GET') return;

  event.respondWith(
    fetch(event.request)
      .then(response => {
        const clone = response.clone();
        caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
        return response;
      })
      .catch(() => caches.match(event.request))
  );
});