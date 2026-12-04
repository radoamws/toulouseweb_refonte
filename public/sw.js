/**
 * Service worker PWA (chantier "optimisations" du 26/11/2026, voir
 * TECHNICAL_DOCUMENTATION.md) — portée volontairement MINIMALE : rendre le
 * site installable (condition Lighthouse : manifest + service worker avec un
 * handler `fetch`) et afficher une page hors-ligne présentable plutôt que
 * l'erreur navigateur par défaut.
 *
 * AUCUN cache agressif du contenu dynamique (actualités/agenda/annonces
 * changent plusieurs fois par jour, voir scrape:news) : toute navigation
 * HTML part réseau D'ABORD (`network-first`), le cache ne sert qu'en
 * dernier recours si le réseau échoue. Seuls les fichiers véritablement
 * statiques (icônes, manifest, page hors-ligne) sont mis en cache à
 * l'installation.
 */
const CACHE_NAME = 'toulouseweb-shell-v1';
const OFFLINE_URL = '/offline.html';
const PRECACHE_URLS = [
    OFFLINE_URL,
    '/manifest.json',
    '/branding/toulouseweb-icon-192.png',
    '/branding/toulouseweb-icon-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_URLS))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
        ))
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    if (event.request.mode !== 'navigate') {
        return;
    }

    event.respondWith(
        fetch(event.request).catch(() => caches.match(OFFLINE_URL))
    );
});
