<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/notifications.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function response(array $payload=[],int $status=200): never {
 http_response_code($status);echo js(['ok'=>$status<400]+$payload);exit;
}
function rate(string $kind,int $max): void {
 $now=time();$cut=$now-600;
 $address=$_SERVER['REMOTE_ADDR']??'unknown';
 $bucket=hash_hmac('sha256',$kind.'|'.$address,env('SAIKES_RATE_KEY',env('SAIKES_DB_PASSWORD','local-sandbox')));
 query('INSERT INTO auth_limits(bucket,hits,renewed_at) VALUES(?,1,?) ON DUPLICATE KEY UPDATE hits=IF(renewed_at < ?,1,LEAST(hits+1,1000)), renewed_at=IF(renewed_at < ?, ?, renewed_at)',[$bucket,$now,$cut,$cut,$now]);
 if((int)query('SELECT hits FROM auth_limits WHERE bucket=?',[$bucket])->fetchColumn()>$max)bad('Қайта әрекет жасамас бұрын 10 минут күт.',429);
 if(random_int(1,50)===1)query('DELETE FROM auth_limits WHERE renewed_at < ?',[$now-86400]);
}
function sign_in(array $u): void {
 session_regenerate_id(true);
 $_SESSION=['csrf'=>bin2hex(random_bytes(32)),'user'=>['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']]];
}
function body(): array {
 if(!str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json'))bad('Сұрау форматы қолдау таппады.',415);
 $raw=file_get_contents('php://input',false,null,0,65537);
 if(!is_string($raw)||strlen($raw)>65536)bad('Сұрау тым үлкен.',413);
 try{$value=json_decode($raw,true,16,JSON_THROW_ON_ERROR);}catch(JsonException){bad('Сұрауды оқу мүмкін болмады.',400);}
 if(!is_array($value))bad('Сұрау дұрыс емес.',400);
 return $value;
}
function push_and_finish(int $id,string $role='candidate'): void {
 session_write_close();
 if(function_exists('fastcgi_finish_request')){echo js(['ok'=>true]);fastcgi_finish_request();push_send($id,$role);exit;}
 push_send($id,$role);
}
try{
 session();
 $method=$_SERVER['REQUEST_METHOD']??'GET';$action=$_GET['action']??'';
 if(!is_string($action))bad('Әрекет табылмады.',404);
 $u=user();
 if($method==='GET'){
  if($action==='notifications'){
   $u=account();
   $rows=query('SELECT id,application_id,job_title,new_status,read_at,created_at FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 30',[$u['id']])->fetchAll();
   $unread=(int)query('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL',[$u['id']])->fetchColumn();
   response(['items'=>$rows,'unread'=>$unread,'pushKey'=>push_ready()?env('SAIKES_VAPID_PUBLIC'):null]);
  }
  if($action==='catalog'){$cat=catalog($_GET);$cat['rows']=array_map('job_row',$cat['rows']);response($cat);}
  if($action!=='bootstrap')bad('Әрекет табылмады.',404);
  $owner=$u&&$u['role']==='employer'?$u['id']:0;
  $jobs=query('SELECT j.*, l.address, l.latitude, l.longitude, (h.job_id IS NOT NULL) AS moderated FROM jobs j LEFT JOIN job_locations l ON l.job_id=j.id LEFT JOIN job_moderation h ON h.job_id=j.id WHERE h.job_id IS NULL OR j.owner=? ORDER BY j.created_at DESC,j.id',[$owner])->fetchAll();
  $details=$u?query('SELECT city,company,industry, EXISTS(SELECT 1 FROM profile_photos AS pp WHERE pp.user_id=account_details.user_id) AS hasPhoto FROM account_details WHERE user_id=?',[$u['id']])->fetch():null;
  if($u&&!$details){$details=['city'=>null,'company'=>null,'industry'=>null,'hasPhoto'=>(bool)query('SELECT 1 FROM profile_photos WHERE user_id=?',[$u['id']])->fetchColumn()];}
  [$skills,$prefs]=$u?profile($u['id']):[null,[]];
  $favorites=$u?query('SELECT job_id FROM favorites WHERE user_id=?',[$u['id']])->fetchAll(PDO::FETCH_COLUMN):[];
  $apps=$u&&$u['role']==='candidate'?query('SELECT a.*, j.title AS job_title, j.company AS job_company, EXISTS (SELECT 1 FROM resume_shares rs WHERE rs.application_id=a.id) AS resume_shared FROM applications a JOIN jobs j ON j.id=a.job_id WHERE candidate=? ORDER BY a.created_at DESC',[$u['id']])->fetchAll():[];
  $incoming=$u&&$u['role']==='employer'?query('SELECT a.*,UNIX_TIMESTAMP(a.created_at) AS created_epoch,u.name,j.title AS job_title, j.skills AS required_skills, p.skills AS candidate_skills, JSON_LENGTH(j.skills) AS skill_count,
   (rs.application_id IS NOT NULL) AS resume_shared, (rs.application_id IS NOT NULL
    AND EXISTS (SELECT 1 FROM resume_photos rp WHERE rp.user_id=a.candidate AND rp.allow_shared=1)
    AND (EXISTS (SELECT 1 FROM resume_drafts rd WHERE rd.user_id=a.candidate)
         OR EXISTS (SELECT 1 FROM resume_files rf WHERE rf.user_id=a.candidate))) AS resume_photo_shared
   FROM applications a JOIN jobs j ON j.id=a.job_id JOIN users u ON u.id=a.candidate LEFT JOIN profiles p ON p.user_id=a.candidate LEFT JOIN resume_shares rs ON rs.application_id=a.id
   WHERE j.owner=? ORDER BY a.created_at DESC,a.id DESC',[$u['id']])->fetchAll():[];
  response(['user'=>$u,'details'=>$details?:null,'resumeReady'=>$u&&$u['role']==='candidate'&&resume_ready($u['id']),'token'=>$_SESSION['csrf'],'skills'=>$skills,'prefs'=>(object)$prefs,'jobs'=>array_map('job_row',$jobs),'favorites'=>$favorites,'applications'=>array_map('app_row',$apps),'incoming'=>array_map('app_row',$incoming)]);
 }
 if($method!=='POST'){header('Allow: GET, POST');bad('Әдіске рұқсат жоқ.',405);}
 if(!hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN']??''))bad('Сессия жаңарды. Бетті қайта жүкте.',403);
 $in=body();
 switch($action){
 case 'register':
 case 'login':
  if($u)bad('Алдымен аккаунттан шық.',409);
  rate($action,$action==='register'?10:18);
  $email=strtolower(clean(arg($in,'email'),180));$password=arg($in,'password');
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!is_string($password)||strlen($password)>72||str_contains($password,"\0"))bad('Электрондық пошта немесе құпиясөз дұрыс емес.');
  if($action==='register'){
   if(strlen($password)<10)bad('Құпиясөз кемінде 10 таңба болуы керек.');
   $given=clean(arg($in,'name'),38);$surname=clean(arg($in,'surname'),38);$role=choice(arg($in,'role'),['candidate','employer']);$city=choice(arg($in,'city'),CITIES);
   $name=$given.' '.$surname;$age=null;$company=null;$industry=null;
   if($role==='candidate'&&arg($in,'age')!=='')$age=intRange(arg($in,'age'),14,120);
   if($role==='employer'){$company=clean(arg($in,'company'),54);$industry=clean(arg($in,'industry'),100);}
   try{$id=atomic(function()use($email,$name,$password,$role,$given,$surname,$city,$age,$company,$industry){
    query('INSERT INTO users(email,name,password_hash,role) VALUES(?,?,?,?)',[$email,$name,password_hash($password,PASSWORD_DEFAULT),$role]);
    $id=(int)db()->lastInsertId();
    query('INSERT INTO account_details (user_id,given_name,surname,city,age,company,industry) VALUES (?,?,?,?,?,?,?)',[$id,$given,$surname,$city,$age,$company,$industry]);
    if($role==='candidate')query('INSERT INTO profiles(user_id,skills,prefs) VALUES(?,?,?)',[$id,'[]',js(['city'=>$city])]);
    return $id;
   });}
   catch(PDOException $err){if($err->getCode()==='23000')bad('Бұл поштамен тіркелу мүмкін болмады. Кіруді байқап көр.',409);throw $err;}
   sign_in(['id'=>$id,'name'=>$name,'role'=>$role,'email'=>$email]);response([],201);
  }
  $person=query('SELECT id,email,name,role,password_hash FROM users WHERE email=?',[$email])->fetch();
  $check=password_verify($password,$person['password_hash']??'$2y$12$L3S5wlieJ0AzRoJqiSPEYeR6j.gbxwtgw6z0FtBKMGK/o2QU8C8Ou');
  if(!$person||!$check)bad('Электрондық пошта немесе құпиясөз дұрыс емес.',401);
  if(password_needs_rehash($person['password_hash'],PASSWORD_DEFAULT))query('UPDATE users SET password_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$person['id']]);
  sign_in($person);response();
 case 'logout':
  $_SESSION=[];session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));response();
 case 'profile':
  $u=account('candidate');$selected=listSkills(arg($in,'skills',[]));$pr=arg($in,'prefs',[]);
  if(!is_array($pr))bad('Бейін дұрыс емес.');
  $validated=[];$valid=['city'=>CITIES,'mode'=>MODES,'experience'=>['0','1'],'type'=>SCHEDULE,'salary'=>['200','300','400']];
  foreach($valid as $k=>$opts){$v=$pr[$k]??'';if($v!=='')$validated[$k]=choice($v,$opts);}
  query('INSERT INTO profiles(user_id,skills,prefs) VALUES(?,?,?) ON DUPLICATE KEY UPDATE skills=?,prefs=?',[$u['id'],js($selected),js((object)$validated),js($selected),js((object)$validated)]);response();
 case 'job-create':
  $u=account('employer');$id='job-'.bin2hex(random_bytes(10));$values=job_values($in);
  atomic(function()use($id,$u,$values,$in){query('INSERT INTO jobs(id,owner,title,company,city,mode,experience,schedule,field,low,high,description,skills) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',[$id,$u['id'],...$values]);save_job_location($id,$in,$values);});response(['id'=>$id],201);
 case 'job-update':
 case 'job-delete':
  $u=account('employer');$id=job_id(arg($in,'id'));
  if(!query('SELECT id FROM jobs WHERE id=? AND owner=?',[$id,$u['id']])->fetchColumn())bad('Вакансия табылмады.',404);
  if($action==='job-delete')query('DELETE FROM jobs WHERE id=? AND owner=?',[$id,$u['id']]);
  else atomic(function()use($id,$u,$in){$values=job_values($in);query('UPDATE jobs SET title=?,company=?,city=?,mode=?,experience=?,schedule=?,field=?,low=?,high=?,description=?,skills=? WHERE id=? AND owner=?',[...$values,$id,$u['id']]);save_job_location($id,$in,$values);});
  response();
 case 'favorite':
  $u=account();$id=job_id(arg($in,'id'));$add=arg($in,'value',null);if(!is_bool($add))bad('Сақтау мәні дұрыс емес.');
  if(!$add){query('DELETE FROM favorites WHERE user_id=? AND job_id=?',[$u['id'],$id]);response();}
  if(!query('SELECT id FROM jobs WHERE id=? AND NOT EXISTS (SELECT 1 FROM job_moderation h WHERE h.job_id=jobs.id)',[$id])->fetchColumn())bad('Вакансия табылмады.',404);
  query('INSERT INTO favorites(user_id,job_id) VALUES(?,?) ON DUPLICATE KEY UPDATE job_id=job_id',[$u['id'],$id]);response();
 case 'apply':
  $u=account('candidate');$id=job_id(arg($in,'id'));$share=arg($in,'resumeShare',false);
  if(!is_bool($share))bad('Рұқсат етілген мәнді таңда.');
  $notify=atomic(function()use($u,$id,$share){
   $job=query('SELECT * FROM jobs WHERE id=? AND NOT EXISTS (SELECT 1 FROM job_moderation h WHERE h.job_id=jobs.id) FOR UPDATE',[$id])->fetch();
   if(!$job)bad('Вакансия табылмады.',404);
   if((bool)$job['is_sample'])bad('Бұл үлгі вакансия. Жұмыс беруші жариялаған вакансияны таңда.');
   if(query('SELECT id FROM applications WHERE candidate=? AND job_id=?',[$u['id'],$id])->fetchColumn())return null;
   if($share&&!resume_ready($u['id']))bad('Алдымен түйіндеме сақта.');
   [$skills,$prefs]=profile($u['id']);[$pct,$no]=match_score($job,$skills,$prefs);
   query('INSERT INTO applications(candidate,job_id,score,missing) VALUES(?,?,?,?)',[$u['id'],$id,$pct,js($no)]);
   $aid=(int)db()->lastInsertId();
   if($share)query('INSERT INTO resume_shares(application_id) VALUES(?)',[$aid]);
   if(!$job['owner'])return null;
   query('INSERT INTO notifications(user_id,application_id,job_title,new_status) VALUES(?,?,?,4)',[$job['owner'],$aid,$job['title']]);
   return (int)$job['owner'];
  });
  if($notify!==null)push_and_finish($notify,'employer');
  response();
 case 'notifications-read':
  $u=account();$id=intRange(arg($in,'through'),1,PHP_INT_MAX);
  query('UPDATE notifications SET read_at=CURRENT_TIMESTAMP WHERE user_id=? AND id<=? AND read_at IS NULL',[$u['id'],$id]);response();
 case 'push-subscribe':
  $u=account();if(!push_ready())bad('Браузер хабарламалары әлі қосылмаған.',503);
  $endpoint=push_endpoint(arg($in,'endpoint'));$hash=hash('sha256',$endpoint);$keys=arg($in,'keys',[]);
  if(!is_array($keys))bad('Жазылым кілті дұрыс емес.');
  $pkey=push_key(arg($keys,'p256dh'),65);$auth=push_key(arg($keys,'auth'),16);
  $lang=choice(arg($in,'language','kk'),['kk','ru','en']);
  $old=query('SELECT user_id FROM push_subscriptions WHERE endpoint_hash=?',[$hash])->fetchColumn();
  if($old!==false&&(int)$old!==$u['id'])bad('Бұл браузер басқа аккаунтқа тіркелген.',409);
  $count=(int)query('SELECT COUNT(*) FROM push_subscriptions WHERE user_id=?',[$u['id']])->fetchColumn();
  if($old===false&&$count>=5)bad('Бес құрылғы қосылған. Алдымен біреуінде хабарламаны өшір.',409);
  if($old===false)query('INSERT INTO push_subscriptions(endpoint_hash,user_id,endpoint,p256dh,auth_secret,language) VALUES(?,?,?,?,?,?)',[$hash,$u['id'],$endpoint,$pkey,$auth,$lang]);
  else query('UPDATE push_subscriptions SET p256dh=?,auth_secret=?,language=? WHERE endpoint_hash=? AND user_id=?',[$pkey,$auth,$lang,$hash,$u['id']]);
  response();
 case 'push-unsubscribe':
  $u=account();$endpoint=push_endpoint(arg($in,'endpoint'));
  query('DELETE FROM push_subscriptions WHERE endpoint_hash=? AND user_id=?',[hash('sha256',$endpoint),$u['id']]);response();
 case 'status':
  $u=account('employer');$id=intRange(arg($in,'id'),1,PHP_INT_MAX);$code=array_search(choice(arg($in,'status'),STATUSES),STATUSES,true);
  $pdo=db();$pdo->beginTransaction();$notify=null;
  try{
   $application=query('SELECT a.candidate,a.status,j.title FROM applications a JOIN jobs j ON j.id=a.job_id WHERE a.id=? AND j.owner=? FOR UPDATE',[$id,$u['id']])->fetch();
   if(!$application)bad('Өтінім табылмады.',404);
   if((int)$application['status']!==$code){
    query('UPDATE applications SET status=? WHERE id=?',[$code,$id]);
    $notify=(int)$application['candidate'];
    query('INSERT INTO notifications(user_id,application_id,job_title,new_status) VALUES(?,?,?,?)',[$notify,$id,$application['title'],$code]);
   }
   $pdo->commit();
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
  if($notify!==null)push_and_finish($notify);
  response();
 default:bad('Әрекет табылмады.',404);
 }
}catch(DomainException $e){response(['error'=>$e->getMessage()],$e->getCode()?:422);}
catch(Throwable $e){error_log('saikes: '.$e::class.' '.$e->getMessage());response(['error'=>'Сервермен байланыс үзілді. Кейін қайта көр.'],503);}

