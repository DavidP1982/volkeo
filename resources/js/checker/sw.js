// Service worker de la app del checador (CAP-01, CAP-02).
//
// Hace que la app abra sin señal: guarda la página y sus archivos la primera
// vez que se cargan con red. No toca la API: los acarreos pendientes viven en
// IndexedDB y la página los envía cuando vuelve la conexión.
//
// Cambia VERSION para forzar que los celulares descarguen todo de nuevo.
const VERSION = 'volkeo-checador-v2';
const PAGE = '/checador';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(VERSION).then((cache) => cache.add(PAGE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== VERSION).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    // La página: primero la red (para recibir versiones nuevas) y, sin señal, la guardada.
    if (request.mode === 'navigate' && url.pathname === PAGE) {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    const copy = response.clone();
                    caches.open(VERSION).then((cache) => cache.put(PAGE, copy));

                    return response;
                })
                .catch(() => caches.match(PAGE)),
        );

        return;
    }

    // Archivos con huella (build de Vite), manifiesto e íconos (public/pwa): primero lo guardado.
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/pwa/')) {
        event.respondWith(
            caches.match(request).then((cached) => cached ?? fetch(request).then((response) => {
                if (response.ok) {
                    const copy = response.clone();
                    caches.open(VERSION).then((cache) => cache.put(request, copy));
                }

                return response;
            })),
        );
    }
});
