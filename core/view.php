<?php
declare(strict_types=1);

function page_start(string $title, bool $admin = false, array $context=[]): void
{
    $regions=$admin?[]:prepare_public_regions($context);
    $GLOBALS['cms_page_regions']=$regions;
    $columns=(!empty($regions['left'])?' has-left':'').(!empty($regions['right'])?' has-right':'');
    ?><!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — CMS</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/main.css')) ?>">
</head>
<body>
<header class="topbar">
    <div class="wrap topbar-inner">
        <a class="brand" href="<?= e(url()) ?>">CMS <span><?= e(CMS_VERSION) ?></span></a>
        <nav><a href="<?= e(url()) ?>">Сайт</a><a href="<?= e(url('taxonomy.php')) ?>">Рубрики</a><a href="<?= e(url('views.php')) ?>">Представления</a><a href="<?= e(url('admin/')) ?>">Управление</a><?php if($admin): ?><a href="<?= e(url('admin/materials.php')) ?>">Материалы</a><a href="<?= e(url('admin/types.php')) ?>">Структура</a><a href="<?= e(url('admin/taxonomy.php')) ?>">Таксономия</a><a href="<?= e(url('admin/views.php')) ?>">Views</a><a href="<?= e(url('admin/blocks.php')) ?>">Блоки</a><?php endif; ?></nav>
    </div>
</header>
<?php if(!empty($regions['header'])): ?><div class="wrap region-header"><?= $regions['header'] ?></div><?php endif; ?>
<?php if(!empty($regions['navigation'])): ?><div class="wrap region-navigation"><?= $regions['navigation'] ?></div><?php endif; ?>
<?php if($columns): ?><div class="wrap site-layout<?= e($columns) ?>"><?php if(!empty($regions['left'])): ?><aside class="region-left" aria-label="Левая колонка"><?= $regions['left'] ?></aside><?php endif; ?><main class="site-main"><?php else: ?><main class="wrap <?= $admin ? 'admin' : '' ?>"><?php endif; ?>
<?= $regions['content']??'' ?>
<?php
}

function page_end(): void
{
    $regions=$GLOBALS['cms_page_regions']??[];
    ?></main>
<?php if(!empty($regions['right'])): ?><aside class="region-right" aria-label="Правая колонка"><?= $regions['right'] ?></aside><?php endif; ?>
<?php if(!empty($regions['left'])||!empty($regions['right'])): ?></div><?php endif; ?>
<?php if(!empty($regions['footer'])): ?><div class="wrap region-footer"><?= $regions['footer'] ?></div><?php endif; ?>
<footer class="wrap footer">Универсальная модульная CMS · <?= e(CMS_VERSION) ?></footer>
</body>
</html><?php
}
