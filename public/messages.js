(()=>{
'use strict';
const launch=document.getElementById('open-saikes-messages');if(!launch)return;
const copy={
 kk:['Хабарлар','Өтінімдер бойынша әңгімелер','Әзірге әңгіме жоқ. Вакансияға өтінім берілгеннен кейін осы жерден сөйлесе аласың.','Хабар жаз','Жіберу','Ертеректегі хабарлар','Келесі әңгімелер','Әңгімені таңда','Байланыс үзіліп қалды. Қайталап көр.','Әзірге хабар жоқ','Жабу','Әңгімелерге оралу','Сен'],
 ru:['Сообщения','Чаты по откликам','Пока нет чатов. Они появятся, когда на вакансию поступит отклик.','Написать сообщение','Отправить','Более ранние сообщения','Следующие чаты','Выберите чат','Не удалось связаться с сервером. Попробуйте снова.','Сообщений пока нет','Закрыть','Вернуться к чатам','Вы'],
 en:['Messages','Application conversations','No conversations yet. A chat opens once an application is submitted.','Write a message','Send','Earlier messages','More conversations','Choose a conversation','Could not connect. Try again.','No messages yet','Close','Back to conversations','You']
};
const lang=()=>{const v=(document.documentElement.lang||'kk').slice(0,2);return Object.hasOwn(copy,v)?v:'kk'};
const t=i=>copy[lang()][i];
const make=(tag,cls,text)=>{const el=document.createElement(tag);if(cls)el.className=cls;if(text)el.textContent=text;return el};
const icon='<svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M4 4h16v13H9l-5 4z"/><path d="M8 9h8M8 12h6"/></svg>';
const badge=make('span','chat-badge');
const tab=document.querySelector('[data-mobile-inbox]'),tabBadge=tab?.querySelector('.mobile-inbox-badge');
let returnFocus=null;
badge.hidden=true; launch.classList.add('chat-launch');launch.innerHTML=icon;launch.append(badge);
const modal=make('dialog','chat-dialog'),top=make('header','chat-heading'),title=make('h2'),close=make('button','chat-icon','×');
title.id='chat-heading';modal.setAttribute('aria-labelledby',title.id);close.type='button';
const layout=make('div','chat-layout'),sidebar=make('aside','chat-side'),leftTitle=make('p','chat-side-title'),list=make('ul','chat-list'),more=make('button','chat-pager'),main=make('section','chat-thread'),back=make('button','chat-pager chat-back'),peerTitle=make('h3','chat-peer'),peerSubtitle=make('p','chat-subtitle'),older=make('button','chat-pager'),scroll=make('div','chat-scroll'),log=make('ol','chat-log'),form=make('form','chat-form'),input=make('textarea'),submit=make('button','chat-send'),err=make('p','chat-error');
more.type=older.type=back.type='button';submit.type='submit';input.rows=2;input.maxLength=1500;input.required=true;err.setAttribute('role','status');
main.setAttribute('aria-label','Chat');log.setAttribute('role','log');
form.append(input,submit);top.append(title,close);sidebar.append(leftTitle,list,more);scroll.append(older,log);main.append(back,peerTitle,peerSubtitle,scroll,form);layout.append(sidebar,main);modal.append(top,layout,err);document.body.append(modal);
let actor=null,items=[],thread=null,history=[],nextList=null,nextPage=null,unread=0,loading=false,generation=0,retry=null;
const safeNumber=x=>Number.isSafeInteger(Number(x))&&Number(x)>0?Number(x):null;
function time(s){const d=new Date(s);return Number.isNaN(d.getTime())?'':new Intl.DateTimeFormat(lang(),{dateStyle:'short',timeStyle:'short'}).format(d)}
function navLabel(){launch.setAttribute('aria-label',t(0)+(unread?' ('+unread+')':''));launch.title=t(0);badge.hidden=!unread;badge.textContent=unread>99?'99+':String(unread);
 if(tab){tab.setAttribute('aria-label',t(0)+(unread?' ('+unread+')':''));tabBadge.hidden=!unread;tabBadge.textContent=badge.textContent;}
}
function render(){
 navLabel();title.textContent=t(0);close.setAttribute('aria-label',t(10));leftTitle.textContent=t(1);more.textContent=t(6);more.hidden=!nextList;
 back.textContent=t(11);older.textContent=t(5);older.hidden=!nextPage;submit.textContent=t(4);input.placeholder=t(3);input.setAttribute('aria-label',t(3));main.setAttribute('aria-label',t(0));
 modal.classList.toggle('chat-picked',!!thread);
 list.replaceChildren();if(!items.length)list.append(make('li','chat-empty',t(2)));
 for(const item of items){
  const li=make('li'),btn=make('button','chat-list-row');btn.type='button';if(item.id===thread?.id)btn.setAttribute('aria-current','true');
  btn.append(make('strong','',item.peer),make('span','',item.title));if(item.unread)btn.append(make('b','chat-count',String(item.unread)));
  btn.onclick=()=>openThread(item.id);li.append(btn);list.append(li);
 }
 peerTitle.textContent=thread?.peer||t(7);peerSubtitle.textContent=thread?.title||'';form.hidden=!thread;log.replaceChildren();
 if(thread&&!history.length)log.append(make('li','chat-empty',t(9)));
 for(const m of history){
  const li=make('li',m.mine?'chat-mine':'chat-theirs');
  li.append(make('span','chat-message',m.body),make('time','',(m.mine?t(12)+' · ':'')+time(m.sent)));log.append(li);
 }
}
async function req(action,params={},body){
 if(!actor)throw Error('No session');
 const qs=new URLSearchParams({action,...params});const init=body===undefined?{}:{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':actor.token},body:JSON.stringify(body)};
 const res=await fetch('messages-api.php?'+qs,{credentials:'same-origin',cache:'no-store',...init});
 const data=await res.json();if(!res.ok||!data.ok)throw Error('Request failed');return data;
}
async function inbox(before=null){
 if(!actor)return;const id=actor.id,gen=generation; const data=await req('list',before?{before}:{});
 if(actor?.id!==id||generation!==gen)return;
 if(before){const seen=new Set(items.map(i=>i.id));items=[...items,...data.items.filter(i=>!seen.has(i.id))];nextList=data.next;}
 else{const map=new Map(items.map(i=>[i.id,i]));for(const i of data.items)map.set(i.id,i);items=[...map.values()].sort((a,b)=>b.id-a.id);if(items.length<=20)nextList=data.next;}
 unread=data.unread;render();
}
async function openThread(id,before=null,refresh=false){
 if(!safeNumber(id)||!actor)return;
 if(!before&&!refresh){generation++;thread={id};history=[];nextPage=null;retry=null;input.value='';}
 const gen=generation,who=actor.id;err.textContent='';
 try{
  const data=await req('thread',{thread:id,...(before?{before}:{})});
  if(actor?.id!==who||generation!==gen||thread?.id!==id)return;
  const oldHeight=scroll.scrollHeight,oldTop=scroll.scrollTop,nearBottom=oldHeight-scroll.clientHeight-oldTop<45;const known=new Map(history.map(x=>[x.id,x]));for(const i of data.items)known.set(i.id,i);
  thread=data.thread;history=[...known.values()].sort((a,b)=>a.id-b.id).slice(-480);
  if(!refresh||history.length<=40)nextPage=data.next;
  render();
  if(before)scroll.scrollTop=oldTop+(scroll.scrollHeight-oldHeight);else if(!refresh||nearBottom)scroll.scrollTop=scroll.scrollHeight;
  const last=data.items.at(-1)?.id;if(!before&&last&&modal.open&&document.visibilityState==='visible'){
   await req('read',{}, {thread:id,through:last});
   if(!refresh)await inbox();
  }
 }catch{
  if(generation===gen){if(!refresh&&!before){thread=null;history=[];render();}err.textContent=t(8);}
 }
}
function open(id,opener){
 if(!actor)return;
 if(!modal.open){returnFocus=opener||document.activeElement;modal.showModal();err.textContent='';}
 if(safeNumber(id))void openThread(Number(id));else void inbox().catch(()=>{err.textContent=t(8)});
}
launch.onclick=()=>open(null,launch);close.onclick=()=>modal.close();
tab?.addEventListener('click',e=>{if(actor&&!e.ctrlKey&&!e.metaKey&&!e.shiftKey&&!e.altKey&&e.button===0){e.preventDefault();open(null,tab)}});
back.onclick=()=>{generation++;thread=null;history=[];retry=null;nextPage=null;render()};
more.onclick=()=>void inbox(nextList).catch(()=>{err.textContent=t(8)});
older.onclick=()=>{if(nextPage&&thread)void openThread(thread.id,nextPage)};
modal.addEventListener('close',()=>{generation++;thread=null;history=[];retry=null;nextPage=null;input.value='';err.textContent='';const backTo=returnFocus?.getClientRects().length?returnFocus:(tab?.getClientRects().length?tab:launch);backTo.focus();returnFocus=null});
function randomKey(){return [...crypto.getRandomValues(new Uint8Array(16))].map(x=>x.toString(16).padStart(2,'0')).join('')}
form.addEventListener('submit',async e=>{
 e.preventDefault();const body=input.value.trim(),id=thread?.id,gen=generation;
 if(!body||!id||loading)return;loading=true;submit.disabled=true;err.textContent='';
 const key=retry?.body===body?retry.key:randomKey();retry={body,key};
 try{
  await req('send',{}, {thread:id,body,key});
  if(gen===generation){if(input.value.trim()===body)input.value='';retry=null;await openThread(id,null,true);scroll.scrollTop=scroll.scrollHeight;}
 }catch{if(gen===generation)err.textContent=t(8)}finally{loading=false;submit.disabled=false}
});
document.addEventListener('click',e=>{const b=e.target.closest?.('[data-saikes-message]');const id=b&&safeNumber(b.dataset.saikesMessage);if(id){e.preventDefault();open(id)}});
document.addEventListener('saikes:session',e=>{
 const user=e.detail?.user; const next=user&&['candidate','employer'].includes(user.role)?{id:user.id,token:e.detail.token}:null;
 if(actor?.id!==next?.id){generation++;items=[];thread=null;history=[];nextList=null;nextPage=null;unread=0;retry=null;if(modal.open)modal.close()}
 actor=next;launch.hidden=!actor;
 if(actor){
  void inbox().catch(()=>{});const url=new URL(location.href);
  if(url.searchParams.get('messages')==='1'){url.searchParams.delete('messages');url.searchParams.delete('account');window.history.replaceState(null,'',url);open();}
 }
 render();
});
window.addEventListener('saikes:languagechange',render);
setInterval(()=>{
 if(!actor||document.hidden)return;
 void inbox().catch(()=>{});
 if(modal.open&&thread)void openThread(thread.id,null,true);
},10000);
render();
})();
