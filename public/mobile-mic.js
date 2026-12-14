'use strict';
(() => {
 const words=[
  ['Сайт микрофоны','Микрофон сайта','Site microphone'],
  ['Дауыс бөлігі мәтінге айналу үшін SÁIKES серверіне жіберіледі. Дауыс файлы сақталмайды.','Для расшифровки фрагмент отправляется на сервер SÁIKES. Аудиофайл не сохраняется.','Speech segments are sent to the SÁIKES server for transcription. Audio files are not retained.'],
  ['Жазуды бастау','Начать запись','Start recording'],
  ['Тоқтату','Остановить','Stop'],
  ['Тыңдап тұрмын. Бірнеше сөз айта бер.','Слушаю. Скажи несколько слов.','Listening. Say a few words.'],
  ['Дауыс мәтінге айналып жатыр…','Преобразую речь в текст…','Turning speech into text…'],
  ['Мәтінді тексеріп, қажет болса өңде.','Проверь и при необходимости исправь текст.','Review the text and make any edits.'],
  ['Дауыс естілмеді. Микрофонға жақын сөйлеп көр.','Речь не слышна. Попробуй говорить ближе к микрофону.','No speech detected. Try talking closer to the microphone.'],
  ['Микрофонға рұқсат жоқ. Сайтты Safari-де ашып, сайт баптауларынан микрофонға рұқсат бер.','Микрофон не разрешён. Открой сайт в Safari и разреши микрофон в настройках сайта.','Microphone permission is blocked. Open the site in Safari and allow the microphone in Website Settings.'],
  ['Микрофонды ашу мүмкін болмады. Бұл сайтты браузердің жеке бетінде ашып көр.','Не удалось открыть микрофон. Открой сайт в отдельной вкладке браузера.','Could not open the microphone. Open this site in its own browser tab.'],
  ['Дауыс қызметі қазір бос емес. Біраздан соң тағы көр.','Служба распознавания занята. Попробуй чуть позже.','The transcription service is busy. Try again in a moment.'],
  ['Дауыс мәтінге айналмады. Қайта жазып көр.','Не удалось распознать речь. Попробуй ещё раз.','Transcription failed. Try recording again.']
 ];
 const [title,privacy,start,stop,listening,working,done,silent,denied,unavailable,busy,error]=words.map(x=>x[0]);
 const tx=(node,key)=>{if(window.SaikesI18n)window.SaikesI18n.setText(node,key);else node.textContent=key;};
 const apple=/iPhone|iPad|iPod/i.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
 function wav(data,rate){
  const skip=rate/16000,n=Math.floor(data.length/skip);
  const b=new ArrayBuffer(44+n*2),w=new DataView(b);
  const str=(pos,txt)=>[...txt].forEach((x,i)=>w.setUint8(pos+i,x.charCodeAt(0)));
  str(0,'RIFF');w.setUint32(4,36+n*2,true);str(8,'WAVEfmt ');w.setUint32(16,16,true);
  w.setUint16(20,1,true);w.setUint16(22,1,true);w.setUint32(24,16000,true);w.setUint32(28,32000,true);
  w.setUint16(32,2,true);w.setUint16(34,16,true);str(36,'data');w.setUint32(40,n*2,true);
  for(let i=0;i<n;i++){
   const first=Math.floor(i*skip),last=Math.max(first+1,Math.floor((i+1)*skip));let sum=0;
   for(let j=first;j<last;j++)sum+=data[j]||0;
   w.setInt16(44+2*i,Math.max(-32767,Math.min(32767,sum/(last-first)*32767)),true);
  }
  return b;
 }
 function mount({input,button,status,language,append=false,onCommit=()=>{}}){
  const Context=window.AudioContext||window.webkitAudioContext;
  if(!Context||!navigator.mediaDevices?.getUserMedia||!window.isSecureContext)return null;
  window.SaikesI18n?.add(Object.fromEntries(words.map(([k,ru,en])=>[k,[ru,en]])));
  const panel=document.createElement('div'),note=document.createElement('p'),action=document.createElement('button');
  panel.className='voice-phone';panel.hidden=true;
  action.className='outline';action.type='button';action.dataset.phoneMic='1';
  const details=document.createElement('details'),summary=document.createElement('summary');
  window.SaikesI18n?.add({'Құпиялылық':['Конфиденциальность','Privacy']});
  tx(summary,'Құпиялылық');tx(note,privacy);tx(action,start);
  details.append(summary,note);panel.append(action,details);status.before(panel);
  const say=key=>tx(status,key);
  let active=null;
  const lang=()=>['kk','ru','en'].includes(language?.value?.slice(0,2))?language.value.slice(0,2):'kk';
  const limit=()=>input.maxLength>0?input.maxLength:(append?5000:300);
  function dispose(s){
   clearTimeout(s.timer);s.node?.disconnect();s.source?.disconnect();s.mute?.disconnect();
   s.stream?.getTracks().forEach(track=>track.stop());s.context?.close().catch(()=>{});
  }
  function reset(s,msg){
   if(active!==s)return;active=null;dispose(s);s.cancel.abort();
   button.setAttribute('aria-pressed','false');tx(action,start);action.disabled=false;if(msg===done){panel.hidden=true;status.textContent='';}else say(msg);
  }
  function end(s){
   if(active!==s||s.ending)return;
   s.ending=true;dispose(s);button.setAttribute('aria-pressed','false');action.disabled=true;
   if(s.count>=s.rate*.55&&s.voice)send(s);
   if(s.pending===0)reset(s,s.failure??(s.transcript?done:silent));else say(working);
  }
  function send(s){
   const {count,parts,rate}=s;s.parts=[];s.count=0;s.voice=false;s.quiet=0;
   if(s.pending>=3){s.failure=busy;end(s);return;}
   const pcm=new Float32Array(count);let off=0;
   for(const part of parts){pcm.set(part,off);off+=part.length;}
   s.pending++;
   s.queue=s.queue.then(async()=>{
    if(active!==s)return;
    const res=await fetch('transcribe.php?lang='+s.lang,{method:'POST',headers:{'Content-Type':'audio/wav','X-CSRF-Token':await s.token},body:wav(pcm,rate),signal:s.cancel.signal,cache:'no-store'});
    if(!res.ok){s.failure=res.status===429?busy:error;end(s);return;}
    const value=(await res.json()).text?.trim();
    if(active!==s||!value)return;
    const prefix=s.transcript||(append?s.before:'');
    s.transcript=(prefix+(prefix&&!/\s$/u.test(prefix)?' ':'')+value).slice(0,limit());
    input.value=s.transcript;onCommit();
    if(input.value.length>=limit())end(s);
   }).catch(()=>{if(active===s){s.failure=error;end(s);}}).finally(()=>{
    s.pending--;
    if(active===s&&s.ending&&s.pending===0)reset(s,s.failure??(s.transcript?done:silent));
   });
  }
  action.onclick=async()=>{
   if(active){end(active);return;}
   const s={before:input.value,lang:lang(),parts:[],count:0,voice:false,quiet:0,pending:0,queue:Promise.resolve(),cancel:new AbortController()};
   active=s;tx(action,stop);button.setAttribute('aria-pressed','true');
   try{
    s.context=new Context();
    const ready=s.context.resume();
    const pendingStream=navigator.mediaDevices.getUserMedia({audio:true,video:false});
    s.token=fetch('api.php?action=bootstrap',{cache:'no-store',signal:s.cancel.signal}).then(async r=>{const j=await r.json();if(!r.ok||!j.token)throw Error();return j.token;});
    s.token.catch(()=>{});
    s.stream=await pendingStream;
    if(active!==s||s.ending){s.stream.getTracks().forEach(t=>t.stop());return;}
    await ready;
    if(active!==s||s.ending)return;
    s.rate=s.context.sampleRate;
    s.source=s.context.createMediaStreamSource(s.stream);
    s.node=s.context.createScriptProcessor(2048,1,1);
    s.mute=s.context.createGain();s.mute.gain.value=0;
    s.source.connect(s.node);s.node.connect(s.mute);s.mute.connect(s.context.destination);
    s.node.onaudioprocess=e=>{
     if(active!==s||s.ending)return;
     const values=new Float32Array(e.inputBuffer.getChannelData(0));
     let energy=0;for(const x of values)energy+=x*x;
     const speech=Math.sqrt(energy/values.length)>.008;
     if(!s.voice&&!speech){s.parts=[values];s.count=values.length;return;}
     s.parts.push(values);s.count+=values.length;
     s.voice=s.voice||speech;s.quiet=speech?0:s.quiet+values.length;
     if((s.count>s.rate*1.2&&s.quiet>s.rate*.55)||s.count>=s.rate*7.5){send(s);say(listening);}
    };
    say(listening);s.timer=setTimeout(()=>end(s),45000);
   }catch(e){if(active===s)reset(s,e?.name==='NotAllowedError'&&apple?denied:unavailable);}
  };
  input.addEventListener('input',()=>{if(active)reset(active,done);});
  window.addEventListener('pagehide',()=>{if(active)reset(active,done);});
  return {prefer:apple,show(){panel.hidden=false;tx(action,start);return true;},press(){if(active){end(active);return true;}return false;}};
 }
 window.SaikesMobileMic={mount};
})();
