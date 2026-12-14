<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
$config=dirname(__DIR__).'/src/config.local.php';
if(is_file($config)) {echo "Local config already exists. No database user changed.\n";exit(0);}
try {
 $rootPassword=getenv('SAIKES_XAMPP_ADMIN_PASSWORD');$rootPassword=$rootPassword===false?'':$rootPassword;
 $db=new PDO('mysql:host=127.0.0.1;port=3306;dbname=saikes;charset=utf8mb4','root',$rootPassword,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 if(!(int)$db->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()')->fetchColumn())throw new RuntimeException('Import the SQL first.');
 $user='saikes_'.bin2hex(random_bytes(6));$password=bin2hex(random_bytes(24));
 $db->exec("CREATE USER '".$user."'@'127.0.0.1' IDENTIFIED BY '".$password."'");
 $db->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON saikes.* TO '".$user."'@'127.0.0.1'");
 $probe=new PDO('mysql:host=127.0.0.1;port=3306;dbname=saikes;charset=utf8mb4',$user,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $probe->query('SELECT id FROM jobs LIMIT 1');
 $values=['SAIKES_DSN'=>'mysql:host=127.0.0.1;port=3306;dbname=saikes;charset=utf8mb4','SAIKES_DB_USER'=>$user,'SAIKES_DB_PASSWORD'=>$password,'SAIKES_RATE_KEY'=>bin2hex(random_bytes(32))];
 if(file_put_contents($config,"<?php\nreturn ".var_export($values,true).";\n",LOCK_EX)===false)throw new RuntimeException('Write failed.');
 echo "SÁIKES local database connection created.\n";
} catch(Throwable $e) {fwrite(STDERR,"First start XAMPP MySQL and import SAIKES-phpMyAdmin.sql at http://localhost/phpmyadmin/. If your local MySQL root has a password, use SAIKES_XAMPP_ADMIN_PASSWORD in your own terminal, not chat.\n");exit(1);}

