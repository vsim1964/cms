<?php
declare(strict_types=1);
require __DIR__.'/../core/bootstrap.php';
require_installation();
try{require_admin();if(!materials_ready()){redirect('admin/');}$types=content_types();}catch(Throwable $error){unavailable($error);}
page_start('Выбор типа материала',true);
?>
<p><a href="<?= e(url('admin/materials.php')) ?>">Материалы</a></p><h1>Создание материала</h1><p>Выберите тип материала.</p>
<div class="admin-grid"><?php foreach($types as $type): ?><section class="panel"><h2><?= e($type['label']) ?></h2><p><?= e($type['description']) ?></p><a class="button" href="<?= e(url('admin/material-edit.php?type='.$type['id'])) ?>">Создать</a></section><?php endforeach; ?></div>
<?php page_end(); ?>
