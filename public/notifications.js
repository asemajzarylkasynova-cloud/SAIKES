(()=>{
'use strict';
const translations={
 kk:['Хабарламалар','Әзірге хабарлама жоқ','Оқылды деп белгілеу','Браузер хабарламасын қосу','Браузер хабарламасын өшіру','Өтінім мәртебесі','Бұл браузерде push қолжетімсіз. Хабарламалар осында сақталады.','Хабарламалар жаңармады. Кейін қайта көр.','Микрофон емес, хабарлама рұқсатын тексер.','Жіберілді','Қаралуда','Сұхбатқа шақырылды','Жабылды','Өтінімдерді ашу','iPhone: алдымен сайтты басты экранға қос.'],
 ru:['Уведомления','Пока нет уведомлений','Отметить прочитанными','Включить уведомления браузера','Отключить уведомления браузера','Статус отклика','Push недоступен в этом браузере. Уведомления сохраняются здесь.','Не удалось обновить уведомления. Попробуйте ещё раз.','Проверьте разрешение на уведомления в браузере.','Отправлен','На рассмотрении','Приглашение на собеседование','Закрыт','Открыть отклики','На iPhone сначала добавьте сайт на экран «Домой».'],
 en:['Notifications','No notifications yet','Mark as read','Enable browser notifications','Disable browser notifications','Application status','Push is unavailable here. Notifications stay in this inbox.','Could not refresh notifications. Try again later.','Check your browser notification permissions.','Submitted','Under review','Interview invitation','Closed','Open applications','On iPhone, add the site to your Home Screen first.']
};
translations.kk[8]='Браузерде хабарламаға рұқсат берілгенін тексер.';
const interviewCopy={
 kk:['Сұхбат уақыты белгіленді немесе өзгерді','Сұхбат тоқтатылды','Күнтізбені ашу'],
 ru:['Собеседование назначено или перенесено','Собеседование отменено','Открыть календарь'],
 en:['Interview scheduled or rescheduled','Interview cancelled','Open calendar']
};
const employerCopy={kk:['Жаңа өтінім','HR кабинетін ашу'],ru:['Новый отклик','Открыть кабинет HR'],en:['New application','Open HR workspace']};
const root=document.getElementById('saikes-notifications');if(!root)return;
const lang=()=>{const x=(document.documentElement.lang||'kk').slice(0,2);return Object.hasOwn(translations,x)?x:'kk'};
const tr=i=>translations[lang()][i];
const make=(tag,text,css)=>{const x=document.createElement(tag);if(text)x.textContent=text;if(css)x.className=css;return x};
const bell=make('button','','notify-toggle'),badge=make('span','','notify-badge'),panel=make('section','','notify-panel'),heading=make('h2'),list=make('ul','','notify-list'),footer=make('div','','notify-actions'),read=make('button'),push=make('button'),feedback=make('p','','notify-feedback'),availability=make('p','','notify-feedback');
bell.type=read.type=push.type='button';panel.hidden=true;badge.hidden=true;
bell.innerHTML='<svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-2.5 7.5-2.5 9h17c0-1.5-2.5-2-2.5-9M9.5 21a3 3 0 0 0 5 0"/></svg>';
bell.append(badge);bell.setAttribute('aria-expanded','false');panel.id='notify-panel';heading.id='notify-title';panel.setAttribute('aria-labelledby','notify-title');bell.setAttribute('aria-controls',panel.id);feedback.setAttribute('role','status');
footer.append(read,push);panel.append(heading,list,footer,availability,feedback);root.append(bell,panel);
let current=null,state={items:[],unread:0,pushKey:null},registered=false,refreshing=false,failed=false;
function close(){panel.hidden=true;bell.setAttribute('aria-expanded','false')}
function render(){
 bell.setAttribute('aria-label',tr(0)+(state.unread?' ('+state.unread+')':''));heading.textContent=tr(0);
 badge.textContent=state.unread>99?'99+':String(state.unread||'');badge.hidden=!state.unread;
 read.textContent=tr(2);read.disabled=!state.unread;push.textContent=tr(registered?4:3);
 push.hidden=!('serviceWorker' in navigator&&'PushManager'in window&&'Notification'in window&&state.pushKey);
 list.replaceChildren();
 if(!state.items.length)list.append(make('li',tr(failed?7:1),'notify-empty'));
 for(const n of state.items){
  const row=make('li','',n.read_at?'':'unread');
  const text=make('a'), employer=current?.role==='employer', code=Number(n.new_status), appId=Number(n.application_id);
  const appointment=code===6||code===7;
  text.href=appointment?'interviews.php'+(Number.isSafeInteger(appId)&&appId>0?'?application='+appId:''):(employer?'#employer':'#applications');
  text.onclick=e=>{close();if(code===5){e.preventDefault();document.getElementById('open-saikes-messages')?.click()}};
  const description=appointment?interviewCopy[lang()][code-6]:code===5?({kk:'Жаңа хабарлама',ru:'Новое сообщение',en:'New message'})[lang()]:employer?employerCopy[lang()][0]:tr(5)+': '+(tr(9+code)||'');
  const title=make('strong',n.job_title),sub=make('span',description),date=make('time');
  const d=new Date(n.created_at.replace(' ','T')+'Z');if(!isNaN(d))date.textContent=new Intl.DateTimeFormat(lang(),{dateStyle:'medium',timeStyle:'short'}).format(d);
  text.append(title,sub,date);text.title=appointment?interviewCopy[lang()][2]:employer?employerCopy[lang()][1]:tr(13);row.append(text);list.append(row);
 }
 availability.textContent=push.hidden?tr(state.pushKey&&/iPad|iPhone/.test(navigator.userAgent)&&!navigator.standalone?14:6):'';availability.hidden=!push.hidden;
}
async function req(action,data){
 const s=current;if(!s)throw new Error('inactive');
 const options=data===undefined?{}:{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':s.token},body:JSON.stringify(data)};
 const r=await fetch('api.php?action='+action,{...options,cache:'no-store',credentials:'same-origin'});
 const v=await r.json();if(!r.ok||!v.ok)throw new Error('unavailable');return v;
}
async function poll(){
 if(!current||refreshing)return;
 refreshing=true;const s=current;
 try{
  const next=await req('notifications');if(current!==s)return;state=next;failed=false;
  if('serviceWorker'in navigator){const reg=await navigator.serviceWorker.getRegistration();if(reg&&reg.pushManager)registered=!!await reg.pushManager.getSubscription();}
 }catch{if(current===s)failed=true;}
 finally{refreshing=false;if(current===s)render();else if(current)void poll();}
}
function key(v){return Uint8Array.from(atob((v+'='.repeat((4-v.length%4)%4)).replace(/-/g,'+').replace(/_/g,'/')),x=>x.charCodeAt(0))}
async function unlink(){
 if(!current||!('serviceWorker'in navigator)||!('PushManager'in window))return;
 const reg=await navigator.serviceWorker.getRegistration();if(!reg)return;
 const sub=await reg.pushManager.getSubscription();if(!sub)return;
 // Unsubscribe the browser first, so no lock-screen alert is sent after sign-out.
 await sub.unsubscribe();
 try{await req('push-unsubscribe',{endpoint:sub.endpoint})}catch{/* expired browser endpoint; server will prune */}
 registered=false;
}
window.SaikesNotifications={beforeLogout:async()=>{try{await unlink()}catch{/* sign-out can still proceed */}}};
push.onclick=async()=>{
 push.disabled=true;feedback.textContent='';
 try{
  const permission=!registered&&Notification.permission==='default'?Notification.requestPermission():null;
  const existing=await navigator.serviceWorker.getRegistration();
  if(!existing?.active)throw new Error('registration');
  const sub=await existing.pushManager.getSubscription();if(sub){await unlink();return;}
  if((permission?await permission:Notification.permission)!=='granted'){feedback.textContent=tr(8);return;}
  const fresh=await existing.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:key(state.pushKey)});
  try{await req('push-subscribe',{...fresh.toJSON(),language:lang()});registered=true}catch(e){await fresh.unsubscribe();throw e}
 }catch{feedback.textContent=tr(7)}finally{push.disabled=false;render()}
};
read.onclick=async()=>{const through=Math.max(...state.items.map(n=>Number(n.id)));if(!Number.isFinite(through))return;
 try{await req('notifications-read',{through});await poll()}catch{feedback.textContent=tr(7)}
};
bell.onclick=()=>{if(!panel.hidden){close();return}feedback.textContent='';panel.hidden=false;bell.setAttribute('aria-expanded','true');render();void poll()};
document.addEventListener('pointerdown',e=>{if(!root.contains(e.target))close()});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!panel.hidden){close();bell.focus()}});
document.addEventListener('saikes:session',e=>{
 const next=e.detail?.user?.id?{id:e.detail.user.id,role:e.detail.user.role,token:e.detail.token}:null;
 if(current?.id!==next?.id){state={items:[],unread:0,pushKey:null};registered=false;failed=false;close()}
 current=next;root.hidden=!current;if(current){render();void poll()}
});
window.addEventListener('saikes:languagechange',async()=>{
 feedback.textContent='';render();
 if(!current||!registered||!('serviceWorker'in navigator))return;
 try{const reg=await navigator.serviceWorker.getRegistration();const sub=await reg?.pushManager.getSubscription();if(sub)await req('push-subscribe',{...sub.toJSON(),language:lang()})}catch{}
});
document.addEventListener('visibilitychange',()=>{if(!document.hidden)void poll()});
setInterval(()=>{if(!document.hidden)void poll()},30000);
})();
