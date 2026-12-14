<?php
declare(strict_types=1);

function site_mobile_tabs(string $active, string $role): void {
 $icons=[
  'search'=>'<circle cx="10.5" cy="10.5" r="5.8"/><path d="m15 15 4 4"/>',
  'catalog'=>'<rect x="3.5" y="7.5" width="17" height="12" rx="2"/><path d="M9 7.5v-2a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M4 12h16m-9 0v2h2v-2"/>',
  'map'=>'<path d="M19 10c0 5.2-7 10.4-7 10.4S5 15.2 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.2"/>',
  'resume'=>'<path d="M7 3.5h7l4 4v13H6v-17h1Zm7 0v5h4M9 12h6m-6 4h6"/>',
  'applications'=>'<rect x="5" y="4" width="14" height="16" rx="2"/><path d="m8.5 10.5 1.5 1.5 3-3m-4.5 6.5h7"/>',
  'inbox'=>'<path d="M4 4.5h16v12H9l-5 3.5V4.5Zm4 5h8m-8 3.5h5"/>',
  'hr'=>'<path d="M4 20h16M7 20V5h10v15M10 9h.2m3.8 0h.2M10 13h.2m3.8 0h.2m-3 7v-3h2v3"/>',
  'account'=>'<circle cx="12" cy="8" r="3.4"/><path d="M5 20v-1a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v1"/>',
 ];
 $entries=[
  ['search','Іздеу','index.php#jobs','guest'],
  ['catalog','Каталог','catalog.php',''],
  ['map','Карта','map.php',''],
  ['resume','Түйіндеме','resume.php','candidate'],
  ['hr','HR кабинеті','index.php#employer','employer'],
  ['applications','Өтінімдер','index.php#applications','candidate'],
  ['inbox','Хабарлар','index.php?messages=1&account=1',''],
  ['account','Баптаулар','settings.php','employer'],
 ];
 ?><nav class="mobile-tabs" aria-label="Жылдам мәзір" data-role="<?=e($role)?>" data-current="<?=e($active)?>">
 <?php foreach($entries as [$key,$label,$href,$roles]): ?>
 <a data-tab="<?=e($key)?>" href="<?=e($href)?>"<?= $roles!==''?' data-roles="'.e($roles).'"':'' ?><?= $roles!==''&&!in_array($role,explode(',',$roles),true)?' hidden':'' ?><?= $active===$key?' aria-current="page"':'' ?><?= $key==='inbox'?' data-mobile-inbox':($key==='applications'?' aria-label="Менің өтінімдерім"':'') ?>>
  <span class="mobile-tab-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><?= $icons[$key] ?></svg><?php if($key==='inbox'): ?><span class="mobile-inbox-badge" aria-hidden="true" hidden></span><?php endif ?></span>
  <span class="mobile-tab-label"><?=e($label)?></span>
 </a>
 <?php endforeach ?></nav><?php
}
