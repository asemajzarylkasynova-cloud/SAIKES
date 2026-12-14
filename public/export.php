<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/layout.php';
security_headers();session();
header('Cache-Control: private, no-store');
$u=user();if(!$u){http_response_code(401);echo 'Sign in to export your applications.';exit;}
$only=$_GET['job']??'';
try{
 if($only!=='')$only=job_id($only);
 $match=$only===''?'':' AND a.job_id=?';$args=[$u['id']];if($only!=='')$args[]=$only;
 if($u['role']==='employer'){
  $fields='a.id,j.title AS title,c.name AS person,a.status,a.created_at';
  $from=' JOIN jobs j ON j.id=a.job_id JOIN users c ON c.id=a.candidate WHERE j.owner=?';
 }else{
  $fields='a.id,j.title AS title,j.company AS person,a.status,a.created_at';
  $from=' JOIN jobs j ON j.id=a.job_id WHERE a.candidate=?';
 }
 $data=query('SELECT '.$fields.' FROM applications a'.$from.$match.' ORDER BY a.id DESC LIMIT 5000',$args);
 $lang=choice($_GET['lang']??'kk',['kk','ru','en']);
 $labels=match($lang){
   'ru'=>[['Вакансия',$u['role']==='employer'?'Кандидат':'Компания','Статус','Дата'],['Отправлен','На рассмотрении','Приглашение на собеседование','Закрыт']],
   'en'=>[['Job',$u['role']==='employer'?'Applicant':'Company','Status','Date'],['Submitted','Under review','Interview invitation','Closed']],
   default=>[['Вакансия',$u['role']==='employer'?'Үміткер':'Компания','Мәртебе','Күні'],STATUSES],
 };
}catch(DomainException $err){http_response_code(422);echo 'Invalid export parameters.';exit;}
catch(Throwable $err){http_response_code(503);echo 'Could not export applications.';exit;}
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="SAIKES-applications.csv"');
function csv_cell(string $v): string {return preg_match('/^[\x00-\x20\p{Z}\p{Cf}]*[=+@-]/u',$v) || preg_match('/^[\r\n\t]/',$v) ? "'".$v : $v;}
$out=fopen('php://output','wb');echo "\xEF\xBB\xBF";
fputcsv($out,$labels[0],',','"','',"\r\n");
while($row=$data->fetch())fputcsv($out,[csv_cell($row['title']),csv_cell($row['person']),$labels[1][(int)$row['status']]??$labels[1][0],$row['created_at']],',','"','',"\r\n");
fclose($out);
