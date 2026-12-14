<?php
declare(strict_types=1);
require __DIR__ . '/../core/bootstrap.php';
require_installation();
try {
    require_admin();
    if (!materials_ready()) {
        redirect('admin/');
    }
    $id = material_id($_GET['id'] ?? '');
    $row = material_find($id);
    if (!$row) {
        not_found();
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        material_delete($id);
        remove_image($row['image_name']);
        redirect('admin/materials.php?deleted=1');
    }
} catch (Throwable $error) {
    unavailable($error);
}
page_start('Удаление материала', true);
?>
<section class="panel narrow"><h1>Удалить материал?</h1><p>«<?= e($row['title']) ?>» будет удалён без возможности восстановления через CMS.</p>
<form method="post"><?= csrf_field() ?><div class="form-actions"><button class="danger">Удалить</button><a href="<?= e(url('admin/materials.php')) ?>">Отмена</a></div></form></section>
<?php page_end(); ?>
