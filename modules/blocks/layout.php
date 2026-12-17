<?php
declare(strict_types=1);

function layout_regions(): array
{
    return array_filter(region_registry(),static fn($r)=>$r['placement']==='outer');
}
function layout_defaults(): array{return ['mode'=>'native','items'=>[]];}
function layout_modes(string $scope): array
{
    return in_array($scope,['material','vocabulary','term'],true)?['native'=>'Основное содержимое + блоки','blocks'=>'Только блоки (замена основного шаблона)']:['native'=>'Основное содержимое + блоки'];
}
function layout_key(string $scope,string $stage): string
{
    if(!isset(page_registry()[$scope])||!in_array($stage,['draft','active'],true)){throw new InvalidArgumentException('Неизвестная компоновка.');}
    return 'layout_'.$scope.'_'.$stage;
}
function layout_decode(string $json): array
{
    if($json===''){return layout_defaults();}
    $data=json_decode($json,true,16,JSON_THROW_ON_ERROR);
    if(!is_array($data)||!is_string($data['mode']??null)||!is_array($data['items']??null)||!array_is_list($data['items'])||count($data['items'])>100){throw new InvalidArgumentException('Некорректная компоновка.');}
    foreach($data['items'] as $item){
        if(!is_array($item)||!is_int($item['block_id']??null)||$item['block_id']<1||!is_string($item['region']??null)||!isset(layout_regions()[$item['region']])||!is_int($item['weight']??null)||abs($item['weight'])>10000||!is_bool($item['enabled']??null)||!is_bool($item['show_title']??null)){throw new InvalidArgumentException('Некорректное размещение компоновки.');}
    }
    return $data;
}
function layout_normalize(string $scope,string $mode,array $raw,array $library): array
{
    if(!isset(layout_modes($scope)[$mode])||count($raw)>100){throw new InvalidArgumentException('Проверьте режим и число размещений (до 100).');}
    $byId=array_column($library,null,'id');$items=[];
    foreach($raw as $r){
        if(!is_array($r)){throw new InvalidArgumentException('Некорректное размещение.');}
        if(($r['remove']??'')==='1'){continue;}
        $id=material_id($r['block_id']??'');$region=$r['region']??'';
        $weight=filter_var($r['weight']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>-10000,'max_range'=>10000]]);
        if(!$id||!isset($byId[$id])||!is_string($region)||!isset(layout_regions()[$region])||$weight===false){throw new InvalidArgumentException('Проверьте блок, регион и порядок. Удалённые блоки исключите из компоновки.');}
        if(!block_context_scope_compatible($byId[$id]['kind'],$scope)){throw new InvalidArgumentException('Блок «'.$byId[$id]['label'].'» несовместим с типом страницы.');}
        $items[]=['block_id'=>$id,'region'=>$region,'weight'=>$weight,'enabled'=>in_array($r['enabled']??null,['1',1,true],true),'show_title'=>in_array($r['show_title']??null,['1',1,true],true)];
    }
    return ['mode'=>$mode,'items'=>$items];
}
function layout_required(string $scope): array
{
    return match($scope){
        'material'=>['material_title','material_text'],
        'vocabulary'=>['vocabulary_title','vocabulary_terms'],
        'term'=>['term_title','term_materials'],
        default=>[],
    };
}
function layout_validate_active(string $scope,array $layout,array $library): void
{
    if(!isset(layout_modes($scope)[$layout['mode']])){throw new InvalidArgumentException('Режим компоновки недоступен.');}
    $byId=array_column($library,null,'id');$counts=[];
    foreach($layout['items'] as $r){
        $block=$byId[$r['block_id']]??null;
        if(!$block||!block_context_scope_compatible($block['kind'],$scope)){throw new InvalidArgumentException('Один из блоков удалён или несовместим с типом страницы.');}
        if($r['enabled']&&$block['enabled']){
            $kind=$block['kind'];$counts[$kind]=($counts[$kind]??0)+1;
            if($layout['mode']==='blocks'&&in_array($kind,layout_required($scope),true)&&!in_array($r['region'],['page_header','content','after_content','page_bottom'],true)){
                throw new InvalidArgumentException('Основные заголовок и содержимое разместите в центральной области.');
            }
        }
    }
    if($layout['mode']==='blocks'){
        foreach(layout_required($scope) as $kind){
            if(($counts[$kind]??0)!==1){throw new InvalidArgumentException('Нужен ровно один включённый блок «'.block_kinds()[$kind].'».');}
        }
    }
}
function layout_render_complete(string $scope,array $rendered): bool
{
    $required=layout_required($scope);
    if(!$required){return false;}
    foreach($required as $kind){if(($rendered[$kind]??0)!==1){return false;}}
    return true;
}
function layout_save(PDO $pdo,string $scope,string $stage,array $layout): void
{
    theme_setting_set($pdo,layout_key($scope,$stage),json_encode($layout,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
}
function layout_reference_counts(array $settings): array
{
    $out=[];
    foreach(page_registry() as $scope=>$def){
        foreach(['draft','active'] as $stage){
            try{$data=layout_decode($settings[layout_key($scope,$stage)]??'');}catch(Throwable $e){continue;}
            foreach($data['items'] as $r){$id=$r['block_id'];$out[$id]=($out[$id]??0)+1;}
        }
    }
    return $out;
}
function layout_block_referenced(int $id): bool{return !empty(layout_reference_counts(site_settings())[$id]);}

function layout_preset(string $scope,array $library): array
{
    // Explicit administrator action; no automatic public changes.
    $mode=isset(layout_modes($scope)['blocks'])?'blocks':'native';
    $spec=[
        ['site_logo','header',10],['site_title','header',20],['login','navigation',10],
        ['site_map','navigation',20],['views_link','navigation',30],['search','right',10],['site_footer','footer',10],
    ];
    if(in_array($scope,['home','catalog','section'],true)){$spec[]=['alphabet','page_header',10];}
    if($scope==='material'){
        array_push($spec,['material_title','page_header',10],['material_subtitle','page_header',20],['material_metadata','page_header',30],['material_image','content',10],['material_text','content',20],['material_sidebar_image','right',20],['material_fields','right',30],['material_terms','after_content',10],['material_outgoing','after_content',20],['material_incoming','after_content',30]);
    }elseif($scope==='vocabulary'){
        array_push($spec,['vocabulary_title','page_header',10],['vocabulary_description','content',10],['vocabulary_terms','content',20]);
    }elseif($scope==='term'){
        array_push($spec,['term_path','page_header',10],['term_title','page_header',20],['term_description','content',10],['term_children','content',20],['term_materials','content',30]);
    }
    $items=[];
    foreach($spec as [$kind,$region,$weight]){
        $id=0;
        foreach($library as $b){if($b['kind']===$kind&&$b['enabled']){$id=(int)$b['id'];break;}}
        if(!$id){
            $id=block_save(0,array_replace(block_definition_defaults(),['label'=>block_kinds()[$kind],'kind'=>$kind,'show_title'=>0]));
            $library[]=['id'=>$id,'kind'=>$kind,'enabled'=>1];
        }
        $items[]=['block_id'=>$id,'region'=>$region,'weight'=>$weight,'enabled'=>true,'show_title'=>false];
    }
    return ['mode'=>$mode,'items'=>$items];
}
function layout_resolve(array $context): ?array
{
    $scope=$context['scope']??'';
    if(!is_string($scope)||!isset(page_registry()[$scope])){return null;}
    try{
        if(!materials_ready()){return null;}
        $json=site_settings()[layout_key($scope,'active')]??'';
        if($json===''){return null;}
        $layout=layout_decode($json);$library=block_library_list();
        layout_validate_active($scope,$layout,$library);
        $byId=array_column($library,null,'id');$rows=[];
        foreach($layout['items'] as $i=>$r){
            $b=$byId[$r['block_id']];
            $rows[]=array_replace($b,placement_defaults(),$r,['id'=>$b['id'],'block_enabled'=>$b['enabled'],'placement_id'=>0,'layout_position'=>$i+1]);
        }
        usort($rows,static fn($a,$b)=>[$a['weight'],$a['layout_position']]<=>[$b['weight'],$b['layout_position']]);
        return ['mode'=>$layout['mode'],'rows'=>$rows];
    }catch(Throwable $e){error_log('CMS layout fallback: '.get_class($e));return null;}
}
function layout_replaces_content(): bool
{
    return ($GLOBALS['cms_page_layout']['layout_mode']??'')==='blocks';
}
