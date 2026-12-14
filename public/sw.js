const name='saikes-static-php-v11';
const files=['./style.css','./notifications.js?v=2','./notifications.css','./messages.js?v=2','./messages.css','./i18n.js?v=7','./theme.js','./theme.css?v=7','./workspace.css','./app.js?v=11','./hr-workspace.css?v=2','./hr-workspace.js?v=2','./candidate-insights.css?v=2','./job-place.css?v=1','./job-place.js?v=1','./dictation.js?v=2','./mobile-mic.js?v=2','./resume.js?v=6','./resume.css?v=7','./site-nav.css?v=2','./site-nav.js?v=3','./search-ai.js','./mark.svg','./icon-192.png','./icon-512.png'].map(x=>new URL(x,self.location).href);
self.addEventListener('install',event=>event.waitUntil(caches.open(name).then(cache=>cache.addAll(files)).then(()=>self.skipWaiting())));
self.addEventListener('activate',event=>event.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(x=>x.startsWith('saikes-static-')&&x!==name).map(x=>caches.delete(x)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',event=>{
 if(event.request.method!=='GET'||!files.includes(event.request.url))return;
 event.respondWith(fetch(event.request).catch(()=>caches.match(event.request)));
});
const pushText={kk:'Өтінім мәртебесі өзгерді. Толығырақ сайттан көр.',ru:'Статус отклика изменился. Откройте SÁIKES, чтобы посмотреть.',en:'Application status changed. Open SÁIKES to see the update.'};
self.addEventListener('push',event=>{
 let lang='kk',target='applications';try{const value=event.data?.json();if(Object.hasOwn(pushText,value?.lang))lang=value.lang;if(value?.kind==='message')target='messages';else if(value?.role==='employer')target='employer'}catch{}
 event.waitUntil(self.registration.showNotification('SÁIKES',{body:target==='messages'?({kk:'SÁIKES-те жаңа хабарлама бар.',ru:'В SÁIKES новое сообщение.',en:'You have a new message in SÁIKES.'})[lang]:target==='employer'?({kk:'Жаңа өтінім бар. Толығырақ SÁIKES-тен көр.',ru:'Новый отклик. Откройте SÁIKES, чтобы посмотреть.',en:'New application. Open SÁIKES to view it.'})[lang]:pushText[lang],icon:new URL('./icon-192.png',self.location).href,tag:target==='messages'?'saikes-message':'saikes-status',lang,data:{target}}));
});
self.addEventListener('notificationclick',event=>{
 event.notification.close();
 const target=event.notification.data?.target;const url=new URL(target==='messages'?'./index.php?messages=1':'./index.php#'+(target==='employer'?'employer':'applications'),self.location).href;
 event.waitUntil((async()=>{const windows=await self.clients.matchAll({type:'window',includeUncontrolled:true});const open=windows.find(w=>w.url===url);if(open){await open.focus();await open.navigate(url);return}await self.clients.openWindow(url)})());
});
