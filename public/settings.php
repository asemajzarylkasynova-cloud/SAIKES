<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/layout.php';
security_headers();
session();
header('Cache-Control: private, no-store');
if(!user()){ header('Location: index.php?account=1',true,303);exit; }
$u=account();$uid=$u['id'];$action=$_GET['photo']??'';
if($_SERVER['REQUEST_METHOD']==='GET'&&$action==='1'){
 $image=query('SELECT mime,bytes FROM profile_photos WHERE user_id=?',[$uid])->fetch();
 if(!$image||!in_array($image['mime'],['image/jpeg','image/png','image/webp'],true)){http_response_code(404);exit;}
 header('Content-Type: '.$image['mime']);header('Content-Length: '.strlen($image['bytes']));header('Cross-Origin-Resource-Policy: same-origin');echo $image['bytes'];exit;
}
$error='';
try{
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf']))bad('Сессия жаңарды. Бетті қайта жүкте.',403);
  $intent=choice($_POST['intent']??'',['save','upload','remove','logout']);
  if($intent==='logout'){
   // Disable the signed-in user's browser token as well when this particular endpoint is supplied.
   $endpoint=$_POST['endpoint']??null;
   if(is_string($endpoint)&&strlen($endpoint)<=2048)query('DELETE FROM push_subscriptions WHERE user_id=? AND endpoint_hash=?',[$uid,hash('sha256',$endpoint)]);
   $_SESSION=[];session_regenerate_id(true);header('Location: index.php',true,303);exit;
  }
  if($intent==='upload'){
   $file=$_FILES['photo']??null;
   if(!is_array($file)||($file['error']??null)!==UPLOAD_ERR_OK||!is_string($file['tmp_name']??null)||!is_uploaded_file($file['tmp_name'])||($file['size']??0)>1572864)bad('JPEG, PNG немесе WebP суретін таңда. Шегі 1,5 МБ.');
   $im=@getimagesize($file['tmp_name']);$bytes=file_get_contents($file['tmp_name']);
   if(!$im||!is_string($bytes)||strlen($bytes)>1572864||$im[0]<1||$im[1]<1||$im[0]>4096||$im[1]>4096||!in_array($im['mime'],['image/jpeg','image/png','image/webp'],true))bad('JPEG, PNG немесе WebP суретін таңда. Шегі 1,5 МБ.');
   $mime=$im['mime'];
   $verify=new finfo(FILEINFO_MIME_TYPE);
   if($verify->buffer($bytes)!==$mime)bad('JPEG, PNG немесе WebP суретін таңда. Шегі 1,5 МБ.');
   query('INSERT INTO profile_photos(user_id,mime,bytes) VALUES(?,?,?) ON DUPLICATE KEY UPDATE mime=?,bytes=?',[$uid,$mime,$bytes,$mime,$bytes]);
  }
  if($intent==='remove')query('DELETE FROM profile_photos WHERE user_id=?',[$uid]);
  if($intent==='save'){
   $given=clean($_POST['name']??null,38);$family=clean($_POST['surname']??null,38);$city=choice($_POST['city']??null,CITIES);
   $company=$u['role']==='employer'?clean($_POST['company']??null,54):null;
   $industry=$u['role']==='employer'?clean($_POST['industry']??null,100):null;
   atomic(function()use($uid,$given,$family,$city,$company,$industry){
    query('UPDATE users SET name=? WHERE id=?',[$given.' '.$family,$uid]);
    query('INSERT INTO account_details(user_id,given_name,surname,city,company,industry) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE given_name=?,surname=?,city=?,company=?,industry=?',[$uid,$given,$family,$city,$company,$industry,$given,$family,$city,$company,$industry]);
   });
   $_SESSION['user']['name']=$given.' '.$family;
  }
  header('Location: settings.php?saved=1',true,303);exit;
 }
}catch(DomainException $err){$error=$err->getMessage();http_response_code($err->getCode()?:422);}
catch(Throwable $err){error_log('SÁIKES settings: '.$err::class);$error='Сервермен байланыс үзілді. Кейін қайта көр.';http_response_code(503);}
$detail=query('SELECT given_name,surname,city,company,industry FROM account_details WHERE user_id=?',[$uid])->fetch();
$hasPhoto=(bool)query('SELECT 1 FROM profile_photos WHERE user_id=?',[$uid])->fetchColumn();
$csrf=e($_SESSION['csrf']);
page_header('Баптаулар');
?>
<script defer src="settings.js"></script>
<section class="view secondary"><div class="section-title"><div><p class="kicker">SÁIKES / АККАУНТ</p><h1>Баптаулар</h1><p class="muted">Профильді жаңарт немесе аккаунттан шық.</p></div><a class="outline" href="<?= $u['role']==='employer'?'index.php#employer':'index.php#candidate' ?>">Кабинетке оралу</a></div>
<?php if($error!==''):?><p class="form-error" role="alert"><?=e($error)?></p><?php elseif(($_GET['saved']??'')==='1'):?><p class="info" role="status">Өзгерістер сақталды.</p><?php endif ?>
<div class="settings-grid"><section class="profile-card">
<h2>Профиль суреті</h2><div class="settings-photo"><?php if($hasPhoto):?><img src="settings.php?photo=1" alt="Профиль суреті" width="120" height="120"><?php else:?><span aria-hidden="true"><?=e(mb_substr($u['name'],0,1))?></span><?php endif ?></div>
<p class="muted">Бұл суретті тек өзің көресің.</p>
<form class="editor-form" action="settings.php" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="intent" value="upload"><label class="full">Сурет файлы<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label><button class="primary full" type="submit">Суретті жүктеу</button></form>
<?php if($hasPhoto):?><form action="settings.php" method="post" class="settings-aux"><input type="hidden" name="csrf" value="<?=$csrf?>"><button class="outline danger" type="submit" name="intent" value="remove">Суретті өшіру</button></form><?php endif ?>
</section><section class="profile-card"><h2>Жеке деректер</h2>
<p class="muted" data-no-i18n><?=e($u['email'])?></p>
<form class="editor-form" action="settings.php" method="post"><input type="hidden" name="csrf" value="<?=$csrf?>"><label>Атың<input name="name" required maxlength="38" value="<?=e($detail['given_name']??mb_substr(explode(' ',$u['name'])[0],0,38))?>"></label><label>Тегің<input name="surname" required maxlength="38" value="<?=e($detail['surname']??'')?>"></label>
<label class="full">Қала<select name="city"><?php foreach(CITIES as $city):?><option value="<?=e($city)?>"<?=($detail['city']??'')===$city?' selected':''?>><?=e($city)?></option><?php endforeach ?></select></label>
<?php if($u['role']==='employer'):?><label>Компания<input name="company" maxlength="54" required value="<?=e($detail['company']??'')?>"></label><label>Компанияның қызмет саласы<input name="industry" maxlength="100" required value="<?=e($detail['industry']??'')?>"></label><?php endif ?>
<button class="primary full" type="submit" name="intent" value="save">Сақтау</button></form>
<form class="settings-aux" action="settings.php" method="post" id="settings-logout"><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="endpoint"><input type="hidden" name="intent" value="logout"><button class="outline danger" type="submit">Аккаунттан шығу</button></form>
</section></div></section>
<?php page_footer(); ?>
