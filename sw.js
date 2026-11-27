const CACHE_NAME = "weva-static-v3";
const STATIC_ASSETS = [
  "/assets/css/app.css?v=2",
  "/assets/js/app.js?v=2",
  "/assets/icons/weva-192.png",
  "/assets/icons/weva-512.png"
];

self.addEventListener("install", (event) => {
  event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)).then(() => self.skipWaiting()));
});

self.addEventListener("activate", (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener("fetch", (event) => {
  const request = event.request;
  const url = new URL(request.url);
  if (request.method !== "GET" || url.origin !== self.location.origin) return;

  // Never store page HTML, admin pages, form submissions, or any future private response.
  const publicStaticAsset = /^\/assets\/(css|js|icons)\/|^\/assets\/images\/listing-[a-z-]+\.svg$/;
  const versionedCodeAsset = /^\?v=2$/.test(url.search) && /^\/assets\/(css|js)\//.test(url.pathname);
  if (request.mode === "navigate" || (url.search && !versionedCodeAsset) || url.pathname.startsWith("/admin/") || !publicStaticAsset.test(url.pathname)) return;

  event.respondWith(
    caches.match(request).then((cached) => cached || fetch(request).then((response) => {
      if (response.ok && response.type === "basic") {
        const copy = response.clone();
        caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
      }
      return response;
    }))
  );
});
