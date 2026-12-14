'use strict';
(() => {
 const rows=[
  ['Микрофон','Микрофон','Microphone'],
  ['Тыңдауды тоқтату','Остановить диктовку','Stop dictation'],
  ['Дауыс қызметі қосылып жатыр…','Подключаю распознавание…','Connecting to speech recognition…'],
  ['Тыңдап тұрмын. Мәтін сөйлеген сайын шығады.','Слушаю. Текст появляется по мере речи.','Listening. Words appear as you speak.'],
  ['Тыңдау жалғасады…','Продолжаю слушать…','Continuing to listen…'],
  ['Мәтін дайын. Оны тексеріп, өңдей аласың.','Текст готов. Проверь и при необходимости исправь его.','Text is ready. Review and edit it if needed.'],
  ['Дауыс естілмеді. Микрофонды қайта басып көр.','Речь не слышна. Нажми на микрофон и попробуй ещё раз.','No speech detected. Tap the microphone to try again.'],
  ['Микрофонға рұқсат берілмеді. Браузердің сайт рұқсаттарын тексер.','Доступ к микрофону не разрешён. Проверь разрешения сайта в браузере.','Microphone permission was denied. Check the site permissions in your browser.'],
  ['Микрофон табылмады. Құрылғы баптауларын тексер.','Микрофон не найден. Проверь настройки устройства.','No microphone found. Check your device settings.'],
  ['Дауыс қызметі қолжетімсіз. Пернетақта микрофонын немесе мәтінді пайдалан.','Служба распознавания недоступна. Используй диктовку клавиатуры или введи текст.','Speech recognition is unavailable. Try your keyboard microphone or type instead.'],
  ['Бұл браузер таңдалған тілді тани алмайды. Тілді ауыстыр немесе мәтін енгіз.','Браузер не распознаёт выбранный язык. Смени язык или введи текст.','This browser does not recognize the selected language. Switch languages or type instead.'],
  ['Микрофон HTTPS немесе localhost арқылы ғана жұмыс істейді.','Микрофон работает только через HTTPS или localhost.','Microphone access requires HTTPS or localhost.']
 ];
 const [ready,stopLabel,connecting,listening,retrying,complete,silent,denied,hardware,unavailable,unsupported,insecure]=rows.map(r=>r[0]);
 const copy=(el,key)=>{const i18n=window.SaikesI18n;if(i18n)i18n.setText(el,key);else el.textContent=key;};
 function mount({input,button,status,language,append=false,onCommit=()=>{},limit=300,maxTime=90000}){
  if(!input||!button||!status)return;
  window.SaikesI18n?.add(Object.fromEntries(rows.map(([k,ru,en])=>[k,[ru,en]])));
  const backup=window.SaikesMobileMic?.mount({input,button,status,language,append,onCommit});
  const Speech=window.SpeechRecognition||window.webkitSpeechRecognition;
  let active=null;
  const say=key=>copy(status,key);
  const max=()=>input.maxLength>0?input.maxLength:limit;
  const trim=value=>String(value??'').trim().replace(/\s+/gu,' ');
  const join=(base,tail)=>base+(base&&!/\s$/u.test(base)&&tail?' ':'')+tail;
  const stopTimers=s=>{clearTimeout(s.timer);clearTimeout(s.grace);clearTimeout(s.restart);};
  function show(s,tail='',committed=false){
   const value=(tail?join(s.base,tail):s.base).slice(0,max());
   input.value=value;
   if(committed&&value!==s.committed){s.committed=value;onCommit();}
  }
  function close(s,{abort=false,keep=true,manual=false,quiet=false,message}={}){
   if(active!==s)return;active=null;stopTimers(s);
   button.setAttribute('aria-pressed','false');
   window.SaikesI18n?.setAttr(button,'aria-label',ready);
   if(!window.SaikesI18n)button.setAttribute('aria-label',ready);
   if(!manual){
    const accepted=join(join(s.final,s.cycle||''),keep?s.partial:'');
    if(accepted)show(s,accepted,true);
    else input.value=s.original;
    if(!quiet)say(message??(accepted?complete:silent));
   }
   if(abort)try{s.engine?.abort?.();}catch{}
  }
  function finish(s){
   if(active!==s||s.stopping)return;
   s.stopping=true;clearTimeout(s.restart);
   if(!s.engine){close(s);return;}
   s.grace=setTimeout(()=>close(s,{abort:true}),1400);
   try{s.engine.stop();}catch{close(s,{abort:true});}
  }
  function start(s){
   if(active!==s||s.stopping)return;
   let engine;
   try{engine=new Speech();}catch{close(s,{message:unavailable});return;}
   s.engine=engine;s.partial='';s.cycle='';
   const valid=()=>active===s&&s.engine===engine;
   engine.lang=s.lang;engine.interimResults=true;engine.continuous=true;engine.maxAlternatives=1;
   engine.onstart=()=>{if(valid()&&!s.stopping)say(listening);};
   engine.onresult=event=>{
    if(!valid())return;
    const final=[],partial=[];
    for(const value of Array.from(event.results??[])){
     const phrase=trim(value?.[0]?.transcript);
     if(phrase)(value.isFinal?final:partial).push(phrase);
    }
    s.cycle=final.join(' ');s.partial=partial.join(' ');
    const settled=join(s.final,s.cycle);
    if(settled&&s.partial==='')show(s,settled,true);
    else if(settled||s.partial)show(s,join(settled,s.partial));
    if(input.value.length>=max()&&(settled||s.partial))finish(s);
   };
   const takeFinal=()=>{
    s.final=join(s.final,s.cycle);
    s.cycle='';
   };
   const restart=()=>{
    s.engine=null;
    if(s.stopping||s.restarts>=3){close(s);return;}
    s.restarts++;
    if(s.final||s.partial){s.final=join(s.final,s.partial);s.partial='';show(s,s.final,true);}
    say(retrying);
    s.restart=setTimeout(()=>start(s),280);
   };
   engine.onend=()=>{
    if(!valid())return;
    const hadSpeech=Boolean(s.cycle||s.partial);takeFinal();s.engine=null;
    if(!s.stopping&&hadSpeech){restart();return;}
    close(s);
   };
   engine.onerror=event=>{
    if(!valid())return;
    takeFinal();
    if(event.error==='no-speech'&&!s.stopping&&s.restarts<3){restart();return;}
    const notice=({'not-allowed':denied,'service-not-allowed':unavailable,'audio-capture':hardware,'language-not-supported':unsupported,'no-speech':silent})[event.error]??unavailable;
    close(s,{abort:true,keep:false,message:notice});
    if(event.error!=='no-speech')backup?.show();
   };
   try{engine.start();}catch{close(s,{abort:true,message:unavailable});}
  }
  button.addEventListener('click',()=>{
   if(active){finish(active);return;}
   if(backup?.press())return;
   if(backup?.prefer||(!Speech&&backup)){backup.show();return;}
   if(!window.isSecureContext){say(insecure);return;}
   if(!Speech){input.focus();say(unavailable);return;}
   const s={original:input.value,base:append?input.value:'',committed:input.value,lang:language?.value||'kk-KZ',final:'',partial:'',restarts:0};
   active=s;button.setAttribute('aria-pressed','true');
   if(window.SaikesI18n)window.SaikesI18n.setAttr(button,'aria-label',stopLabel);else button.setAttribute('aria-label',stopLabel);
   say(connecting);
   s.timer=setTimeout(()=>finish(s),maxTime);
   start(s);
  });
  input.addEventListener('input',()=>{if(active)close(active,{abort:true,manual:true});});
  window.addEventListener('pagehide',()=>{if(active)close(active,{abort:true,quiet:true});});
 }
 window.SaikesDictation={mount};
})();
