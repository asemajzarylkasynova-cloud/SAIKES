<?php
declare(strict_types=1);
function wa_alert_config(): ?array {
 if(env('SAIKES_WA_AUTO')!=='1')return null;
 $fields=['version'=>['SAIKES_WA_GRAPH_VERSION','/^v[0-9]{1,2}\.0$/D'],'phoneId'=>['SAIKES_WA_SENDER_ID','/^[0-9]{5,30}$/D'],'to'=>['SAIKES_WA_OPERATOR_NUMBER','/^[1-9][0-9]{8,14}$/D'],'token'=>['SAIKES_WA_TOKEN','/^[A-Za-z0-9_.|\-]{12,1800}$/D'],'template'=>['SAIKES_WA_TEMPLATE','/^[a-z][a-z0-9_]{0,100}$/D'],'language'=>['SAIKES_WA_TEMPLATE_LANG','/^[a-z]{2,3}(?:_[A-Z]{2})?$/D']];
 $out=[];
 foreach($fields as $key=>[$k,$pattern]){ $v=env($k);if(!preg_match($pattern,$v))throw new RuntimeException('Missing or invalid WhatsApp setting: '.$k);$out[$key]=$v; }
 return $out;
}
function wa_alert_payload(array $config,int $ticketId): array {
 return ['messaging_product'=>'whatsapp','recipient_type'=>'individual','to'=>$config['to'],'type'=>'template','template'=>[
 'name'=>$config['template'],'language'=>['code'=>$config['language']],
 'components'=>[['type'=>'body','parameters'=>[['type'=>'text','text'=>(string)$ticketId]]]]]];
}
function wa_alert_send(array $config,int $ticketId): string {
 $curl=curl_init('https://graph.facebook.com/'.$config['version'].'/'.$config['phoneId'].'/messages');
 $reply='';
 curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>9,
 CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$config['token'],'Content-Type: application/json'],
 CURLOPT_POSTFIELDS=>js(wa_alert_payload($config,$ticketId)),
 CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$reply):int{if(strlen($reply)+strlen($chunk)>22000)return 0;$reply.=$chunk;return strlen($chunk);}]);
 $ok=curl_exec($curl);$code=(int)curl_getinfo($curl,CURLINFO_HTTP_CODE);
 if($ok===false||$code>=500||$code===0)return 'uncertain';
 $data=json_decode($reply,true);
 if($code>=200&&$code<300&&is_string($data['messages'][0]['id']??null))return 'accepted';
 return $code>=400?'rejected':'uncertain';
}
