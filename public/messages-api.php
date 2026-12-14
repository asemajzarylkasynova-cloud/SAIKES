<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/notifications.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
function send_json(array $data=[],int $code=200): never {
 http_response_code($code);echo js(['ok'=>$code<400]+$data);exit;
}
function allowed_thread(int $id,array $u,bool $lock=false): array {
 $where=$u['role']==='candidate'?'a.candidate=?':'j.owner=?';
 $row=query("SELECT a.id,a.candidate,j.owner,j.title,j.company,c.name AS candidate_name FROM applications a JOIN jobs j ON j.id=a.job_id JOIN users c ON c.id=a.candidate WHERE a.id=? AND {$where} AND j.owner IS NOT NULL".($lock?' FOR UPDATE':''),[$id,$u['id']])->fetch();
 if(!$row)bad('Әңгіме табылмады.',404);
 return $row;
}
function describe_thread(array $row,array $u): array {
 return ['id'=>(int)$row['id'],'title'=>$row['title'],'peer'=>$u['role']==='candidate'?$row['company']:$row['candidate_name'],'unread'=>(int)($row['unread']??0)];
}
function message_item(array $m,int $viewer): array {
 return ['id'=>(int)$m['id'],'mine'=>(int)$m['sender_id']===$viewer,'body'=>$m['body'],'sent'=>$m['sent']];
}
function message_request(): array {
 if(!str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json'))bad('Сұрау форматы қолдау таппады.',415);
 $raw=file_get_contents('php://input',false,null,0,12289);
 if(!is_string($raw)||strlen($raw)>12288)bad('Сұрау тым үлкен.',413);
 try{$value=json_decode($raw,true,8,JSON_THROW_ON_ERROR);}catch(JsonException){bad('Сұрауды оқу мүмкін болмады.',400);}
 if(!is_array($value))bad('Сұрау дұрыс емес.',400);
 return $value;
}
try{
 session();$u=account();
 if(!in_array($u['role'],['candidate','employer'],true))bad('Бұл әрекетке рұқсат жоқ.',403);
 $route=$_GET['action']??'';$method=$_SERVER['REQUEST_METHOD']??'GET';
 if($method==='GET'){
  session_write_close();
  if($route==='list'){
   $limit=21;$before=intRange($_GET['before']??PHP_INT_MAX,1,PHP_INT_MAX);
   $where=$u['role']==='candidate'?'a.candidate=?':'j.owner=?';
   $sql="SELECT a.id,j.title,j.company,c.name AS candidate_name,
      (SELECT COUNT(*) FROM application_messages m WHERE m.application_id=a.id AND m.recipient_id=? AND m.read_at IS NULL) AS unread
      FROM applications a JOIN jobs j ON j.id=a.job_id JOIN users c ON c.id=a.candidate
      WHERE a.id<? AND {$where} AND j.owner IS NOT NULL ORDER BY a.id DESC LIMIT {$limit}";
   $rows=query($sql,[$u['id'],$before,$u['id']])->fetchAll();$more=count($rows)===$limit;
   if($more)array_pop($rows);
   $unread=(int)query("SELECT COUNT(*) FROM application_messages m JOIN applications a ON a.id=m.application_id JOIN jobs j ON j.id=a.job_id WHERE m.recipient_id=? AND m.read_at IS NULL AND {$where}",[$u['id'],$u['id']])->fetchColumn();
   send_json(['items'=>array_map(fn($x)=>describe_thread($x,$u),$rows),'next'=>$more?(int)end($rows)['id']:null,'unread'=>$unread]);
  }
  if($route==='thread'){
   $thread=intRange($_GET['thread']??'',1,PHP_INT_MAX);
   $before=intRange($_GET['before']??PHP_INT_MAX,1,PHP_INT_MAX);
   $row=allowed_thread($thread,$u);
   $sql="SELECT id,sender_id,body,DATE_FORMAT(created_at,'%Y-%m-%dT%H:%i:%sZ') AS sent FROM application_messages WHERE application_id=? AND id<? ORDER BY id DESC LIMIT 41";
   $messages=query($sql,[$thread,$before])->fetchAll();
   $more=count($messages)===41;if($more)array_pop($messages);
   send_json(['thread'=>describe_thread($row,$u),'items'=>array_map(fn($x)=>message_item($x,$u['id']),array_reverse($messages)),'next'=>$more?(int)end($messages)['id']:null]);
  }
  bad('Әрекет табылмады.',404);
 }
 if($method!=='POST'){header('Allow: GET, POST');bad('Әдіске рұқсат жоқ.',405);}
 if(!hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN']??''))bad('Сессия жаңарды. Бетті қайта жүкте.',403);
 session_write_close();$in=message_request();$thread=intRange(arg($in,'thread'),1,PHP_INT_MAX);
 if($route==='read'){
  $through=intRange(arg($in,'through'),1,PHP_INT_MAX);allowed_thread($thread,$u);
  query('UPDATE application_messages SET read_at=CURRENT_TIMESTAMP WHERE application_id=? AND id<=? AND recipient_id=? AND read_at IS NULL',[$thread,$through,$u['id']]);
  send_json();
 }
 if($route!=='send')bad('Әрекет табылмады.',404);
 $text=clean(arg($in,'body'),1500);$key=arg($in,'key');
 if(!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key))bad('Сұрау дұрыс емес.',400);
 [$id,$notify]=atomic(function()use($thread,$u,$text,$key){
  $row=allowed_thread($thread,$u,true);
  query('SELECT id FROM users WHERE id=? FOR UPDATE',[$u['id']]);
  $old=query('SELECT id FROM application_messages WHERE application_id=? AND sender_id=? AND client_token=?',[$thread,$u['id'],$key])->fetchColumn();
  if($old!==false)return [(int)$old,0];
  $recent=(int)query('SELECT COUNT(*) FROM application_messages WHERE sender_id=? AND created_at > DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 60 SECOND)',[$u['id']])->fetchColumn();
  if($recent>=12)bad('Бір минут күтіп, қайта көр.',429);
  $peer=(int)$row[$u['role']==='candidate'?'owner':'candidate'];
  query('INSERT INTO application_messages(application_id,sender_id,recipient_id,body,client_token) VALUES(?,?,?,?,?)',[$thread,$u['id'],$peer,$text,$key]);
  $id=(int)db()->lastInsertId();
  query('INSERT INTO notifications(user_id,application_id,job_title,new_status) VALUES(?,?,?,5)',[$peer,$thread,$row['title']]);
  return [$id,$peer];
 });
 $role=$u['role']==='candidate'?'employer':'candidate';
 if($notify&&function_exists('fastcgi_finish_request')){
  http_response_code(201);echo js(['ok'=>true,'id'=>$id]);fastcgi_finish_request();push_send($notify,$role,'message');exit;
 }
 if($notify)push_send($notify,$role,'message');
 send_json(['id'=>$id],201);
}catch(DomainException $e){send_json(['error'=>$e->getMessage()],$e->getCode()?:422);}
catch(Throwable $e){error_log('saikes: message operation failed ('.$e::class.')');send_json(['error'=>'Сервермен байланыс үзілді. Кейін қайта көр.'],503);}
