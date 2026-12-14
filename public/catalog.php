<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/layout.php';
security_headers();
session();
header('Cache-Control: no-store');
function strq(string $key): string {return is_string($_GET[$key]??null)?$_GET[$key]:'';}
function option(string $val,string $label,string $field): void { ?><option value="<?= e($val) ?>"<?= strq($field)===$val?' selected':'' ?>><?= e($label) ?></option><?php }
function page_link(int $i): string {return 'catalog.php?'.http_build_query(['q'=>strq('q'),'city'=>strq('city'),'field'=>strq('field'),'period'=>strq('period'),'sort'=>strq('sort'),'page'=>$i]);}
try{$r=catalog($_GET);$err=false;}catch(Throwable $e){http_response_code(503);$err=true;$r=['rows'=>[],'page'=>1,'max'=>1,'total'=>0];error_log('saikes catalog: '.$e->getMessage());}
page_header('Каталог'); ?>
<div class="section-title"><div><p class="kicker">SÁIKES · ДЕРЕКҚОРДАҒЫ ВАКАНСИЯЛАР</p><h1>Каталог</h1><p class="muted">Сөз, қала, сала және жарияланған күні бойынша ізде.</p></div><a class="outline" href="index.php">Дауыспен іздеу</a></div>
<form class="filter-bar" action="catalog.php" method="get"><label>Сөз немесе дағды<input type="search" name="q" value="<?= e(mb_substr(strq('q'),0,120)) ?>" maxlength="120" placeholder="Мысалы, Figma"></label>
<label>Қала<select name="city"><?php option('','Барлық қала','city');foreach(CITIES as $c)option($c,$c,'city'); ?></select></label>
<label>Сала<select name="field"><?php option('','Барлық сала','field');foreach(FIELDS as $key=>$label)option($key,$label,'field'); ?></select></label>
<label>Жарияланған күні<select name="period"><?php option('','Кез келген','period');option('7','Соңғы 7 күн','period');option('30','Соңғы 30 күн','period'); ?></select></label>
<label>Сұрыптау<select name="sort"><?php option('','Алдымен жаңалары','sort');option('pay','Жалақысы жоғары','sort');option('title','Атауы A–Я','sort'); ?></select></label>
<button type="submit" class="primary">Іздеу</button></form>
<p class="results" role="status"><?= $err?'Дерекқорға қосылу мүмкін болмады.':$r['total'].' вакансия' ?></p>
<div class="cards"><?php foreach($r['rows'] as $j): ?>
<article class="card"><div class="card-top"><span class="company" data-no-i18n><?= e($j['company']) ?></span><?php if($j['is_sample']): ?><span class="pill">Үлгі</span><?php endif ?></div><h3 data-no-i18n><?= e($j['title']) ?></h3>
<p class="meta"><?= e($j['city'].' · '.$j['mode'].' · '.$j['schedule']) ?></p>
<p class="salary"><?= number_format((int)$j['low']*1000,0,'.',' ') ?>–<?= number_format((int)$j['high']*1000,0,'.',' ') ?> ₸</p><p data-no-i18n><?= e($j['description']) ?></p>
<div class="card-foot"><a class="outline" href="<?= e('index.php?open='.$j['id']) ?>">Вакансияны көру</a></div></article>
<?php endforeach; if(!$r['rows']&&!$err): ?><div class="empty">Вакансия табылмады. Басқа сүзгіні қолданып көр.</div><?php endif; ?></div>
<?php if($r['max']>1): ?><nav class="pager" aria-label="Беттер"><?php if($r['page']>1): ?><a class="outline" href="<?= e(page_link($r['page']-1)) ?>">Алдыңғы</a><?php endif ?><span><?= $r['page'] ?> / <?= $r['max'] ?></span><?php if($r['page']<$r['max']): ?><a class="outline" href="<?= e(page_link($r['page']+1)) ?>">Келесі</a><?php endif ?></nav><?php endif;
page_footer();

