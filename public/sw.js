/* Lets the installed app open without internet. Pages always come fresh from the website; only the "no internet" page is kept on the phone. */
const KEEP = 'tcric-offline', PAGE = 'offline.php';
const refresh = () => caches.open(KEEP).then(c => c.add(new Request(PAGE, { cache: 'reload', credentials: 'omit' })));
let fresh = false;

self.addEventListener('install', ev => { self.skipWaiting(); ev.waitUntil(refresh()); });
self.addEventListener('activate', ev => ev.waitUntil(self.clients.claim()));
self.addEventListener('fetch', ev => {
  if (ev.request.mode !== 'navigate' || ev.request.method !== 'GET' || ev.request.url.includes('/tcadmin/')) return;
  ev.respondWith(fetch(ev.request).then(r => {
    if (!fresh) { fresh = true; ev.waitUntil(refresh().catch(() => {})); } // phone number and service times stay up to date
    return r;
  }).catch(async () => (await caches.match(PAGE)) || Response.error()));
});
