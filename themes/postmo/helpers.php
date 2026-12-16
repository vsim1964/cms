<?php
declare(strict_types=1);

function postmo_default_intro(): string
{
    return <<<'TEXT'
Мы поставили перед собой, на первый взгляд, простую, но на деле почти безумную задачу — объяснить постмодернизм доступно. Без учёного тумана, без хищных кавычек, без псевдонаучной поэзии. Нам захотелось расшифровать его язык, сделать его если не прозрачным, то хотя бы узнаваемым, почти домашним. И по мере того, как мы создавали эту энциклопедию, замечали странное: герои и понятия, которых мы описывали, будто подмигивали нам и втягивали в свою игру. Мы начали писать о постмодернизме — и оказались внутри него.

Такова его природа. В постмодернизме автор — фигура подозрительная. Он не творец, а медиатор. Или даже призрак. Куда важнее — соавтор: тот, кто читает, интерпретирует, переписывает. Так что добро пожаловать в энциклопедию, где автор давно «умер» (как завещал Ролан Барт), но зато во множестве воскресли соавторы. Среди них — мы. А теперь, возможно, и вы..

Постмодернизм не требует разрешения на вход. Он уже у вас на полке, в экране, в языке. Эта книга — не последняя инстанция, а приглашение к разговору.

Автор умер! Да здравствует соавтор!
TEXT;
}
function postmo_letters(): array
{
    return array_merge(preg_split('//u','АБВГДЕЁЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯ',-1,PREG_SPLIT_NO_EMPTY),['latin','other']);
}
function postmo_sections(): array
{
    return ['concept'=>'Понятия','school_of_thought'=>'Направления','person'=>'Персоналии','work'=>'Произведения','problem_article'=>'Проблемные статьи'];
}
function postmo_encyclopedia_types(): array
{
    return ['concept','school_of_thought','person','work'];
}
function postmo_catalog_filters(): array
{
    $letter=is_string($_GET['letter']??null)?$_GET['letter']:'';
    if(!in_array($letter,postmo_letters(),true)){$letter='';}
    $type=material_id($_GET['type']??'');
    if($type){$row=content_type($type);if(!$row||!isset(postmo_sections()[$row['machine_name']])){$type=0;}}
    return [$letter,$type];
}
function postmo_catalog_url(string $letter='',int $type=0,int $page=1): string
{
    $params=['catalog'=>1];
    if($letter!==''){$params['letter']=$letter;}
    if($type){$params['type']=$type;}
    if($page>1){$params['page']=$page;}
    return url('?'.http_build_query($params));
}
function postmo_catalog_rows(string $letter,int $type,int $page): array
{
    $conditions=["m.status='published'"];$args=[];
    if($type){$conditions[]='mt.type_id=?';$args[]=$type;}
    else{$names=postmo_encyclopedia_types();$conditions[]='ct.machine_name IN ('.implode(',',array_fill(0,count($names),'?')).')';$args=array_merge($args,$names);}
    $initial='UPPER(LEFT(LTRIM(m.title),1))';
    if($letter==='latin'){$conditions[]="$initial REGEXP '^[A-Z]$'";}
    elseif($letter==='other'){$conditions[]="$initial NOT REGEXP '^[А-ЯЁA-Z]$'";}
    elseif($letter!==''){$conditions[]="BINARY $initial=BINARY ?";$args[]=$letter;}
    $offset=(max(1,min(100000,$page))-1)*100;
    $q=database()->prepare('SELECT m.id,m.title FROM cms_materials m JOIN cms_material_type_map mt ON mt.material_id=m.id JOIN cms_content_types ct ON ct.id=mt.type_id WHERE '.implode(' AND ',$conditions).' ORDER BY m.title,m.id LIMIT 101 OFFSET '.$offset);
    $q->execute($args);return $q->fetchAll();
}
function postmo_popular_tags(): array
{
    return database()->query("SELECT t.id,t.label,COUNT(*) AS total FROM cms_terms t JOIN cms_vocabularies v ON v.id=t.vocabulary_id JOIN cms_material_terms mt ON mt.term_id=t.id JOIN cms_materials m ON m.id=mt.material_id WHERE v.machine_name='postmo_tags' AND m.status='published' GROUP BY t.id,t.label ORDER BY total DESC,t.label,t.id LIMIT 40")->fetchAll();
}
function postmo_search_block(): string
{
    ob_start(); ?>
    <section class="site-block postmo-search"><form method="get" action="<?= e(url('search.php')) ?>" role="search">
    <input name="q" type="search" maxlength="200" required aria-label="Поиск по сайту" placeholder="Поиск по сайту…"><button type="submit" aria-label="Найти"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg></button>
    </form></section>
    <?php return (string)ob_get_clean();
}
function postmo_home_sidebar(array $settings): string
{
    ob_start();
    if(!empty($settings['postmo_cover'])): ?>
    <section class="site-block postmo-cover"><img src="<?= e(url('logo.php?slot=postmo_cover')) ?>" alt="Обложка сайта"></section>
    <?php endif; ?>
    <?php try{$tags=postmo_popular_tags();}catch(Throwable $e){$tags=[];error_log('Postmo tags: '.get_class($e));}
    if($tags): ?><section class="site-block postmo-tags"><h2 class="block-title">Теги</h2><div class="postmo-tag-list">
    <?php foreach($tags as $tag): ?><a href="<?= e(url('term.php?id='.$tag['id'])) ?>"><?= e($tag['label']) ?> <span><?= e($tag['total']) ?></span></a><?php endforeach; ?>
    </div></section><?php endif;
    return (string)ob_get_clean();
}

// Each top-level branch stays together in the multi-column map.
function postmo_render_map_tree(array $terms): void
{
    $children=[];$seen=[];
    foreach($terms as $term){$children[(int)($term['parent_id']??0)][]=$term;}
    $branch=function(array $term,int $depth=0) use (&$branch,&$seen,$children): void {
        $id=(int)$term['id'];if(isset($seen[$id])){return;}$seen[$id]=true;
        $hasChildren=!empty($children[$id]);
        ?><li class="<?= $hasChildren?'postmo-map-folder':'postmo-map-leaf' ?>">
        <a href="<?= e(url('term.php?id='.$id)) ?>"><?php if($hasChildren): ?><svg class="postmo-map-folder-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h7l2 2h9v12H3z"/><path d="M3 10h18"/></svg><?php endif; ?><span><?= e($term['label']) ?></span></a>
        <?php if($hasChildren): ?><ul class="postmo-map-children"><?php foreach($children[$id] as $child){$branch($child,$depth+1);} ?></ul><?php endif; ?>
        </li><?php
    };
    ?><ul class="postmo-map-tree"><?php foreach($children[0]??[] as $term){$branch($term);} ?></ul><?php
}
