// // Workonnect service worker: installable app + offline page. PHP pages (private data) are never cached.
// const V='workonnect-v15',ASSETS=['offline.html','style.css','mobile.css','manifest.json','icons/icon-192.png','icons/icon-512.png'];
// self.addEventListener('install',e=>{e.waitUntil(caches.open(V).then(c=>c.addAll(ASSETS)).then(()=>self.skipWaiting()))});
// self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==V).map(x=>caches.delete(x)))).then(()=>self.clients.claim()))});
// self.addEventListener('fetch',e=>{const r=e.request;if(r.method!=='GET')return;const u=new URL(r.url);if(u.origin!==location.origin)return;
//  if(/\.(css|png|json)$/.test(u.pathname)){e.respondWith(fetch(r).then(x=>{const c=x.clone();caches.open(V).then(h=>h.put(r,c));return x}).catch(()=>caches.match(r)));return}
//  if(r.mode==='navigate')e.respondWith(fetch(r).catch(()=>caches.match('offline.html')))});
// Workonnect service worker: installable app + offline page. PHP pages (private data) are never cached.
// v16: CSS/images/json are always re-checked with the server (cache:'no-cache'), so a changed style.css shows on a normal refresh.
const V='workonnect-v17',ASSETS=['offline.html','style.css','mobile.css','manifest.json','icons/icon-192.png','icons/icon-512.png'];
self.addEventListener('install',e=>{e.waitUntil(caches.open(V).then(c=>c.addAll(ASSETS.map(a=>new Request(a,{cache:'reload'})))).then(()=>self.skipWaiting()))});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==V).map(x=>caches.delete(x)))).then(()=>self.clients.claim()))});
self.addEventListener('fetch',e=>{const r=e.request;if(r.method!=='GET')return;const u=new URL(r.url);if(u.origin!==location.origin)return;
 if(/\.(css|png|json)$/.test(u.pathname)){e.respondWith(fetch(r,{cache:'no-cache'}).then(x=>{const c=x.clone();caches.open(V).then(h=>h.put(r,c));return x}).catch(()=>caches.match(r)));return}
 if(r.mode==='navigate')e.respondWith(fetch(r).catch(()=>caches.match('offline.html')))});