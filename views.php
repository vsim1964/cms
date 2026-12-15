<?php
declare(strict_types=1);
require __DIR__.'/core/bootstrap.php';
require_installation();
try{$rows=materials_ready()?views_list(true):[];}catch(Throwable $error){unavailable($error);}
page_start('Представления',false,['scope'=>'views']);
?>
<h1>Представления</h1><div class="admin-grid"><?php foreach($rows as $row): ?><section class="panel"><h2><a href="<?= e(url('view.php?name='.$row['machine_name'])) ?>"><?= e($row['label']) ?></a></h2><p><?= e($row['description']) ?></p></section><?php endforeach; ?></div><?php if(!$rows): ?><p>Представлений пока нет.</p><?php endif; ?><?php page_end(); ?>
