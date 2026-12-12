/* ASAS POS service worker
 * ---------------------------------------------------------------------------
 *  - Precaches the app shell (styles, scripts, logo/icons, offline page).
 *  - Static assets: stale-while-revalidate (instant loads, quietly refreshed).
 *  - Pages (*.php): ALWAYS network. They are never stored, so a signed-out
 *    till can never show a signed-in page, and prices/stock are never stale.
 *  - api.php, ping.php, media.php, receipt.php, any POST: never touched.
 *  - Server unreachable on a page load: shows the branded offline.html.
 *  - A new version waits until staff press "Update" (never reloads mid-sale).
 * Bump VERSION whenever you change this file or any precached asset.
 */
'use strict';
const VERSION = 'asas-pos-pwa-1.0.30';
const STATIC  = VERSION + '-static';
const SCOPE   = self.registration.scope;                    // e.g. http://localhost/ASAS-POS/
const u = (p) => new URL(p, SCOPE).href;

const PRECACHE = [
  'offline.html',
  'manifest.webmanifest',
  'assets/css/app.css',
  'assets/js/app.js',
  'assets/js/lockdown.js',
  'assets/js/nocopy.js',
  'assets/js/pos-nocopy.js',
  'assets/js/pos.js',
  'assets/js/billdock.js',
  'assets/js/eod.js',
  'assets/js/pin.js',
  'assets/js/status.js',
  'assets/js/stockboard.js',
  'assets/js/security.js',
  'assets/js/pwa.js',
  'assets/js/offline.js',
  'assets/js/pwa-settings.js',
  'assets/img/logo-clear.png',
  'assets/img/mark-clear.png',
  'assets/img/icons/icon-192.png',
  'assets/img/icons/icon-512.png',
  'assets/img/icons/apple-touch-icon.png',
].map(u);

// Paths that must always go straight to the server.
const NEVER = /\/(api|ping|media|receipt|install|logout)\.php$/i;

async function precache() {
  const cache = await caches.open(STATIC);
  // One missing file must not abort the whole install, so add them one by one.
  await Promise.all(PRECACHE.map((url) =>
    fetch(new Request(url, { cache: 'reload', credentials: 'same-origin' }))
      .then((r) => (r && r.ok ? cache.put(url, r) : null))
      .catch(() => null)));
}

self.addEventListener('install', (event) => {
  event.waitUntil(precache());
  // No skipWaiting() here on purpose: the page offers an "Update" button instead.
});

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    const keys = await caches.keys();
    await Promise.all(keys.filter((k) => k.startsWith('asas-pos-') && k !== STATIC).map((k) => caches.delete(k)));
    if (self.registration.navigationPreload) { try { await self.registration.navigationPreload.enable(); } catch (_) {} }
    await self.clients.claim();
  })());
});

self.addEventListener('message', (event) => {
  const d = event.data || {};
  if (d.type === 'SKIP_WAITING') self.skipWaiting();
  else if (d.type === 'GET_VERSION' && event.source) event.source.postMessage({ type: 'VERSION', version: VERSION });
  else if (d.type === 'CLEAR_CACHES') {
    event.waitUntil(caches.keys().then((ks) => Promise.all(ks.filter((k) => k.startsWith('asas-pos-')).map((k) => caches.delete(k))))
      .then(precache)                       // put the offline page + shell straight back
      .then(() => event.source && event.source.postMessage({ type: 'CACHES_CLEARED' })));
  }
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin || !url.href.startsWith(SCOPE)) return;
  if (NEVER.test(url.pathname)) return;                       // network, no interference

  // 1) Page loads: network only; offline page if the server cannot be reached.
  if (req.mode === 'navigate') {
    event.respondWith((async () => {
      try {
        const pre = event.preloadResponse ? await event.preloadResponse : null;
        return pre || await fetch(req);
      } catch (_) {
        const cache = await caches.open(STATIC);
        return (await cache.match(u('offline.html'))) ||
          new Response('The POS server cannot be reached.', { status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' } });
      }
    })());
    return;
  }

  // 2) Static files under /assets/, plus the manifest: stale-while-revalidate.
  if (/\/assets\//.test(url.pathname) || /\/manifest\.webmanifest$/.test(url.pathname)) {
    event.respondWith(staleWhileRevalidate(event, req));
  }
  // anything else (other .php, etc.): default network behaviour
});

async function staleWhileRevalidate(event, req) {
  const cache = await caches.open(STATIC);
  const hit = await cache.match(req);                          // exact URL (including ?v=...)
  const refresh = fetch(req).then(async (res) => {
    if (res && res.ok && res.type === 'basic') {
      // keep one copy per file: drop older ?v= variants of the same path
      const keys = await cache.keys();
      await Promise.all(keys.filter((k) => { const a = new URL(k.url); return a.pathname === new URL(req.url).pathname && a.search !== new URL(req.url).search; })
        .map((k) => cache.delete(k)));
      await cache.put(req, res.clone());
    }
    return res;
  });
  if (hit) { event.waitUntil(refresh.catch(() => null)); return hit; }
  try { return await refresh; }
  catch (_) {
    // offline and this exact ?v= was never cached: fall back to any version of the file
    const any = await cache.match(req, { ignoreSearch: true });
    return any || Response.error();
  }
}
