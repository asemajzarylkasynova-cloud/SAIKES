<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/support-whatsapp.php';
$locked=false;
try{
 $cfg=wa_alert_config();if(!$cfg){echo "Automatic WhatsApp alerts are disabled.\n";exit(0);}
 $mode=$argv[1]??'status';
 if(!in_array($mode,['init','send','status','retry-rejected'],true))throw new RuntimeException('Use init, send, status or retry-rejected TICKET_ID.');
 $locked=(int)query("SELECT GET_LOCK(CONCAT(DATABASE(), ':wa-alert'), 2)")->fetchColumn()===1;
 if(!$locked)throw new RuntimeException('Another WhatsApp alert worker is running.');
 if($mode==='init'){
  $limit=(string)query('SELECT COALESCE(MAX(id),0) FROM support_tickets')->fetchColumn();
  query('INSERT INTO support_whatsapp_delivery(id,state) VALUES (0,?) ON DUPLICATE KEY UPDATE id=id',[$limit]);
  echo "Initialized without alerting for old tickets.\n";
 }else{
  $limit=query('SELECT state FROM support_whatsapp_delivery WHERE id=0')->fetchColumn();
  if($limit===false)throw new RuntimeException('Run init first. Existing tickets will not trigger alerts.');
  if($mode==='status'){
   foreach(query('SELECT state,COUNT(*) n FROM support_whatsapp_delivery WHERE id<>0 GROUP BY state') as $r)echo $r['state'].': '.$r['n']."\n";
  }elseif($mode==='retry-rejected'){
   $id=intRange($argv[2]??null,1,PHP_INT_MAX);
   query("DELETE FROM support_whatsapp_delivery WHERE id=? AND state='rejected'",[$id]);
  }else{
   if(!function_exists('curl_init'))throw new RuntimeException('PHP cURL is not installed.');
   $rows=query('SELECT t.id FROM support_tickets t LEFT JOIN support_whatsapp_delivery r ON r.id=t.id WHERE t.id>? AND t.answer IS NULL AND r.id IS NULL ORDER BY t.id LIMIT 12',[$limit])->fetchAll();
   foreach($rows as $row){
    $id=(int)$row['id'];
    query("INSERT INTO support_whatsapp_delivery(id,state) VALUES (?,'uncertain')",[$id]);
    $state=wa_alert_send($cfg,$id);
    query('UPDATE support_whatsapp_delivery SET state=? WHERE id=?',[$state,$id]);
    echo "Ticket #".$id.': '.$state."\n";
    if($state!=='accepted')break;
   }
  }
 }
}catch(Throwable $e){fwrite(STDERR,$e instanceof RuntimeException&&!($e instanceof PDOException)?$e->getMessage()."\n":"WhatsApp worker failed. Check private server configuration.\n");exit(1);}
finally{if($locked)query("SELECT RELEASE_LOCK(CONCAT(DATABASE(), ':wa-alert'))");}
