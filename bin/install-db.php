<?php
declare(strict_types=1);
// This is a CLI-only migration. Never copy it into public/.
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__).'/src/core.php';
$locked=false;
try {
 $pdo=db();
 $locked=(int)$pdo->query("SELECT GET_LOCK(CONCAT(DATABASE(), ':saikes-schema'), 15)")->fetchColumn()===1;
 if(!$locked) throw new RuntimeException('Could not acquire database migration lock');
 foreach (['schema.sql','profile-settings-schema.sql','map-schema.sql','resume-schema.sql','support-schema.sql','support-whatsapp-schema.sql','interview-schema.sql','seed.sql'] as $file) {
  if($file==='seed.sql' && env('SAIKES_SEED_SAMPLES','0')!=='1') continue;
  $sql=file_get_contents(dirname(__DIR__).'/'.$file);
  if($sql===false) throw new RuntimeException('Missing database migration file');
  $sql=preg_replace('/^\s*(?:CREATE\s+DATABASE[^\r\n]+|USE\s+saikes\s*;)\s*$/mi','',$sql);
  // Files are bundled, trusted SQL. These files contain no semicolons in string literals.
  foreach(explode(';',$sql) as $stmt) if(trim($stmt)!=='') $pdo->exec($stmt);
 }
 fwrite(STDOUT,"SÁIKES schema is ready.\n");
} catch(Throwable $err) {
 fwrite(STDERR,"SÁIKES schema setup failed: ".$err::class."\n");
 exit(1);
} finally {
 if($locked) $pdo->query("SELECT RELEASE_LOCK(CONCAT(DATABASE(), ':saikes-schema'))");
}

