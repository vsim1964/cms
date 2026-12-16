<?php
declare(strict_types=1);
require_once __DIR__.'/../helpers.php';
[$letter,$typeFilter]=postmo_catalog_filters();
$settings=site_settings();
$intro=$settings['postmo_intro']??postmo_default_intro();
// Intro and motto belong only to the unfiltered first page of the encyclopedia.
$showIntro=$letter===''&&$typeFilter===0&&$page===1;
if($showIntro&&trim($intro)!==''): ?>
<section class="panel postmo-intro" aria-label="Об энциклопедии"><?php foreach(preg_split('/\R[ \t]*\R/u',trim($intro))?:[] as $part): $part=trim($part);if($part===''){continue;} ?>
<p<?= $part==='Автор умер! Да здравствует соавтор!'?' class="postmo-motto"':'' ?>><?= nl2br(e($part),false) ?></p><?php endforeach; ?></section>
<?php endif;
try{$items=postmo_catalog_rows($letter,$typeFilter,$page);}catch(Throwable $error){error_log('Postmo catalogue: '.get_class($error));?><p class="notice error">Не удалось загрузить указатель.</p><?php return;}
$selectedType=$typeFilter?content_type($typeFilter):null;
$sectionTitle=$selectedType?(postmo_sections()[$selectedType['machine_name']]??$selectedType['label']):'Алфавитный указатель';
if($letter!==''||$typeFilter): ?><h1 class="postmo-catalog-heading"><?= e($sectionTitle) ?><?= $letter!==''?' · '.e($letter==='latin'?'A–Z':($letter==='other'?'#':$letter)):'' ?></h1><?php endif; ?>
<section class="postmo-catalog" aria-label="Алфавитный список материалов">
<?php if(!$items): ?><p class="muted">Нет опубликованных материалов.</p><?php else: ?><ul><?php foreach(array_slice($items,0,100) as $item): ?><li><a href="<?= e(url('material.php?id='.$item['id'])) ?>"><?= e($item['title']) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
</section>
<div class="pagination"><?php if($page>1): ?><a href="<?= e(postmo_catalog_url($letter,$typeFilter,$page-1)) ?>">Назад</a><?php endif; ?><?php if(count($items)>100&&$page<100000): ?><a href="<?= e(postmo_catalog_url($letter,$typeFilter,$page+1)) ?>">Далее</a><?php endif; ?></div>
