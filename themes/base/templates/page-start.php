<?php
declare(strict_types=1);
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — <?= e($state['site_name']) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/main.css')) ?>">
<?php if($themed): ?><link rel="stylesheet" href="<?= e(url('themes/base/style.css')) ?>">
<link rel="stylesheet" href="<?= e(url('themes/'.$state['key'].'/style.css')) ?>">
<link rel="stylesheet" href="<?= e(url('theme-css.php')) ?>"><?php endif; ?>
</head>
<body class="<?= $themed?'public-theme theme-'.e($state['key']):($admin?'admin-theme':'') ?>">
<header class="topbar"><div class="wrap topbar-inner">
<a class="brand" href="<?= e(url()) ?>"><?php if($themed&&$state['logo']!==''): ?><img class="site-logo" src="<?= e(url('logo.php')) ?>" alt=""><?php endif; ?><?= e($state['site_name']) ?><?php if(!$themed): ?> <span><?= e(CMS_VERSION) ?></span><?php endif; ?></a>
<nav><a href="<?= e(url()) ?>">Сайт</a><a href="<?= e(url('taxonomy.php')) ?>">Рубрики</a><a href="<?= e(url('views.php')) ?>">Представления</a><a href="<?= e(url('admin/')) ?>">Управление</a><?php if($admin): ?><a href="<?= e(url('admin/materials.php')) ?>">Материалы</a><a href="<?= e(url('admin/types.php')) ?>">Структура</a><a href="<?= e(url('admin/taxonomy.php')) ?>">Таксономия</a><a href="<?= e(url('admin/views.php')) ?>">Views</a><a href="<?= e(url('admin/blocks.php')) ?>">Блоки</a><a href="<?= e(url('admin/themes.php')) ?>">Оформление</a><?php endif; ?></nav>
</div></header>
<?php if(!empty($regions['header'])): ?><div class="wrap region-header"><?= $regions['header'] ?></div><?php endif; ?>
<?php if(!empty($regions['navigation'])): ?><div class="wrap region-navigation"><?= $regions['navigation'] ?></div><?php endif; ?>
<?php if($columns): ?><div class="wrap site-layout<?= e($columns) ?>"><?php if(!empty($regions['left'])): ?><aside class="region-left" aria-label="Левая колонка"><?= $regions['left'] ?></aside><?php endif; ?><main class="site-main"><?php else: ?><main class="wrap <?= $admin?'admin':'' ?>"><?php endif; ?>
<?= $regions['content']??'' ?>
