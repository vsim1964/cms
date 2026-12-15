<?php
declare(strict_types=1);
?><p><a href="<?= e(url()) ?>">Все материалы</a></p>
<article class="panel article"><h1><?= e($row['title']) ?></h1><p class="muted"><?= e($type['label']??'') ?> · <time datetime="<?= e($row['material_date']) ?>"><?= e($row['material_date']) ?></time></p>
<?php if($row['image_name']): ?><img class="article-image" src="<?= e(url('image.php?id='.$row['id'])) ?>" alt=""><?php endif; ?>
<?php render_public_fields($fields); ?>
<?php if(trim($row['body'])!==''): ?><div class="article-body"><?= e($row['body']) ?></div><?php endif; ?>
<?php render_material_terms($terms); ?>
<?php render_reverse_references($related,(int)$row['id'],$relatedPage); ?></article>
