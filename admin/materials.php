<?php
declare(strict_types=1);
require __DIR__ . '/../core/bootstrap.php';
require_installation();
try {
    require_admin();
    if (!materials_ready()) {
        redirect('admin/');
    }
    $filter = $_GET['status'] ?? '';
    $filter = is_string($filter) && in_array($filter, ['draft','published'], true) ? $filter : '';
    $page = max(1, min(100000, material_id($_GET['page'] ?? '1')));
    $rows = material_list(false, $page, $filter);
} catch (Throwable $error) {
    unavailable($error);
}
page_start('Материалы', true);
?>
<div class="admin-header"><div><p><a href="<?= e(url('admin/')) ?>">Управление</a> / Материалы</p><h1>Материалы</h1></div>
<a class="button" href="<?= e(url('admin/material-edit.php')) ?>">Создать материал</a></div>
<?php if (isset($_GET['saved'])): ?><p class="notice">Материал сохранён.</p><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><p class="notice">Материал удалён.</p><?php endif; ?>
<section class="panel">
<div class="filterbar">
<?php foreach ([''=>'Все','draft'=>'Черновики','published'=>'Опубликованные'] as $key=>$label): ?>
<a class="<?= $filter === $key ? 'active' : '' ?>" href="<?= e(url('admin/materials.php?status=' . $key)) ?>"><?= e($label) ?></a>
<?php endforeach; ?>
</div>
<?php if (!$rows): ?><p>Материалов нет.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Заголовок</th><th>Дата</th><th>Статус</th><th>Действия</th></tr></thead><tbody>
<?php foreach (array_slice($rows,0,20) as $row): ?>
<tr><td><?= e($row['title']) ?></td><td><?= e($row['material_date']) ?></td><td><span class="status <?= e($row['status']) ?>"><?= $row['status']==='published'?'Опубликован':'Черновик' ?></span></td><td class="actions"><a href="<?= e(url('admin/material-edit.php?id=' . $row['id'])) ?>">Изменить</a><?php if ($row['status']==='published'): ?> <a href="<?= e(url('material.php?id=' . $row['id'])) ?>">Открыть</a><?php endif; ?> <a class="danger-link" href="<?= e(url('admin/material-delete.php?id=' . $row['id'])) ?>">Удалить</a></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?>
<div class="pagination"><?php if ($page>1): ?><a href="<?= e(url('admin/materials.php?status='.$filter.'&page='.($page-1))) ?>">Назад</a><?php endif; ?><?php if (count($rows)>20 && $page<100000): ?><a href="<?= e(url('admin/materials.php?status='.$filter.'&page='.($page+1))) ?>">Далее</a><?php endif; ?></div>
</section>
<?php page_end(); ?>
