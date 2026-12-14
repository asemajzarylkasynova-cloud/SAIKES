(()=>{
  const source=new WeakMap();
  const update=()=>{
    const lang=document.documentElement.lang;
    for(const el of document.querySelectorAll('[data-support-ru]')){
      if(!source.has(el)) source.set(el,el.textContent);
      el.textContent=lang==='ru'?el.dataset.supportRu:lang==='en'?el.dataset.supportEn:source.get(el);
    }
    for(const field of document.querySelectorAll('[data-support-lang]')) field.value=['kk','ru','en'].includes(lang)?lang:'kk';
  };
  window.addEventListener('saikes:languagechange',update);
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',update);else update();
})();
