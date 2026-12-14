<?php
declare(strict_types=1);
require __DIR__ . '/core/bootstrap.php';
require_installation();
try {
    $settings = site_settings();
} catch (Throwable $error) {
    unavailable($error);
}
$title = $settings['site_name'] ?? 'Мой сайт';
page_start($title);
?>
<section class="hero">
    <div class="eyebrow">Версия <?= e(CMS_VERSION) ?></div>
    <h1><?= e($title) ?></h1>
    <p>CMS установлена. Здесь будут опубликованные материалы вашего сайта.</p>
    <a class="button" href="<?= e(url('admin/')) ?>">Административная панель</a>
</section>
<?php page_end(); ?>
