<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/layout.php';
security_headers();
session();
header('Cache-Control: private, no-store');
if(!user()){header('Location: index.php?account=1',true,303);exit;}
$u=account();$uid=(int)$u['id'];$hr=$u['role']==='employer';
$zone=new DateTimeZone('Asia/Almaty');$utc=new DateTimeZone('UTC');$now=new DateTimeImmutable('now',$zone);
$method=$_SERVER['REQUEST_METHOD']??'GET';
if(!in_array($method,['GET','POST','HEAD'],true)){header('Allow: GET, HEAD, POST');http_response_code(405);exit;}
function iv_date(mixed $v, string $format, DateTimeZone $zone): ?DateTimeImmutable {
 if(!is_string($v)||strlen($v)>20)return null;
 $date=DateTimeImmutable::createFromFormat('!'.$format,$v,$zone);
 return $date&&$date->format($format)===$v?$date:null;
}
function iv_href(DateTimeImmutable $day): string {return 'interviews.php?day='.$day->format('Y-m-d');}
function iv_zoom(mixed $value): ?string {
 if(!is_string($value)||strlen($value)>1200)bad('Zoom шақыру сілтемесін тексер.');
 $value=trim($value);
 if($value==='')return null;
 $url=parse_url($value);
 if(!filter_var($value,FILTER_VALIDATE_URL)||preg_match('/[[:space:][:cntrl:]\\\\]/',$value)||!$url)bad('Zoom шақыру сілтемесін тексер.');
 $host=strtolower($url['host']??'');
 $path=$url['path']??'';
 if(strtolower($url['scheme']??'')!=='https'||isset($url['user'])||isset($url['pass'])||isset($url['fragment'])
 ||($url['port']??443)!==443||!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*zoom\.us$/D',$host)
 ||!preg_match('~^/(?:j/[0-9]{9,12}|my/[a-zA-Z0-9][a-zA-Z0-9._-]{0,89}|w/[0-9]{9,12}|wc/(?:join/)?[0-9]{9,12}(?:/join)?)/?$~D',$path))bad('Zoom шақыру сілтемесін тексер.');
 return $value;
}
$focusId=filter_var($_GET['application']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
$day=iv_date($_GET['day']??null,'Y-m-d',$zone);
if(!$day&&$focusId&&$method!=='POST'){
 try{
  $participant=$hr?'j.owner':'a.candidate';
  $start=query('SELECT i.starts_at_utc FROM interviews i JOIN applications a ON a.id=i.application_id JOIN jobs j ON j.id=a.job_id WHERE i.application_id=? AND '.$participant.'=?',[$focusId,$uid])->fetchColumn();
  if($start)$day=(new DateTimeImmutable($start,$utc))->setTimezone($zone);
 }catch(Throwable){}
}
$day??=$now;
if((int)$day->format('Y')<2000||(int)$day->format('Y')>2099)$day=$now;
$day=$day->setTime(0,0);
$week=$day->modify('monday this week')->setTime(0,0);
$end=$week->modify('+7 days');
$types=['online'=>'Онлайн','onsite'=>'Кездесу','phone'=>'Қоңырау'];
$durations=[15,30,45,60,90];$error='';
if($method==='POST'){
 try{
  if(!$hr)bad('Бұл әрекетке рұқсат жоқ.',403);
  if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf']))bad('Сессия жаңарды. Бетті қайта жүкте.',403);
  $intent=choice($_POST['intent']??null,['schedule','cancel']);
  $application=intRange($_POST['application']??null,1,PHP_INT_MAX);
  $date=null;$type=null;$duration=null;$details='';$zoom=null;
  if($intent==='schedule'){
   $date=iv_date($_POST['starts']??null,'Y-m-d\TH:i',$zone);
   if(!$date||$date<=$now||$date>$now->modify('+1 year'))bad('Сұхбат уақытын алдағы бір жыл ішінен таңда.');
   $selectedType=choice($_POST['meeting_type']??null,[...array_keys($types),'zoom']);
   $type=$selectedType==='zoom'?'online':$selectedType;
   if($selectedType==='zoom'){$zoom=iv_zoom($_POST['zoom_url']??'');if($zoom===null)bad('Zoom шақыру сілтемесін енгіз.');}
   $duration=intRange($_POST['duration']??null,15,90);
   if(!in_array($duration,$durations,true))bad('Сұхбат ұзақтығын тізімнен таңда.');
   $details=clean($_POST['details']??'',460,true);
  }
  $lock='saikes-iv-'.substr(hash('sha256',db()->query('SELECT DATABASE()')->fetchColumn().':'.$uid),0,44);
  if((int)query('SELECT GET_LOCK(?,5)',[$lock])->fetchColumn()!==1)bad('Сервермен байланыс үзілді. Кейін қайта көр.',503);
  try{
   atomic(function()use($uid,$intent,$application,$date,$duration,$type,$details,$zoom,$utc){
    $record=query('SELECT a.id,a.status,a.candidate,j.title,j.is_sample,(h.job_id IS NOT NULL) AS moderated FROM applications a JOIN jobs j ON j.id=a.job_id LEFT JOIN job_moderation h ON h.job_id=j.id WHERE a.id=? AND j.owner=? FOR UPDATE',[$application,$uid])->fetch();
    if(!$record)bad('Өтінім табылмады.',404);
    if($intent==='cancel'){
     if(!query('UPDATE interviews SET cancelled_at_utc=UTC_TIMESTAMP(),updated_at_utc=UTC_TIMESTAMP() WHERE application_id=? AND cancelled_at_utc IS NULL AND starts_at_utc>UTC_TIMESTAMP()',[$application])->rowCount())bad('Болашақтағы белсенді сұхбат табылмады.',404);
     query('INSERT INTO notifications(user_id,application_id,job_title,new_status) VALUES(?,?,?,7)',[$record['candidate'],$application,$record['title']]);
     return;
    }
    if((int)$record['status']===3||$record['moderated']||$record['is_sample'])bad('Бұл өтінімге сұхбат жоспарлау мүмкін емес.',422);
    $start=$date->setTimezone($utc)->format('Y-m-d H:i:s');
    $end=$date->modify('+'.$duration.' minutes')->setTimezone($utc)->format('Y-m-d H:i:s');
    $previous=query('SELECT i.starts_at_utc,i.duration_minutes,i.meeting_type,i.details,i.cancelled_at_utc,z.join_url FROM interviews i LEFT JOIN interview_zoom_links z ON z.application_id=i.application_id WHERE i.application_id=?',[$application])->fetch();
    if($previous&&$previous['starts_at_utc']===$start&&(int)$previous['duration_minutes']===$duration&&$previous['meeting_type']===$type&&$previous['details']===$details&&$previous['join_url']===$zoom&&$previous['cancelled_at_utc']===null)return;
    $conflict=query('SELECT 1 FROM interviews i JOIN applications a ON a.id=i.application_id JOIN jobs j ON j.id=a.job_id WHERE j.owner=? AND i.application_id<>? AND i.cancelled_at_utc IS NULL AND i.starts_at_utc<? AND TIMESTAMPADD(MINUTE,i.duration_minutes,i.starts_at_utc)>? LIMIT 1',[$uid,$application,$end,$start])->fetchColumn();
    if($conflict)bad('Бұл уақытта басқа сұхбат бар. Басқа уақыт таңда.');
    query('INSERT INTO interviews(application_id,starts_at_utc,duration_minutes,meeting_type,details,updated_at_utc) VALUES(?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE starts_at_utc=?,duration_minutes=?,meeting_type=?,details=?,cancelled_at_utc=NULL,updated_at_utc=UTC_TIMESTAMP()',[$application,$start,$duration,$type,$details,$start,$duration,$type,$details]);
    if($zoom!==null||($previous&&$previous['join_url']!==null))query('INSERT INTO interview_zoom_links(application_id,join_url) VALUES(?,?) ON DUPLICATE KEY UPDATE join_url=?',[$application,$zoom,$zoom]);
    query('INSERT INTO notifications(user_id,application_id,job_title,new_status) VALUES(?,?,?,6)',[$record['candidate'],$application,$record['title']]);
   });
  }finally{query('SELECT RELEASE_LOCK(?)',[$lock]);}
  $_SESSION['interview_notice']=$intent==='cancel'?'Сұхбат тоқтатылды.':'Сұхбат күнтізбеге сақталды.';
  header('Location: '.iv_href($date??$day),true,303);exit;
 }catch(DomainException $ex){$error=$ex->getMessage();http_response_code($ex->getCode()?:422);}
 catch(Throwable $ex){error_log('SÁIKES interviews write: '.$ex::class);$error='Сервермен байланыс үзілді. Кейін қайта көр.';http_response_code(503);}
}
$appointments=[];$options=[];$chosen=null;$unavailable=false;
try{
 $where=$hr?'j.owner=?':'a.candidate=?';
 $base=' FROM interviews i JOIN applications a ON a.id=i.application_id JOIN jobs j ON j.id=a.job_id JOIN users u ON u.id=a.candidate LEFT JOIN interview_zoom_links z ON z.application_id=i.application_id';
 $rows=query('SELECT i.*,z.join_url,j.title,j.company,u.name'.$base.' WHERE '.$where.' AND i.starts_at_utc>=? AND i.starts_at_utc<? ORDER BY i.starts_at_utc,i.application_id',[$uid,$week->setTimezone($utc)->format('Y-m-d H:i:s'),$end->setTimezone($utc)->format('Y-m-d H:i:s')])->fetchAll();
 foreach($rows as $row){$row['local']=(new DateTimeImmutable($row['starts_at_utc'],$utc))->setTimezone($zone);$appointments[$row['local']->format('Y-m-d')][]=$row;}
 if($hr){
  $options=query('SELECT a.id,u.name,j.title FROM applications a JOIN jobs j ON j.id=a.job_id JOIN users u ON u.id=a.candidate WHERE j.owner=? AND a.status<>3 AND j.is_sample=0 AND NOT EXISTS (SELECT 1 FROM job_moderation h WHERE h.job_id=j.id) ORDER BY a.created_at DESC,a.id DESC LIMIT 300',[$uid])->fetchAll();
  if($focusId)$chosen=query('SELECT i.*,z.join_url'.$base.' WHERE j.owner=? AND i.application_id=?',[$uid,$focusId])->fetch()?:null;
 }
}catch(Throwable $ex){error_log('SÁIKES interviews read: '.$ex::class);$unavailable=true;http_response_code(503);}
$csrf=e($_SESSION['csrf']);$notice=$_SESSION['interview_notice']??'';unset($_SESSION['interview_notice']);
$month=$day->modify('first day of this month');$grid=$month->modify('monday this week');
$fromLocal=$chosen?(new DateTimeImmutable($chosen['starts_at_utc'],$utc))->setTimezone($zone):null;
$slotHour=filter_var($_GET['slot']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>23]]);
$chosenSlot=$slotHour===false?null:$day->setTime($slotHour,0);
$startDefault=$fromLocal?->format('Y-m-d\TH:i')??(($day>$now)?$day:$now->modify('+1 day'))->format('Y-m-d').'T10:00';
if(!$fromLocal&&$chosenSlot&&$chosenSlot>$now&&$chosenSlot<=$now->modify('+1 year'))$startDefault=$chosenSlot->format('Y-m-d\TH:i');
$wk=['Дс','Сс','Ср','Бс','Жм','Сб','Жс'];$total=array_sum(array_map('count',$appointments));
function iv_card(array $iv,bool $hr,DateTimeImmutable $now,DateTimeImmutable $day,array $types,int $focusId,string $csrf): void {
 $cancelled=$iv['cancelled_at_utc']!==null;$id=(int)$iv['application_id']; ?>
     <article class="iv-event<?= $cancelled?' iv-cancelled':'' ?><?= $id===$focusId?' iv-focused':'' ?>"><time datetime="<?=e($iv['local']->format(DateTimeInterface::ATOM))?>"><?=e($iv['local']->format('H:i'))?></time><span class="iv-end-time" aria-hidden="true">– <?=e($iv['local']->modify('+'.(int)$iv['duration_minutes'].' minutes')->format('H:i'))?></span><strong data-no-i18n><?=e($iv['title'])?></strong><span data-no-i18n><?=e($hr?$iv['name']:$iv['company'])?></span><span><?=e($cancelled?'Тоқтатылды':($iv['join_url']?'Zoom':$types[$iv['meeting_type']]))?> · <?=e($iv['duration_minutes'])?> <span>мин</span></span>
     <?php if(!$cancelled&&$iv['join_url']):?><a class="iv-zoom-join" href="<?=e($iv['join_url'])?>" rel="noreferrer noopener" target="_blank">Zoom-ға қосылу</a><?php endif ?>
     <?php if($iv['details']!==''&&!$cancelled):?><details><summary>Мәліметтер</summary><p data-no-i18n><?=e($iv['details'])?></p></details><?php endif ?>
     <?php if($hr):?><div class="iv-event-actions"><a href="<?=iv_href($day)?>&amp;application=<?=$id?>#iv-form">Өңдеу</a>
     <?php if(!$cancelled&&$iv['local']>$now):?><form action="<?=iv_href($day)?>" method="post"><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="application" value="<?=$id?>"><button type="submit" name="intent" value="cancel">Тоқтату</button></form><?php endif ?></div><?php endif ?>
     </article>
<?php }
page_header('Сұхбат күнтізбесі');
?>
<link rel="stylesheet" href="interviews.css?v=2"><script defer src="interviews.js?v=2"></script>
<section id="iv-page" class="iv-page">
 <div class="iv-intro"><div><p class="kicker">SÁIKES / <span>СҰХБАТ</span></p><h1>Сұхбат күнтізбесі</h1><p class="muted"><?= $hr?'Үміткерлермен кездесу уақытын белгіле және алдағы сұхбаттарды бақыла.':'Жұмыс берушілер белгілеген сұхбаттардың уақыты мен мәліметтерін көр.' ?></p></div><div class="iv-intro-actions"><span class="iv-zone">Астана уақыты · UTC+5</span><?php if($hr&&!$unavailable&&$options): ?><a class="primary" href="#iv-form">Сұхбат жоспарлау</a><?php endif ?></div></div>
 <?php if($error!==''): ?><p class="form-error" role="alert"><?=e($error)?></p><?php elseif($notice!==''): ?><p class="info" role="status"><?=e($notice)?></p><?php endif ?>
 <?php if($unavailable): ?><p class="info" role="alert">Күнтізбені жүктеу мүмкін болмады. Кейін қайта көр.</p><?php else: ?>
 <div class="iv-layout">
  <aside class="iv-panel iv-side" aria-label="Ай күнтізбесі">
   <div class="iv-month-top"><h2><time data-iv-date="<?=e($month->format('Y-m-d'))?>" data-format="month"><?=e($month->format('m.Y'))?></time></h2><nav aria-label="Айды ауыстыру"><a href="<?=iv_href($month->modify('-1 month'))?>" aria-label="Өткен ай">‹</a><a href="<?=iv_href($month->modify('+1 month'))?>" aria-label="Келесі ай">›</a></nav></div>
   <div class="iv-month">
    <?php foreach($wk as $key): ?><span><?=e($key)?></span><?php endforeach ?>
    <?php for($c=0;$c<42;$c++):$d=$grid->modify('+'.$c.' days');$iso=$d->format('Y-m-d');$active=$iso===$day->format('Y-m-d'); ?>
     <a class="<?=($d->format('m')!==$month->format('m')?'other ':'').($active?'selected':'')?>"<?= $active?' aria-current="date"':'' ?> href="<?=iv_href($d)?>" data-iv-day="<?=e($iso)?>"><?=e($d->format('j'))?><?php if(isset($appointments[$iso])):?><i aria-hidden="true"></i><?php endif ?></a>
    <?php endfor ?>
   </div>
   <a class="outline iv-today" href="<?=iv_href($now)?>">Бүгін</a>
  </aside>
  <div class="iv-panel iv-main">
   <div class="iv-week-top"><div><p class="kicker">АПТА</p><h2><time data-iv-date="<?=e($week->format('Y-m-d'))?>" data-format="short"><?=e($week->format('d.m'))?></time> – <time data-iv-date="<?=e($end->modify('-1 day')->format('Y-m-d'))?>" data-format="short"><?=e($end->modify('-1 day')->format('d.m'))?></time></h2></div><nav aria-label="Аптаны ауыстыру"><a href="<?=iv_href($day->modify('-7 days'))?>" aria-label="Өткен апта">‹</a><a href="<?=iv_href($day->modify('+7 days'))?>" aria-label="Келесі апта">›</a></nav></div>
   <?php if(!$total):?><p class="iv-empty">Бұл аптада жоспарланған сұхбат жоқ.</p><?php endif ?>
   <?php
   $byHour=[];$minHour=9;$maxHour=18;
   foreach($appointments as $iso=>$sessions)foreach($sessions as $iv){
    $hour=(int)$iv['local']->format('G');$byHour[$hour][$iso][]=$iv;
    $minHour=min($minHour,$hour);$maxHour=max($maxHour,$hour);
   }
   ?>
   <div class="iv-timetable-scroll" tabindex="0" role="region" aria-label="Сұхбаттың апталық кестесі"><table class="iv-timetable">
   <thead><tr><th scope="col">Уақыт</th><?php for($n=0;$n<7;$n++):$d=$week->modify('+'.$n.' days'); ?><th scope="col" class="<?= $d->format('Y-m-d')===$day->format('Y-m-d')?'iv-today-col':'' ?>"><span><?=e($wk[$n])?></span> <time datetime="<?=e($d->format('Y-m-d'))?>"><?=e($d->format('d'))?></time></th><?php endfor ?></tr></thead>
   <tbody><?php for($hrRow=$minHour;$hrRow<=$maxHour;$hrRow++): ?><tr><th scope="row"><?=sprintf('%02d:00',$hrRow)?></th><?php for($n=0;$n<7;$n++):$iso=$week->modify('+'.$n.' days')->format('Y-m-d'); ?><td class="<?= $iso===$day->format('Y-m-d')?'iv-today-col':'' ?>"><?php foreach($byHour[$hrRow][$iso]??[] as $iv){iv_card($iv,$hr,$now,$day,$types,$focusId,$csrf);} ?>
   <?php $slot=$week->modify('+'.$n.' days')->setTime($hrRow,0);if($hr&&$options&&!isset($byHour[$hrRow][$iso])&&$slot>$now&&$slot<=$now->modify('+1 year')): ?><a class="iv-slot" href="<?=iv_href($slot)?>&amp;slot=<?=$hrRow?>#iv-form"><span aria-hidden="true">+</span><span class="sr">Сұхбат уақытын таңдау</span><span class="sr"><?=e($slot->format('d.m.Y H:i'))?></span></a><?php endif ?></td><?php endfor ?></tr><?php endfor ?></tbody>
   </table></div>
   <div class="iv-week">
   <?php for($n=0;$n<7;$n++):$d=$week->modify('+'.$n.' days');$iso=$d->format('Y-m-d'); ?>
    <section class="iv-day<?= isset($appointments[$iso])?' iv-occupied':'' ?><?= $iso===$day->format('Y-m-d')?' iv-selected':'' ?>"><h3><span><?=e($wk[$n])?></span> <time datetime="<?=e($iso)?>"><?=e($d->format('d'))?></time></h3>
    <?php foreach($appointments[$iso]??[] as $iv){iv_card($iv,$hr,$now,$day,$types,$focusId,$csrf);} ?>
    </section>
   <?php endfor ?>
   </div>
  </div>
 </div>
 <?php if($hr): ?><section id="iv-form" class="iv-panel iv-form-panel"><h2><?= $chosen?'Сұхбатты өңдеу':'Сұхбат жоспарлау' ?></h2><p class="muted">Мәлімет тек саған және осы өтінімнің үміткеріне көрінеді. Сыртқы шақыру жіберілмейді.</p>
 <?php if(!$options):?><p class="iv-empty">Жоспарлау үшін өз вакансияңа ашық өтінім қажет.</p><?php else:?>
 <form method="post" action="<?=iv_href($day)?>" class="iv-form">
 <input type="hidden" name="csrf" value="<?=$csrf?>">
 <label class="iv-wide"><span>Өтінім</span><select name="application" required><option value="">Өтінімді таңда</option><?php foreach($options as $op):?><option value="<?=(int)$op['id']?>" <?= (int)$op['id']===$focusId?'selected':'' ?> data-no-i18n><?=e($op['name'].' · '.$op['title'])?></option><?php endforeach ?></select></label>
 <label><span>Күні мен уақыты</span><input type="datetime-local" name="starts" min="<?=e($now->format('Y-m-d\TH:i'))?>" max="<?=e($now->modify('+1 year')->format('Y-m-d\TH:i'))?>" required value="<?=e($startDefault)?>"></label>
 <label><span>Ұзақтығы</span><select name="duration"><?php foreach($durations as $d):?><option value="<?=$d?>" <?=$d===(int)($chosen['duration_minutes']??30)?'selected':''?>><?=$d?> мин</option><?php endforeach ?></select></label>
 <label class="iv-wide"><span>Сұхбат форматы</span><select name="meeting_type"><?php foreach($types+['zoom'=>'Zoom'] as $key=>$label):?><option value="<?=e($key)?>" <?=(!empty($chosen['join_url'])?'zoom':($chosen['meeting_type']??'online'))===$key?'selected':''?>><?=e($label)?></option><?php endforeach ?></select></label>
 <div class="iv-wide" id="iv-zoom-fields"><label><span>Zoom шақыру сілтемесі</span><input name="zoom_url" type="url" maxlength="1200" value="<?=e($chosen['join_url']??'')?>" placeholder="https://zoom.us/j/12345678901" spellcheck="false" autocomplete="off"></label>
 <p class="muted">Кездесуді Zoom аккаунтыңда жаса да, қатысу сілтемесін осында қой.</p><a class="outline" href="https://zoom.us/meeting/schedule" target="_blank" rel="noreferrer noopener">Zoom-да кездесу жасау</a></div>
 <label class="iv-wide"><span>Мекенжай, сілтеме немесе қысқаша нұсқаулық</span><textarea name="details" maxlength="460" rows="3"><?=e($chosen['details']??'')?></textarea></label>
 <button type="submit" class="primary" name="intent" value="schedule">Сұхбатты сақтау</button>
 </form>
 <?php endif ?></section><?php endif ?>
 <?php endif ?>
</section>
<?php page_footer(); ?>
