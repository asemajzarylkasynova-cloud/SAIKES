'use strict';
(() => {
 const page=document.querySelector('#iv-page'), api=window.SaikesI18n;
 if(!page||!api)return;
 api.add({
 'Сұхбаттың апталық кестесі':['Недельное расписание собеседований','Weekly interview timetable'],
 'Сұхбат уақытын таңдау':['Выбрать время собеседования','Select interview time'],
 'Уақыт':['Время','Time'],
 'Zoom шақыру сілтемесі':['Ссылка-приглашение Zoom','Zoom invitation link'],
 'Zoom шақыру сілтемесін енгіз.':['Добавь ссылку-приглашение Zoom.','Enter the Zoom meeting invitation link.'],
 'Zoom шақыру сілтемесін тексер.':['Нужна ссылка для входа во встречу с адресом https://zoom.us или его поддоменом.','Use a meeting join link on https://zoom.us or one of its subdomains.'],
 'Кездесуді Zoom аккаунтыңда жаса да, қатысу сілтемесін осында қой.':['Создай встречу в своём аккаунте Zoom и вставь сюда ссылку для участников.','Create the meeting in your Zoom account and paste the participant join link here.'],
 'Zoom-да кездесу жасау':['Создать встречу в Zoom','Create meeting in Zoom'],
 'Zoom-ға қосылу':['Подключиться к Zoom','Join Zoom'],
 'СҰХБАТ':['СОБЕСЕДОВАНИЯ','INTERVIEWS'],
 'Сұхбат күнтізбесі':['Календарь собеседований','Interview calendar'],
 'Үміткерлермен кездесу уақытын белгіле және алдағы сұхбаттарды бақыла.':['Планируй встречи с кандидатами и следи за предстоящими собеседованиями.','Schedule meetings with candidates and track upcoming interviews.'],
 'Жұмыс берушілер белгілеген сұхбаттардың уақыты мен мәліметтерін көр.':['Смотри время и детали собеседований, назначенных работодателями.','View times and details for interviews scheduled by employers.'],
 'Астана уақыты · UTC+5':['Время Астаны · UTC+5','Astana time · UTC+5'],
 'Сұхбат жоспарлау':['Запланировать собеседование','Schedule interview'],
 'Ай күнтізбесі':['Календарь на месяц','Month calendar'],
 'Айды ауыстыру':['Сменить месяц','Change month'],
 'Өткен ай':['Предыдущий месяц','Previous month'],
 'Келесі ай':['Следующий месяц','Next month'],
 'Аптаны ауыстыру':['Сменить неделю','Change week'],
 'Өткен апта':['Предыдущая неделя','Previous week'],
 'Келесі апта':['Следующая неделя','Next week'],
 'Бүгін':['Сегодня','Today'],
 'АПТА':['НЕДЕЛЯ','WEEK'],
 'Дс':['Пн','Mon'],'Сс':['Вт','Tue'],'Ср':['Ср','Wed'],'Бс':['Чт','Thu'],'Жм':['Пт','Fri'],'Сб':['Сб','Sat'],'Жс':['Вс','Sun'],
 'Бұл аптада жоспарланған сұхбат жоқ.':['На этой неделе собеседований нет.','No interviews scheduled this week.'],
 'Күнтізбені жүктеу мүмкін болмады. Кейін қайта көр.':['Не удалось загрузить календарь. Попробуй позже.','The calendar could not load. Try again later.'],
 'Сұхбатты өңдеу':['Редактировать собеседование','Edit interview'],
 'Тоқтатылды':['Отменено','Cancelled'],
 'Тоқтату':['Отменить','Cancel'],
 'Мәліметтер':['Детали','Details'],
 'Мәлімет тек саған және осы өтінімнің үміткеріне көрінеді. Сыртқы шақыру жіберілмейді.':['Детали видны только тебе и кандидату по этому отклику. Внешнее приглашение не отправляется.','Details are visible only to you and this applicant. No external invitation is sent.'],
 'Жоспарлау үшін өз вакансияңа ашық өтінім қажет.':['Для планирования нужен открытый отклик на твою вакансию.','An open application to your vacancy is needed before scheduling.'],
 'Өтінімді таңда':['Выбери отклик','Select an application'],
 'Күні мен уақыты':['Дата и время','Date and time'],
 'Ұзақтығы':['Длительность','Duration'],
 'Сұхбат форматы':['Формат собеседования','Interview format'],
 'Кездесу':['Лично','In person'],
 'Қоңырау':['Звонок','Phone call'],
 'Онлайн':['Онлайн','Online'],
 'Мекенжай, сілтеме немесе қысқаша нұсқаулық':['Адрес, ссылка или краткая инструкция','Address, link, or short instructions'],
 'Сұхбатты сақтау':['Сохранить собеседование','Save interview'],
 'Сұхбат тоқтатылды.':['Собеседование отменено.','Interview cancelled.'],
 'Сұхбат күнтізбеге сақталды.':['Собеседование добавлено в календарь.','Interview saved to the calendar.'],
 'Сұхбат уақытын алдағы бір жыл ішінен таңда.':['Выбери время собеседования в пределах ближайшего года.','Choose a future interview time within one year.'],
 'Сұхбат ұзақтығын тізімнен таңда.':['Выбери длительность из списка.','Choose a duration from the list.'],
 'Өтінім табылмады.':['Отклик не найден.','Application not found.'],
 'Болашақтағы белсенді сұхбат табылмады.':['Будущее активное собеседование не найдено.','No upcoming active interview was found.'],
 'Бұл өтінімге сұхбат жоспарлау мүмкін емес.':['Для этого отклика нельзя назначить собеседование.','An interview cannot be scheduled for this application.'],
 'Бұл уақытта басқа сұхбат бар. Басқа уақыт таңда.':['На это время уже назначено собеседование. Выбери другое время.','Another interview overlaps this time. Choose a different time.'],
 'мин':['мин','min'],
 ...Object.fromEntries([15,30,45,60,90].map(n=>[n+' мин',[n+' мин',n+' min']]))
 });
 function dates(){
  const locale=api.locale??({kk:'kk-KZ',en:'en-US',ru:'ru-RU'}[api.lang])??'kk-KZ';
  for(const el of page.querySelectorAll('[data-iv-date]')){
   const month=el.dataset.format==='month';
   el.textContent=new Intl.DateTimeFormat(locale,month?{month:'long',year:'numeric',timeZone:'UTC'}:{month:'short',day:'numeric',timeZone:'UTC'}).format(new Date(el.dataset.ivDate+'T12:00:00Z'));
  }
  for(const el of page.querySelectorAll('[data-iv-day]')){
   const name=new Intl.DateTimeFormat(locale,{weekday:'long',day:'numeric',month:'long',timeZone:'UTC'}).format(new Date(el.dataset.ivDay+'T12:00:00Z'));
   el.setAttribute('aria-label',name);
  }
 }
 const zoom=page.querySelector('#iv-zoom-fields'), format=page.querySelector('#iv-form select[name=meeting_type]');
 function toggleZoom(){
  if(!zoom||!format)return;
  const enabled=format.value==='zoom', input=zoom.querySelector('input');
  zoom.hidden=!enabled;input.disabled=!enabled;input.required=enabled;
 }
 format?.addEventListener('change',toggleZoom);toggleZoom();
 window.addEventListener('saikes:languagechange',dates);
 dates();
})();
