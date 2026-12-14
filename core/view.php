<?php
declare(strict_types=1);

function page_start(string $title, bool $admin = false): void
{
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
        <nav><a href="<?= e(url()) ?>">Сайт</a><a href="<?= e(url('taxonomy.php')) ?>">Рубрики</a><a href="<?= e(url('views.php')) ?>">Представления</a><a href="<?= e(url('admin/')) ?>">Управление</a><?php if($admin): ?><a href="<?= e(url('admin/materials.php')) ?>">Материалы</a><a href="<?= e(url('admin/types.php')) ?>">Структура</a><a href="<?= e(url('admin/taxonomy.php')) ?>">Таксономия</a><a href="<?= e(url('admin/views.php')) ?>">Views</a><?php endif; ?></nav>
    </div>
</header>
<main class="wrap <?= $admin ? 'admin' : '' ?>">
<?php
}

function page_end(): void
{
    ?></main>
<footer class="wrap footer">Универсальная модульная CMS · <?= e(CMS_VERSION) ?></footer>
</body>
</html><?php
}
