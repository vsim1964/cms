<?php
declare(strict_types=1);
require __DIR__.'/../core/bootstrap.php';
require_installation();
try{
 require_permission('manage_blocks');if(!materials_ready()){redirect('admin/');}
 $blocks=blocks_list();$regions=block_regions();$kinds=block_kinds();$scopes=block_scopes();
 $types=[];foreach(content_types() as $type){$types[(int)$type['id']]=$type['label'];}
}catch(Throwable $error){unavailable($error);}
page_start('Блоки и регионы',true);
?>
<div class="admin-header"><div><p><a href="<?= e(url('admin/')) ?>">Управление</a> / Структура</p><h1>Блоки и регионы</h1></div><a class="button" href="<?= e(url('admin/block-edit.php')) ?>">Создать блок</a></div>
<p>Блоки расположены по регионам и порядку. Пустые регионы не занимают место.</p>
<p><a class="button secondary" href="<?= e(url('admin/regions.php')) ?>">Реестр регионов и типы страниц</a></p>
<?php if(isset($_GET['saved'])): ?><p class="notice">Изменения сохранены.</p><?php endif; ?>
<?php foreach($regions as $region=>$label): $rows=array_filter($blocks,fn($b)=>$b['region']===$region); ?>
<section class="panel"><div class="admin-header"><h2><?= e($label) ?></h2><a href="<?= e(url('admin/block-edit.php?region='.$region)) ?>">Добавить сюда</a></div>
<?php if(!$rows): ?><p class="muted">Нет блоков.</p><?php else: ?><?php $bulkForm=bulk_toolbar('blocks',0,$region); ?><div class="table-wrap"><table><thead><tr><?php bulk_header($bulkForm); ?><th>Название</th><th>Вид</th><th>Порядок</th><th>Видимость</th><th>Статус</th><th>Действия</th></tr></thead><tbody>
<?php foreach($rows as $row): ?><tr><?php bulk_checkbox($bulkForm,(int)$row['id'],$row['label'],true); ?><td><?= e($row['label']) ?></td><td><?= e($kinds[$row['kind']]??$row['kind']) ?></td><td><?= e($row['weight']) ?></td><td><?= e($scopes[$row['page_scope']]??$row['page_scope']) ?><?= $row['page_key']!==''?' · '.e($row['page_key']):'' ?><?= $row['material_type_id']?' · '.e($types[(int)$row['material_type_id']]??''):'' ?></td><td><?= $row['enabled']?'Включён':'Отключён' ?></td><td class="actions"><a href="<?= e(url('admin/block-edit.php?id='.$row['id'])) ?>">Настроить</a><a class="danger-link" href="<?= e(url('admin/block-delete.php?id='.$row['id'])) ?>">Удалить</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section><?php endforeach; ?><?php page_end(); ?>
