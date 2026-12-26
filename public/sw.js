/* Keeps the interface, and the timetable and grades already opened, readable without a network.
   Finance, messages, files and lists of people are never stored. Signing out, or opening the sign-in page, erases the pages. */
const VERSION = 'v1';
const SHELL = `shell-${VERSION}`;
const PAGES = `pages-${VERSION}`;
const OFFLINE = '/offline.html';
const READABLE = ['/espace/emploi-du-temps', '/espace/mes-notes'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(SHELL).then((cache) => cache.addAll([OFFLINE, '/brand/icon.svg'])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys()
        .then((names) => Promise.all(names.filter((name) => ![SHELL, PAGES].includes(name)).map((name) => caches.delete(name))))
        .then(() => self.clients.claim()));
});

self.addEventListener('message', (event) => { if (event.data === 'forget') event.waitUntil(caches.delete(PAGES)); });

async function asset(request) {
    const saved = await caches.match(request);
    if (saved) return saved;
    const response = await fetch(request);
    if (response.ok) await (await caches.open(SHELL)).put(request, response.clone());
    return response;
}

async function page(request, path) {
    if (path === '/login') await caches.delete(PAGES);
    const keep = READABLE.includes(path);
    try {
        const response = await fetch(request);
        if (keep && response.ok && !response.redirected) await (await caches.open(PAGES)).put(request, response.clone());
        return response;
    } catch {
        return (keep && await caches.match(request)) || caches.match(OFFLINE);
    }
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== location.origin) return;
    if (request.mode === 'navigate') event.respondWith(page(request, url.pathname));
    else if (/^\/(build|brand)\//.test(url.pathname)) event.respondWith(asset(request));
});
