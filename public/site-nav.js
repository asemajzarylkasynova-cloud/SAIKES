(() => {
  const button = document.querySelector('.site-nav-toggle');
  const nav = document.querySelector('#site-nav');
  if (!button || !nav) return;
  const top = button.closest('.top');
  const mobile = matchMedia('(max-width: 1020px)');
  window.SaikesI18n?.add({'Сұхбат күнтізбесі':['Календарь собеседований','Interview calendar'],'Мәзір':['Меню','Menu'],'Жылдам мәзір':['Быстрое меню','Quick navigation'],'Карта':['Карта','Map'],'Іздеу':['Поиск','Search'],'Менің өтінімдерім':['Мои отклики','My applications']});
  const expanded = () => button.getAttribute('aria-expanded') === 'true';
  const show = open => { button.setAttribute('aria-expanded', String(open)); top.classList.toggle('nav-opened', open); };
  button.addEventListener('click', () => show(!expanded()));
  nav.addEventListener('click', e => {
    if (!e.target.closest('a') || !mobile.matches || !expanded()) return;
    show(false);
    if (nav.contains(document.activeElement)) button.focus({preventScroll:true});
  });
  document.addEventListener('pointerdown', e => {
    if (expanded() && !top.contains(e.target)) show(false);
  });
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape' || !expanded() || !mobile.matches) return;
    show(false);
    if (top.contains(document.activeElement)) button.focus();
  });
  mobile.addEventListener?.('change', () => show(false));
  top.classList.add('nav-enhanced');
})();

(() => {
  const tabs=document.querySelector('.mobile-tabs');
  if(!tabs)return;
  const onHome=!!document.querySelector('#open-saikes-messages');
  const update=role=>{
    if(role)tabs.dataset.role=role;
    for(const a of tabs.querySelectorAll('[data-roles]'))a.hidden=!a.dataset.roles.split(',').includes(tabs.dataset.role);
    if(!onHome)return;
    const current=({'#employer':'hr','#applications':'applications','#jobs':'search','':'search'})[location.hash];
    for(const a of tabs.querySelectorAll('a')) {
      if(a.dataset.tab===current)a.setAttribute('aria-current','page');
      else a.removeAttribute('aria-current');
    }
  };
  document.addEventListener('saikes:session',e=>update(e.detail?.user?.role||'guest'));
  window.addEventListener('hashchange',()=>update());
  update();
})();
