<?php
declare(strict_types=1);
require __DIR__ . '/../core/bootstrap.php';
require_installation();
try {
    $user = require_admin();
    $settings = site_settings();
    $schema = schema_version(database());
    $serverVersion = database()->getAttribute(PDO::ATTR_SERVER_VERSION);
    $counts = $schema === CMS_SCHEMA_VERSION ? database()->query('SELECT status, COUNT(*) FROM cms_materials GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR) : [];
} catch (Throwable $error) {
    unavailable($error);
}
page_start('Административная панель', true);
?>
<div class="admin-header">
    <div><div class="eyebrow">Управление сайтом</div><h1>Административная панель</h1><p><?= e($settings['site_name'] ?? '') ?></p></div>
    <form class="inline" method="post" action="<?= e(url('admin/logout.php')) ?>"><?= csrf_field() ?><button class="secondary">Выйти</button></form>
</div>
<?php if ($schema < CMS_SCHEMA_VERSION): ?>
<section class="panel"><h2>Обновление базы данных</h2><p>Необходимо обновить структуру данных. Существующие настройки, пользователи и материалы сохраняются.</p><form method="post" action="<?= e(url('admin/update.php')) ?>"><?= csrf_field() ?><button>Обновить базу данных</button></form></section>
<?php elseif ($schema > CMS_SCHEMA_VERSION): ?><p class="notice error">Версия базы данных новее версии программы.</p><?php endif; ?>
<div class="admin-grid">
<?php if ($schema === CMS_SCHEMA_VERSION): ?>
<section class="panel"><h2>Материалы</h2><dl><dt>Опубликовано</dt><dd><?= e((int) ($counts['published'] ?? 0)) ?></dd><dt>Черновики</dt><dd><?= e((int) ($counts['draft'] ?? 0)) ?></dd></dl><p class="form-actions"><a class="button" href="<?= e(url('admin/materials.php')) ?>">Все материалы</a><a href="<?= e(url('admin/material-create.php')) ?>">Создать</a></p></section>
<section class="panel"><h2>Структура</h2><p>Создавайте типы материалов и настраивайте их поля.</p><a class="button" href="<?= e(url('admin/types.php')) ?>">Типы материалов</a></section>
<section class="panel"><h2>Таксономия</h2><p>Словари, термины и рубрики сайта.</p><a class="button" href="<?= e(url('admin/taxonomy.php')) ?>">Словари</a></section>
<section class="panel"><h2>Представления</h2><p>Конструктор списков, таблиц и каталогов материалов.</p><a class="button" href="<?= e(url('admin/views.php')) ?>">Настроить представления</a></section>
<section class="panel"><h2>Блоки и регионы</h2><p>Размещение содержимого и настройка видимости блоков на сайте.</p><a class="button" href="<?= e(url('admin/blocks.php')) ?>">Управление блоками</a></section>
<section class="panel"><h2>Оформление</h2><p>Темы, цвета, шрифты, макет и логотип сайта.</p><a class="button" href="<?= e(url('admin/themes.php')) ?>">Настроить оформление</a></section>
<?php endif; ?>
<section class="panel"><h2>Состояние системы</h2><dl><dt>CMS</dt><dd><?= e(CMS_VERSION) ?></dd><dt>PHP</dt><dd><?= e(PHP_VERSION) ?></dd><dt>База данных</dt><dd><?= e($serverVersion) ?></dd><dt>Схема БД</dt><dd><?= e($schema) ?></dd><dt>Подключение</dt><dd>Работает</dd></dl></section>
<section class="panel"><h2>Учётная запись</h2><dl><dt>Имя</dt><dd><?= e($user['username']) ?></dd><dt>Роль</dt><dd>Администратор</dd></dl><p><a href="<?= e(url()) ?>">Открыть сайт</a></p></section>
</div>
<?php page_end(); ?>
