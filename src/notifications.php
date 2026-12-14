<?php
declare(strict_types=1);
function push_endpoint(mixed $value): string {
 if(!is_string($value)||strlen($value)>2048||preg_match('/[[:cntrl:] \\\\]/',$value)||filter_var($value,FILTER_VALIDATE_URL)===false)bad('Жазылым мекенжайы дұрыс емес.');
 $url=parse_url($value);
 $hosts=['fcm.googleapis.com','updates.push.services.mozilla.com','push.services.mozilla.com','web.push.apple.com','wns2-par02p.notify.windows.com','wns2-by3p.notify.windows.com'];
 if(!$url||($url['scheme']??'')!=='https'||!in_array(strtolower($url['host']??''),$hosts,true)||($url['port']??443)!==443||isset($url['user'])||isset($url['pass'])||isset($url['fragment'])||empty($url['path'])||$url['path']==='/')bad('Бұл браузердің хабарлама қызметі қолдау таппады.');
 return $value;
}
function push_key(mixed $v,int $len): string {
 if(!is_string($v)||!preg_match('/^[A-Za-z0-9_-]+$/D',$v))bad('Жазылым кілті дұрыс емес.');
 $raw=base64_decode(strtr($v,'-_','+/'),true);
 if($raw===false||strlen($raw)!==$len||($len===65&&$raw[0]!=="\x04"))bad('Жазылым кілті дұрыс емес.');
 return $v;
}
function push_ready(): bool {
 return is_file(dirname(__DIR__).'/vendor/autoload.php')&&env('SAIKES_VAPID_PUBLIC')!==''&&env('SAIKES_VAPID_PRIVATE')!==''&&env('SAIKES_VAPID_SUBJECT')!=='';
}
function push_send(int $userId,string $role='candidate',string $kind='status'): void {
 if(!push_ready())return;
 try{
  require_once dirname(__DIR__).'/vendor/autoload.php';
  $webPush=new Minishlink\WebPush\WebPush(['VAPID'=>['subject'=>env('SAIKES_VAPID_SUBJECT'),'publicKey'=>env('SAIKES_VAPID_PUBLIC'),'privateKey'=>env('SAIKES_VAPID_PRIVATE')]],['TTL'=>600,'urgency'=>'normal'],4,['allow_redirects'=>false,'connect_timeout'=>2]);
  $rows=query('SELECT endpoint_hash,endpoint,p256dh,auth_secret,language FROM push_subscriptions WHERE user_id=? ORDER BY created_at DESC LIMIT 5',[$userId])->fetchAll();
  foreach($rows as $s){
   try{
    $endpoint=push_endpoint($s['endpoint']);$sub=Minishlink\WebPush\Subscription::create(['endpoint'=>$endpoint,'publicKey'=>$s['p256dh'],'authToken'=>$s['auth_secret'],'contentEncoding'=>'aes128gcm']);
    $webPush->queueNotification($sub,js(['lang'=>$s['language'],'role'=>$role,'kind'=>$kind==='message'?'message':'status']));
   }catch(Throwable){/* isolated invalid subscription */}
  }
  foreach($webPush->flush() as $report){
   if($report->isSubscriptionExpired())query('DELETE FROM push_subscriptions WHERE endpoint_hash=? AND user_id=?',[hash('sha256',$report->getEndpoint()),$userId]);
  }
 }catch(Throwable){error_log('saikes: push delivery failed');}
}
