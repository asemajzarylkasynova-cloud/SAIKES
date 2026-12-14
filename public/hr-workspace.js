(() => {
 const $=s=>document.querySelector(s), hr=$('#employer');
 if(!hr)return;
 const i18n=window.SaikesI18n;
 i18n?.add({
  'Өтінімдер аналитикасы':['Аналитика откликов','Application analytics'],
  'Астана уақыты бойынша нақты деректер.':['Реальные данные по времени Астаны.','Live data in Astana time.'],
  'Кезең':['Период','Period'],
  '7 күн':['7 дней','7 days'],
  '14 күн':['14 дней','14 days'],
  '30 күн':['30 дней','30 days'],
  'Күн сайынғы өтінімдер':['Отклики по дням','Daily applications'],
  'Күндер кестесі':['Таблица по дням','Daily data table'],
  'Мәртебелер үлесі':['Доли по статусам','Status breakdown'],
  'Таңдалған кезеңде түскен өтінімдердің қазіргі мәртебесі.':['Текущие статусы откликов, поступивших за выбранный период.','Current statuses of applications received in the selected period.'],
  'Таңдалған кезеңде өтінім жоқ.':['За выбранный период откликов нет.','No applications in the selected period.'],
  'Күні':['Дата','Date'],
  'Саны':['Кол-во','Count'],
  'Үлесі':['Доля','Share'],
  '{count} өтінім':['Откликов: {count}','Applications: {count}'],
  'Дағдылардың сәйкестігі':['Совпадение навыков','Skill overlap'],
  'HR бөлімдері':['Разделы HR','HR sections'],
  'Шолу':['Обзор','Overview'],
  'Жалдау шолуы':['Обзор найма','Hiring overview'],
  'Сұхбат күнтізбесі':['Календарь собеседований','Interview calendar'],
  'Барлық өтінім':['Всего откликов','Total applications'],
  'Өтінімдер барысы':['Воронка откликов','Application pipeline'],
  'Мәртебені басып, сол өтінімдерді аш.':['Нажми на этап, чтобы открыть отклики с этим статусом.','Select a stage to see applications with that status.'],
  'Соңғы өтінімдер':['Последние отклики','Recent applications'],
  'Барлық үміткерлер':['Все кандидаты','All candidates'],
  'Әзірге жаңа өтінім түскен жоқ.':['Пока не поступило ни одного отклика.','No applications received yet.'],
  'Дағдылар сәйкестігі бастапқы бағдар ғана. Барлық өтінім көрінеді, шешімді жұмыс беруші қабылдайды.':['Совпадение навыков помогает просматривать отклики. Все отклики остаются в списке, а решение принимает работодатель.','Skill overlap helps you review applications. Every application stays visible and the employer makes the decision.']
 });
 const t=(key,params)=>i18n?.t(key,params)??key;
 const el=(tag,cls,value)=>{const n=document.createElement(tag);n.className=cls||'';if(value!==undefined)n.textContent=value;return n};
 function jump(id){
  const target=document.getElementById(id);
  if(!target||!hr.contains(target))return;
  for(const b of hr.querySelectorAll('.hr-rail button')) b.dataset.hrJump===id?b.setAttribute('aria-current','true'):b.removeAttribute('aria-current');
  target.scrollIntoView({block:'start'});
  const heading=target.querySelector('h1,h2');if(heading){heading.tabIndex=-1;heading.focus({preventScroll:true})}
 }
 hr.addEventListener('click',e=>{
  const a=e.target.closest('[data-hr-jump],[data-hr-stage],[data-hr-recent-job]');if(!a)return;
  if(a.dataset.hrJump){jump(a.dataset.hrJump);return}
  const status=$('#hr-status'),job=$('#hr-job');
  status.value=a.dataset.hrStage||'';job.value=a.dataset.hrRecentJob||'';
  status.dispatchEvent(new Event('change',{bubbles:true}));jump('hr-pipeline');
 });

 const dateParts=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Almaty',year:'numeric',month:'2-digit',day:'2-digit'});
 const iso=stamp=>dateParts.formatToParts(stamp).filter(x=>['year','month','day'].includes(x.type)).reduce((acc,x)=>(acc[x.type]=x.value,acc),{});
 const key=d=>{const p=iso(d);return p.year+'-'+p.month+'-'+p.day};
 const ns='http://www.w3.org/2000/svg';
 const svg=(tag,attrs)=>{const n=document.createElementNS(ns,tag);for(const [k,v] of Object.entries(attrs))n.setAttribute(k,String(v));return n};
 function table(captions,rows){
  const t=el('table','hr-data-table');const head=t.createTHead().insertRow();
  for(const a of captions){const th=el('th','',a);th.scope='col';head.append(th)}
  const body=t.createTBody();
  for(const row of rows){const tr=body.insertRow();for(const cell of row)tr.append(cell instanceof Node?cell:el('td','',cell))}
  return t;
 }
 let snapshot=null;
 function drawAnalytics(){
  if(!snapshot)return;
  const {incoming,statuses,num}=snapshot;
  const range=Number($('#hr-range').value)||14;
  const series=new Map(), today=Date.parse(key(new Date())+'T12:00:00Z');
  for(let i=range-1;i>=0;i--)series.set(new Date(today-i*86400000).toISOString().slice(0,10),0);
  const tally=new Map(statuses.map(s=>[s,0]));
  for(const a of incoming){
   const raw=String(a.createdAt??'');
   const stamp=/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/.test(raw)?new Date(raw):null;
   const day=stamp&&!isNaN(stamp)?key(stamp):a.date;
   if(!series.has(day))continue;
   series.set(day,series.get(day)+1);
   if(tally.has(a.status))tally.set(a.status,tally.get(a.status)+1);
  }
  const days=[...series], total=days.reduce((s,[_,v])=>s+v,0);
  const dateLabel=d=>new Intl.DateTimeFormat(i18n?.locale||'kk-KZ',{timeZone:'UTC',month:'short',day:'numeric'}).format(new Date(d+'T12:00:00Z'));
  const trend=$('#hr-trend');
  $('#hr-trend-summary').textContent=total?t('{count} өтінім',{count:num(total)}):t('Таңдалған кезеңде өтінім жоқ.');
  const bars=svg('svg',{viewBox:'0 0 360 128',class:'hr-chart-bars',preserveAspectRatio:'none'});
  for(const y of [17,43,69,95,121])bars.append(svg('line',{x1:0,y1:y,x2:360,y2:y,class:'hr-chart-grid'}));
  const peak=Math.max(1,...series.values()), step=360/range, width=Math.min(32,step-3);
  days.forEach(([d,n],i)=>{
   const h=n?Math.max(3,100*n/peak):0;
   if(!h)return;
   const b=svg('rect',{x:(i+.5)*step-width/2,y:121-h,width,height:h,rx:Math.min(4,width/3),class:i===range-1?'hr-bar-today':'hr-bar'});
   const title=svg('title',{});title.textContent=dateLabel(d)+': '+num(n);b.append(title);bars.append(b);
  });
  const ticks=el('div','hr-chart-ticks');ticks.append(el('span','',dateLabel(days[0][0])),el('span','',dateLabel(days[range-1][0])));
  trend.replaceChildren(bars,ticks);
  $('#hr-trend-table').replaceChildren(table([t('Күні'),t('Саны')],days.map(([d,n])=>[dateLabel(d),num(n)])));
  const ring=svg('svg',{viewBox:'0 0 136 136',class:'hr-status-ring','aria-hidden':'true'});
  const common={cx:68,cy:68,r:48,pathLength:100,'stroke-width':15,fill:'none'};
  ring.append(svg('circle',{...common,class:'hr-ring-base'}));
  let offset=0;
  const values=statuses.map((s,i)=>{
   const n=tally.get(s)||0, pct=total?100*n/total:0;
   if(pct>0){ring.append(svg('circle',{...common,class:'hr-stage-color-'+i,'stroke-dasharray':pct+' '+(100-pct),'stroke-dashoffset':-offset,transform:'rotate(-90 68 68)'}));offset+=pct;}
   const title=el('td','hr-stage-table-label'),dot=el('i','hr-stage-dot hr-stage-color-'+i);dot.setAttribute('aria-hidden','true');title.append(dot,document.createTextNode(t(s)));
   return [title,num(n),num(Math.round(pct))+'%'];
  });
  const value=svg('text',{x:68,y:69,dy:'.3em','text-anchor':'middle',class:'hr-ring-number'});value.textContent=num(total);ring.append(value);
  const wrap=el('div','hr-status-distribution');wrap.append(ring,table([t('Мәртебе'),t('Саны'),t('Үлесі')],values));
  $('#hr-status-share').replaceChildren(wrap);
 }
 $('#hr-range')?.addEventListener('change',drawAnalytics);
 window.SaikesHr={
  matchCard(known, required){
   if(!Number.isFinite(required)||required<=0)return '';
   const count=Math.max(0,Math.min(required,known)), pct=Math.round(count*100/required);
   const tone=pct>=75?'jade':pct>=40?'blue':'amber';
   const label=el('span','hr-match-label',t('Дағдылардың сәйкестігі'));
   const value=el('strong','',String(pct)+'%');
   const track=el('progress','hr-progress');track.max=required;track.value=count;track.setAttribute('aria-hidden','true');
   const wrap=el('div','hr-match hr-match-'+tone);wrap.append(label,value,track);
   return wrap.outerHTML;
  },
  render(incoming, statuses, num){
   snapshot={incoming,statuses,num};drawAnalytics();
   $('#hr-total').textContent=num(incoming.length);
   const count=new Map(statuses.map(s=>[s,0]));
   for(const item of incoming) if(count.has(item.status))count.set(item.status,count.get(item.status)+1);
   const target=$('#hr-funnel');target.replaceChildren();
   statuses.forEach((stage,i)=>{
    const n=count.get(stage)||0;const b=el('button','hr-stage');b.type='button';b.dataset.hrStage=stage;
    const line=el('span','hr-stage-line');line.append(el('span','',t(stage)),el('strong','',num(n)));
    const progress=el('progress','hr-progress hr-progress-'+i);progress.value=n;progress.max=Math.max(1,incoming.length);progress.setAttribute('aria-hidden','true');
    b.append(line,progress);target.append(b);
   });
   const recent=$('#hr-recent');recent.replaceChildren();
   if(!incoming.length){recent.append(el('p','muted hr-empty',t('Әзірге жаңа өтінім түскен жоқ.')));return}
   for(const item of incoming.slice(0,3)){
    const button=el('button','hr-recent-item');button.type='button';button.dataset.hrRecentJob=item.jobId;
    const labels=el('span','hr-recent-labels'), name=el('strong','',item.name), title=el('span','',item.title);
    name.setAttribute('data-no-i18n','');title.setAttribute('data-no-i18n','');
    const initials=Array.from(String(item.name).trim()).slice(0,1).join('').toUpperCase()||'SK';
    labels.append(name,title);button.append(el('span','hr-initial',initials),labels,el('span','hr-recent-arrow','›'));recent.append(button);
   }
  }
 };
})();
