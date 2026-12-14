'use strict';
(function(root){
 const corpus={
   design:['пользовательский интерфейс макеты юзабилити','figma графика ui ux дизайн прототипы','қолданбаға әдемі интерфейс пен макет салу','брендке логотип пен визуалдар дайындау','ux research user flow дизайн зерттеу','landing визуальный дизайн','graphic design interface mockups usability branding Figma wireframes','product designer visual design illustration portfolios'],
   web:['верстать сайт программирование браузера html css','javascript typescript react frontend веб разработка','сайт жасау код жазу мобильді бейімдеу','қолданбаға компонент пен интерактивті форма әзірлеу','junior front end develop bootstrap web apps','лайндингті верстка жасау','frontend website programming HTML CSS web developer applications','build responsive pages and browser components'],
   smm:['социальные сети контент инстаграм таргет','посты реклама продвижение трафик и охваты','әлеуметтік желілерге жазба жариялау жарнама','контент жоспар мәтін жазу аудитория жинау','реклама маркетолог копирайтер тикток reels','smm marketing контент','social media marketing content management advertising audiences copywriting','prepare posts and campaigns for Instagram or TikTok'],
   data:['отчеты таблицы эксель аналитик статистика','sql базы данных bi dashboard python анализ','мәліметтерді кестемен талдау дашборд құрастыру','сандардан есеп дайындау көрсеткіштерді визуализациялау','аналитика метрик аналитик данных power bi','болжам жасау деректер қорымен жұмыс','data analyst dashboards reporting metrics Excel databases','analyze statistics spreadsheets and build business intelligence reports']
 };
 const skillSpec={
  'Figma':[/figma|фигм/u],'Canva':[/canva|канва/u],'HTML / CSS':[/html|css|верста|беттеу/u],'UI дизайн':[/\bui\b|интерфейс/u],'UX зерттеу':[/\bux\b|юзабил/u],'Прототиптеу':[/прототип/u],'Дизайн жүйесі':[/дизайн\s+(?:жүйе|систем)|\bdesign systems?/u],
  'JavaScript':[/javascript|джаваскрипт|\bjs\b/u],'React':[/react|реакт/u],'Git':[/\bgit\b|гитхаб/u],'Excel':[/excel|эксел/u],'SQL':[/\bsql\b|эскьюэль/u],'Power BI':[/power\s*bi|пауэр\s*би/u],'Python':[/python|питон|пайтон/u],
  'Photoshop':[/photoshop|фотошоп/u],'Контент жасау':[/контент|публикац/u],'Копирайтинг':[/копирайт|мәтін жаз|\bcopywrit/u],'Таргетинг':[/таргет/u]
 };
 const normal=s=>String(s).toLowerCase().normalize('NFKC').replace(/ё/g,'е');
 const omit=/^(жұмыс.*|ізде.*|керек|маған|болатын|поиск.*|ищу|найти|мне|работ.*|ваканс.*|нуж.*|алмат.*|астан.*|шымкент.*|қашық.*|удален.*|тәжірибе.*|опыт.*|теңг.*|жалақы|мың|тысяч.*|бастап|толық|жарты|можно|нужно|білетін|и|для|или|және|немесе|мен|жоқ|без|на|в|looking|please|work|job|jobs|with|remote|want|for|and|the|in|to|as|at|my|me)$/u;
 const terms=s=>normal(s).match(/[\p{L}][\p{L}\p{N}+#-]*/gu)?.filter(w=>w.length>=2&&!omit.test(w))||[];
 function vector(s){const v={};for(const word of terms(s)){const w='^'+word+'$';v['w:'+word]=(v['w:'+word]||0)+3;for(const n of [3,4])for(let i=0;i+n<=w.length;i++){const key=w.slice(i,i+n);v[key]=(v[key]||0)+1}}return v}
 const len=v=>Math.sqrt(Object.values(v).reduce((a,b)=>a+b*b,0));
 function cosine(a,b){const d=len(a)*len(b);return d?Object.keys(a).reduce((t,k)=>t+a[k]*(b[k]||0),0)/d:0}
 const trained=Object.fromEntries(Object.entries(corpus).map(([key,phrases])=>[key,phrases.map(vector)]));
 const labels={design:'Дизайн',web:'Веб-әзірлеу',smm:'SMM және контент',data:'Деректерді талдау'};
 function analyze(s){const q=normal(s);const v=vector(q);
  const ranking=Object.entries(trained).map(([id,refs])=>[id,Math.max(...refs.map(ref=>cosine(v,ref)))]).sort((a,b)=>b[1]-a[1]);
  const first=ranking[0], fields=first[1]>=0.13&&first[1]-ranking[1][1]>=0.024?[first[0]]:[];
  return {fields,rank:ranking,skills:Object.entries(skillSpec).filter(([_,regs])=>regs.some(x=>x.test(q))).map(([k])=>k),labels,terms:terms(q)};
 }
 const api={analyze,cosine,vector,terms,labels};
 if(typeof module==='object'&&module.exports)module.exports=api; else root.SaikesAI=api;
})(typeof globalThis!=='undefined'?globalThis:this);

