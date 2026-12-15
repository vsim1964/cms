<?php
declare(strict_types=1);
require __DIR__ . '/core/bootstrap.php';
require_installation();
try {
    $row = materials_ready() ? material_find(material_id($_GET['id'] ?? ''), true) : null;
    if (!$row) {
        not_found();
    }
    $type = content_type_for_material((int)$row['id']);
    $fields = public_field_values((int)$row['id']);
    $terms = material_terms((int)$row['id']);
    $relatedPage=max(1,min(100000,material_id($_GET['related_page']??'1')));
    $related=public_reverse_references((int)$row['id'],$relatedPage);
} catch (Throwable $error) {
    unavailable($error);
}
page_start($row['title'],false,['scope'=>'material','key'=>(string)$row['id'],'type_id'=>(int)($type['id']??0)]);
?>
<p><a href="<?= e(url()) ?>">Все материалы</a></p>
<article class="panel article"><h1><?= e($row['title']) ?></h1><p class="muted"><?= e($type['label'] ?? '') ?> · <time datetime="<?= e($row['material_date']) ?>"><?= e($row['material_date']) ?></time></p>
<?php if ($row['image_name']): ?><img class="article-image" src="<?= e(url('image.php?id='.$row['id'])) ?>" alt=""><?php endif; ?>
<?php render_public_fields($fields); ?>
<?php if(trim($row['body'])!==''): ?><div class="article-body"><?= e($row['body']) ?></div><?php endif; ?>
<?php render_material_terms($terms); ?>
<?php render_reverse_references($related,(int)$row['id'],$relatedPage); ?></article>
<?php page_end(); ?>
