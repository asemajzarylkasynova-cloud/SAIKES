<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/layout.php';
security_headers();
header('Cache-Control: no-store, private');
header('Content-Type: application/json; charset=utf-8');
function voice_reply(int $code,array $data): never {http_response_code($code);echo js($data);exit;}
$engine=env('SAIKES_VOICE_ENGINE','/usr/local/bin/saikes-whisper');
$model=env('SAIKES_VOICE_MODEL','/opt/saikes-voice/tiny.bin');
if(!is_executable($engine)||!is_file($model)||!function_exists('proc_open'))voice_reply(503,['error'=>'disabled']);
if($_SERVER['REQUEST_METHOD']!=='POST')voice_reply(405,['error'=>'method']);
session();
$key=$_SERVER['HTTP_X_CSRF_TOKEN']??'';
if(!is_string($key)||!hash_equals($_SESSION['csrf'],$key))voice_reply(403,['error'=>'permission']);
$id=session_id();
session_write_close();
$lang=$_GET['lang']??'';
if(!in_array($lang,['kk','ru','en'],true))voice_reply(400,['error'=>'language']);
if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'',2)[0]))!=='audio/wav')voice_reply(415,['error'=>'format']);
$max=44+16000*2*9;
if((int)($_SERVER['CONTENT_LENGTH']??0)>$max)voice_reply(413,['error'=>'length']);
$raw=file_get_contents('php://input',false,null,0,$max+1);
$n=is_string($raw)?strlen($raw):0;
if($n<44+16000||$n>$max||$n%2||substr($raw,0,4)!=='RIFF'||substr($raw,8,8)!=='WAVEfmt '||substr($raw,16,24)!==pack('VvvVVvv',16,1,1,16000,32000,2,16).'data'
 ||unpack('V',substr($raw,4,4))[1]!==$n-8||unpack('V',substr($raw,40,4))[1]!==$n-44)voice_reply(400,['error'=>'format']);
$lock=fopen(sys_get_temp_dir().'/saikes-voice-engine.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))voice_reply(429,['error'=>'busy']);
$tmp=null;
try{
 foreach([['device|'.$id,16,300],['all',20,60]] as [$scope,$limit,$window]){
  $now=time();$cut=$now-$window;
  $bucket=hash_hmac('sha256','voice|'.$scope,env('SAIKES_RATE_KEY','saikes-local-test'));
  query('INSERT INTO auth_limits(bucket,hits,renewed_at) VALUES(?,1,?) ON DUPLICATE KEY UPDATE hits=IF(renewed_at < ?,1,LEAST(hits+1,1000)),renewed_at=IF(renewed_at < ?,?,renewed_at)',[$bucket,$now,$cut,$cut,$now]);
  if((int)query('SELECT hits FROM auth_limits WHERE bucket=?',[$bucket])->fetchColumn()>$limit){$status=429;throw new DomainException('limit');}
 }
 // The private, random WAV is deleted as soon as the subprocess returns. It is never served or logged.
 $tmp=tmpfile();if(!$tmp||fwrite($tmp,$raw)!==$n)throw new RuntimeException();
 $path=stream_get_meta_data($tmp)['uri'];
 if(!fflush($tmp))throw new RuntimeException();
 $kzPython=env('SAIKES_KZ_PYTHON','/opt/saikes-kz/bin/python');
 $kzModel=env('SAIKES_KZ_MODEL','/opt/saikes-voice/kazakh');
 $command=['/usr/bin/timeout','--kill-after=2s','18s'];
 if($lang==='kk'&&is_executable($kzPython)&&is_dir($kzModel)){
  array_push($command,$kzPython,dirname(__DIR__).'/bin/transcribe-kz.py',$path,$kzModel);
 }else array_push($command,$engine,'-m',$model,'-l',$lang,'-f',$path,'-t','1','-nt','--no-prints','--no-fallback','-bs','1');
 $proc=proc_open($command,[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['file','/dev/null','a']],$pipes,null,null,['bypass_shell'=>true]);
 if(!is_resource($proc))throw new RuntimeException();
 $out=stream_get_contents($pipes[1],4096);fclose($pipes[1]);
 if(proc_close($proc)!==0||!is_string($out)||!preg_match('//u',$out))throw new RuntimeException();
 $out=trim(preg_replace('/\s+/u',' ',$out)??'');
 if(!preg_match('/\p{L}/u',$out)||preg_match('/^\s*[\[(].{0,90}[\])]\s*$/u',$out))$out='';
 $status=200;$data=['text'=>mb_substr($out,0,700)];
}catch(Throwable $e){$status=$status??503;$data=['error'=>$status===429?'limit':'unavailable'];}
finally{if(is_resource($tmp))fclose($tmp);flock($lock,LOCK_UN);fclose($lock);}
voice_reply($status,$data);
