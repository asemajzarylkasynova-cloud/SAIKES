'use strict';
(() => {
 const kk = {};
 const ru={eyebrow:'SÁIKES / О НАС',title:'Найди работу под свои цели.',intro:'SÁIKES объединяет соискателей и работодателей. Здесь видно, почему вакансия подходит, и можно следить за статусом отклика.',start:'Перейти к вакансиям',how:'Как это работает?',find:'Найди',findBody:'Напиши или скажи в микрофон город, профессию и свои навыки.',understand:'Сравни',understandBody:'Посмотри процент совпадения, его причины и недостающие навыки.',follow:'Следи за ответом',followBody:'Отправь отклик. Когда работодатель изменит статус, SÁIKES уведомит тебя.',plain:'Процент совпадения не решает, кого нанимать.',plainBody:'Он помогает сравнить варианты. Последнее слово остаётся за работодателем.'};
 const en={eyebrow:'SÁIKES / ABOUT',title:'Find work that fits your goals.',intro:'SÁIKES brings job seekers and employers together, explains why a role fits, and keeps track of application updates in one place.',start:'Browse jobs',how:'How it works',find:'Find',findBody:'Type or say your city, role, and skills.',understand:'Compare',understandBody:'See your match score, the factors behind it, and which skills are missing.',follow:'Stay in the loop',followBody:'Send an application and get notified when an employer changes its status.',plain:'A match score is not a hiring decision.',plainBody:'It helps you compare roles. Employers still make the final decision.'};
 const source=new Map();
 const draw=()=>{const lang=document.documentElement.lang.slice(0,2), dict={kk,ru,en}[lang]||kk;
 for(const el of document.querySelectorAll('[data-about]')){if(!source.has(el))source.set(el,el.textContent);el.textContent=dict[el.dataset.about]||source.get(el)}
 document.title=lang==='en'?'About · SÁIKES':lang==='ru'?'О нас · SÁIKES':'Біз туралы · SÁIKES';
 };
 window.addEventListener('saikes:languagechange',draw);document.addEventListener('DOMContentLoaded',draw);
})();

