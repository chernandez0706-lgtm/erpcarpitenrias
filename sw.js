importScripts("https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.sw.js");
self.addEventListener('install', (e) => {
    console.log('[Service Worker] Install');
});
self.addEventListener('fetch', (e) => {
    // Estrategia básica: responder con la red
    e.respondWith(fetch(e.request).catch(() => new Response('Conexion sin internet', {status: 503})));
});