<?php
declare(strict_types=1);

function reference_settings(int $fieldId): ?array
{
    $stmt=database()->prepare('SELECT r.*,t.label AS target_label FROM cms_reference_fields r JOIN cms_content_types t ON t.id=r.target_type_id WHERE r.field_id=?');
    $stmt->execute([$fieldId]);return $stmt->fetch()?:null;
}

function reference_candidates(int $typeId,bool $publicOnly=false,int $excludeId=0): array
{
    $stmt=database()->prepare('SELECT m.id,m.title,m.status,m.author_id FROM cms_materials m JOIN cms_material_type_map mm ON mm.material_id=m.id WHERE mm.type_id=? AND m.id<>?'.($publicOnly?" AND m.status='published'":'').' ORDER BY m.title,m.id');
    $stmt->execute([$typeId,$excludeId]);$rows=$stmt->fetchAll();
    if($publicOnly){return $rows;}
    $actor=current_user();return array_values(array_filter($rows,fn($r)=>material_can_read($actor,$r,$typeId)));
}

// Pure normalization; existence and allowed type are checked separately.
function reference_ids(mixed $raw,bool $multiple,bool $required,int $sourceId=0): array
{
    if(!is_array($raw)){throw new InvalidArgumentException('Некорректный выбор связанных материалов.');}
    $ids=[];
    foreach($raw as $value){
        if($value===''){continue;}
        $id=material_id($value);
        if(!$id||$id===$sourceId){throw new InvalidArgumentException('Недопустимая ссылка на материал.');}
        $ids[$id]=$id;
    }
    if(($required&&!$ids)||(!$multiple&&count($ids)>1)||count($ids)>100){
        throw new InvalidArgumentException('Проверьте обязательность и допустимое количество ссылок (не более 100).');
    }
    return array_values($ids);
}

function validate_reference_field(array $field,mixed $raw,int $sourceId=0): array
{
    $settings=reference_settings((int)$field['id']);
    if(!$settings){throw new InvalidArgumentException('Настройки поля связи отсутствуют.');}
    $ids=reference_ids($raw,(bool)$settings['multiple_flag'],(bool)$field['required_flag'],$sourceId);
    if(!$ids){return [];}
    $marks=implode(',',array_fill(0,count($ids),'?'));
    $stmt=database()->prepare('SELECT m.id,m.status,m.author_id FROM cms_material_type_map mm JOIN cms_materials m ON m.id=mm.material_id WHERE mm.type_id=? AND mm.material_id IN ('.$marks.')');
    $stmt->execute(array_merge([(int)$settings['target_type_id']],$ids));
    $found=$stmt->fetchAll();
    if(count($found)!==count($ids)){throw new InvalidArgumentException('Связанный материал удалён или имеет другой тип.');}
    $existing=$sourceId?(material_reference_values($sourceId)[(int)$field['id']]??[]):[];
    $actor=current_user();
    foreach($found as $target){if(!in_array((int)$target['id'],$existing,true)&&!material_can_read($actor,$target,(int)$settings['target_type_id'])){throw new InvalidArgumentException('Связанный материал недоступен.');}}
    return $ids;
}

function material_reference_values(int $id): array
{
    $stmt=database()->prepare('SELECT field_id,target_id FROM cms_material_references WHERE source_id=? ORDER BY field_id,position,target_id');
    $stmt->execute([$id]);$values=[];
    foreach($stmt->fetchAll() as $row){$values[(int)$row['field_id']][]=(int)$row['target_id'];}
    return $values;
}

function save_material_references(PDO $pdo,int $id,array $fields,array $values): void
{
    $validated=[];
    foreach($fields as $field){if($field['field_type']==='entity_reference'){$fid=(int)$field['id'];$validated[$fid]=validate_reference_field($field,$values[$fid]??[],$id);}}
    $pdo->prepare('DELETE FROM cms_material_references WHERE source_id=?')->execute([$id]);
    $insert=$pdo->prepare('INSERT INTO cms_material_references(source_id,field_id,target_id,position) VALUES(?,?,?,?)');
    foreach($fields as $field){
        if($field['field_type']!=='entity_reference'){continue;}
        $fieldId=(int)$field['id'];
        $ids=$validated[$fieldId];
        foreach($ids as $pos=>$target){$insert->execute([$id,$fieldId,$target,$pos]);}
    }
}

// Batch retrieval for public pages and Views: only public fields and published targets.
function public_reference_rows(array $sourceIds,array $fieldIds=[]): array
{
    if(!$sourceIds){return [];}
    $marks=implode(',',array_fill(0,count($sourceIds),'?'));
    $params=$sourceIds;
    $restriction='';
    if($fieldIds){$restriction=' AND r.field_id IN ('.implode(',',array_fill(0,count($fieldIds),'?')).')';$params=array_merge($params,$fieldIds);}
    $stmt=database()->prepare("SELECT r.source_id,r.field_id,m.id,m.title,f.label,f.weight FROM cms_material_references r JOIN cms_content_fields f ON f.id=r.field_id AND f.public_flag=1 JOIN cms_materials m ON m.id=r.target_id AND m.status='published' WHERE r.source_id IN (".$marks.")".$restriction." ORDER BY f.weight,f.id,r.position,m.id");
    $stmt->execute($params);return $stmt->fetchAll();
}

function public_reverse_references(int $id,int $page=1): array
{
    $stmt=database()->prepare("SELECT s.id,s.title,t.label AS type_label,f.id AS field_id,f.label AS field_label FROM cms_material_references r JOIN cms_content_fields f ON f.id=r.field_id AND f.public_flag=1 JOIN cms_materials s ON s.id=r.source_id AND s.status='published' JOIN cms_material_type_map mm ON mm.material_id=s.id JOIN cms_content_types t ON t.id=mm.type_id WHERE r.target_id=? ORDER BY t.label,f.label,f.id,s.title,s.id LIMIT 51 OFFSET ".((max(1,min(100000,$page))-1)*50));
    $stmt->execute([$id]);return $stmt->fetchAll();
}
