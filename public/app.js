'use strict';
const AI=typeof module==='object'&&module.exports?require('./search-ai.js'):window.SaikesAI;
const i18n=typeof module==='object'&&module.exports?require('./i18n.js'):window.SaikesI18n;
const tr=(s,params={})=>i18n?.t(s,params)??String(s??'').replace(/\{([a-zA-Z0-9_]+)\}/g,(m,k)=>Object.hasOwn(params,k)?String(params[k]):m);
const lang=()=>i18n?.lang??'kk';
const locale=()=>i18n?.locale??'kk-KZ';
const jobs=[
{id:'aura',icon:'A',tone:'',co:'Aura Studio',title:'Junior UI/UX дизайнер',city:'Алматы',mode:'Аралас',exp:'Бастапқы деңгей',type:'Толық күн',min:250,max:350,field:'design',skills:['Figma','UI дизайн','Прототиптеу','UX зерттеу','Дизайн жүйесі'],desc:'Мобильді өнімнің интерфейстерін жобалау, интерактивті прототиптер жасау және командамен бірге пайдаланушы пікірін талдау.'},
{id:'pixel',icon:'P',tone:'blue',co:'Pixel Lab',title:'Веб-дизайнер',city:'Алматы',mode:'Қашықтан',exp:'Тәжірибе қажет емес',type:'Жарты күн',min:220,max:330,field:'design web',skills:['Figma','HTML / CSS','UI дизайн','Прототиптеу'],desc:'Шағын бизнеске арналған сайттардың макеттерін жасау және оларды мобильді экрандарға бейімдеу.'},
{id:'nomad',icon:'N',tone:'mint',co:'Nomad Digital',title:'SMM маманы',city:'Астана',mode:'Қашықтан',exp:'Бастапқы деңгей',type:'Толық күн',min:200,max:310,field:'smm',skills:['Canva','Контент жасау','Figma','Копирайтинг','Таргетинг'],desc:'Әлеуметтік желілерге контент-жоспар жасап, жарияланымдар дайындау және нәтижелерін талдау.'},
{id:'bastau',icon:'B',tone:'rose',co:'Bastau Tech',title:'Frontend әзірлеуші тағылымгері',city:'Алматы',mode:'Кеңседе',exp:'Тәжірибе қажет емес',type:'Жарты күн',min:150,max:225,field:'web',skills:['HTML / CSS','JavaScript','Git','React'],desc:'Дайын макеттерді интерфейске айналдыру және ментормен бірге шағын функциялар әзірлеу.'},
{id:'orbit',icon:'O',tone:'blue',co:'Orbit Analytics',title:'Деректер талдаушысы',city:'Астана',mode:'Аралас',exp:'1 жылдан бастап',type:'Толық күн',min:310,max:460,field:'data',skills:['Excel','SQL','Power BI','Python'],desc:'Деректерді тазалау, негізгі көрсеткіштерді есептеу және аналитикалық есептерді визуализациялау.'},
{id:'yrys',icon:'Ы',tone:'mint',co:'Ырыс Media',title:'Графикалық дизайнер',city:'Шымкент',mode:'Қашықтан',exp:'Тәжірибе қажет емес',type:'Жарты күн',min:170,max:265,field:'design',skills:['Figma','Canva','Photoshop','UI дизайн'],desc:'Әлеуметтік желілерге графика, шағын баннерлер және брендке сай визуалдар жасау.'},
{id:'tumar',icon:'T',tone:'rose',co:'Tumar Lab',title:'Контент-маркетолог',city:'Алматы',mode:'Аралас',exp:'1 жылдан бастап',type:'Толық күн',min:260,max:390,field:'smm',skills:['Canva','Копирайтинг','Контент жасау','Excel'],desc:'Контент стратегиясын жасап, мәтіндер жазу және жарияланымдардың нәтижесін есептеу.'},
{id:'jet',icon:'J',tone:'',co:'Jet Web',title:'Junior Frontend Developer',city:'Шымкент',mode:'Қашықтан',exp:'Бастапқы деңгей',type:'Толық күн',min:250,max:410,field:'web',skills:['HTML / CSS','JavaScript','React','Git','Figma'],desc:'Клиенттік интерфейстерді әзірлеу, компоненттер кітапханасын кеңейту және қателерді түзету.'}
];
const advice={'UX зерттеу':'3 адаммен қысқа сұхбат өткізіп, байқаған ортақ қиындықтарды бір бетке жина.','Дизайн жүйесі':'Figma-да түстер, батырмалар және мәтін стильдері бар шағын компоненттер кітапханасын жаса.','JavaScript':'Формадағы деректі оқитын және тізімді сүзетін шағын жоба жаса.','React':'Пропстар мен күйді қолданып, іздеуі бар карточкалар беті жаса.','Git':'Шағын жоба ашып, бөлек тармақта өзгеріс жасап көр.','SQL':'SELECT, JOIN, GROUP BY арқылы шағын кестені талдап көр.','Power BI':'Excel дерегінен басты үш көрсеткіші бар дашборд жаса.','Копирайтинг':'Бір өнімге үш қысқа хабарлама жазып, қайсысы түсініктірек екенін салыстыр.','Таргетинг':'Үлгі кампанияға аудитория, мақсат және өлшейтін көрсеткіш таңда.','Фигма':'Шағын интерфейс макетін жаса.'};
const initial=['Figma','HTML / CSS','UI дизайн','Прототиптеу','Canva','Excel','Контент жасау'];
let baseJobs=jobs.slice();
const allSkills=[...new Set(jobs.flatMap(j=>j.skills))];
const get=(k,f)=>{try{let v=JSON.parse(localStorage.getItem('saikes:'+k));return Array.isArray(v)?v:f}catch{return f}};
const put=(k,v)=>{try{localStorage.setItem('saikes:'+k,JSON.stringify([...v]))}catch{}};
const storage=(k,f)=>{try{return JSON.parse(localStorage.getItem('saikes:'+k))??f}catch{return f}};
const storeValue=(k,v)=>{try{localStorage.setItem('saikes:'+k,JSON.stringify(v))}catch{}};
let prefs=storage('prefs',{}), custom=get('custom',[]), applications=get('applications',[]), editId='', deleteId='', visitor=null, backendReady=false, incoming=[], pageNum=1;
const backend=typeof document!=='undefined'&&!!document.querySelector('meta[name="saikes-backend"]');
let details=null,resumeReady=false;
if(backend){baseJobs=[];custom=[];applications=[];prefs={};}
const safe=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const h=(s,params)=>safe(tr(s,params));
function copy(el,key,params){if(!el)return;if(i18n?.setText)i18n.setText(el,key,params);else el.textContent=tr(key,params)}
function label(el,key){if(i18n?.setAttr)i18n.setAttr(el,'aria-label',key);else el.setAttribute('aria-label',tr(key))}
function syncJobs(){jobs.splice(0,jobs.length,...baseJobs,...custom)}
syncJobs();
const statuses=['Жіберілді','Қаралуда','Сұхбатқа шақырылды','Жабылды'];
let chosen=new Set(get('skills',initial)),saved=new Set(get('saved',[])),current='',page='jobs';
const $=(s)=>document.querySelector(s), $$=(s)=>[...document.querySelectorAll(s)];
const icon=(name)=>'<svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'+(name==='search'?'<circle cx="11" cy="11" r="6"/><path d="m16 16 4 4"/>':'<path d="M6 4h12v16l-6-4-6 4z"/>')+'</svg>';
const norm=s=>s.toLowerCase().normalize('NFKC');
const keySkill=s=>s.trim().replace(/\s+/gu,' ').toLowerCase();
const bySkill=(arr,s)=>arr.find(x=>keySkill(x)===keySkill(s));
function match(j,selected=chosen,pre=prefs){
 const known=[...selected];const yes=j.skills.filter(x=>bySkill(known,x)),no=j.skills.filter(x=>!bySkill(known,x));
 const parts=[['Дағдылар',55,(j.skills.length?yes.length/j.skills.length:0)]];
 if(pre.experience)parts.push(['Тәжірибе',15,pre.experience==='0'?(j.exp==='Тәжірибе қажет емес'?1:j.exp==='Бастапқы деңгей'?.65:0):1]);
 if(pre.city)parts.push(['Қала',10,j.city===pre.city?1:j.mode==='Қашықтан'?1:0]);
 if(pre.type)parts.push(['Кесте',8,j.type===pre.type?1:0]);
 if(pre.mode)parts.push(['Формат',7,j.mode===pre.mode?1:0]);
 if(pre.salary)parts.push(['Жалақы',5,Math.min(1,j.max/Number(pre.salary))]);
 return {yes,no,parts,pct:Math.round(100*parts.reduce((n,x)=>n+x[1]*x[2],0)/parts.reduce((n,x)=>n+x[1],0))};
}
function parse(q){q=norm(q);
 const city=[[/алмат|almaty/,'Алматы'],[/астан|astana/,'Астана'],[/шымкент|чимкент|shymkent/,'Шымкент']].find(x=>x[0].test(q))?.[1]||'';
 const mode=[[/қашық|удал[её]н|remote|үйден/,'Қашықтан'],[/аралас|гибрид|hybrid/,'Аралас'],[/кеңсе|офис|on.site|\bin.office\b|\bin person\b/,'Кеңседе']].find(x=>x[0].test(q))?.[1]||'';
 const fields=[[/дизайн|figma|ux|график|\bdesign|\bgraphic|\billustration/,'design'],[/сайт|front[ -]?end|фронтенд|html|веб|\bweb|react|\bsoftware|\bprogrammer|\bcoding/,'web'],[/smm|смм|маркет|контент|\bmarketing|\bsocial media|\bcontent|\bcopywrit/,'smm'],[/аналит|талдау|дерек|excel|sql|\bdata|\banaly[st]|\bdashboard|\breporting/,'data']].filter(x=>x[0].test(q)).map(x=>x[1]);
 const beginner=/тәжірибесіз|тәжірибе[^\s]* жоқ|тәжірибе қажет емес|без опыта|стаж[её]р|студент|\bno (?:prior )?experience\b|\bwithout experience\b|\binternship\b|\bintern\b/.test(q);
 const type=[[/жарты|частич|\bpart.time\b/,'Жарты күн'],[/толық|полн[а-я]+ (занят|день)|\bfull.time\b/,'Толық күн']].find(x=>x[0].test(q))?.[1]||'';
 const min=/(?:кемінде|бастап|от|минимум|at least|from|minimum)\s*([1-9]\d{2})(?:[\s.,]?\d{3})?|([1-9]\d{2})\s*(?:мың|тыс|thousand|k)\s*(?:теңге[а-яәіңғүұқөһ]*|тг|₸|kzt|tenge)?\s*(?:бастап|жоғары|or more|minimum)/.exec(q);
 const strict=q.replace(/(?:алмат|астан|шымкент|чимкент|almaty|astana|shymkent)[\p{L}-]*/gu,' ')
 .replace(/(?:без (?:опыта|стажа)|no (?:prior )?experience|without experience|тәжірибе қажет емес|тәжірибесі жоқ|полный день|полная занятость|частичная занятость|part[ -]time|full[ -]time|in[ -]office|on[ -]site|in person)/gu,' ')
 .replace(/(?:кемінде|бастап|от|минимум|at least|from|minimum)?\s*[1-9]\d{2}(?:[., \u00a0]?\d{3})?\s*(?:мың|тыс[а-я]*|thousand|тенге[а-яәіңғүұқөһ]*|теңге[а-яәіңғүұқөһ]*|₸|kzt|tenge|тг|k)?(?:\s*(?:бастап|жоғары|or more))?/gu,' ');
 const tokens=strict.split(/[^\p{L}\p{N}+#]+/u).filter(x=>x.length>1&&!/^(жұмыс\p{L}*|керек|таб\p{L}*|ізде\p{L}*|және|болатын|работ\p{L}*|ищу|найти|нуж\p{L}*|ваканс\p{L}*|по|на|да|для|бір|мен|or|and|find|need|looking|work|job|jobs|role|roles|with|want|for|the|in|it|to|as|at|my|me|can|please)$/u.test(x));
 return {city,mode,fields,beginner,type,min:min?Number(min[1]||min[2]):0,tokens:tokens.filter(x=>!/^(?:в|из|не|без|опыт\p{L}*|жұмыс|дағд\p{L}*|біл\p{L}*|жоқ|қашық\p{L}*|жұмыс\p{L}*|теңг\p{L}*|тенг\p{L}*|тыс\p{L}*|мың|бастап|жоғары|кемінде|минимум|мне|нуж\p{L}*|работ\p{L}*|ваканс\p{L}*|ищ\p{L}*|хоч\p{L}*|тәжіриб\p{L}*|қашық\p{L}*|аралас|кеңсе\p{L}*|үйден|удал\p{L}*|гибрид\p{L}*|офис\p{L}*|қала\p{L}*|город\p{L}*|жарты|толық|күн|remote|hybrid|office|based|city|salary|online|offline|кез\p{L}*|люб\p{L}*|вариант\p{L}*|найд\p{L}*|посовету\p{L}*|подб\p{L}*|подска\p{L}*|пожалуйста|маған|менің|жерде|маған|айына|айлық|жалақы|көрсет\p{L}*|available|show|any|give|suitable|listing\p{L}*|position\p{L}*|per|month|usd|kk|ru)$/u.test(x)&&!/^\d/.test(x))};
}
function search(q='',filters={},selected=chosen,pre=prefs){const p=parse(q), nlp=AI.analyze(q), min=Number(filters.min||0)||p.min;
 return jobs.filter(j=>{
 if(j.hidden)return false;
 if((filters.city||p.city)&&(filters.city||p.city)!==j.city)return false;
 if((filters.mode||p.mode)&&(filters.mode||p.mode)!==j.mode)return false;
 if((filters.exp||p.beginner)&&(filters.exp||'Тәжірибе қажет емес')!==j.exp)return false;
 if((filters.type||p.type)&&(filters.type||p.type)!==j.type)return false;
 if(min>j.max)return false;
 if(filters.precise&&match(j,selected,pre).pct<=75)return false;
 const requestedFields=p.fields.length?p.fields:nlp.fields;
 if(requestedFields.length&&!requestedFields.some(x=>j.field.split(' ').includes(x))&&!(nlp.skills.length&&j.skills.some(x=>nlp.skills.includes(x))))return false;
 if(nlp.skills.length){const own=new Set(j.skills.map(norm));const found=nlp.skills.map(x=>own.has(norm(x)));
 if(/(?:^|\s)(?:или|немесе|or)(?:\s|$)/u.test(norm(q))?!found.some(Boolean):!found.every(Boolean))return false;}
 if(!requestedFields.length&&!nlp.skills.length&&p.tokens.length){const all=norm([j.title,j.co,j.city,j.mode,j.desc,...j.skills,tr(j.city),tr(j.mode),...j.skills.map(x=>tr(x))].join(' '));return p.tokens.some(x=>all.includes(x))}
 return true;
 }).sort((a,b)=>{
   const rel=j=>7*j.skills.filter(x=>nlp.skills.includes(x)).length+3*nlp.rank.filter(x=>j.field.split(' ').includes(x[0])).reduce((t,x)=>t+x[1],0);
   return (match(b,selected,pre).pct+rel(b))-(match(a,selected,pre).pct+rel(a));
 });
}
const num=n=>new Intl.NumberFormat(locale(),{maximumFractionDigits:0}).format(n);
const appDate=(s)=>{
 if(!/^\d{4}-\d{2}-\d{2}$/.test(s))return s;
 const d=new Date(s+'T00:00:00Z');
 return Number.isNaN(+d)?s:new Intl.DateTimeFormat(locale(),{dateStyle:'medium',timeZone:'UTC'}).format(d);
};
const money=j=>num(j.min*1000)+'–'+num(j.max*1000)+' ₸';
const tag=(s,yes=false)=>'<span class="tag'+(yes?' yes':'')+'">'+h(s)+'</span>';
const score=p=>'<span class="pill'+(p>75?' high':'')+'">'+h('{pct}% ұсыныс',{pct:p})+'</span>';
const saveButton=id=>'<button type="button" class="icon-button" data-save="'+id+'" aria-pressed="'+saved.has(id)+'" aria-label="'+h(saved.has(id)?'Сақталғандардан алу':'Вакансияны сақтау')+'">'+icon('save')+'</button>';
function shareOption(j){if(!backend||visitor?.role!=='candidate'||j.sample||applications.some(a=>a.jobId===j.id))return '';return resumeReady?'<label class="resume-option"><input type="checkbox" id="attach-resume"> <span>'+h('Осы жұмыс берушіге түйіндемеме рұқсат беру')+'</span></label>':'<p class="muted"><a href="resume.php">'+h('Өтінім бермес бұрын түйіндеме дайындауға болады.')+'</a></p>'; }
function card(j){const m=match(j);return '<article class="card"><div class="card-top"><div class="card-head"><div class="tile '+j.tone+'">'+safe(j.icon)+'</div><span class="company" data-no-i18n>'+safe(j.co)+'</span></div>'+(visitor?.role==='candidate'||!backend?score(m.pct):'')+'</div><h3 data-no-i18n>'+safe(j.title)+'</h3><p class="meta">'+[j.city,j.mode,j.exp,j.type].map(x=>h(x)).join(' · ')+'</p><p class="salary">'+money(j)+(j.sample?' <span class="sample-tag">'+h('Үлгі')+'</span>':'')+'</p><div class="mini">'+j.skills.slice(0,4).map(x=>tag(x,m.yes.includes(x))).join('')+'</div><div class="card-foot"><button type="button" class="outline" data-detail="'+j.id+'">'+h(visitor?.role==='candidate'?'Сәйкестікті көру':'Вакансияны көру')+'</button>'+saveButton(j.id)+'</div></article>'}
const empty=(h,p,a)=>'<div class="empty"><h3>'+safe(tr(h))+'</h3><p>'+safe(tr(p))+'</p>'+a+'</div>';
function render(){
 const query=$('#query').value,filters={city:$('#city').value,mode:$('#format').value,exp:$('#experience').value,type:$('#job-type').value,min:$('#salary-min').value,precise:$('#precise').checked};
 const results=search(query,filters),p=parse(query), ai=AI.analyze(query);
 const notes=[!filters.city&&p.city,!filters.mode&&p.mode,!filters.exp&&p.beginner&&'Тәжірибе қажет емес',!filters.type&&p.type,!filters.min&&p.min&&tr('{n} мың ₸ бастап',{n:p.min}),...(p.fields.length?p.fields:ai.fields).map(x=>ai.labels[x]),...ai.skills].filter(Boolean);
 const chips=$('#intent');chips.hidden=!notes.length;chips.innerHTML=notes.map(x=>'<span>'+h(x)+'</span>').join('');
 const perPage=6, maxPage=Math.max(1,Math.ceil(results.length/perPage));pageNum=Math.min(pageNum,maxPage);
 $('#summary').textContent=i18n?.vacancies(results.length)??results.length+' вакансия';
 $('#job-list').innerHTML=results.length?results.slice((pageNum-1)*perPage,pageNum*perPage).map(card).join('')+pager(pageNum,maxPage):!jobs.some(j=>!j.hidden)?empty('Жарияланған вакансия әзірге жоқ','',''):empty('Вакансия табылмады','Басқа сөзбен іздеп көр немесе сүзгілерді тазала.','<button type="button" class="outline" data-reset>'+h('Сүзгілерді тазалау')+'</button>');
 const kept=jobs.filter(j=>saved.has(j.id)&&!j.hidden);
 $('#saved-list').innerHTML=kept.length?kept.map(card).join(''):empty('Әзірге сақталған вакансия жоқ','Вакансиядағы бетбелгіні бассаң, ол осында шығады.','<a class="primary" href="#jobs">'+h('Вакансияларға өту')+'</a>');
 $('#skills').innerHTML=[...new Set([...allSkills,...chosen])].map(x=>'<button type="button" class="skill" data-skill="'+safe(x)+'" aria-pressed="'+chosen.has(x)+'">'+h(x)+'</button>').join('');
 $('#skill-count').textContent=i18n?.skills(chosen.size)??chosen.size+' дағды таңдалды';
 candidateDashboard();
 renderExtra();
 if(current&&$('#detail').open){const checked=$('#attach-resume')?.checked;detail(current,false);if(checked&&$('#attach-resume'))$('#attach-resume').checked=true;}
}
const pager=(page,max)=>max<=1?'':'<div class="pager"><button type="button" class="outline" data-page-num="'+(page-1)+'"'+(page===1?' disabled':'')+'>'+h('Алдыңғы')+'</button><span>'+page+' / '+max+'</span><button type="button" class="outline" data-page-num="'+(page+1)+'"'+(page===max?' disabled':'')+'>'+h('Келесі')+'</button></div>';
const candidateLabels={
 'Бейінді толтыру':['Заполненность профиля','Profile completeness'],
 '{done}/{total} бөлім толтырылды':['Заполнено {done} из {total} разделов','{done} of {total} sections completed'],
 'Тек өзің толтырған бөлімдер саналады. Бұл рейтинг емес.':['Учитываются только заполненные тобой разделы. Это не рейтинг.','Only the sections you have filled in count. This is not a rating.'],
 'Қала көрсетілген':['Город указан','City added'],
 'Кемінде бір дағды':['Хотя бы один навык','At least one skill'],
 'Жұмысқа қалаулар':['Предпочтения по работе','Work preferences'],
 'Сұхбат күнтізбесі':['Календарь собеседований','Interview calendar'],
 '{pct}% ұсыныс':['Рекомендация: {pct}%','Recommendation: {pct}%'],
 'Дағды сәйкестігі':['Совпадение по навыкам','Skill match'],
 '{matched}/{count} дағды сәйкес келеді':['Совпало навыков: {matched} из {count}','{matched} of {count} skills match'],
 'Қосқан дағдыларың':['Есть в твоём профиле','In your profile'],
 'Бейінде белгіленбеген':['Не указаны в профиле','Not listed in your profile'],
 'Көрсетілмеген дағдылар жоқ.':['Все навыки указаны.','All required skills are listed.'],
 'Жұмыс беруші дағды талаптарын көрсетпеген.':['Работодатель не указал требования к навыкам.','The employer did not list any required skills.'],
 'Тек вакансиядағы талаптар мен бейіндегі дағдылар салыстырылады. Бұл жұмысқа қабылдану ықтималдығы емес.':['Сравниваются только требования вакансии и навыки из твоего профиля. Это не вероятность трудоустройства.','Only the job requirements and skills in your profile are compared. This is not a hiring prediction.']
};
function profileChecklist(city,skillCount,preferences,resume){
 return [
  {label:'Қала көрсетілген', ok:!!city,href:'settings.php'},
  {label:'Кемінде бір дағды', ok:skillCount>0,href:'#profile'},
  {label:'Жұмысқа қалаулар', ok:['mode','experience','type','salary'].some(key=>Boolean(preferences[key])),href:'#profile'},
  {label:'Менің түйіндемем', ok:!!resume,href:'resume.php'}
 ];
}
function skillCoverage(required,selected){
 const skills=[...new Map(required.map(s=>[keySkill(s),s])).values()];
 const yes=skills.filter(s=>!!bySkill(selected,s)), no=skills.filter(s=>!bySkill(selected,s));
 return {yes,no,pct:skills.length?Math.round(100*yes.length/skills.length):null,count:skills.length};
}
function insightRing(pct){
 return '<span class="insight-ring" aria-hidden="true"><svg viewBox="0 0 100 100" focusable="false"><circle class="iris-track" cx="50" cy="50" r="42"/><circle class="iris-fill" cx="50" cy="50" r="42" pathLength="100" stroke-dasharray="'+pct+' '+(100-pct)+'" transform="rotate(-90 50 50)"/></svg><strong>'+pct+'%</strong></span>';
}
function candidateDashboard(){
 const place=$('#candidate-insights');if(!place)return;
 if(visitor?.role!=='candidate'){place.innerHTML='';return}
 const checklist=profileChecklist(details?.city,chosen.size,prefs,resumeReady);
 const done=checklist.filter(item=>item.ok).length,total=checklist.length;
 place.innerHTML='<section class="insight-panel candidate-completeness" aria-labelledby="candidate-completeness-title"><div class="insight-overview">'+insightRing(Math.round(100*done/total))+'<div><h2 id="candidate-completeness-title">'+h('Бейінді толтыру')+'</h2><p class="insight-value">'+h('{done}/{total} бөлім толтырылды',{done,total})+'</p><p>'+h('Тек өзің толтырған бөлімдер саналады. Бұл рейтинг емес.')+'</p></div></div><ul class="insight-checklist">'+checklist.map(item=>'<li><a href="'+item.href+'"><span class="check-icon'+(item.ok?' is-done':'')+'" aria-hidden="true">'+(item.ok?'✓':'○')+'</span><span>'+h(item.label)+'</span><span class="visually-hidden">'+h(item.ok?'Бөлім толтырылды':'Бөлім бос')+'</span></a></li>').join('')+'</ul></section>';
}
function jobSkillPanel(j){
 const m=skillCoverage(j.skills,[...chosen]);
 if(m.pct===null)return '<section class="insight-panel skill-coverage"><h3>'+h('Дағды сәйкестігі')+'</h3><p>'+h('Жұмыс беруші дағды талаптарын көрсетпеген.')+'</p></section>';
 const display=(values,active,empty)=>values.length?'<div class="mini">'+values.map(x=>tag(x,active)).join('')+'</div>':'<p>'+h(empty)+'</p>';
 return '<section class="insight-panel skill-coverage" aria-label="'+h('Дағды сәйкестігі')+'"><div class="insight-overview">'+insightRing(m.pct)+'<div><h3>'+h('Дағды сәйкестігі')+'</h3><p class="insight-value">'+h('{matched}/{count} дағды сәйкес келеді',{matched:m.yes.length,count:m.count})+'</p><p>'+h('Тек вакансиядағы талаптар мен бейіндегі дағдылар салыстырылады. Бұл жұмысқа қабылдану ықтималдығы емес.')+'</p></div></div><div class="insight-skills"><div><h4>'+h('Қосқан дағдыларың')+'</h4>'+display(m.yes,true,'Әзірге сәйкес дағды белгіленбеген.')+'</div><div><h4>'+h('Бейінде белгіленбеген')+'</h4>'+display(m.no,false,'Көрсетілмеген дағдылар жоқ.')+'</div></div></section>';
}
Object.assign(candidateLabels,{'Бөлім толтырылды':['Раздел заполнен','Section complete'],'Бөлім бос':['Раздел не заполнен','Section not filled in']});
i18n?.add?.(candidateLabels);
function detail(id,open=true){const j=jobs.find(x=>x.id===id);if(!j)return;current=id;
 const showFit=!backend||visitor?.role==='candidate';
 $('#detail-body').innerHTML='<div class="detail-head"><div><h2 id="detail-title" data-no-i18n>'+safe(j.title)+'</h2><p class="muted">'+[safe(j.co),...[j.city,j.mode,j.exp,j.type].map(x=>h(x))].join(' · ')+'</p></div></div><p><strong>'+money(j)+'</strong></p><p data-no-i18n>'+safe(j.desc)+'</p>'+(j.address?'<p><a href="map.php?job='+encodeURIComponent(j.id)+'">'+h('Картадағы жұмыс орны')+'</a>: <span data-no-i18n>'+safe(j.address)+'</span></p>':'') +(showFit?jobSkillPanel(j):'<div class="detail-block"><h3>'+h('Керек дағдылар')+'</h3><div class="mini">'+j.skills.map(x=>tag(x,false)).join('')+'</div></div>')+shareOption(j)+'<div class="detail-actions">'+(visitor?.role==='employer'?'':saveButton(id))+applyButton(id)+(showFit?'<a href="#profile" class="outline" data-close>'+h('Дағдыларымды өзгерту')+'</a>':'')+'</div>';
 if(open&&!$('#detail').open)$('#detail').showModal();
}
function go(){
 const target=location.hash.slice(1)||document.body.dataset.startView||'jobs';
 page=['jobs','candidate','saved','profile','applications','employer'].includes(target)?target:'jobs';
 if(backend&&page==='employer'&&visitor?.role!=='employer')page='jobs';
 if(backend&&['candidate','applications','profile','saved'].includes(page)&&visitor?.role!=='candidate'){
  if(!visitor){pendingView=page;if(backendReady&&!$('#account-dialog').open)openAccount();}
  page=visitor?.role==='employer'?'employer':'jobs';
 }
 $$('.view').forEach(v=>v.hidden=v.id!==page);
 $$('#site-nav a').forEach(a=>{
  if(a.dataset.for)a.hidden=a.dataset.for!==visitor?.role;
  a.dataset.page===page?a.setAttribute('aria-current','page'):a.removeAttribute('aria-current');
 });
 if(target!=='main')window.scrollTo(0,0);
 const a=$('#account');a.hidden=!backend||!!visitor;copy(a,'Кіру');
 const settings=$('#account-settings'), photo=$('#account-photo');if(settings)settings.hidden=!backend||!visitor;
 if(photo){const show=!!(visitor&&Number(details?.hasPhoto));photo.hidden=!show;settings.classList.toggle('with-photo',show);if(show&&!photo.hasAttribute('src'))photo.src='settings.php?photo=1';if(!show)photo.removeAttribute('src');}
 $('#join-cta').hidden=!backend||!!visitor;
 $('#precise').closest('label').hidden=backend&&visitor?.role!=='candidate';
 if(visitor?.role!=='candidate')$('#precise').checked=false;
 render();
}
function reset(){pageNum=1;for(const id of ['query','city','format','experience','job-type','salary-min'])$('#'+id).value='';$('#precise').checked=false;render();$('#query').focus()}

const applyButton=id=>backend&&jobs.some(j=>j.id===id&&j.sample)?'<span class="pill">'+h('Үлгі вакансия')+'</span>':backend&&!visitor?'<button type="button" data-signin class="primary">'+h('Өтінім беру үшін кір')+'</button>':backend&&visitor?.role==='employer'?'':applications.some(a=>a.jobId===id)?'<a class="outline" href="#applications" data-close>'+h('Өтінім жіберілді')+'</a>':'<button type="button" data-apply="'+id+'" class="primary">'+h(backend?'Өтінім беру':'Демо өтінім беру')+'</button>';
function renderExtra(){
 const chatButton=a=>'<button class="outline" type="button" data-saikes-message="'+a.id+'">'+h('Өтінім бойынша чат')+'</button>';
 const appCards=applications.map(a=>{const j=jobs.find(x=>x.id===a.jobId);return '<article class="card"><div class="card-top"><span class="company" data-no-i18n>'+safe(a.company||j?.co)+'</span><span class="pill high">'+h(a.status)+'</span></div><h3 data-no-i18n>'+safe(a.title||j?.title)+'</h3><p class="muted">'+safe(appDate(a.date))+'</p>'+'<div class="card-foot">'+chatButton(a)+(j?'<button type="button" class="outline" data-detail="'+j.id+'">'+h('Вакансияны көру')+'</button>':'')+'</div></article>'});
 $('#candidate-count').textContent=num(applications.length);
 $('#applications-list').innerHTML=appCards.join('')||empty('Әзірге өтінім жоқ','Вакансияны ашып, өтінім бере аласың.','<a class="primary" href="#jobs">'+h('Вакансияларға өту')+'</a>');
 $('#company-heading').textContent=details?.company||'';$('#company-heading').hidden=!details?.company;
 $('#count-open').textContent=num(custom.filter(j=>!j.hidden).length);
 $('#count-new').textContent=num(incoming.filter(a=>a.status===statuses[0]).length);
 $('#count-interviews').textContent=num(incoming.filter(a=>a.status===statuses[2]).length);
 window.SaikesHr?.render(incoming,statuses,num);
 $('#employer-list').innerHTML=custom.length?custom.map(j=>'<article class="card"><p class="meta">'+safe(j.co)+' · '+h(j.city)+'</p><h3 data-no-i18n>'+safe(j.title)+'</h3><p class="salary">'+money(j)+(j.hidden?' <span class="sample-tag">'+h('Әкімші жасырды')+'</span>':'')+'</p><div class="card-foot">'+(deleteId===j.id?'<span>'+h('Вакансия жойылсын ба?')+'</span><button class="outline danger" data-confirm-delete="'+j.id+'">'+h('Иә, жою')+'</button><button class="outline" data-cancel-delete>'+h('Болдырмау')+'</button>':'<button class="outline" data-edit="'+j.id+'">'+h('Өңдеу')+'</button><button class="outline danger" data-delete="'+j.id+'">'+h('Жою')+'</button>')+'</div></article>').join(''):empty('Сен қосқан вакансиялар','Бұл тізімге жұмыс беруші режимінде қосқан вакансияларың шығады.','');
 const f=$('#hr-job'), currentJob=f.value, status=$('#hr-status').value, sort=$('#hr-sort').value;
 f.replaceChildren(new Option(tr('Барлық вакансия'),''));
 for(const job of custom){const opt=new Option(job.title,job.id);opt.dataset.noI18n='';f.add(opt);}
 f.value=custom.some(j=>j.id===currentJob)?currentJob:'';
 for(const link of $$('[data-export]')){const extra=link.id==='hr-export'&&f.value?'&job='+encodeURIComponent(f.value):'';link.href='export.php?lang='+lang()+extra;}
 const matching=a=>a.skillCount?Math.round(100*(a.skillCount-a.hrMissing.length)/a.skillCount):0;
 const recent=incoming.filter(a=>(!f.value||a.jobId===f.value)&&(!status||a.status===status)).sort((a,b)=>sort==='skills'?(matching(b)-matching(a)||b.id-a.id):b.id-a.id);
 $('#candidates-list').innerHTML=recent.map(a=>{
  const known=Math.max(0,a.skillCount-a.hrMissing.length);
  const score=window.SaikesHr?.matchCard(known,a.skillCount)??'';
  const first=Array.from(String(a.name).trim())[0]?.toUpperCase()||'SK';
  const resume=a.resumeShared?'<a href="resume.php?application='+a.id+'" class="outline">'+h('Түйіндемені ашу')+'</a>':'<span class="muted">'+h('Түйіндемеге рұқсат берілмеген.')+'</span>';
  const interview=a.status===statuses[3]?'':'<a class="outline" href="interviews.php?application='+a.id+'">'+h('Сұхбат күнтізбесі')+'</a>';
  const photo=a.resumePhotoShared?'<img class="hr-candidate-photo" src="resume.php?action=photo&amp;application='+encodeURIComponent(a.id)+'" alt="" loading="lazy" decoding="async" width="32" height="32">':'';
  return '<article class="card hr-person"><div class="hr-identity"><span class="hr-initial" aria-hidden="true">'+safe(first)+photo+'</span><strong data-no-i18n>'+safe(a.name)+'</strong><span class="pill">'+h('Дағдылар: {matched}/{count}',{matched:known,count:a.skillCount})+'</span></div><h3 data-no-i18n>'+safe(a.title)+'</h3>'+score+'<p class="meta">'+h('Жетпеген дағдылар: {skills}',{skills:a.hrMissing.length?a.hrMissing.map(x=>tr(x)).join(', '):tr('жоқ')})+'</p><div class="hr-choices">'+resume+interview+'</div><div class="card-foot"><label>'+h('Мәртебе')+' <select class="status-select" data-status="'+a.id+'">'+statuses.map(v=>'<option value="'+safe(v)+'"'+(v===a.status?' selected':'')+'>'+h(v)+'</option>').join('')+'</select></label>'+chatButton(a)+'</div></article>';
 }).join('')||empty('Әзірге үміткер жоқ',incoming.length?'Басқа сүзгіні қолданып көр.':'Үміткерлер өтінім жібергенде, осында көрінеді.','');
}
function openEditor(id=''){
 const j=custom.find(x=>x.id===id); editId=j?.id||'';const form=$('#job-form');
 form.reset();form.elements.customSkills.value=j?.skills.filter(x=>!allSkills.includes(x)).join(', ')||'';copy($('#editor-error'),'');copy($('#editor-title'),j?'Вакансияны өңдеу':'Вакансия қосу');
 for(const k of ['title','co','city','mode','exp','type','field','min','max','desc','address','latitude','longitude'])if(j)form.elements[k].value=j[k]??'';
 if(!j){form.elements.co.value=details?.company||'';if(details?.city)form.elements.city.value=details.city;}
 updateLocationFields();
 window.SaikesJobPlace?.begin();
 $('#editor-skills').innerHTML=allSkills.map(x=>'<label><input type="checkbox" name="skills" value="'+safe(x)+'"'+(j?.skills.includes(x)?' checked':'')+'>'+h(x)+'</label>').join('');
 $('#editor').showModal();
}
function updateLocationFields(){
 const form=$('#job-form'), active=form.elements.city.value==='Алматы'&&form.elements.mode.value!=='Қашықтан';
 $('#job-location').hidden=!active;$('#job-location').disabled=!active;
 const msg=$('#job-place-unavailable');msg.hidden=active;
 if(!active){copy(msg,form.elements.city.value==='Алматы'?'Алматыдағы мекенжай мен карта белгісі үшін «Аралас» немесе «Кеңседе» форматын таңда.':'Картаға әзірге тек Алматыдағы жұмыс орнын қосуға болады.');window.SaikesJobPlace?.collapse();}

}
function bind(){
 i18n?.translate(document.body);
 const language=$('#voice-lang');
 if(language&&!language.querySelector('option[value="en-US"]'))language.add(new Option('English','en-US'));
 if(language){language.value=locale();language.addEventListener('change',()=>{language.dataset.userLanguage='true'})}
 $('#new-job').addEventListener('click',()=>openEditor()); enhancement();
 $('#hr-filters').addEventListener('change',renderExtra);
 $('#candidates-list').addEventListener('error',e=>{if(e.target.matches?.('.hr-candidate-photo'))e.target.hidden=true},true);

 for(const key of ['mode','city'])$('#job-form').elements[key].addEventListener('change',updateLocationFields);
 const extraSkill=$('#add-profile-skill');
 extraSkill.addEventListener('submit',e=>{
  e.preventDefault();const input=$('#custom-profile-skill'), s=input.value.trim(), old=bySkill([...chosen],s), note=extraSkill.querySelector('[role=status]');
  if(!s||chosen.size>=36){copy(note,'36 дағдыға дейін қосуға болады.');return;}
  if(!old){chosen.add(bySkill(allSkills,s)||s);syncProfile();render();}
  input.value='';copy(note,'');input.focus();
 });
 const pf=$('#prefs');for(const e of pf.elements)if(e.name)e.value=prefs[e.name]||'';
 pf.addEventListener('change',()=>{prefs=Object.fromEntries(new FormData(pf));storeValue('prefs',prefs);syncProfile();render()});
 $('#job-form').addEventListener('submit',async e=>{
 e.preventDefault(); const fd=new FormData(e.currentTarget), skills=[...fd.getAll('skills'),...String(fd.get('customSkills')||'').split(/[,;]+/).map(s=>s.trim()).filter(Boolean)], j=Object.fromEntries(fd); j.title=j.title.trim();j.co=j.co.trim();j.desc=j.desc.trim();j.min=Number(j.min);j.max=Number(j.max);j.skills=skills;
 if(!j.title||!j.co||!j.desc||!skills.length||j.max<j.min){copy($('#editor-error'),!skills.length?'Кемінде бір дағдыны таңда.':j.max<j.min?'Жоғары жалақы төменгі шектен кем болмауы керек.':'Барлық міндетті жолды толтыр.');return}
 const placeError=window.SaikesJobPlace?.validate();if(placeError){copy($('#editor-error'),placeError);return}
 if(backend){try{await req(editId?'job-update':'job-create',{...j,id:editId});await reloadBackend();$('#editor').close();render()}catch(err){copy($('#editor-error'),err.message)}return}
 j.id=editId||('own-'+Date.now());j.skills=skills;j.tone='mint';j.icon=Array.from(j.co)[0].toUpperCase(); custom=custom.filter(x=>x.id!==j.id).concat(j);storeValue('custom',custom);syncJobs();$('#editor').close();render()
 });
 document.addEventListener('change',async e=>{if(!e.target.dataset.status||!statuses.includes(e.target.value))return;if(backend){try{await req('status',{id:e.target.dataset.status,status:e.target.value});await reloadBackend();render()}catch(err){showNote(err.message)}return}const a=applications.find(x=>x.jobId===e.target.dataset.status);if(a){a.status=e.target.value;storeValue('applications',applications);render();$('[data-status="'+a.jobId+'"]')?.focus()}});

 $('#search-form').addEventListener('submit',e=>{e.preventDefault();pageNum=1;render()});
 $('#query').addEventListener('input',()=>{pageNum=1;render()});
 for(const id of ['city','format','experience','job-type','salary-min','precise'])$('#'+id).addEventListener('change',()=>{pageNum=1;render()});
 window.addEventListener('hashchange',go);
 window.addEventListener('saikes:languagechange',()=>{
   copy($('#account'),visitor?'Аккаунт':'Кіру');
   const editorLang=$('#voice-lang'); if(editorLang&&!editorLang.dataset.userLanguage)editorLang.value=locale();
   authLabels();render();
 });
 document.addEventListener('click',async e=>{const b=e.target.closest('button,a');if(!b)return;
  if(b.dataset.pageNum){pageNum=Number(b.dataset.pageNum);render();$('#summary').scrollIntoView({block:'center'});return}
  if(b.dataset.createAccount!==undefined){pendingView='';openAccount(true);return}
  if(b.dataset.signin!==undefined){$('#detail').close();pendingView='';openAccount();return}
  if(b.dataset.query!==undefined){pageNum=1;$('#query').value=tr(b.dataset.query);render();$('#query').focus()}
  if(b.dataset.reset!==undefined)reset();
  if(b.dataset.skill){const s=b.dataset.skill;const old=bySkill([...chosen],s);if(old)chosen.delete(old);else if(chosen.size<36)chosen.add(s);else{copy($('#add-profile-skill [role=status]'),'36 дағдыға дейін қосуға болады.');return}put('skills',chosen);syncProfile();render();$$('[data-skill]').find(el=>el.dataset.skill===s)?.focus()}
  if(b.dataset.detail)detail(b.dataset.detail);
  if(b.dataset.apply){const j=jobs.find(x=>x.id===b.dataset.apply);if(j&&!applications.some(a=>a.jobId===j.id)){const m=match(j);if(backend){try{await profileQueue;await req('apply',{id:j.id,resumeShare:!!$('#attach-resume')?.checked});await reloadBackend();render()}catch(err){showNote(err.message)}return}applications.push({jobId:j.id,status:statuses[0],date:new Date().toISOString().slice(0,10),pct:m.pct,no:m.no});storeValue('applications',applications);render();$('#detail a[href="#applications"]')?.focus()}}
  if(b.dataset.edit)openEditor(b.dataset.edit);
  if(b.dataset.delete){deleteId=b.dataset.delete;render();$('[data-confirm-delete]')?.focus()}
  if(b.dataset.cancelDelete!==undefined){deleteId='';render()}
  if(b.dataset.confirmDelete&&b.dataset.confirmDelete===deleteId){const id=deleteId;deleteId='';if(backend){try{await req('job-delete',{id});await reloadBackend();render()}catch(err){showNote(err.message)}return}custom=custom.filter(x=>x.id!==id);saved.delete(id);applications=applications.filter(x=>x.jobId!==id);storeValue('custom',custom);storeValue('applications',applications);put('saved',saved);syncJobs();render();$('#new-job').focus()}
  if(b.dataset.save){const id=b.dataset.save;if(backend){if(!visitor){if($('#detail').open)$('#detail').close();openAccount();return}try{await req('favorite',{id,value:!saved.has(id)});await reloadBackend();render()}catch(err){showNote(err.message)}return}saved.has(id)?saved.delete(id):saved.add(id);put('saved',saved);const where=$('#detail').open?'#detail':page==='saved'?'#saved-list':'#job-list';render();$(where+' [data-save="'+id+'"]')?.focus()}
  if(b.dataset.close!==undefined&&$('#detail').open)$('#detail').close();
 });
 $('#detail').addEventListener('close',()=>{const old=current;current='';if(old)$('[data-detail="'+old+'"]')?.focus()});
 $$('[data-icon]').forEach(x=>x.innerHTML=icon(x.dataset.icon));go();if(backend){reloadBackend().then(()=>{go();const ds=document.body.dataset;if(ds.accountOpen==='1'&&!visitor)openAccount();else if(ds.jobOpen)detail(ds.jobOpen)}).catch(err=>showNote(err.message))}
 if('serviceWorker' in navigator&&/^https?:$/.test(location.protocol))navigator.serviceWorker.register('./sw.js').catch(()=>{});
}
let token='', registering=false, pendingView='', profileQueue=Promise.resolve();
async function req(action,data){
 const options=data===undefined?{}:{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':token},body:JSON.stringify(data)};
 const response=await fetch('api.php?action='+encodeURIComponent(action),{...options,credentials:'same-origin',cache:'no-store'});
 let payload;try{payload=await response.json()}catch{throw Error('Сервер жауап бермеді.')}
 if(!response.ok||!payload.ok)throw Error(payload.error||'Әрекет орындалмады.');
 return payload;
}
function showNote(text){if(text&&$('#detail').open){let e=$('#detail-error');if(!e){e=document.createElement('p');e.id='detail-error';e.className='form-error';e.setAttribute('role','alert');$('#detail-body').append(e)}copy(e,text);return}const n=page==='employer'?$('#workspace-note'):$('#backend-note');copy(n,text);n.hidden=!text;if(text&&!$('#detail').open)n.scrollIntoView({block:'nearest'})}
async function reloadBackend(){
 const v=await req('bootstrap');token=v.token;visitor=v.user;details=v.details;resumeReady=v.resumeReady;backendReady=true;document.dispatchEvent(new CustomEvent('saikes:session',{detail:{user:visitor,token}}));baseJobs=v.jobs.filter(j=>!j.hidden&&(!visitor||j.owner!==visitor.id));custom=visitor?v.jobs.filter(j=>j.owner===visitor.id):[];applications=v.applications;incoming=v.incoming;saved=new Set(v.favorites);
 prefs=v.prefs||{};chosen=new Set(v.skills??[]);for(const e of $('#prefs').elements)if(e.name)e.value=prefs[e.name]||'';
 for(const e of $$('.view'))e.querySelectorAll('h1,h2,p').forEach(n=>{if(n.childElementCount===0&&n.textContent.includes('Демо өтінімдердің'))n.textContent='Өтінімдердің мәртебесін осында тексере аласың.';if(n.childElementCount===0&&n.textContent.includes('Демо вакансия қос'))n.textContent='Вакансияларыңды қос, өңде және түскен өтінімдерді қара.'});
 copy($('#edition'),'Платформа');
 syncJobs();showNote('');
}
function syncProfile(){if(!backend||visitor?.role!=='candidate')return;const v={skills:[...chosen],prefs:{...prefs}};profileQueue=profileQueue.catch(()=>{}).then(()=>req('profile',v)).catch(err=>showNote(err.message))}
function openAccount(create=false){
 const signed=!!visitor;$('#account-form').hidden=signed;$('#account-session').hidden=!signed;
 $('#account-email').textContent=visitor?visitor.email:'';copy($('#account-error'),'');$('#account-form').reset();registering=create;authLabels();
 if(!$('#account-dialog').open)$('#account-dialog').showModal();
}
function authLabels(){
 const form=$('#account-form'), employer=form.elements.role.value==='employer';
 $('#register-role').hidden=!registering;$('#register-role').disabled=!registering;$('#register-details').hidden=!registering;
 for(const name of ['name','surname','city'])form.elements[name].disabled=!registering;
 $('#register-age').hidden=employer;form.elements.age.disabled=!registering||employer;
 $('#register-company').hidden=!employer;
 for(const name of ['company','industry'])form.elements[name].disabled=!registering||!employer;
 copy($('#account-title'),registering?'Жаңа аккаунт ашу':'SÁIKES аккаунты');
 copy($('#account-submit'),registering?'Тіркелу':'Кіру');copy($('#account-switch'),registering?'Аккаунтым бар':'Жаңа аккаунт ашу');
 form.elements.password.autocomplete=registering?'new-password':'current-password';
 form.elements.password.minLength=registering?10:1;
}
function enhancement(){
 $('#account').onclick=()=>{pendingView='';openAccount()};
 $('#account-switch').onclick=()=>{registering=!registering;authLabels()};
 $('#register-role').addEventListener('change',authLabels);
 $('#account-form').addEventListener('submit',async e=>{e.preventDefault();if(!backendReady){copy($('#account-error'),'Серверге байланыс жоқ.');return}try{const d=Object.fromEntries(new FormData(e.currentTarget));await req(registering?'register':'login',d);await reloadBackend();$('#account-dialog').close();const dest=visitor?.role==='employer'?'employer':pendingView||'candidate';pendingView='';location.hash=dest;go()}catch(err){copy($('#account-error'),err.message)}});
 $('#account-signout').onclick=async()=>{try{await profileQueue;await window.SaikesNotifications?.beforeLogout();await req('logout',{});await reloadBackend();$('#account-dialog').close();pendingView='';location.hash='jobs';go()}catch(err){showNote(err.message)}};
 voice();
}
function voice(){
 window.SaikesDictation?.mount({input:$('#query'),button:$('#mic'),status:$('#voice-state'),language:$('#voice-lang'),onCommit:()=>{pageNum=1;render();}});
}
if(typeof document!=='undefined')bind();
if(typeof module!=='undefined')module.exports={parse,match,search,jobs,initial,profileChecklist,skillCoverage};

