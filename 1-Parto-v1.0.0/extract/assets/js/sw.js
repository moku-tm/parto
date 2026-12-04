const VERSION = '__VERSION__';
const BASE = '__BASE__';
const CACHE = 'parto-' + VERSION;
const COMPONENT_ASSETS = "__COMPONENTS__";

const SHELL = [
  BASE + '/',
  BASE + '/offline',
  BASE + '/manifest.webmanifest',
  BASE + '/assets/css/fonts.css',
  BASE + '/assets/css/tokens.css',
  BASE + '/assets/fonts/dastkhat/DastkhatRound-Variable.woff2',
  BASE + '/assets/css/base.css',
  BASE + '/assets/css/components.css',
  BASE + '/assets/css/sky.css',
  BASE + '/assets/css/public.css',
  BASE + '/assets/js/app.js',
  BASE + '/assets/js/charts.js',
  BASE + '/assets/js/home.js',
  BASE + '/assets/icons/icons.svg',
  BASE + '/assets/icons/favicon.svg',
  BASE + '/assets/icons/icon-192.png',
  ...(Array.isArray(COMPONENT_ASSETS) ? COMPONENT_ASSETS : []),
];

const PRIVATE = /\/(admin|panel|subscribe|verify|payment|api|login|register|logout|install)(\/|$)/;

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE)
      // پوستهٔ برنامه بدون کوکی گرفته می‌شود تا صفحهٔ شخصی هیچ کاربری در حافظهٔ آفلاین نماند
      .then((cache) => Promise.allSettled(SHELL.map((url) => fetch(new Request(url, { cache: 'reload', credentials: 'omit' }))
        .then((res) => (res.ok && !res.redirected ? cache.put(url, res) : null)))))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k.startsWith('parto-') && k !== CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  const url = new URL(req.url);
  if (req.method !== 'GET' || url.origin !== self.location.origin) return;
  if (PRIVATE.test(url.pathname.slice(BASE.length))) return;

  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req)
        .then((res) => {
          if (res.ok && !res.redirected) {
            const copy = res.clone();
            caches.open(CACHE).then((c) => c.put(req, copy));
          }
          return res;
        })
        .catch(() => caches.match(req).then((hit) => hit || caches.match(BASE + '/offline')))
    );
    return;
  }

  if (url.pathname.startsWith(BASE + '/assets/')) {
    event.respondWith(
      caches.match(req).then((hit) => {
        const net = fetch(req).then((res) => {
          if (res.ok) {
            const copy = res.clone();
            caches.open(CACHE).then((c) => c.put(req, copy));
          }
          return res;
        }).catch(() => hit);
        return hit || net;
      })
    );
  }
});
