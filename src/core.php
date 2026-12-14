<?php
declare(strict_types=1);
const CITIES=['Алматы','Астана','Шымкент'];
const MODES=['Қашықтан','Аралас','Кеңседе'];
const EXPERIENCE=['Тәжірибе қажет емес','Бастапқы деңгей','1 жылдан бастап'];
const SCHEDULE=['Толық күн','Жарты күн'];
const FIELDS=['design'=>'Дизайн','web'=>'Веб-әзірлеу','smm'=>'SMM','data'=>'Деректерді талдау','sales'=>'Сауда','service'=>'Қызмет көрсету','education'=>'Білім беру','office'=>'Әкімшілік','logistics'=>'Логистика'];
const STATUSES=['Жіберілді','Қаралуда','Сұхбатқа шақырылды','Жабылды'];
const SKILLS=['Figma','UI дизайн','Прототиптеу','UX зерттеу','Дизайн жүйесі','HTML / CSS','Canva','Контент жасау','Копирайтинг','Таргетинг','JavaScript','Git','React','Excel','SQL','Power BI','Python','Photoshop'];
function e(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function env(string $key,string $default=''): string { $v=getenv($key);if($v!==false)return $v;
 static $local=null;if($local===null){$p=__DIR__.'/config.local.php';$local=is_file($p)?require $p:[];}
 return isset($local[$key])?(string)$local[$key]:$default; }
function db(): PDO {
 static $db;
 return $db??=new PDO(env('SAIKES_DSN','mysql:host=127.0.0.1;dbname=saikes;charset=utf8mb4'),env('SAIKES_DB_USER','saikes'),env('SAIKES_DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
}
function query(string $sql,array $args=[]): PDOStatement { $p=db()->prepare($sql);$p->execute($args);return $p; }
function session(): void {
 if(session_status()===PHP_SESSION_ACTIVE)return;
 $secure=(isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||env('SAIKES_COOKIE_SECURE')==='1';
 ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_name('saikes_session');
 session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);session_start();
 $_SESSION['csrf']??=bin2hex(random_bytes(32));
}
function user(): ?array {return $_SESSION['user']??null;}
function bad(string $message,int $status=422): never {throw new DomainException($message,$status);}
function account(?string $role=null): array {
 $u=user();if(!$u)bad('Жалғастыру үшін аккаунтқа кір.',401);
 if($role!==null&&$u['role']!==$role)bad('Бұл әрекетке рұқсат жоқ.',403);
 return $u;
}
function clean(mixed $v,int $max,bool $optional=false): string {
 if(!is_string($v))bad('Мәтін дұрыс енгізілмеді.');
 $v=trim($v);
 if((!$optional&&$v==='')||!preg_match('//u',$v)||mb_strlen($v)>$max||preg_match('/[\x00-\x08\x0B-\x1F]/u',$v))bad('Мәтін бос немесе тым ұзын.');
 return $v;
}
function arg(array $a,string $k,mixed $fallback=''): mixed {return $a[$k]??$fallback;}
function choice(mixed $v,array $valid): string {if(!is_string($v)||!in_array($v,$valid,true))bad('Рұқсат етілген мәнді таңда.');return $v;}
function intRange(mixed $v,int $lo,int $hi): int {
 $i=filter_var($v,FILTER_VALIDATE_INT);if($i===false||$i<$lo||$i>$hi)bad('Санды рұқсат етілген аралықтан таңда.');return $i;
}
function listSkills(mixed $data,bool $required=false): array {
 if(!is_array($data)||!array_is_list($data)||count($data)>36)bad('Дағдылар тізімі жарамсыз.');
 $out=[];
 foreach($data as $x){$x=clean($x,50);$key=skill_key($x);if($key!=='')$out[$key]??=$x;}
 if($required&&!$out)bad('Кемінде бір дағдыны таңда.');
 return array_values($out);
}
function skill_key(string $x): string {return mb_strtolower((string)preg_replace('/\s+/u',' ',trim($x)),'UTF-8');}
function skills_gap(array $needed,array $known): array {
 $keys=array_fill_keys(array_map('skill_key',$known),true);
 return array_values(array_filter($needed,static fn(string $s)=>!isset($keys[skill_key($s)])));
}

function decode(?string $s): array { if(!$s)return []; $v=json_decode($s,true);return is_array($v)?$v:[];}
function js(mixed $v): string {return json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);}
function profile(int $id): array {
 $p=query('SELECT skills,prefs FROM profiles WHERE user_id=?',[$id])->fetch();
 return [$p?decode($p['skills']):[], $p?decode($p['prefs']):[]];
}
function match_score(array $j,array $skills,array $pref): array {
 $need=decode($j['skills']);$missing=skills_gap($need,$skills);$total=55;$weighted=$need?55*(1-count($missing)/count($need)):0;
 if(isset($pref['experience'])){$total+=15;$weighted+=15*($pref['experience']==='0'?($j['experience']===EXPERIENCE[0]?1:($j['experience']===EXPERIENCE[1]?.65:0)):1);}
 if(isset($pref['city'])){$total+=10;$weighted+=10*($j['city']===$pref['city']||$j['mode']===MODES[0]);}
 if(isset($pref['type'])){$total+=8;$weighted+=8*($j['schedule']===$pref['type']);}
 if(isset($pref['mode'])){$total+=7;$weighted+=7*($j['mode']===$pref['mode']);}
 if(isset($pref['salary'])){$total+=5;$weighted+=5*min(1,(int)$j['high']/(int)$pref['salary']);}
 return [(int)round(100*$weighted/$total),$missing];
}
function job_row(array $r): array {
 $name=trim($r['company']);
 return ['id'=>$r['id'],'owner'=>$r['owner']===null?null:(int)$r['owner'],'co'=>$name,'icon'=>mb_strtoupper(mb_substr($name,0,1)),'tone'=>(['blue','mint','rose',''][strlen($r['id'])%4]),'title'=>$r['title'],'city'=>$r['city'],'mode'=>$r['mode'],'exp'=>$r['experience'],'type'=>$r['schedule'],'field'=>$r['field'],'min'=>(int)$r['low'],'max'=>(int)$r['high'],'desc'=>$r['description'],'skills'=>decode($r['skills']),'sample'=>(bool)$r['is_sample'],'hidden'=>(bool)($r['moderated']??0),'address'=>$r['address']??'','latitude'=>$r['latitude']??'','longitude'=>$r['longitude']??''];
}
function app_row(array $r): array {return ['id'=>(int)$r['id'],'jobId'=>$r['job_id'],'pct'=>(int)$r['score'],'no'=>decode($r['missing']),'date'=>substr($r['created_at'],0,10),'createdAt'=>isset($r['created_epoch'])?gmdate('Y-m-d\TH:i:s\Z',(int)$r['created_epoch']):null,'status'=>STATUSES[(int)$r['status']]??STATUSES[0],'name'=>$r['name']??'','title'=>$r['job_title']??'','company'=>$r['job_company']??'','resumeShared'=>(bool)($r['resume_shared']??0),'resumePhotoShared'=>(bool)($r['resume_photo_shared']??0),'skillCount'=>(int)($r['skill_count']??0),'hrMissing'=>skills_gap(decode($r['required_skills']??null),decode($r['candidate_skills']??null))];}
function job_id(mixed $id): string {if(!is_string($id)||!preg_match('/^[a-z0-9-]{1,40}$/D',$id))bad('Вакансия таңдалмаған.',404);return $id;}
function job_values(array $in): array {
 $low=intRange(arg($in,'min'),1,9999);$high=intRange(arg($in,'max'),$low,9999);
 return [clean(arg($in,'title'),72),clean(arg($in,'co'),54),choice(arg($in,'city'),CITIES),choice(arg($in,'mode'),MODES),choice(arg($in,'exp'),EXPERIENCE),choice(arg($in,'type'),SCHEDULE),choice(arg($in,'field'),array_keys(FIELDS)),$low,$high,clean(arg($in,'desc'),450),js(listSkills(arg($in,'skills',[]),true))];
}
function catalog(array $filter): array {
 $where=['NOT EXISTS (SELECT 1 FROM job_moderation h WHERE h.job_id=jobs.id)'];$args=[];$q=trim(is_string($filter['q']??null)?$filter['q']:'');$q=mb_substr($q,0,120);
 if($q!==''){$like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';$where[]="(title LIKE ? ESCAPE '!' OR company LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!' OR CAST(skills AS CHAR) LIKE ? ESCAPE '!')";array_push($args,$like,$like,$like,$like);}
 if(in_array($filter['city']??null,CITIES,true)){$where[]='city=?';$args[]=$filter['city'];}
 if(array_key_exists(is_string($filter['field']??null)?$filter['field']:'',FIELDS)){$where[]='field=?';$args[]=$filter['field'];}
 if(in_array($filter['period']??null,['7','30'],true)){$days=(int)$filter['period'];$where[]='created_at >= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL '.$days.' DAY)';}
 $sort=match($filter['sort']??''){ 'pay'=>'high DESC, created_at DESC, id', 'title'=>'title ASC, id', default=>'created_at DESC, id' };
 $cond=$where?' WHERE '.implode(' AND ',$where):'';
 $total=(int)query('SELECT COUNT(*) FROM jobs'.$cond,$args)->fetchColumn();
 $max=max(1,(int)ceil($total/6));$page=min($max,max(1,(int)(is_scalar($filter['page']??null)?$filter['page']:1)));$off=($page-1)*6;
 return ['rows'=>query('SELECT * FROM jobs'.$cond.' ORDER BY '.$sort.' LIMIT 6 OFFSET '.$off,$args)->fetchAll(),'total'=>$total,'page'=>$page,'max'=>$max];
}


function save_job_location(string $id,array $in,array $values): void {
 [$title,$company,$city,$mode]=$values;
 if(!array_key_exists('address',$in)&&$city==='Алматы'&&$mode!==MODES[0])return;
 $address=clean(arg($in,'address'),180,true);
 $lat=arg($in,'latitude');$lng=arg($in,'longitude');
 if($city!=='Алматы'||$mode===MODES[0]||($address===''&&$lat===''&&$lng==='')){
  query('DELETE FROM job_locations WHERE job_id=?',[$id]);return;
 }
 if($address==='')bad('Карта үшін жұмыс мекенжайын жаз.');
 if(($lat==='')!==($lng===''))bad('Екі координатты да көрсет.');
 if($lat!==''&&$lng!==''){
  if(!is_scalar($lat)||!is_scalar($lng)||!is_numeric($lat)||!is_numeric($lng)||(float)$lat<43.08||(float)$lat>43.46||(float)$lng<76.65||(float)$lng>77.18)bad('Координаттар Алматы қаласында болуы керек.');
  $lat=(float)$lat;$lng=(float)$lng;
 }else{$lat=null;$lng=null;}
 query('INSERT INTO job_locations(job_id,address,latitude,longitude) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE address=?,latitude=?,longitude=?',[$id,$address,$lat,$lng,$address,$lat,$lng]);
}
function atomic(callable $operation): mixed {
 $pdo=db();$pdo->beginTransaction();
 try{$result=$operation();$pdo->commit();return $result;}
 catch(Throwable $err){if($pdo->inTransaction())$pdo->rollBack();throw $err;}
}
function resume_ready(int $id): bool {
 return (bool)query('SELECT EXISTS (SELECT 1 FROM resume_drafts WHERE user_id=?) OR EXISTS (SELECT 1 FROM resume_files WHERE user_id=?)',[$id,$id])->fetchColumn();
}
