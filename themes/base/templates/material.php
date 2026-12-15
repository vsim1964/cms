<?php
declare(strict_types=1);
?><p><a href="<?= e(url()) ?>">Все материалы</a></p>
<article class="panel article"><h1><?= e($row['title']) ?></h1>
<?php $display=type_metadata_options(site_settings(),(int)($type['id']??0)); $showType=$display['show_type']&&!empty($type['label']); ?>
<?php if($showType||$display['show_date']): ?><p class="muted"><?php if($showType): ?><?= e($type['label']) ?><?php endif; ?><?php if($showType&&$display['show_date']): ?> · <?php endif; ?><?php if($display['show_date']): ?><time datetime="<?= e($row['material_date']) ?>"><?= e($row['material_date']) ?></time><?php endif; ?></p><?php endif; ?>
<?php if($row['image_name']): ?><img class="article-image" src="<?= e(url('image.php?id='.$row['id'])) ?>" alt=""><?php endif; ?>
<?php render_public_fields($fields); ?>
<?php render_article_body($row); ?>
<?php render_material_terms($terms); ?>
<?php render_reverse_references($related,(int)$row['id'],$relatedPage); ?></article>
