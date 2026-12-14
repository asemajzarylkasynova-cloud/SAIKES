<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/layout.php';
require dirname(__DIR__).'/src/support.php';
security_headers();
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow, noarchive');
admin_session();
$admin=null;$error='';$tickets=[];$jobs=[];$queueCount=0;$hiddenCount=0;
$q=is_string($_GET['q']??null)?mb_substr(trim($_GET['q']),0,95):'';
$flash=$_SESSION['flash']??null;unset($_SESSION['flash']);
try {
 if(isset($_SESSION['admin'])){
  $admin=query('SELECT id FROM admins WHERE id=?',[(int)$_SESSION['admin']])->fetchColumn()?:null;
  if($admin===null){$_SESSION=[];session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));}
  else $_SESSION['touched']=time();
 }
 if($_SERVER['REQUEST_METHOD']==='POST'){
  support_csrf();
  $action=$_POST['action']??'';
  if($action==='login'&&$admin===null){
   support_rate('admin-login|'.($_SERVER['REMOTE_ADDR']??'unknown'),12,900);
   $mail=strtolower(clean($_POST['email']??'',180));$password=$_POST['password']??'';
   if(!filter_var($mail,FILTER_VALIDATE_EMAIL)||!is_string($password)||strlen($password)>72||str_contains($password,"\0"))bad('credentials',401);
   $record=query('SELECT id,password_hash FROM admins WHERE email=?',[$mail])->fetch();
   if(!password_verify($password,$record['password_hash']??'$2y$12$L3S5wlieJ0AzRoJqiSPEYeR6j.gbxwtgw6z0FtBKMGK/o2QU8C8Ou')||!$record)bad('credentials',401);
   if(password_needs_rehash($record['password_hash'],PASSWORD_DEFAULT))query('UPDATE admins SET password_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$record['id']]);
   session_regenerate_id(true);
   $_SESSION=['admin'=>(int)$record['id'],'csrf'=>bin2hex(random_bytes(32)),'touched'=>time(),'signed_in_at'=>time()];
   header('Location: admin.php',true,303);exit;
  }
  if($admin===null)bad('auth',403);
  if($action==='logout'){
   $_SESSION=[];session_regenerate_id(true);
   header('Location: admin.php',true,303);exit;
  }
  if($action==='answer'){
   $id=intRange($_POST['id']??'',1,PHP_INT_MAX);$reply=clean($_POST['answer']??'',2000);
   if(query('UPDATE support_tickets SET answer=?, answered_at=CURRENT_TIMESTAMP, answered_by=? WHERE id=? AND answer IS NULL',[$reply,$admin,$id])->rowCount()!==1)bad('already answered',409);
   $_SESSION['flash']='answer';
   header('Location: admin.php#admin-tickets',true,303);exit;
  }
  if($action==='hide'||$action==='restore'){
   $id=job_id($_POST['id']??null);
   if(!query('SELECT id FROM jobs WHERE id=?',[$id])->fetchColumn())bad('job',404);
   if($action==='hide'){
    $reason=clean($_POST['reason']??'',280);
    query('INSERT INTO job_moderation(job_id,hidden_by,reason) VALUES (?,?,?) ON DUPLICATE KEY UPDATE hidden_by=?,reason=?,hidden_at=CURRENT_TIMESTAMP',[$id,$admin,$reason,$admin,$reason]);
   }else query('DELETE FROM job_moderation WHERE job_id=?',[$id]);
   $_SESSION['flash']=$action;
   header('Location: admin.php'.(!empty($_POST['q'])&&is_string($_POST['q'])?'?q='.rawurlencode(mb_substr($_POST['q'],0,95)):'').'#admin-jobs',true,303);exit;
  }
  bad('action',422);
 }
 if($admin!==null){
  $queueCount=(int)query('SELECT COUNT(*) FROM support_tickets WHERE answer IS NULL')->fetchColumn();
  $hiddenCount=(int)query('SELECT COUNT(*) FROM job_moderation')->fetchColumn();
  $tickets=query('SELECT t.id,t.question,t.language,t.created_at,u.role FROM support_tickets t JOIN users u ON u.id=t.user_id WHERE t.answer IS NULL ORDER BY t.id LIMIT 25')->fetchAll();
  $condition='';$params=[];
  if($q!==''){
   $needle='%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
   $condition=" WHERE (j.title LIKE ? ESCAPE '!' OR j.company LIKE ? ESCAPE '!' OR j.id = ?)";
   $params=[$needle,$needle,$q];
  }
  $jobs=query('SELECT j.id,j.title,j.company,j.city,m.reason FROM jobs j LEFT JOIN job_moderation m ON m.job_id=j.id'.$condition.' ORDER BY m.hidden_at DESC,j.created_at DESC,j.id LIMIT 25',$params)->fetchAll();
 }
}catch(Throwable $e){$error=support_error($e);}
support_shell('Әкімші',true);
?>
<section class="support-hero"><p class="kicker">SÁIKES / ADMIN</p><h1><?=st('Әкімші панелі','Панель администратора','Admin workspace')?></h1>
<p><?=st('Қолдау сұрауларына жауап беру және вакансияларды модерациялау.','Ответы на обращения и модерация вакансий.','Reply to support requests and moderate job postings.')?></p></section>
<?php if($error):?><p class="support-toast support-danger" role="alert"><?=$error?></p><?php endif?>
<?php if($admin===null):?>
<section class="support-panel"><h2><?=st('Жеке кіру','Отдельный вход','Separate sign-in')?></h2>
<p class="support-note"><?=st('Тек әкімшіге арналған. Кәдімгі аккаунтпен мұнда кіруге болмайды.', 'Только для администраторов. Обычный аккаунт здесь не подойдёт.', 'Admins only. Regular user accounts cannot sign in here.')?></p>
<form action="admin.php" method="post" class="support-form">
 <?=support_token()?><label><?=st('Электрондық пошта','Электронная почта','Email address')?><input required name="email" type="email" maxlength="180" autocomplete="username"></label>
 <label><?=st('Құпиясөз','Пароль','Password')?><input required name="password" type="password" maxlength="72" autocomplete="current-password"></label>
 <button class="primary" type="submit" name="action" value="login"><?=st('Кіру','Войти','Sign in')?></button>
