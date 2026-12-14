<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/layout.php';
require dirname(__DIR__).'/src/support.php';
security_headers();header('Cache-Control: no-store, private');
session();
$u=user();$topics=support_topics($u['role']??'');$question='';$matches=[];$looked=false;$greeting=false;$usedAi=false;$aiAnswer=null;$error='';$tickets=[];
$sent=isset($_SESSION['support_sent'])?(int)$_SESSION['support_sent']:null;
unset($_SESSION['support_sent']);
try{
 if($_SERVER['REQUEST_METHOD']==='POST'){
  support_csrf();
  $question=clean($_POST['question']??'',1400);
  $action=$_POST['action']??'';
  if($action==='lookup'){
   $looked=true;$greeting=support_greeting($question);
   if(!$greeting)$matches=support_local_topics($question,$topics);
   if(!$greeting&&$u&&($_POST['ai_ok']??'')==='1'){
    $lang=choice($_POST['language']??'kk',['kk','ru','en']);
    $predicted=support_ai_topic($question,$topics,(int)$u['id'],$lang);
    if($predicted!==null){$matches=$predicted['topics'];$aiAnswer=$predicted['answer'];$usedAi=true;}
   }
  }elseif($action==='ticket'){
   if(!$u)bad('auth',403);
   if(($_POST['consent']??'')!=='1')bad('consent',422);
   support_rate('ticket|'.$u['id'],8,3600);
   $lang=choice($_POST['language']??'kk',['kk','ru','en']);
   $existing=query("SELECT id FROM support_tickets WHERE user_id=? AND question=? AND created_at > CURRENT_TIMESTAMP - INTERVAL 10 MINUTE ORDER BY id DESC LIMIT 1",[$u['id'],$question])->fetchColumn();
   if(!$existing){
    query('INSERT INTO support_tickets(user_id,question,language) VALUES(?,?,?)',[$u['id'],$question,$lang]);
    $existing=db()->lastInsertId();
   }
   $_SESSION['support_sent']=(int)$existing;
   header('Location: support.php#tickets',true,303);exit;
  }else bad('action',422);
 }
 if($u){
  $before=filter_var($_GET['before']??PHP_INT_MAX,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:PHP_INT_MAX;
  $tickets=query('SELECT id,question,created_at,answer,answered_at FROM support_tickets WHERE user_id=? AND id < ? ORDER BY id DESC LIMIT 21',[$u['id'],$before])->fetchAll();
 }
}catch(Throwable $e){$error=support_error($e);}
support_shell('Қолдау');
?>
<section class="support-hero"><p class="kicker">SÁIKES / HELP CENTER</p><h1><?=st('Сұрағың бар ма?','Чем помочь?','How can we help?')?></h1><p><?=st('Платформа бойынша қысқа нұсқауларды ізде. Көмектеспесе, қолдау қызметіне жеке өтінім қалдыр.','Найди ответ в справке платформы. Если он не подходит, оставь личное обращение в поддержку.','Find an answer in the platform help center. If it does not solve the issue, leave a private support request.')?></p></section>
<div class="support-grid">
<section class="support-panel" aria-labelledby="howto">
<h2 id="howto"><?=st('Жылдам көмек','Чат помощи','Help chat')?></h2>
<p class="support-note"><?=st('Дайын нұсқаулардан ізде. Жауап тек анықтамалықтан көрсетіледі.', 'Ответы берутся только из справки платформы.', 'Answers come only from the help center.')?></p>
<?php if($error):?><p class="support-toast support-danger" role="alert"><?=$error?></p><?php endif?>
<form method="post" action="support.php#howto" class="support-form">
 <?=support_token()?><input type="hidden" name="language" data-support-lang value="kk"><label><?=st('Сұрағың','Твой вопрос','Your question')?><textarea name="question" rows="3" maxlength="1400" required><?=e($question)?></textarea></label>
 <?php if($u&&support_ai_ready()):?><label class="support-check"><input type="checkbox" name="ai_ok" value="1"><span><?=st('OpenAI-ға қысқа сұрақты жіберіп, анықтамалық бойынша жауап алуға келісемін. Жеке дерек жазба.', 'Разрешаю отправить этот короткий вопрос в OpenAI для ответа по справке. Не указывай личные данные.', 'I agree to send this short question to OpenAI for an answer based on the help center. Do not include personal details.')?></span></label><?php endif?>
 <button class="primary" name="action" value="lookup"><?=st('Жіберу','Отправить','Send')?></button>
</form>
<?php if($looked):?><p class="support-question support-message"><?=e($question)?></p><div class="support-answer" role="status">
 <p class="support-assistant-badge">SÁIKES</p>
 <?php if($usedAi):?><p class="support-pill"><?=st('ЖИ анықтамалыққа сүйеніп жауап берді.','ИИ составил ответ на основе справки.','AI answered using the help center.')?></p><p class="support-message"><?=e($aiAnswer)?></p><?php endif?>
 <?php if($greeting):?><p><?=st('Сәлем! Қош келдің. Жұмыс іздеу, түйіндеме, тіркелу немесе вакансия жариялау туралы сұрай аласың.', 'Привет! Чем помочь? Можешь спросить, как найти работу, собрать резюме, зарегистрироваться или разместить вакансию.', 'Hi! How can I help? Ask me how to find work, create a résumé, sign up, or post a job.')?></p>
 <?php elseif(!$matches):?><p><?=st('Анық жауап табылмады. Қаласаң, төменде қолдау қызметіне жібере аласың.', 'Точного ответа нет. Если хочешь, передай вопрос в поддержку ниже.', 'No exact answer found. You can send the question to support below.')?></p><?php else:?>
 <?php foreach($matches as $topic):?><h3><?=st($topic[1],$topic[2],$topic[3])?></h3><?php if(!$usedAi):?><p><?=st($topic[4],$topic[5],$topic[6])?></p><?php endif ?><a href="<?=e($topic[7])?>"><?=st('Бөлімді ашу','Открыть раздел','Open section')?></a><?php endforeach?>
 <?php endif?>
</div><?php endif?>
<details<?=($looked&&!$greeting&&!$matches)?' open':''?>><summary><?=st('Қолдау қызметіне жазу','Написать в поддержку','Contact support')?></summary>
<?php if($u):?>
<p class="support-note"><?=st('Өтінімді тек сен және әкімші көресіңдер. Жауап осы бетте шығады. Құпиясөз, құжат немесе банк деректерін жіберме.','Обращение видят только ты и администратор. Ответ появится на этой странице. Не присылай пароль, документы или данные карты.','Only you and an administrator can see your ticket. The reply appears on this page. Do not include passwords, documents, or card details.')?></p>
<form method="post" action="support.php#howto" class="support-form">
 <?=support_token()?><input type="hidden" name="language" data-support-lang value="kk"><label><?=st('Хабарлама','Сообщение','Message')?><textarea name="question" rows="4" maxlength="1400" required><?=e($question)?></textarea></label>
 <label class="support-check"><input type="checkbox" name="consent" value="1" required><span><?=st('Осы хабарламаны әкімшіге жіберуге келісемін.','Согласен отправить это сообщение администратору.','I agree to send this message to an administrator.')?></span></label>
 <button class="outline" name="action" value="ticket"><?=st('Өтінім жіберу','Отправить обращение','Send support request')?></button>
</form>
<?php else:?><p><?=st('Жеке өтінім жіберу үшін аккаунтқа кір.', 'Войди в аккаунт, чтобы отправить личное обращение.', 'Sign in to send a private request.')?></p><a href="index.php"><?=st('Басты бетке өту','Перейти на главную','Open home')?></a><?php endif?></details>
</section>
<section class="support-panel" aria-labelledby="help-topics"><h2 id="help-topics"><?=st('Жиі қойылатын сұрақтар','Частые вопросы','Frequently asked questions')?></h2>
<?php foreach($topics as $topic):?><details><summary><?=st($topic[1],$topic[2],$topic[3])?></summary><p><?=st($topic[4],$topic[5],$topic[6])?></p><a href="<?=e($topic[7])?>"><?=st('Бөлімді ашу','Открыть раздел','Open section')?></a></details><?php endforeach?>
</section>
</div>
<?php if($u):?><section id="tickets" class="support-panel" aria-labelledby="ticket-list">
<h2 id="ticket-list"><?=st('Менің сұрауларым','Мои обращения','My support requests')?></h2>
<?php if($sent):?><p class="support-toast" role="status"><?=st('Өтінім сақталды','Обращение сохранено','Request saved')?> #<?=e($sent)?></p><?php endif?>
<?php if(!$tickets):?><p class="support-note"><?=st('Бұл бетте өтінім жоқ.','На этой странице нет обращений.','There are no requests on this page.')?></p><?php endif?>
<?php foreach(array_slice($tickets,0,20) as $ticket):?><article class="support-ticket">
<h3>#<?=e($ticket['id'])?> · <span class="support-pill"><?=$ticket['answer']!==null?st('Жауап бар','Есть ответ','Answered'):st('Жауап күтілуде','Ожидает ответа','Awaiting reply')?></span></h3>
<p class="support-message"><?=e($ticket['question'])?></p>
<?php if($ticket['answer']===null && ($waUrl=support_whatsapp_url((int)$ticket['id']))!==null):?><a class="outline" href="<?=e($waUrl)?>" target="_blank" rel="noreferrer noopener"><?=st('WhatsApp-та әкімшіге ескерту','Напомнить администратору в WhatsApp','Notify the admin in WhatsApp')?></a>
<p class="support-note"><?=st('WhatsApp-та «Жіберу» түймесін бас. Хабарламада тек өтінім нөмірі болады.', 'В WhatsApp нажми «Отправить». В сообщении будет только номер обращения, без твоего текста.', 'Press Send in WhatsApp. Only the ticket number is prefilled, not your message.')?></p><?php endif?>
<?php if($ticket['answer']!==null):?><p><strong><?=st('Әкімші жауабы','Ответ администратора','Administrator reply')?></strong></p><p class="support-message"><?=e($ticket['answer'])?></p><?php endif?>
</article><?php endforeach?>
<?php if(count($tickets)>20):?><a class="outline" href="support.php?before=<?=e($tickets[19]['id'])?>#tickets"><?=st('Бұрынғы сұраулар','Более ранние обращения','Older requests')?></a><?php endif?>
</section><?php endif?>
<?php support_end();
