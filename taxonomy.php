<?php
declare(strict_types=1);
require __DIR__.'/core/bootstrap.php';
require_installation();
try{$rows=materials_ready()?vocabularies():[];}catch(Throwable $error){unavailable($error);}
page_start('Рубрики',false,['scope'=>'taxonomy']);
?>
<h1>Рубрики</h1><div class="admin-grid"><?php foreach($rows as $row): ?><section class="panel"><h2><a href="<?= e(url('vocabulary.php?id='.$row['id'])) ?>"><?= e($row['label']) ?></a></h2><p><?= e($row['description']) ?></p></section><?php endforeach; ?></div>
<?php if(!$rows): ?><p>Словарей пока нет.</p><?php endif; ?><?php page_end(); ?>