</form></section>
<?php else:?>
<div class="support-admin-stats"><a href="#admin-tickets"><strong><?=e($queueCount)?></strong><?=st('Жауап күткен өтінім','Обращения без ответа','Pending support requests')?></a><a href="#admin-jobs"><strong><?=e($hiddenCount)?></strong><?=st('Жасырылған вакансия','Скрытые вакансии','Hidden vacancies')?></a></div>
<div class="support-tabs"><a class="outline" href="#admin-tickets"><?=st('Өтінімдер','Обращения','Support requests')?></a><a class="outline" href="#admin-jobs"><?=st('Модерация','Модерация','Moderation')?></a>
<form method="post" action="admin.php"><?=support_token()?><button class="outline" name="action" value="logout"><?=st('Шығу','Выйти','Sign out')?></button></form></div>
<section class="support-panel" id="admin-tickets"><h2><?=st('Жауап күткен өтінімдер','Обращения без ответа','Pending requests')?></h2>
<?php if($flash==='answer'):?><p class="support-toast" role="status"><?=st('Жауап сақталды.','Ответ сохранён.','Reply saved.')?></p><?php endif?>
<?php if(!$tickets):?><p class="support-note"><?=st('Кезек бос.','Очередь пуста.','The queue is empty.')?></p><?php endif?>
<?php foreach($tickets as $ticket):?><article class="support-ticket"><h3>#<?=e($ticket['id'])?> · <?=strtoupper(e($ticket['language']))?> · <?=$ticket['role']==='employer'?st('Жұмыс беруші','Работодатель','Employer'):st('Ізденуші','Соискатель','Job seeker')?></h3><p class="support-message"><?=e($ticket['question'])?></p>
<form class="support-form" method="post" action="admin.php#admin-tickets"><?=support_token()?><input type="hidden" name="id" value="<?=e($ticket['id'])?>">
<label><?=st('Жауап','Ответ','Reply')?><textarea name="answer" rows="3" maxlength="2000" required></textarea></label>
<button class="primary" name="action" value="answer"><?=st('Жауап жіберу','Отправить ответ','Send reply')?></button></form></article><?php endforeach?>
</section>
<section class="support-panel" id="admin-jobs"><h2><?=st('Вакансия модерациясы','Модерация вакансий','Job moderation')?></h2>
<p class="support-note"><?=st('Жасыру вакансияны іздеуден алып тастайды, бірақ бар өтінімдерді жоймайды.','Скрытие убирает вакансию из поиска, но сохраняет уже полученные отклики.','Hiding a job removes it from public search without deleting existing applications.')?></p>
<?php if(in_array($flash,['hide','restore'],true)):?><p class="support-toast" role="status"><?=$flash==='hide'?st('Вакансия жасырылды.','Вакансия скрыта.','Job hidden.'):st('Вакансия қайта көрсетілді.','Вакансия снова видна.','Job restored.')?></p><?php endif?>
<form class="support-form" method="get" action="admin.php#admin-jobs"><label><?=st('Атауы, компания немесе ID','Название, компания или ID','Title, company or ID')?><input name="q" type="search" maxlength="95" value="<?=e($q)?>"></label><button class="outline"><?=st('Іздеу','Поиск','Search')?></button></form>
<?php if(!$jobs):?><p class="support-note"><?=st('Вакансия табылмады.','Вакансии не найдены.','No jobs found.')?></p><?php endif?>
<?php foreach($jobs as $job):?><article class="support-ticket support-jobline"><div>
<h3><?=e($job['title'])?></h3><p><?=e($job['company'])?> · <?=e($job['city'])?></p>
<span class="support-pill"><?=$job['reason']!==null?st('Жасырылған','Скрыта','Hidden'):st('Жарияланған','Видна','Visible')?></span>
</div><form class="support-form" method="post" action="admin.php#admin-jobs"><?=support_token()?><input type="hidden" name="id" value="<?=e($job['id'])?>"><input type="hidden" name="q" value="<?=e($q)?>">
<?php if($job['reason']!==null):?><p class="support-message"><?=e($job['reason'])?></p><button class="outline" name="action" value="restore"><?=st('Қайта көрсету','Вернуть в поиск','Restore to search')?></button>
<?php else:?><label><?=st('Жасыру себебі','Причина скрытия','Reason to hide')?><input name="reason" maxlength="280" required></label><button class="outline" name="action" value="hide"><?=st('Жасыру','Скрыть','Hide job')?></button><?php endif?>
</form></article><?php endforeach?>
</section>
<?php endif; support_end();
