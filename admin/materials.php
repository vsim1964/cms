<?php
declare(strict_types=1);
require __DIR__ . '/../core/bootstrap.php';
require_installation();
try {
    $user=require_material_access();
    if (!materials_ready()) {
        redirect('admin/');
    }
    $filter = $_GET['status'] ?? '';
    $filter = is_string($filter) && in_array($filter, ['draft','review','published'], true) ? $filter : '';
    $page = max(1, min(100000, material_id($_GET['page'] ?? '1')));
    $types = content_types();
    $typeId = material_id($_GET['type'] ?? '');
    if ($typeId && !content_type($typeId)) { $typeId=0; }
    $rows = managed_material_list($user,$page,$filter,$typeId);
} catch (Throwable $error) {
    unavailable($error);
}
page_start('Материалы', true);
?>
<div class="admin-header"><div><p><a href="<?= e(url('admin/')) ?>">Управление</a> / Материалы</p><h1>Материалы</h1></div>
<div class="actions"><?php if(any_content_permission($user,'create')): ?><a class="button" href="<?= e(url('admin/material-create.php')) ?>">Создать материал</a><?php endif; ?><?php if(is_superadmin($user)): ?> <a class="button" href="<?= e(url('admin/materials-import.php')) ?>">Импорт JSON</a> <a class="button" href="<?= e(url('admin/materials-export.php')) ?>">Экспорт JSON</a><?php endif; ?></div></div>
<?php if(has_permission($user,'manage_types')): ?><p><a href="<?= e(url('admin/types.php')) ?>">Настроить типы и поля</a></p><?php endif; ?>
<?php if (isset($_GET['saved'])): ?><p class="notice">Материал сохранён.</p><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><p class="notice">Материал удалён.</p><?php endif; ?>
<section class="panel">
<div class="filterbar">
<?php foreach ([''=>'Все','draft'=>'Черновики','review'=>'Редактура','published'=>'Опубликованные'] as $key=>$label): ?>
<a class="<?= $filter === $key ? 'active' : '' ?>" href="<?= e(url('admin/materials.php?status=' . $key . '&type=' . $typeId)) ?>"><?= e($label) ?></a>
<?php endforeach; ?>
</div>
<form class="filter-types" method="get"><input type="hidden" name="status" value="<?= e($filter) ?>"><label for="type">Тип материала</label><select id="type" name="type"><option value="0">Все типы</option><?php foreach($types as $type): ?><option value="<?= e($type['id']) ?>" <?= (int)$type['id']===$typeId?'selected':'' ?>><?= e($type['label']) ?></option><?php endforeach; ?></select><button>Показать</button></form>
<?php if (!$rows): ?><p>Материалов нет.</p><?php else: ?>
<?php $bulkForm=bulk_toolbar('materials',0); ?><div class="table-wrap"><table><thead><tr><?php bulk_header($bulkForm); ?><th>Заголовок</th><th>Тип</th><th>Дата</th><th>Автор</th><th>Статус</th><th>Действия</th></tr></thead><tbody>
<?php foreach (array_slice($rows,0,20) as $row): ?>
<tr><?php bulk_checkbox($bulkForm,(int)$row['id'],$row['title'],material_permission($user,'delete',$row,(int)$row['type_id'])||material_can_change_status($user,$row,(int)$row['type_id'],'review')); ?><td><?= e($row['title']) ?></td><td><?= e($row['type_label']) ?></td><td><?= e($row['material_date']) ?></td><td><?= e($row['username']) ?></td><td><span class="status <?= e($row['status']) ?>"><?= e(material_statuses()[$row['status']]??$row['status']) ?></span></td><td class="actions"><?php render_material_actions($user,$row,(int)$row['type_id'],false); ?><?php if(is_superadmin($user)): ?><a href="<?= e(url('admin/material-key.php?id='.$row['id'])) ?>">Системное имя</a><?php endif; ?><?php if ($row['status']==='published'): ?> <a href="<?= e(url('material.php?id=' . $row['id'])) ?>">Открыть</a><?php endif; ?> <?php if(material_permission($user,'delete',$row,(int)$row['type_id'])): ?><a class="danger-link" href="<?= e(url('admin/material-delete.php?id=' . $row['id'])) ?>">Удалить</a><?php endif; ?> <?php if($row['status']!=='published'&&material_can_read($user,$row,(int)$row['type_id'])): ?><a href="<?= e(url('admin/material-preview.php?id='.$row['id'])) ?>">Просмотр</a><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?>
<div class="pagination"><?php if ($page>1): ?><a href="<?= e(url('admin/materials.php?status='.$filter.'&type='.$typeId.'&page='.($page-1))) ?>">Назад</a><?php endif; ?><?php if (count($rows)>20 && $page<100000): ?><a href="<?= e(url('admin/materials.php?status='.$filter.'&type='.$typeId.'&page='.($page+1))) ?>">Далее</a><?php endif; ?></div>
</section>
<?php page_end(); ?>
