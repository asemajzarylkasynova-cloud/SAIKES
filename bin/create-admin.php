<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
require dirname(__DIR__).'/src/core.php';
$action=$argv[1]??'';
$email=strtolower(trim($argv[2]??''));
if($argc!==3||!in_array($action,['create','remove'],true)||strlen($email)>180||!filter_var($email,FILTER_VALIDATE_EMAIL)){
 fwrite(STDERR,"Usage: php bin/create-admin.php create <email>\n       php bin/create-admin.php remove <email>\n");exit(2);
}
try{
 if($action==='remove'){
  $count=query('DELETE FROM admins WHERE email=?',[$email])->rowCount();
  echo $count?"Administrator account removed.\n":"No account found.\n";
  exit($count?0:1);
 }
 if(query('SELECT id FROM admins WHERE email=?',[$email])->fetchColumn()){
  fwrite(STDERR,"An administrator with that email already exists.\n");exit(1);
 }
 $password=bin2hex(random_bytes(18));
 query('INSERT INTO admins(email,password_hash) VALUES(?,?)',[$email,password_hash($password,PASSWORD_DEFAULT)]);
 echo "Administrator account created. Save this password securely; it is shown only once:\n".$password."\n";
}catch(Throwable){
 fwrite(STDERR,"Could not change the administrator account. Check the database settings and import the schema before retrying.\n");exit(1);
}
