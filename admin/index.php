<?php
declare(strict_types=1);
require __DIR__ . '/../core/bootstrap.php';
require_installation();
try {
    $user = require_admin();
    $settings = site_settings();
    $schema = (int) database()->query('SELECT MAX(version) FROM cms_schema_migrations')->fetchColumn();
    $serverVersion = database()->getAttribute(PDO::ATTR_SERVER_VERSION);
} catch (Throwable $error) {
    unavailable($error);
}
page_start('Административная панель', true);
?>
<div class="admin-header">
    <div><div class="eyebrow">Управление сайтом</div><h1>Административная панель</h1><p><?= e($settings['site_name'] ?? '') ?></p></div>
    <form class="inline" method="post" action="<?= e(url('admin/logout.php')) ?>">
        <?= csrf_field() ?><button class="secondary">Выйти</button>
    </form>
</div>
<div class="admin-grid">
    <section class="panel"><h2>Состояние системы</h2><dl>
        <dt>CMS</dt><dd><?= e(CMS_VERSION) ?></dd>
        <dt>PHP</dt><dd><?= e(PHP_VERSION) ?></dd>
        <dt>База данных</dt><dd><?= e($serverVersion) ?></dd>
        <dt>Схема БД</dt><dd><?= e($schema) ?></dd>
        <dt>Подключение</dt><dd>Работает</dd>
    </dl></section>
    <section class="panel"><h2>Учётная запись</h2><dl>
        <dt>Имя</dt><dd><?= e($user['username']) ?></dd>
        <dt>Роль</dt><dd>Администратор</dd>
    </dl><p><a href="<?= e(url()) ?>">Открыть сайт</a></p></section>
    <section class="panel"><h2>Материалы</h2><p>Управление материалами появится в версии 0.2 после приёмки ядра.</p></section>
</div>
<?php page_end(); ?>
