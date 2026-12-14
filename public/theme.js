'use strict';
(() => {
 const root=document.documentElement;
 if(matchMedia('(display-mode: standalone)').matches||navigator.standalone===true||new URLSearchParams(location.search).get('mode')==='app')root.dataset.installed='true';
 const system=matchMedia('(prefers-color-scheme: dark)');
 const values=['dark','light'], labels={
  kk:{dark:'Қараңғы режимге ауысу',light:'Жарық режимге ауысу'},
  ru:{dark:'Переключить на тёмную тему',light:'Переключить на светлую тему'},
  en:{dark:'Switch to dark theme',light:'Switch to light theme'}
 };
 let saved='';try{saved=localStorage.getItem('saikes:theme')||''}catch{}
 let mode=values.includes(saved)?saved:null;
 const next=()=>root.dataset.theme==='dark'?'light':'dark';
 function label(){
  const b=document.querySelector('#theme-toggle');if(!b)return;
  const str=(labels[root.lang?.slice(0,2)]||labels.kk)[next()];
  if(b.getAttribute('aria-label')!==str){b.setAttribute('aria-label',str);b.setAttribute('title',str)}
  b.setAttribute('aria-pressed',String(root.dataset.theme==='dark'));
 }
 function apply(){
  root.dataset.theme=mode||(system.matches?'dark':'light');
  const t=document.querySelector('meta[name="theme-color"]');if(t)t.content=root.dataset.theme==='dark'?'#151729':'#f8f8ff';
  label();
 }
 apply();
 document.addEventListener('DOMContentLoaded',()=>{
  apply();const b=document.querySelector('#theme-toggle');
  if(b)b.addEventListener('click',()=>{mode=next();try{localStorage.setItem('saikes:theme',mode)}catch{}apply()});
  new MutationObserver(label).observe(root,{attributes:true,attributeFilter:['lang']});
 });
 system.addEventListener?.('change',()=>{if(!mode)apply()});
})();
