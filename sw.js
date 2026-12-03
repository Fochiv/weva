const CACHE_NAME = "weva-static-v10";
const APP_BASE = new URL(".", self.location).pathname.replace(/\/$/, "");
const assetUrl = (path) => `${APP_BASE}${path}`;
const STATIC_ASSETS = [
  `${assetUrl("/assets/css/app.css")}?v=9`,
  `${assetUrl("/assets/js/app.js")}?v=7`,
  assetUrl("/assets/icons/weva-192.png"),
  assetUrl("/assets/icons/weva-512.png")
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
  const staticDirectories = ["css", "js", "icons"].map((directory) => assetUrl(`/assets/${directory}/`));
  const imagesPrefix = assetUrl("/assets/images/");
  const imageName = url.pathname.startsWith(imagesPrefix) ? url.pathname.slice(imagesPrefix.length) : "";
  const publicStaticAsset = staticDirectories.some((prefix) => url.pathname.startsWith(prefix))
    || (/^listing-[a-z-]+\.svg$/.test(imageName));
  const versionedCodeAsset = /^\?v=\d+$/.test(url.search)
    && [assetUrl("/assets/css/app.css"), assetUrl("/assets/js/app.js")].includes(url.pathname);
  const adminPrefix = assetUrl("/admin/");
  if (request.mode === "navigate" || (url.search && !versionedCodeAsset) || url.pathname.startsWith(adminPrefix) || !publicStaticAsset) return;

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
