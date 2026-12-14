(()=>{
 const rows={
 'SÁIKES / АККАУНТ':['SÁIKES / АККАУНТ','SÁIKES / ACCOUNT'],
 'Профильді жаңарт немесе аккаунттан шық.':['Обнови профиль или выйди из аккаунта.','Update your profile or sign out.'],
 'Кабинетке оралу':['Вернуться в кабинет','Back to your workspace'],
 'Өзгерістер сақталды.':['Изменения сохранены.','Changes saved.'],
 'Бұл суретті тек өзің көресің.':['Это фото видишь только ты.','Only you can see this photo.'],
 'Сурет файлы':['Файл изображения','Image file'],
 'Суретті жүктеу':['Загрузить фото','Upload photo'],
 'Суретті өшіру':['Удалить фото','Remove photo'],
 'Жеке деректер':['Личные данные','Personal details'],
 'Аккаунттан шығу':['Выйти из аккаунта','Sign out'],
 'JPEG, PNG немесе WebP суретін таңда. Шегі 1,5 МБ.':['Выбери фото JPEG, PNG или WebP до 1,5 МБ.','Choose a JPEG, PNG, or WebP image up to 1.5 MB.']
 };
 window.SaikesI18n?.add(rows);
 const form=document.querySelector('#settings-logout');if(!form)return;
 form.addEventListener('submit',e=>{
  if(!('serviceWorker' in navigator))return;
  e.preventDefault();
  const finish=()=>HTMLFormElement.prototype.submit.call(form);
  let done=false;const next=()=>{if(!done){done=true;finish();}};
  setTimeout(next,1000);
  (async()=>{
   try{const reg=await navigator.serviceWorker.getRegistration();const sub=await reg?.pushManager?.getSubscription();if(sub){form.elements.endpoint.value=sub.endpoint;await sub.unsubscribe();}}
   catch{}finally{next();}
  })();
 });
})();
