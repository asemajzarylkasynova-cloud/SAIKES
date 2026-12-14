'use strict';
(() => {
 const root=document.querySelector('#saikes-map-view');
 if(!root) return;
 const dict={
  kk:{title:'Алматыдағы жұмыс картасы',intro:'Жұмыс орны қай жерде екенін көр. Картада жұмыс беруші өзі көрсеткен нүктелер ғана бар.',mapLabel:'Алматы картасы',tileInfo:'Карта OpenStreetMap арқылы жүктеледі. Құрылғыңның орналасқан жеріне рұқсат сұралмайды.',loadMap:'Картаны ашу',report:'Картадағы қатені хабарлау',addresses:'Жұмыс мекенжайлары',empty:'Әзірге Алматыда мекенжайы көрсетілген вакансия жоқ.',failed:'Мекенжайларды жүктеу мүмкін болмады. Кейін қайта көр.',catalog:'Каталогты ашу',showPin:'Картадан көру',openOsm:'OpenStreetMap-та ашу',findAddress:'Мекенжайды картадан іздеу',limit:'Соңғы 100 мекенжай көрсетілген.',ready:'Карта жүктелген жоқ.',loading:'Карта жүктеліп жатыр…',live:'Карта қосылды.',tileError:'Картаның бір бөлігі жүктелмеді. Мекенжайлар тізімі қолжетімді.',mapError:'Карта ашылмады. Интернет байланысын тексер.',pickTitle:'Картадан нүкте таңдау',pickIntro:'Жұмыс орнының нүктесін таңда да, екі координатты көшір.',coords:'Координаттар',pickHint:'Картаны жылжытып немесе масштабтап, қажетті жерді таңда. Пернетақтамен картаны жылжытып, ортасын қолдануға болады.',chooseCenter:'Картаның ортасын таңдау',lat:'Ендік',lng:'Бойлық',copyHint:'Екі мәнді жұмыс жариялау формасына көшір.',picked:'Нүкте таңдалды. Координаттарды көшіре аласың.',out:'Алматы аумағынан нүкте таңда.',zoomIn:'Үлкейту',zoomOut:'Кішірейту'},
  ru:{title:'Карта вакансий Алматы',intro:'Посмотри, где находится работа. На карте только точки, которые указали работодатели.',mapLabel:'Карта Алматы',tileInfo:'Карта загружается из OpenStreetMap. Доступ к местоположению устройства не нужен.',loadMap:'Открыть карту',report:'Сообщить об ошибке на карте',addresses:'Адреса вакансий',empty:'Пока нет вакансий в Алматы с указанным адресом.',failed:'Не удалось загрузить адреса. Попробуй позже.',catalog:'Открыть каталог',showPin:'Показать на карте',openOsm:'Открыть в OpenStreetMap',findAddress:'Найти адрес на карте',limit:'Показаны 100 последних адресов.',ready:'Карта не загружена.',loading:'Карта загружается…',live:'Карта загружена.',tileError:'Часть карты не загрузилась. Адреса доступны в списке.',mapError:'Карта не открылась. Проверь подключение к интернету.',pickTitle:'Выбор точки на карте',pickIntro:'Отметь рабочий адрес, затем скопируй две координаты.',coords:'Координаты',pickHint:'Перемещай или масштабируй карту. С клавиатуры можно перемещать карту и выбрать её центр.',chooseCenter:'Выбрать центр карты',lat:'Широта',lng:'Долгота',copyHint:'Скопируй оба значения в форму публикации вакансии.',picked:'Точка выбрана. Координаты можно скопировать.',out:'Выбери точку в пределах Алматы.',zoomIn:'Увеличить',zoomOut:'Уменьшить'},
  en:{title:'Almaty job map',intro:'See where you would work. Map pins are added by employers.',mapLabel:'Almaty map',tileInfo:'The map loads from OpenStreetMap. No device location permission is needed.',loadMap:'Open map',report:'Report a map issue',addresses:'Job locations',empty:'There are no Almaty vacancies with an address yet.',failed:'Could not load addresses. Please try later.',catalog:'Open catalogue',showPin:'Show on map',openOsm:'Open in OpenStreetMap',findAddress:'Find address on the map',limit:'Showing the 100 most recent addresses.',ready:'Map not loaded.',loading:'Loading the map…',live:'Map loaded.',tileError:'Part of the map could not load. You can still use the address list.',mapError:'Could not open the map. Check your internet connection.',pickTitle:'Pick a point on the map',pickIntro:'Mark the workplace, then copy the two coordinates.',coords:'Coordinates',pickHint:'Pan or zoom to the workplace. With the keyboard, move the map and choose its centre.',chooseCenter:'Pick map centre',lat:'Latitude',lng:'Longitude',copyHint:'Copy both values into the vacancy form.',picked:'Point selected. You can copy the coordinates.',out:'Pick a point within Almaty.',zoomIn:'Zoom in',zoomOut:'Zoom out'}
 };
 const extra={
  kk:{tapHint:'Жұмыс орнына түрт немесе пернетақтамен картаны жылжытып, ортасын таңда.',filter:'Мекенжай, компания немесе жұмыс',visible:'Көріністегі нүктелер',noFilter:'Сүзгіге сәйкес мекенжай жоқ.',reset:'Алматыға оралу',loadMap:'Қайта ашу'},
  ru:{tapHint:'Коснись рабочего места или перемести карту стрелками и выбери её центр.',filter:'Адрес, компания или вакансия',visible:'Точки в видимой области',noFilter:'Нет адресов по этому фильтру.',reset:'Вернуться к Алматы',loadMap:'Открыть снова'},
  en:{tapHint:'Tap the workplace, or pan with the arrow keys and pick the centre.',filter:'Address, company, or vacancy',visible:'Pins in this view',noFilter:'No addresses match these filters.',reset:'Reset to Almaty',loadMap:'Try opening again'}
 };
 for(const lang of Object.keys(extra))Object.assign(dict[lang],extra[lang]);
 const view=root.querySelector('#saikes-city-map');
 const activation=root.querySelector('#map-activation');
 const live=root.querySelector('#map-live');
 const pick=root.dataset.mapMode==='picker', embedded=root.dataset.mapEmbed==='1';
 const center=[43.2389,76.8897], bounds=[[43.08,76.65],[43.46,77.18]];
 const translate=key=>(dict[document.documentElement.lang.slice(0,2)]||dict.kk)[key];
 let map=null, zoom=null, statusKey='ready', tilesFailed=false, tilesUsable=false, pickedMarker=null;
 const chooseCenter=root.querySelector('#pick-map-center');
 function status(key){statusKey=key;live.textContent=translate(key)}
 function localize(){
  document.title=translate(pick?'pickTitle':'title')+' · SÁIKES';
  root.querySelectorAll('[data-map-text]').forEach(node=>{node.textContent=translate(node.dataset.mapText)});
  root.querySelectorAll('[data-map-aria]').forEach(node=>node.setAttribute('aria-label',translate(node.dataset.mapAria)));
  if(zoom){
   for(const [sel,key] of [['.leaflet-control-zoom-in','zoomIn'],['.leaflet-control-zoom-out','zoomOut']]){
    const b=zoom.getContainer().querySelector(sel);
    if(b){b.setAttribute('aria-label',translate(key));b.title=translate(key)}
   }
  }
  status(statusKey);
 }
 window.addEventListener('saikes:languagechange',localize);
 localize();
 const allCards=Array.from(root.querySelectorAll('.map-job'));
 const cards=allCards.filter(card=>card.hasAttribute('data-map-lat'));
 const filterText=root.querySelector('#map-filter-text'),filterArea=root.querySelector('#map-filter-area');
 const resultCount=root.querySelector('#map-result-count'),noMatch=root.querySelector('#map-filter-empty');
 const reset=root.querySelector('#map-reset');
 function highlight(card){
  allCards.forEach(other=>other.classList.toggle('is-current',card===other));
 }
 function filter(){
  const phrase=(filterText?.value||'').trim().toLocaleLowerCase();
  let shown=0;
  for(const card of allCards){
   const words=[label(card),card.querySelector('.map-company')?.textContent,card.querySelector('.map-address')?.textContent].join(' ').toLocaleLowerCase();
   const point=card.hasAttribute('data-map-lat')?[Number(card.dataset.mapLat),Number(card.dataset.mapLng)]:null;
   const inView=!filterArea?.checked||(map&&point&&map.getBounds().contains(point));
   card.hidden=!inView||!words.includes(phrase);
   if(!card.hidden)shown++;
  }
  for(const g of groups.values()){
   if(g.marker&&map){const match=g.cards.some(card=>!card.hidden);if(match&&!map.hasLayer(g.marker))g.marker.addTo(map);if(!match&&map.hasLayer(g.marker))g.marker.remove();}
  }
  if(resultCount)resultCount.textContent=String(shown);
  if(noMatch)noMatch.hidden=shown>0;
 }
 filterText?.addEventListener('input',filter);
 filterArea?.addEventListener('change',filter);
 if(filterText)filterText.closest('.map-tools').hidden=false;
 if(filterArea)filterArea.disabled=true;
 reset?.addEventListener('click',()=>{if(map)map.setView(center,12,{animate:false})});
 const groups=new Map();
 function label(card){return card.querySelector('.map-job-title').textContent.trim()}
 cards.forEach(card=>{
  const p=[Number(card.dataset.mapLat),Number(card.dataset.mapLng)];
  const key=p.join(',');
  if(!groups.has(key))groups.set(key,{p,cards:[],marker:null});
  const g=groups.get(key);
  g.cards.push(card);
  card.querySelector('.map-pin-btn').addEventListener('click',()=>{
   if(!start())return;
   map.setView(p,Math.max(map.getZoom(),15),{animate:false});
   highlight(card);
   g.marker.openPopup();
   view.scrollIntoView({block:'nearest'});
   const target=map.getContainer().querySelector('.leaflet-popup-content a');
   if(target)target.focus({preventScroll:true});
  });
 });
 const pointIcon=(colorClass,text='')=>L.divIcon({className:'saikes-marker '+colorClass,html:text,iconSize:[33,33],iconAnchor:[16,31],popupAnchor:[0,-25]});
 function start(){
  if(map)return true;
  if(!window.L){status('mapError');return false;}
  try{
   map=L.map(view,{zoomControl:false,minZoom:10,maxZoom:18,maxBounds:bounds,maxBoundsViscosity:0.9,scrollWheelZoom:false,tapHold:false});
   map.setView(center,12);
   zoom=L.control.zoom({zoomInTitle:translate('zoomIn'),zoomOutTitle:translate('zoomOut')}).addTo(map);
   map.attributionControl.setPrefix(false);
   const tiles=L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{
    maxZoom:18,bounds:bounds,noWrap:true,keepBuffer:1,
    attribution:'© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
   });
   tiles.on('loading',()=>{tilesFailed=false;if(pick&&chooseCenter){tilesUsable=false;chooseCenter.disabled=true}status('loading')});
   tiles.on('tileerror',()=>{tilesFailed=true;status('tileError')});
   tiles.on('load',()=>{if(pick&&chooseCenter){tilesUsable=!tilesFailed;chooseCenter.disabled=!tilesUsable}status(tilesFailed?'tileError':'live')});
   tiles.addTo(map);
   if(pick){
    chooseCenter.addEventListener('click',()=>setPoint(map.getCenter()));
    map.on('click',event=>setPoint(event.latlng));
   }else{
    for(const g of groups.values()){
     function popupContent(){
     const box=document.createElement('ul');
     for(const card of g.cards.filter(card=>!card.hidden)){
      const li=document.createElement('li');
      const source=card.querySelector('.map-job-title');
      const a=document.createElement('a');
      a.href=source.href;
      a.textContent=label(card);
      const address=card.querySelector('.map-address')?.textContent;
      const pay=card.querySelector('.map-pay')?.textContent;
      const details=document.createElement('small');
      details.textContent=[address,pay].filter(Boolean).join(' · ');
      li.append(a,details);
      box.append(li);
     }
     return box;
     }
     const name=g.cards.map(label).join(', ').slice(0,250);
     g.marker=L.marker(g.p,{icon:pointIcon('job',String(g.cards.length)),title:name,alt:name}).bindPopup(popupContent,{maxHeight:175}).addTo(map);
     g.marker.on('click',()=>highlight(g.cards.find(card=>!card.hidden)||g.cards[0]));
     const element=g.marker.getElement();
     if(element)element.setAttribute('aria-label',name);
    }
    if(groups.size>1)map.fitBounds(Array.from(groups.values(),g=>g.p),{maxZoom:14,padding:[30,30],animate:false});
    else if(groups.size===1)map.setView(groups.values().next().value.p,14,{animate:false});
   }
   const focused=allCards.find(card=>card.hasAttribute('data-map-focus'));
   if(focused?.hasAttribute('data-map-lat')){
    const point=[Number(focused.dataset.mapLat),Number(focused.dataset.mapLng)];
    map.setView(point,15,{animate:false});
    groups.get(point.join(','))?.marker.openPopup();
   }
   if(filterArea){filterArea.disabled=false;map.on('moveend',filter);filter();}
   if(reset)reset.hidden=false;
   activation.hidden=true;
   view.classList.add('is-loaded');
   localize();
   return true;
  }catch{
   map?.remove();
   map=null;
   zoom=null;
   status('mapError');
   return false;
  }
 }
 function setPoint(pos, restore=false){
  if(!restore&&!tilesUsable)return;
  if(!L.latLngBounds(bounds).contains(pos)){status('out');return;}
  if(!pickedMarker)pickedMarker=L.marker(pos,{icon:pointIcon('picked','✓'),keyboard:false}).addTo(map);
  else pickedMarker.setLatLng(pos);
  root.querySelector('#map-latitude').value=pos.lat.toFixed(6);
  root.querySelector('#map-longitude').value=pos.lng.toFixed(6);
  status('picked');
  if(embedded&&!restore&&window.parent!==window)window.parent.postMessage({type:'saikes:map-point',lat:pos.lat,lng:pos.lng},location.origin);
 }
 if(embedded)window.addEventListener('message',e=>{
  if(e.origin!==location.origin||e.source!==window.parent)return;
  if(e.data?.type==='saikes:map-clear'){pickedMarker?.remove();pickedMarker=null;root.querySelector('#map-latitude').value='';root.querySelector('#map-longitude').value='';return}
  if(!['saikes:map-init','saikes:map-language'].includes(e.data?.type))return;
  if(['kk','ru','en'].includes(e.data.lang))window.SaikesI18n?.setLang(e.data.lang);
  const pt=e.data.point;
  if(e.data.type==='saikes:map-init'&&Number.isFinite(pt?.lat)&&Number.isFinite(pt?.lng)&&map){
   const p=L.latLng(pt.lat,pt.lng);
   if(L.latLngBounds(bounds).contains(p)){map.setView(p,15,{animate:false});setPoint(p,true);}
  }
 });
 root.querySelector('#map-activate').addEventListener('click',()=>{if(start())view.focus({preventScroll:true})});
 if(root.hasAttribute('data-no-i18n'))start();
 for(const input of root.querySelectorAll('.map-coords input'))input.addEventListener('focus',()=>input.select());
})();
