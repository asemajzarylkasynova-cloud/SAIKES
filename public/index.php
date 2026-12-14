<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/layout.php';
security_headers();
session();
header('Cache-Control: no-store');
$view=$view??'jobs';
$open=is_string($_GET['open']??null)&&preg_match('/^[a-z0-9-]{1,40}$/D',$_GET['open'])?$_GET['open']:'';
if($view==='profile'&&!user()){header('Location: index.php?account=1',true,303);exit;}
$html=file_get_contents(dirname(__DIR__).'/src/app.html');
$html=str_replace('<head>','<head><meta name="saikes-backend" content="php-mysql">',$html);
$html=str_replace('<body>','<body data-start-view="'.e($view).'" data-job-open="'.e($open).'" data-account-open="'.(isset($_GET['account'])?'1':'0').'">',$html);
$html=str_replace('<p id="footer-copy">Ашық веб-нұсқа: вакансиялар үлгі ретінде берілген. Өзгерістер осы браузерде сақталады.</p>','<p id="footer-copy"><a href="support.php">Қолдау</a> · <a href="catalog.php">Вакансиялар каталогы</a> · <a href="about.php" class="web-only">Біз туралы</a></p>',$html);
ob_start();
site_mobile_tabs('search', user()['role']??'guest');
$tabs=ob_get_clean();
echo str_replace('</body>', $tabs.'</body>', $html);

