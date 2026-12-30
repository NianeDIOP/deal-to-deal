// Application DEAL TO DEAL (PWA) : rend le site installable et garde en mémoire
// les fichiers fixes (styles, scripts, images, polices) pour aller plus vite en 3G.
// Les pages et les données ne sont jamais gardées : prix, stocks et commandes
// viennent toujours du serveur. Sans réseau, une page « Hors connexion » s'affiche.
const VERSION = 'd2d-v1';
const OFFLINE = '/hors-connexion.html';
const STATIC = /^\/(build|images|fonts)\//;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(VERSION).then((cache) => cache.addAll([OFFLINE, '/images/logo-sac.svg', '/images/app/icone-192.png'])));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k)))));
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Pages : toujours le réseau ; la page « Hors connexion » seulement si le réseau manque.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE)));
        return;
    }

    // Fichiers fixes : la copie gardée d'abord (leurs noms changent à chaque version).
    if (STATIC.test(url.pathname)) {
        event.respondWith(caches.match(request).then((hit) => hit || fetch(request).then((response) => {
            if (response.ok) {
                const copy = response.clone();
                caches.open(VERSION).then((cache) => cache.put(request, copy));
            }
            return response;
        })));
    }
});
