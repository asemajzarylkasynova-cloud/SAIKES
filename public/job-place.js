'use strict';
(() => {
 const field=document.querySelector('#job-location');
 if(!field)return;
 const form=field.closest('form'), editor=field.closest('dialog');
 const {address,latitude,longitude}=form.elements;
 const toggle=field.querySelector('#job-place-toggle'), clear=field.querySelector('#job-place-clear');
 const host=field.querySelector('#job-place-map'), status=field.querySelector('#job-place-status');
 const i18n=window.SaikesI18n;
 i18n?.add({
  'Жеке мекенжай емес, жұмыс орнының мекенжайын енгіз. Ол вакансияда көрінеді.':['Укажи рабочий, а не домашний адрес. Он будет виден в вакансии.','Enter the workplace address, not a home address. It will appear on the vacancy.'],
  'Мысалы, Абай даңғылы, 10':['Например, проспект Абая, 10','For example, 10 Abay Avenue'],
  'Картадан белгілеу':['Отметить на карте','Pin on the map'],
  'Картаны жасыру':['Скрыть карту','Hide map'],
  'Белгіні алып тастау':['Убрать отметку','Remove pin'],
  'Жұмыс орны картада белгіленді.':['Место работы отмечено на карте.','The workplace is pinned on the map.'],
  'Жұмыс мекенжайы ғана сақталады. Картаға белгі қоюға болады.':['Сохранится только адрес. Чтобы показать точку, отметь место на карте.','Only the address will be saved. Add a pin to show the exact place on the map.'],
  'Белгі бар. Жұмыс мекенжайын енгіз.':['Точка выбрана. Введи адрес работы.','The pin is set. Enter the workplace address.'],
  'Алматыдағы мекенжай мен карта белгісі үшін «Аралас» немесе «Кеңседе» форматын таңда.':['Для адреса и отметки выбери формат «Гибрид» или «В офисе» в Алматы.','To add an Almaty address and pin, select Hybrid or On-site.'],
  'Картаға әзірге тек Алматыдағы жұмыс орнын қосуға болады.':['Сейчас на карте можно отметить только место работы в Алматы.','Only Almaty workplaces can be pinned at the moment.'],
  'Алдымен жұмыс мекенжайын жаз.':['Сначала укажи рабочий адрес.','Enter the workplace address first.'],
  'Жұмыс орнын таңдау картасы':['Карта выбора места работы','Map for choosing the workplace']
 });
 const tr=key=>i18n?.t(key)??key;
 let frame=null;
 const point=()=>{
  if(!latitude.value||!longitude.value)return null;
  const lat=Number(latitude.value),lng=Number(longitude.value);
  return valid(lat,lng)?{lat,lng}:null;
 };
 function valid(lat,lng){return Number.isFinite(lat)&&Number.isFinite(lng)&&lat>=43.08&&lat<=43.46&&lng>=76.65&&lng<=77.18}
 function refresh(){
  const chosen=Boolean(point()),hasAddress=Boolean(address.value.trim());
  toggle.textContent=tr(host.hidden?'Картадан белгілеу':'Картаны жасыру');
  toggle.setAttribute('aria-expanded',String(!host.hidden));
  clear.hidden=!chosen;
  status.hidden=!chosen&&!hasAddress;
  status.textContent=status.hidden?'':tr(chosen?(hasAddress?'Жұмыс орны картада белгіленді.':'Белгі бар. Жұмыс мекенжайын енгіз.'):'Жұмыс мекенжайы ғана сақталады. Картаға белгі қоюға болады.');
  if(frame)frame.title=tr('Жұмыс орнын таңдау картасы');
 }
 function collapse(){
  host.hidden=true;
  if(frame){frame.remove();frame=null;}
  refresh();
 }
 function show(){
  host.hidden=false;
  frame=document.createElement('iframe');
  frame.title=tr('Жұмыс орнын таңдау картасы');
  frame.src='map.php?pick=1&embed=1';
  frame.addEventListener('load',()=>frame?.contentWindow?.postMessage({type:'saikes:map-init',point:point(),lang:document.documentElement.lang},location.origin),{once:true});
  host.append(frame);refresh();
 }
 toggle.addEventListener('click',()=>host.hidden?show():collapse());
 clear.addEventListener('click',()=>{
  latitude.value='';longitude.value='';
  frame?.contentWindow?.postMessage({type:'saikes:map-clear'},location.origin);
  refresh();toggle.focus();
 });
 address.addEventListener('input',refresh);
 editor?.addEventListener('close',collapse);
 window.addEventListener('message',e=>{
  if(e.origin!==location.origin||!frame||e.source!==frame.contentWindow||field.disabled||host.hidden||e.data?.type!=='saikes:map-point')return;
  const {lat,lng}=e.data;
  if(!valid(lat,lng))return;
  latitude.value=lat.toFixed(6);longitude.value=lng.toFixed(6);refresh();
 });
 window.addEventListener('saikes:languagechange',()=>{
  frame?.contentWindow?.postMessage({type:'saikes:map-language',lang:document.documentElement.lang},location.origin);
  refresh();
 });
 window.SaikesJobPlace={begin:collapse,collapse,validate(){
  if(!field.disabled&&point()&&!address.value.trim()){address.focus();return 'Алдымен жұмыс мекенжайын жаз.'}
  return '';
 }};
})();
