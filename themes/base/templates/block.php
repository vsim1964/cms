<?php
declare(strict_types=1);
?><section class="site-block" data-block-id="<?= (int)$block['id'] ?>"><?php if($block['show_title']): ?><h2 class="block-title"><?= e($block['label']) ?></h2><?php endif; ?><?= $html ?></section>
