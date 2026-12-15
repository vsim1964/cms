<?php
declare(strict_types=1);
require_once __DIR__.'/core/bootstrap.php';
require_installation();
try{
 $id=material_id($_GET['id']??'');$term=materials_ready()?taxonomy_term($id):null;if(!$term){not_found();}
 $page=max(1,min(100000,material_id($_GET['page']??'1')));
 $rows=published_term_materials($id,$page);
 $children=array_filter(vocabulary_terms((int)$term['vocabulary_id']),fn($t)=>(int)($t['parent_id']??0)===$id);
 $parent=$term['parent_id']?taxonomy_term((int)$term['parent_id']):null;
}catch(Throwable $error){unavailable($error);}
page_start($term['label'],false,['scope'=>'term','key'=>(string)$term['id']]);
?>
<p><a href="<?= e(url('taxonomy.php')) ?>">Рубрики</a> / <a href="<?= e(url('vocabulary.php?id='.$term['vocabulary_id'])) ?>"><?= e($term['vocabulary_label']) ?></a><?php if($parent): ?> / <a href="<?= e(url('term.php?id='.$parent['id'])) ?>"><?= e($parent['label']) ?></a><?php endif; ?></p>
<section class="panel"><h1><?= e($term['label']) ?></h1><p class="article-body"><?= e($term['description']) ?></p>
<?php if($children): ?><h2>Подрубрики</h2><div class="term-row"><?php foreach($children as $child): ?><a class="term-chip" href="<?= e(url('term.php?id='.$child['id'])) ?>"><?= e($child['label']) ?></a><?php endforeach; ?></div><?php endif; ?></section>
<h2>Материалы рубрики</h2>
<?php if(!$rows): ?><section class="panel"><p>Опубликованных материалов пока нет.</p></section><?php endif; ?>
<?php foreach(array_slice($rows,0,20) as $row): ?><article class="panel material-card"><?php if($row['image_name']): ?><a href="<?= e(url('material.php?id='.$row['id'])) ?>"><img src="<?= e(url('image.php?id='.$row['id'])) ?>" alt=""></a><?php endif; ?><div><p class="muted"><?= e($row['type_label']) ?> · <?= e($row['material_date']) ?></p><h2><a href="<?= e(url('material.php?id='.$row['id'])) ?>"><?= e($row['title']) ?></a></h2><?php if($row['excerpt']!==''): ?><p class="excerpt"><?= e($row['excerpt']) ?></p><?php endif; ?><a href="<?= e(url('material.php?id='.$row['id'])) ?>">Читать полностью</a></div></article><?php endforeach; ?>
<div class="pagination"><?php if($page>1): ?><a href="<?= e(url('term.php?id='.$id.'&page='.($page-1))) ?>">Назад</a><?php endif; ?><?php if(count($rows)>20&&$page<100000): ?><a href="<?= e(url('term.php?id='.$id.'&page='.($page+1))) ?>">Далее</a><?php endif; ?></div>
<?php page_end(); ?>
