<?php
declare(strict_types=1);

// Build region contents before the outer layout is emitted. A broken block
// never prevents the main page from being displayed.
function prepare_public_regions(array $context): array
{
    $regions=array_fill_keys(array_keys(block_regions()),'');
    if(!$context||!installed()){return $regions;}
    try{
        if(!materials_ready()){return $regions;}
        $blocks=blocks_list(true);
    }catch(Throwable $error){error_log('CMS blocks: '.get_class($error));return $regions;}
    $catalog=null;$types=null;
    foreach($blocks as $block){
        if(!block_matches($block,$context)){continue;}
        $level=ob_get_level();ob_start();
        try{
            if($block['kind']==='text'){
                ?><div class="block-text"><?= e($block['body']) ?></div><?php
            }elseif($block['kind']==='taxonomy'){
                $vocab=vocabulary((int)$block['vocabulary_id']);
                if(!$vocab){ob_end_clean();continue;}
                $terms=taxonomy_tree(vocabulary_terms((int)$vocab['id']));
                if(!$terms){ob_end_clean();continue;}
                ?><ul class="taxonomy-tree"><?php foreach($terms as $term): ?><li><?= e(str_repeat('— ',min(20,$term['depth']))) ?><a href="<?= e(url('term.php?id='.$term['id'])) ?>"><?= e($term['label']) ?></a></li><?php endforeach; ?></ul><?php
            }elseif($block['kind']==='view'){
                $view=view_find((int)$block['view_id']);
                if(!$view||!$view['enabled']){ob_end_clean();continue;}
                $catalog??=view_catalog();$types??=content_types();
                $config=view_normalize_config(view_decode($view),$catalog,$types);
                $config['page_size']=(int)$block['item_limit'];
                [$rows,$more]=view_results($config,$catalog,[],1);
                render_view_results($config,$catalog,$rows);
                ?><p class="block-more"><a href="<?= e(url('view.php?name='.$view['machine_name'])) ?>">Открыть представление</a></p><?php
            }else{ob_end_clean();continue;}
            $html=ob_get_clean();
            if($html===false||trim($html)===''){continue;}
            $title=$block['show_title']?'<h2 class="block-title">'.e($block['label']).'</h2>':'';
            $regions[$block['region']].='<section class="site-block" data-block-id="'.(int)$block['id'].'">'.$title.$html.'</section>';
        }catch(Throwable $error){
            while(ob_get_level()>$level){ob_end_clean();}
            error_log('CMS block '.(int)$block['id'].': '.get_class($error));
        }
    }
    return $regions;
}
