<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/layout.php';
security_headers();
session();
header('Cache-Control: no-store');
page_header('Біз туралы', 'about.js'); ?>
<section class="about-page" data-no-i18n aria-labelledby="about-heading">
 <div class="about-lead">
  <p class="kicker" data-about="eyebrow">SÁIKES / БІЗ ТУРАЛЫ</p>
  <h1 id="about-heading" data-about="title">Талаптарыңа сай жұмыс тап.</h1>
  <p data-about="intro">SÁIKES жұмыс іздеушілер мен жұмыс берушілерді бір жерге жинайды. Вакансияның неліктен сәйкес екенін көріп, өтінімнің мәртебесін сол жерде бақылайсың.</p>
  <a class="primary" href="index.php" data-about="start">Вакансияларға өту</a>
 </div>
 <div class="section-title"><h2 data-about="how">Қалай жұмыс істейді?</h2></div>
 <div class="about-grid">
  <article class="card"><span class="tile" aria-hidden="true">1</span><h3 data-about="find">Ізде</h3><p data-about="findBody">Қаланы, мамандықты және дағдыларыңды жаз немесе микрофонмен айт.</p></article>
  <article class="card"><span class="tile" aria-hidden="true">2</span><h3 data-about="understand">Салыстыр</h3><p data-about="understandBody">Сәйкестік пайызын, есептелген критерийлерді және қай дағды жетіспейтінін көр.</p></article>
  <article class="card"><span class="tile" aria-hidden="true">3</span><h3 data-about="follow">Хабардар бол</h3><p data-about="followBody">Өтінім жібер. Жұмыс беруші мәртебесін өзгертсе, SÁIKES хабар береді.</p></article>
 </div>
 <div class="info"><strong data-about="plain">Сәйкестік пайызы жұмысқа қабылдау шешімі емес.</strong> <span data-about="plainBody">Ол саған ұсынысты салыстыруға көмектеседі. Соңғы шешімді жұмыс беруші қабылдайды.</span></div>
</section>
<?php page_footer(); ?>

