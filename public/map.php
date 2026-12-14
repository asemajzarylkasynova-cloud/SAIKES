<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/layout.php';
security_headers();
$pick = ($_GET['pick'] ?? '') === '1';
$embedded = $pick && ($_GET['embed'] ?? '') === '1';
$ancestors = $embedded ? "'self'" : "'none'";
header("Content-Security-Policy: default-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors $ancestors; img-src 'self' data: https://tile.openstreetmap.org");
if($embedded) { header('X-Frame-Options: SAMEORIGIN'); }
$focus=is_string($_GET['job']??null)&&preg_match('/^[a-z0-9-]{1,40}$/D',$_GET['job'])?$_GET['job']:'';
$rows = [];
$failed = false;
if (!$pick) {
 try {
  $sql = "SELECT j.id,j.title,j.company,j.low,j.high,m.address,m.latitude,m.longitude
          FROM job_locations m JOIN jobs j ON j.id=m.job_id
          WHERE j.city='Алматы' AND j.is_sample=0 AND j.mode<>'Қашықтан'
          AND m.address<>'' AND NOT EXISTS(SELECT 1 FROM job_moderation h WHERE h.job_id=j.id)
          ORDER BY (j.id=?) DESC,j.created_at DESC,j.id DESC LIMIT 101";
  $rows = query($sql,[$focus])->fetchAll(PDO::FETCH_ASSOC);
 } catch(Throwable $e) {
  $failed=true;
  http_response_code(503);
  error_log('saikes map query failed');
 }
}
$more=count($rows)>100;
$rows=array_slice($rows,0,100);
function valid_map_location(array $r): bool {
 return is_numeric($r['latitude']) && is_numeric($r['longitude'])
 && (float)$r['latitude']>=43.08 && (float)$r['latitude']<=43.46
 && (float)$r['longitude']>=76.65 && (float)$r['longitude']<=77.18;
}
if($embedded){ ?><!doctype html><html lang="kk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>SÁIKES · Алматы</title><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="theme.css"><script src="theme.js"></script><script defer src="i18n.js?v=7"></script></head><body class="map-embedded"><?php }
else { session(); page_header($pick?'Картадан нүкте таңдау':'Алматы картасы'); }
?>
<link rel="stylesheet" href="map-assets/leaflet.css">
<link rel="stylesheet" href="map.css?v=2">
<script defer src="map-assets/leaflet.js"></script>
<script defer src="map.js?v=2"></script>
<section id="saikes-map-view" data-map-mode="<?= $pick?'picker':'vacancies' ?>" data-map-embed="<?= $embedded?'1':'0' ?>" data-no-i18n>
 <?php if(!$embedded): ?><div class="map-heading">
  <p class="map-chip"><span aria-hidden="true">⌖</span> ALMATY / KZ</p>
  <h1 data-map-text="<?= $pick?'pickTitle':'title' ?>"><?= $pick?'Картадан нүкте таңдау':'Алматыдағы жұмыс картасы' ?></h1>
  <p class="muted" data-map-text="<?= $pick?'pickIntro':'intro' ?>"><?= $pick?'Жұмыс орнының нүктесін таңда да, екі координатты көшір.':'Жұмыс орны қай жерде екенін көр. Картада жұмыс беруші өзі көрсеткен нүктелер ғана бар.' ?></p>
 </div><?php endif ?>
 <div class="map-split">
  <div class="map-frame">
   <div id="saikes-city-map" role="region" aria-label="Алматы картасы" data-map-aria="mapLabel"></div>
   <div class="map-activate" id="map-activation">
    <p class="map-loading" data-map-text="loading">Карта жүктеліп жатыр…</p>
    <button type="button" class="primary" id="map-activate" data-map-text="loadMap">Қайта ашу</button>
    <noscript>JavaScript қажет / Требуется JavaScript / JavaScript is required.</noscript>
   </div>
   <div class="map-credits"><button id="map-reset" type="button" data-map-text="reset" hidden>Алматыға оралу</button><span id="map-live" role="status" data-map-text="ready">Карта жүктелген жоқ.</span><a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">© OpenStreetMap</a><a href="https://www.openstreetmap.org/fixthemap" target="_blank" rel="noopener" data-map-text="report">Картадағы қатені хабарлау</a></div>
  </div>
  <?php if($embedded): ?>
   <div class="map-picker-toolbar"><p class="muted" data-map-text="tapHint">Жұмыс орнына түрт. Белгі вакансияға қосылады.</p><button type="button" class="outline" id="pick-map-center" data-map-text="chooseCenter" disabled>Картаның ортасын таңдау</button></div>
   <input type="hidden" id="map-latitude"><input type="hidden" id="map-longitude">
  <?php elseif($pick): ?>
   <aside class="map-side map-selection">
    <h2 data-map-text="coords">Координаттар</h2>
    <p class="muted" data-map-text="pickHint">Панорамалап немесе масштабтап, қажетті жерді таңда. Пернетақтамен картаны жылжытып, ортасын қолдануға болады.</p>
    <button type="button" class="outline" id="pick-map-center" data-map-text="chooseCenter" disabled>Картаның ортасын таңдау</button>
    <div class="map-coords">
     <label><span data-map-text="lat">Ендік</span><input id="map-latitude" readonly inputmode="decimal" placeholder="43.24"></label>
     <label><span data-map-text="lng">Бойлық</span><input id="map-longitude" readonly inputmode="decimal" placeholder="76.94"></label>
    </div>
    <p class="muted" data-map-text="copyHint">Екі мәнді жұмыс жариялау формасына көшір.</p>
   </aside>
  <?php else: ?>
   <div class="map-side" id="job-map-list" tabindex="-1">
    <div class="map-side-title"><h2 data-map-text="addresses">Жұмыс мекенжайлары</h2><span class="map-badge" id="map-result-count"><?= count($rows) ?></span></div>
    <?php if($failed): ?><p class="empty" data-map-text="failed">Мекенжайларды жүктеу мүмкін болмады. Кейін қайта көр.</p>
    <?php elseif(!$rows): ?><div class="map-empty"><span aria-hidden="true">⌖</span><p data-map-text="empty">Әзірге Алматыда мекенжайы көрсетілген вакансия жоқ.</p><a class="outline" href="catalog.php" data-map-text="catalog">Каталогты ашу</a></div>
    <?php else: ?>
    <div class="map-tools" hidden>
      <label class="map-search"><span data-map-text="filter">Мекенжай, компания немесе жұмыс</span><input type="search" id="map-filter-text" maxlength="100"></label>
      <label class="map-filter-area"><input type="checkbox" id="map-filter-area"><span data-map-text="visible">Көріністегі нүктелер</span></label>
    </div>
    <p id="map-filter-empty" class="muted" data-map-text="noFilter" hidden>Сүзгіге сәйкес мекенжай жоқ.</p>
    <div class="map-results">
     <?php foreach($rows as $row): $pinned=valid_map_location($row); $route=$pinned?sprintf('https://www.openstreetmap.org/?mlat=%s&mlon=%s#map=17/%s/%s',$row['latitude'],$row['longitude'],$row['latitude'],$row['longitude']):'https://www.openstreetmap.org/search?query='.rawurlencode('Алматы, '.$row['address']); ?>
     <article class="map-job<?= $focus===$row['id']?' is-current':'' ?>"<?= $focus===$row['id']?' data-map-focus':'' ?> <?php if($pinned): ?>data-map-lat="<?=e($row['latitude'])?>" data-map-lng="<?=e($row['longitude'])?>"<?php endif ?>>
      <p class="map-company"><?=e($row['company'])?></p>
      <h3><a class="map-job-title" href="index.php?open=<?=e(rawurlencode($row['id']))?>"><?=e($row['title'])?></a></h3>
      <p class="muted map-address"><?=e($row['address'])?></p>
      <p class="map-pay"><?=number_format((int)$row['low']*1000,0,'.',' ')?>–<?=number_format((int)$row['high']*1000,0,'.',' ')?> ₸</p>
      <div class="map-job-actions"><?php if($pinned): ?><button class="outline map-pin-btn" type="button" data-map-text="showPin">Картадан көру</button><?php endif ?><a href="<?=e($route)?>" target="_blank" rel="noopener" data-map-text="<?= $pinned?'openOsm':'findAddress' ?>"><?= $pinned?'OpenStreetMap-та ашу':'Мекенжайды картадан іздеу' ?></a></div>
     </article>
     <?php endforeach ?>
    </div><?php if($more): ?><p class="muted" data-map-text="limit">Соңғы 100 мекенжай көрсетілген.</p><?php endif ?>
    <?php endif ?>
   </div>
  <?php endif ?>
 </div>
</section>
<?php if($embedded){ ?></body></html><?php }else{page_footer();} ?>
