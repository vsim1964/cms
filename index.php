<?php
declare(strict_types=1);
require __DIR__ . '/core/bootstrap.php';
require_installation();
try {
    $settings = site_settings();
    $ready = materials_ready();
    $page = max(1, min(100000, material_id($_GET['page'] ?? '1')));
    if($ready){
        $kind=$settings['home_kind']??'';$target=material_id($settings['home_id']??'');
        if(in_array($kind,['material','view'],true)&&$target){
            $path=site_target_path($kind,$target);
            if($path!==null){
                $parts=explode('?',$path,2);parse_str($parts[1]??'',$identity);
                unset($_GET['id'],$_GET['name']);$_GET=$identity+$_GET;
                $GLOBALS['cms_home_dispatch']=true;
                require __DIR__.'/'.$parts[0];exit;
            }
        }
    }
    $rows = $ready ? material_list(true, $page) : [];
} catch (Throwable $error) {
    unavailable($error);
}
$title = $settings['site_name'] ?? 'Мой сайт';
page_start($title,false,$ready?['scope'=>'home']:[]);
?>
<section class="hero"><h1><?= e($title) ?></h1><p>Материалы сайта</p></section>
<?php if (!$ready): ?><section class="panel"><p>Администратору необходимо завершить обновление базы данных в панели управления.</p><a href="<?= e(url('admin/')) ?>">Управление</a></section>
<?php elseif (!$rows): ?><section class="panel"><p>Опубликованных материалов пока нет.</p></section>
<?php else: ?><div class="material-list">
<?php foreach (array_slice($rows,0,20) as $row): ?>
<article class="panel material-card">
<?php if ($row['image_name']): ?><a href="<?= e(url('material.php?id='.$row['id'])) ?>"><img src="<?= e(url('image.php?id='.$row['id'])) ?>" alt=""></a><?php endif; ?>
<div><p class="muted"><?= e($row['type_label']) ?> · <?= e($row['material_date']) ?></p><h2><a href="<?= e(url('material.php?id='.$row['id'])) ?>"><?= e($row['title']) ?></a></h2><?php if($row['excerpt']!==''): ?><p class="excerpt"><?= e($row['excerpt']) ?></p><?php endif; ?><a href="<?= e(url('material.php?id='.$row['id'])) ?>">Читать полностью</a></div>
</article><?php endforeach; ?>
</div><div class="pagination"><?php if ($page>1): ?><a href="<?= e(url('?page='.($page-1))) ?>">Назад</a><?php endif; ?><?php if (count($rows)>20 && $page<100000): ?><a href="<?= e(url('?page='.($page+1))) ?>">Далее</a><?php endif; ?></div>
<?php endif; ?>
<?php page_end(); ?>
