<?php
declare(strict_types=1);

function block_regions(): array
{
    return ['header'=>'Шапка','navigation'=>'Навигация','left'=>'Левая колонка','content'=>'Основное содержимое (перед страницей)','right'=>'Правая колонка','footer'=>'Подвал','material_header'=>'Материал — заголовок (на всю ширину)','material_body'=>'Материал — основной текст','material_sidebar'=>'Материал — правая колонка','material_related'=>'Материал — нижняя область связей'];
}

function block_kinds(): array
{
    return ['text'=>'Текст','view'=>'Представление (Views)','taxonomy'=>'Словарь (список терминов)'];
}

function block_scopes(): array
{
    return ['all'=>'Все публичные страницы','home'=>'Главная','search'=>'Поиск','material'=>'Страницы материалов','taxonomy'=>'Каталог рубрик','vocabulary'=>'Страницы словарей','term'=>'Страницы терминов','views'=>'Каталог представлений','view'=>'Страницы представлений'];
}

function block_defaults(): array
{
    return ['label'=>'','kind'=>'text','body'=>'','view_id'=>null,'vocabulary_id'=>null,'region'=>'left','weight'=>10,'enabled'=>1,'show_title'=>1,'page_scope'=>'all','page_key'=>'','material_type_id'=>null,'item_limit'=>5];
}

function blocks_list(bool $enabledOnly=false): array
{
    return database()->query('SELECT * FROM cms_blocks'.($enabledOnly?' WHERE enabled=1':'').' ORDER BY weight,id')->fetchAll();
}

function block_find(int $id): ?array
{
    $stmt=database()->prepare('SELECT * FROM cms_blocks WHERE id=?');
    $stmt->execute([$id]);return $stmt->fetch()?:null;
}

function block_next_weight(string $region): int
{
    $stmt=database()->prepare('SELECT COALESCE(MAX(weight),0) FROM cms_blocks WHERE region=?');
    $stmt->execute([$region]);return min(10000,max(0,(int)$stmt->fetchColumn())+10);
}

// Explicit page context comes only from successful public controllers, not raw request URLs.
function block_matches(array $block,array $context): bool
{
    if(!$block['enabled']||!isset($context['scope'])||$context['scope']==='all'||!isset(block_scopes()[$context['scope']])){return false;}
    if(str_starts_with($block['region'],'material_')&&$context['scope']!=='material'){return false;}
    if($block['page_scope']!=='all'&&$block['page_scope']!==$context['scope']){return false;}
    if($block['page_key']!==''&&(string)($context['key']??'')!==$block['page_key']){return false;}
    if($block['material_type_id']!==null&&($context['scope']!=='material'||(int)($context['type_id']??0)!==(int)$block['material_type_id'])){return false;}
    return isset(block_regions()[$block['region']]);
}

function block_normalize(array $raw,array $views,array $vocabs,array $types): array
{
    $data=block_defaults();
    foreach(['label','kind','body','region','page_scope','page_key'] as $key){
        if(!is_string($raw[$key]??null)){throw new InvalidArgumentException('Некорректные настройки блока.');}
        $data[$key]=$key==='body'?$raw[$key]:trim($raw[$key]);
    }
    if(!valid_label($data['label'])||strlen($data['body'])>60000||preg_match('//u',$data['body'])!==1){throw new InvalidArgumentException('Проверьте название и текст блока.');}
    if(!isset(block_kinds()[$data['kind']],block_regions()[$data['region']],block_scopes()[$data['page_scope']])){throw new InvalidArgumentException('Проверьте вид блока, регион и видимость.');}
    foreach(['weight'=>[-10000,10000],'item_limit'=>[1,20]] as $key=>$bounds){
        $value=filter_var($raw[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>$bounds[0],'max_range'=>$bounds[1]]]);
        if($value===false){throw new InvalidArgumentException('Порядок: от −10000 до 10000; число материалов: от 1 до 20.');}
        $data[$key]=$value;
    }
    foreach(['enabled','show_title'] as $key){$data[$key]=in_array($raw[$key]??null,['1',1,true],true)?1:0;}
    foreach(['view_id'=>$views,'vocabulary_id'=>$vocabs,'material_type_id'=>$types] as $key=>$rows){
        $value=$raw[$key]??'';
        if(($key==='view_id'&&$data['kind']!=='view')||($key==='vocabulary_id'&&$data['kind']!=='taxonomy')){continue;}
        if($value===''||$value===null||$value==='0'||$value===0){continue;}
        $id=material_id($value);
        if(!$id||!in_array($id,array_map('intval',array_column($rows,'id')),true)){throw new InvalidArgumentException('Выбранный источник или тип материала не найден.');}
        $data[$key]=$id;
    }
    if($data['kind']==='text'&&trim($data['body'])===''){throw new InvalidArgumentException('Введите текст блока.');}
    if($data['kind']!=='text'){$data['body']='';}
    if(($data['kind']==='view'&&!$data['view_id'])||($data['kind']==='taxonomy'&&!$data['vocabulary_id'])){throw new InvalidArgumentException('Выберите источник содержимого блока.');}
    if(str_starts_with($data['region'],'material_')&&!in_array($data['page_scope'],['all','material'],true)){throw new InvalidArgumentException('Внутренний регион доступен только на страницах материалов.');}
    if($data['material_type_id']!==null&&!in_array($data['page_scope'],['all','material'],true)){throw new InvalidArgumentException('Ограничение по типу применимо только к страницам материалов.');}
    if($data['page_key']!==''){
        if($data['page_scope']==='view'){
            if(!valid_machine_name($data['page_key'])){throw new InvalidArgumentException('Укажите системное имя представления.');}
        }elseif(in_array($data['page_scope'],['material','term','vocabulary'],true)){
            $id=material_id($data['page_key']);
            if(!$id){throw new InvalidArgumentException('Укажите положительный ID страницы.');}
            $data['page_key']=(string)$id;
        }else{throw new InvalidArgumentException('Идентификатор страницы допустим только для материала, термина, словаря или представления.');}
    }
    return $data;
}

function block_save(int $id,array $data): int
{
    $keys=array_keys(block_defaults());
    $values=array_map(fn($key)=>$data[$key],$keys);
    $pdo=database();
    if($id){
        $sql='UPDATE cms_blocks SET '.implode(',',array_map(fn($key)=>$key.'=?',$keys)).' WHERE id=?';
        $values[]=$id;$pdo->prepare($sql)->execute($values);return $id;
    }
    $pdo->prepare('INSERT INTO cms_blocks('.implode(',',$keys).') VALUES('.implode(',',array_fill(0,count($keys),'?')).')')->execute($values);
    return (int)$pdo->lastInsertId();
}
