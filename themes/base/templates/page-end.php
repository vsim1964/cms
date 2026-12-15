<?php
declare(strict_types=1);
?></main>
<?php if(!empty($regions['right'])): ?><aside class="region-right" aria-label="Правая колонка"><?= $regions['right'] ?></aside><?php endif; ?>
<?php if(!empty($regions['left'])||!empty($regions['right'])): ?></div><?php endif; ?>
<?php if(!empty($regions['footer'])): ?><div class="wrap region-footer"><?= $regions['footer'] ?></div><?php endif; ?>
<footer class="wrap footer"><?= $themed?e($state['site_name']):'Универсальная модульная CMS «'.e(CMS_NAME).'» · '.e(CMS_DISPLAY_VERSION) ?></footer>
</body>
</html>
