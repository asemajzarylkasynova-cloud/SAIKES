<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/layout.php';
require dirname(__DIR__).'/src/resume.php';
require dirname(__DIR__).'/src/resume-pdf.php';

security_headers();
session();
header('Cache-Control: private, no-store, max-age=0');
$u=user();
if(!$u){header('Location: index.php?account=1',true,303);exit;}
$employer=$u['role']==='employer';
$candidate=$u['role']==='candidate';
$method=$_SERVER['REQUEST_METHOD']??'GET';
$preview=$candidate&&$method==='GET'&&($_GET['preview']??null)==='1';
$resolve=null;$owner=(int)$u['id'];$notice='';$error='';$story='';$file=null;$applications=[];$followups=[];$draft=resume_fields([]);
$action=is_string($_GET['action']??null)?$_GET['action']:'';
$select=isset($_GET['application'])?$_GET['application']:null;
$appId=0;$intent='';$photo=null;$profilePhoto=false;
function resume_sections(array $draft,string $language):array {
 $ru=['Желаемая должность','О себе','Профессиональные навыки','Опыт работы','Образование и курсы','Проекты и достижения'];
 $en=['Desired role','About me','Professional skills','Work experience','Education and training','Projects and achievements'];
 $sections=[];
 foreach(array_keys(RESUME_FIELDS) as $i=>$key)if($draft[$key]!==''){
  $sections[]=[match($language){'ru'=>$ru[$i],'en'=>$en[$i],default=>RESUME_FIELDS[$key][0]},$draft[$key]];
 }
 return $sections;
}
function resume_pdf_response(string $name,array $draft,string $lang,?string $photo):never {
 $sections=resume_sections($draft,$lang);
 $headline=$draft['role']??'';
 if($headline!=='')array_shift($sections);
 $pdf=resume_pdf($name,$sections,$photo,$headline);
 header('Content-Type: application/pdf');
 header('Content-Disposition: attachment; filename="SAIKES-resume.pdf"');
 header('Content-Length: '.strlen($pdf));
 echo $pdf;exit;
}
try{
 if(!$employer&&!$candidate)bad('Бұл әрекетке рұқсат жоқ.',403);
 if($employer){
  if($method!=='GET')bad('Бұл әрекетке рұқсат жоқ.',403);
  $appId=intRange($select,1,PHP_INT_MAX);
  $resolve=resume_shared_application($owner,$appId);
  $owner=(int)$resolve['candidate'];
 } elseif($select!==null)bad('Бұл әрекетке рұқсат жоқ.',403);
 if($method==='GET'&&$action==='file')resume_download_file($owner);
 if($method!=='GET'&&$method!=='POST')bad('Бұл әрекетке рұқсат жоқ.',405);

 $file=query('SELECT original_name,format FROM resume_files WHERE user_id=?',[$owner])->fetch()?:null;
 $draft=resume_find_draft($owner);
 $photo=$employer?resume_shared_photo((int)$u['id'],$appId):(query('SELECT jpeg,allow_shared FROM resume_photos WHERE user_id=?',[$owner])->fetch()?:null);
 if($method==='GET'&&$action==='photo'){
  if(!$photo){http_response_code(404);exit;}
  header('Content-Type: image/jpeg');
  header('Content-Length: '.strlen($photo['jpeg']));
  header('Cross-Origin-Resource-Policy: same-origin');
  echo $photo['jpeg'];exit;
 }
 if($candidate)$profilePhoto=(bool)query("SELECT 1 FROM profile_photos WHERE user_id=? AND mime IN ('image/jpeg','image/png')",[$owner])->fetchColumn();

 if($method==='GET'&&in_array($action,['text','pdf'],true)){
  if(!array_filter($draft))bad('Түйіндеме файлы табылмады.',404);
  $language=choice($_GET['lang']??'kk',['kk','ru','en']);
  $name=$resolve['name']??$u['name'];
  if($action==='pdf')resume_pdf_response($name,$draft,$language,$photo['jpeg']??null);
  $lines=[$name];
  foreach(resume_sections($draft,$language) as [$heading,$content]){ $lines[]='';$lines[]=$heading;$lines[]=$content; }
  header('Content-Type: text/plain; charset=utf-8');
  header('Content-Disposition: attachment; filename="SAIKES-resume.txt"');
  echo implode("\r\n",$lines)."\r\n";exit;
 }

 if($candidate&&$method==='POST'){
  if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf']))bad('Сессия жаңарды. Бетті қайта жүкте.',403);
  $intent=choice($_POST['intent']??'',['generate','save','upload','delete-file','delete-draft','share','revoke','photo-upload','photo-profile','photo-privacy','photo-remove']);
  if(str_starts_with($intent,'photo-')){
   $share=($_POST['photo_shared']??null)==='1';
   if($intent==='photo-upload'){
    $fileIn=$_FILES['photo']??null;
    if(!is_array($fileIn)||($fileIn['error']??null)!==UPLOAD_ERR_OK||!is_string($fileIn['tmp_name']??null)||!is_uploaded_file($fileIn['tmp_name'])||($fileIn['size']??0)>1572864)bad('JPEG немесе PNG суретін таңда. Шегі 1,5 МБ.');
    $bytes=file_get_contents($fileIn['tmp_name']);
    if(!is_string($bytes))bad('JPEG немесе PNG суретін таңда. Шегі 1,5 МБ.');
    resume_photo_store($owner,$bytes,$share);
   }elseif($intent==='photo-profile'){
    $bytes=query("SELECT bytes FROM profile_photos WHERE user_id=? AND mime IN ('image/jpeg','image/png')",[$owner])->fetchColumn();
    if(!is_string($bytes))bad('Бейінде сурет жоқ.');
    resume_photo_store($owner,$bytes,$share);
   }elseif($intent==='photo-privacy'){
    query('UPDATE resume_photos SET allow_shared=? WHERE user_id=?',[(int)$share,$owner]);
   }else{
    query('DELETE FROM resume_photos WHERE user_id=?',[$owner]);
   }
   header('Location: resume.php?photo_saved=1#resume-photo',true,303);exit;
  }elseif($intent==='generate'){
   $story=resume_text($_POST['story']??'',5000);
   if(mb_strlen($story)<3)bad('Өзің туралы бірнеше сөз жаз немесе дауыспен айт.');
   $suggest=resume_local($story);
   if(!array_filter($suggest))bad('Мамандық, дағды немесе оқуың туралы кемінде бір дерек жаз.');
   $useCloud=$_POST['use_cloud']??null;
   $mode='Жергілікті көмекші тек сен жазған деректерді бөлімдерге бөлді.';
   if($useCloud==='1'&&resume_llm_ready()){
    session_write_close();
    $cloud=resume_cloud_draft($story,$suggest,$owner);
    if($cloud===null)$mode='AI қазір қолжетімсіз. Жергілікті нұсқа жасалды.';
    else{$suggest=$cloud;$mode='AI сенің мәтініңнен түйіндеме құрастырды.';}
   }
   foreach($suggest as $key=>$value)if($value!=='')$draft[$key]=$value;
   $followups=resume_followups($draft);
   $notice=$mode.' '.'Сақтамас бұрын мәтінді тексер.';
  }elseif($intent==='save'){
   $draft=resume_fields($_POST);
   if(!array_filter($draft))bad('Қалаған қызметті немесе түйіндеменің кемінде бір бөлімін толтыр.');
   $content=js($draft);
   query('INSERT INTO resume_drafts(user_id,content) VALUES (?,?) ON DUPLICATE KEY UPDATE content=?,changed_at=CURRENT_TIMESTAMP',[$owner,$content,$content]);
   if(($_POST['export']??'')==='pdf')resume_pdf_response($u['name'],$draft,choice($_POST['lang']??'kk',['kk','ru','en']),$photo['jpeg']??null);
   header('Location: resume.php?saved=1#edit-resume',true,303);exit;
  }elseif($intent==='upload'){
   resume_upload($owner,$_FILES['document']??[]);
   header('Location: resume.php?uploaded=1#resume-file',true,303);exit;
  }elseif($intent==='delete-file'||$intent==='delete-draft'){
   if($intent==='delete-file')query('DELETE FROM resume_files WHERE user_id=?',[$owner]);
   else query('DELETE FROM resume_drafts WHERE user_id=?',[$owner]);
   // Removing the last version also revokes all sharing so a future file is not silently shared.
   if(!(bool)query('SELECT (EXISTS(SELECT 1 FROM resume_drafts WHERE user_id=?) OR EXISTS(SELECT 1 FROM resume_files WHERE user_id=?))',[$owner,$owner])->fetchColumn()){
    query('DELETE s FROM resume_shares s JOIN applications a ON a.id=s.application_id WHERE a.candidate=?',[$owner]);
   }
   header('Location: resume.php?removed=1',true,303);exit;
  }else{
   $selected=intRange($_POST['application']??'',1,PHP_INT_MAX);
   if($intent==='share'&&!$file&&!array_filter($draft))bad('Алдымен түйіндемені сақта немесе файл жүкте.');
   resume_set_share($owner,$selected,$intent==='share');
   header('Location: resume.php?shared='.($intent==='share'?'1':'0').'#resume-access',true,303);exit;
  }
 }
 if($candidate){
  $applications=query('SELECT a.id,j.title,j.company,s.application_id AS shared FROM applications a JOIN jobs j ON j.id=a.job_id LEFT JOIN resume_shares s ON s.application_id=a.id WHERE a.candidate=? AND j.owner IS NOT NULL ORDER BY a.id DESC LIMIT 40',[$owner])->fetchAll();
  if(isset($_GET['photo_saved']))$notice='Түйіндеменің суреті жаңартылды.';
  if(isset($_GET['saved']))$notice='Түйіндеме сақталды.';
  if(isset($_GET['uploaded']))$notice='Түйіндеме файлы жүктелді.';
  if(isset($_GET['removed']))$notice='Таңдалған нұсқа өшірілді.';
  if(isset($_GET['shared']))$notice=$_GET['shared']==='1'?'Осы өтінім үшін қолжетімділік ашылды.':'Осы өтінім үшін қолжетімділік жабылды.';
 }
}catch(DomainException $ex){
 http_response_code($ex->getCode()>=400?$ex->getCode():422);$error=$ex->getMessage();
}catch(Throwable $ex){
 error_log('SÁIKES resume request failed: '.$ex::class);
 http_response_code(503);$error='Әрекетті орындау мүмкін болмады. Кейін қайталап көр.';
}
$csrf=(string)$_SESSION['csrf'];
$resumeBase='resume.php'.($appId?'?application='.$appId:'');
$resumeJoin=$appId?'&':'?';
function resume_post(string $csrf,string $intent): void { ?>
<input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="intent" value="<?=e($intent)?>">
<?php }
page_header($employer?'Кандидаттың түйіндемесі':($preview?'Түйіндемені алдын ала қарау':'Менің түйіндемем'));
?>
<link rel="stylesheet" href="resume.css?v=7">
<script defer src="mobile-mic.js?v=2"></script><script defer src="dictation.js?v=2"></script><script defer src="resume.js?v=6"></script>
<div class="resume-page">
 <section class="resume-lead" aria-labelledby="resume-heading">
  <p class="kicker"><?= $employer?'ЖҰМЫС БЕРУШІ КАБИНЕТІ':'ЖҰМЫС ІЗДЕУШІ КАБИНЕТІ' ?></p>
  <h1 id="resume-heading"><?= $employer?'Кандидаттың түйіндемесі':($preview?'Түйіндемені алдын ала қарау':'Менің түйіндемем') ?></h1>
  <p><?= $employer?'Тек осы өтінімге берілген деректер көрсетіледі.':($preview?'PDF файлын осы жерден бірден жүктеп алуға болады.':'Дайын файлыңды жүкте немесе өзің туралы айтып, өңдеуге болатын түйіндеме құрастыр.') ?></p>
  <?php if($candidate&&!$preview): ?><div class="resume-actions"><a class="primary" href="#build-resume">Мәтін немесе дауыс</a><a class="outline" href="#resume-file">Файл жүктеу</a><a class="outline" href="#resume-photo">Сурет қосу</a><?php if(array_filter($draft)): ?><a class="outline" href="resume.php?preview=1">Алдын ала қарау</a><?php endif ?></div><?php endif ?>
 </section>
 <?php if($error): ?><p class="resume-notice resume-error" role="alert"><?=e($error)?></p><?php endif ?>
 <?php if($notice): ?><div class="resume-notice" role="status"><?php foreach(explode('. ',$notice) as $part): ?><p><?=e(rtrim($part,'.').'.')?></p><?php endforeach ?></div><?php endif ?>
 <?php if($candidate&&!$preview&&($error===''||$method==='POST')): ?>
 <div class="resume-grid">
  <section class="resume-card" id="build-resume">
   <p class="kicker">МӘТІН НЕМЕСЕ ДАУЫС</p>
   <h2>Өзің туралы айт</h2>
   <p>Қандай жұмыс іздеп жүрсің? Қайда оқыдың, не істедің, қандай құралдарды білесің?</p>
   <form method="post" action="resume.php#edit-resume" class="editor-form">
    <?php resume_post($csrf,'generate') ?>
    <label for="resume-story">Әңгімең</label>
    <textarea id="resume-story" name="story" rows="6" maxlength="5000" required data-placeholder="Мысал: Дизайнер жұмысын іздеймін. Университетте маркетинг оқыдым. Figma-да мобильді қосымша прототипін жасадым."><?=e($story)?></textarea>
    <div class="resume-actions">
     <button type="button" class="outline" id="resume-mic" aria-pressed="false">Микрофон</button>
     <label for="resume-voice" class="resume-inline">Сөйлеу тілі<select id="resume-voice"><option value="kk-KZ">Қазақша</option><option value="ru-RU">Русский</option><option value="en-US">English</option></select></label>
    </div>
    <p id="resume-mic-status" class="muted" role="status" aria-live="polite"></p>
    <?php if(resume_llm_ready()): ?>
    <label class="resume-check"><input type="checkbox" name="use_cloud" value="1"><span>AI пайдалану үшін осы мәтінді OpenAI-ға жіберуге келісемін. Жеке нөмірлер мен мекенжайды жазба.</span></label>
    <?php endif ?>
    <button class="primary" type="submit">Түйіндеме жасау</button>
   </form>
  </section>
  <aside class="resume-card resume-up" id="resume-file">
   <p class="kicker">ДАЙЫН ТҮЙІНДЕМЕ</p>
   <h2>Өз файлыңды жүкте</h2>
   <p>PDF немесе DOCX, 2 МБ-қа дейін. Файл сілтемесі ашық жарияланбайды.</p>
   <form method="post" action="resume.php#resume-file" class="editor-form" enctype="multipart/form-data">
    <?php resume_post($csrf,'upload') ?>
    <label for="resume-document">Түйіндеме файлы</label>
    <input id="resume-document" type="file" name="document" required accept=".pdf,.docx">
    <button type="submit" class="primary"><?= $file?'Файлды ауыстыру':'Файлды жүктеу' ?></button>
   </form>
   <?php if($file): ?> 
   <div class="resume-file-row"><strong data-no-i18n><?=e($file['original_name'])?></strong><div class="resume-actions">
    <a class="outline" href="resume.php?action=file">Жүктеп алу</a>
    <form method="post" action="resume.php"><?php resume_post($csrf,'delete-file') ?><button type="submit" class="outline danger">Файлды өшіру</button></form>
   </div></div>
   <?php endif ?>
  </aside>
 </div>
 <section class="resume-card resume-photo-card" id="resume-photo" aria-labelledby="resume-photo-title">
  <div class="resume-photo-tile">
   <?php if($photo): ?><img src="resume.php?action=photo" width="118" height="118" alt="Түйіндемедегі сурет"><?php else: ?>
    <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><circle cx="12" cy="8" r="3.3"/><path d="M4.8 20a7.2 7.2 0 0 1 14.4 0"/></svg>
   <?php endif ?>
  </div>
  <div>
   <p class="kicker">ТҮЙІНДЕМЕ ҮЛГІСІ</p>
   <h2 id="resume-photo-title">Түйіндемедегі сурет</h2>
   <p>Сурет міндетті емес. Қоссаң, жеке алдын ала қарауда және жүктеген PDF-те көрінеді.</p>
   <form method="post" action="resume.php#resume-photo" enctype="multipart/form-data" class="resume-photo-upload">
    <?php resume_post($csrf,'photo-upload') ?>
    <label for="resume-portrait">JPEG немесе PNG, 1,5 МБ-қа дейін. HEIC ашылмаса, JPEG ретінде сақта.</label>
    <div class="resume-actions"><input type="file" id="resume-portrait" name="photo" accept="image/jpeg,image/png" required><button class="primary" type="submit"><?= $photo?'Суретті ауыстыру':'Сурет қосу' ?></button></div>
   </form>
   <?php if($profilePhoto): ?>
    <form method="post" class="resume-actions" action="resume.php#resume-photo"><?php resume_post($csrf,'photo-profile') ?><button class="outline" type="submit">Бейіндегі суретті пайдалану</button></form>
   <?php endif ?>
   <?php if($photo): ?>
    <div class="resume-photo-visibility">
    <form method="post" action="resume.php#resume-photo"><?php resume_post($csrf,'photo-privacy') ?><label><input type="checkbox" name="photo_shared" value="1" <?= $photo['allow_shared']?'checked':'' ?>> <span>Түйіндемеме рұқсат берген жұмыс берушілерге осы суретті көрсету.</span></label><button class="outline" type="submit">Көрінуін сақтау</button></form>
    <form method="post" action="resume.php#resume-photo"><?php resume_post($csrf,'photo-remove') ?><button class="outline danger" type="submit">Суретті өшіру</button></form>
    </div>
   <?php endif ?>
  </div>
 </section>
 <section class="resume-card resume-edit" id="edit-resume">
  <h2>Түйіндемені өңдеу</h2>
  <?php if($followups): ?>
   <div class="resume-prompts"><h3>Толықтыруға болатын тұстар</h3><ul><?php foreach($followups as $prompt): ?><li><?=e($prompt)?></li><?php endforeach ?></ul><p>Жауаптарды тиісті бөлімге өзің қоса аласың.</p></div>
  <?php endif ?>
  <form method="post" action="resume.php#edit-resume" class="editor-form">
   <?php resume_post($csrf,'save') ?><input type="hidden" name="lang" value="kk" data-resume-lang>
   <div class="resume-fields">
    <?php foreach(RESUME_FIELDS as $id=>[$label,$max,$rows]): ?>
     <label for="resume-<?=e($id)?>"><?=e($label)?>
      <textarea id="resume-<?=e($id)?>" name="<?=e($id)?>" maxlength="<?=e($max)?>" rows="<?=e($rows)?>"><?=e($draft[$id])?></textarea>
     </label>
    <?php endforeach ?>
   </div>
   <p class="muted">Тек өзің білетін деректерді қалдыр. Бос бөлімдер PDF-ке кірмейді.</p>
   <div class="resume-actions"><button class="primary" type="submit" name="export" value="pdf">Сақтау және PDF жүктеу</button><button class="outline" type="submit">Тек сақтау</button>
   <?php if($file||array_filter($draft)): ?><a class="outline" href="#resume-access">Кім көретінін басқару</a><?php endif ?></div>
  </form>
  <?php if(array_filter($draft)&&$intent!=='generate'): ?><div class="resume-actions resume-separate">
   <a class="outline" href="resume.php?action=pdf&amp;lang=kk" data-resume-download>PDF жүктеп алу</a>
   <a class="outline" href="resume.php?preview=1">Алдын ала қарау</a>
   <a class="outline" href="resume.php?action=text&amp;lang=kk" data-resume-download>Мәтін ретінде жүктеп алу</a>
   <form method="post" action="resume.php"><?php resume_post($csrf,'delete-draft') ?><button type="submit" class="outline danger">Мәтіндік нұсқаны өшіру</button></form>
  </div><?php endif ?>
 </section>
 <section class="resume-card" id="resume-access">
  <h2>Түйіндемені кім көре алады?</h2>
  <p>Рұқсатты әр өтінімге өзің бересің. Жұмыс беруші түйіндеменің қазіргі нұсқасын көреді. Рұқсатты кез келген уақытта жаба аласың, бірақ бұрын жүктеп алынған көшірме өшпейді.</p>
  <?php if(!$applications): ?><p class="muted">Әзірге өтінім жібермедің.</p><?php endif ?>
  <ul class="resume-shares"><?php foreach($applications as $item): ?>
   <li><div><strong data-no-i18n><?=e($item['title'])?></strong><span data-no-i18n><?=e($item['company'])?></span></div>
   <?php if($item['shared']||$file||array_filter($draft)): ?>
   <form method="post" action="resume.php#resume-access"><?php resume_post($csrf,$item['shared']?'revoke':'share') ?><input type="hidden" name="application" value="<?=e($item['id'])?>"><button class="outline" type="submit"><?= $item['shared']?'Рұқсатты жабу':'Осы өтінімге рұқсат беру' ?></button></form>
   <?php endif ?></li>
  <?php endforeach ?></ul>
 </section>
 <?php elseif((($employer&&$resolve)||$preview)&&$error===''): ?>
 <article class="resume-card resume-employer-print">
  <div class="resume-document">
   <div class="resume-doc-head">
    <div><p class="resume-doc-logo">SÁIKES</p>
     <h2 data-no-i18n><?=e($resolve['name']??$u['name'])?></h2>
     <?php if($draft['role']!==''): ?><p class="resume-doc-role" data-no-i18n><?=e($draft['role'])?></p><?php endif ?>
    </div>
    <?php if($photo&&($file||array_filter($draft))): ?><img src="<?=e($resumeBase.$resumeJoin.'action=photo')?>" alt="Түйіндемедегі сурет" width="110" height="110"><?php endif ?>
   </div>
   <div class="resume-doc-body">
    <?php foreach(RESUME_FIELDS as $key=>[$label]): if($key!=='role'&&$draft[$key]!==''): ?>
     <section><h3><?=e($label)?></h3><p class="resume-text" data-no-i18n><?=e($draft[$key])?></p></section>
    <?php endif;endforeach ?>
   </div>
  </div>
  <?php if(!$file&&!array_filter($draft)): ?><p>Қазір көруге болатын түйіндеме жоқ.</p><?php endif ?>
  <div class="resume-actions">
   <?php if($preview): ?><a class="outline" href="resume.php#edit-resume">Өңдеуге оралу</a><?php endif ?>
   <?php if($file): ?><a class="primary" href="<?=e($resumeBase.$resumeJoin.'action=file')?>">Қоса берілген файлды жүктеп алу</a><?php endif ?>
   <?php if(array_filter($draft)): ?><a class="primary" href="<?=e($resumeBase.$resumeJoin.'action=pdf&lang=kk')?>" data-resume-download>PDF жүктеп алу</a><a class="outline" href="<?=e($resumeBase.$resumeJoin.'action=text&lang=kk')?>" data-resume-download>Мәтін ретінде жүктеп алу</a><button type="button" class="outline" id="resume-print">Басып шығару</button><?php endif ?>
  </div>
 </article>
 <?php endif ?>
</div>
<?php page_footer(); ?>
