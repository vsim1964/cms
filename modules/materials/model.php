<?php
declare(strict_types=1);

function material_id(mixed $value): int
{
    if (!is_string($value) && !is_int($value)) {
        return 0;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? 0 : $id;
}

function valid_material_date(string $value): bool
{
    if (!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $parts)) {
        return false;
    }
    return (int) $parts[1] >= 1000 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
}

function material_statuses(): array
{
    return ['draft'=>'Черновик','review'=>'Редактура','published'=>'Опубликовано'];
}

function material_status_message(string $status): string
{
    return match($status){
        'draft'=>'Материал в черновиках',
        'review'=>'Материал на редактуре',
        'published'=>'Материал опубликован',
        default=>'Неизвестный статус',
    };
}

// Single transition graph shared by the editor, page actions and bulk operations.
function material_status_targets(string $status): array
{
    return match($status){
        'draft'=>['review'=>'Отправить на редактуру'],
        'review'=>['draft'=>'Перевести в черновик','published'=>'Опубликовать'],
        'published'=>['review'=>'Снять с публикации'],
        default=>[],
    };
}

function material_status_transition_allowed(string $from,string $to): bool
{
    return isset(material_status_targets($from)[$to]);
}

function material_has_status_action(?array $user,array $row,int $typeId): bool
{
    foreach(material_status_targets($row['status']) as $target=>$label){
        if(material_can_change_status($user,$row,$typeId,$target)){return true;}
    }
    return false;
}

function validate_material(array $data): array
{
    $errors = [];
    if ($data['title'] === '' || preg_match('/\A.{1,255}\z/us', $data['title']) !== 1) {
        $errors[] = 'Заголовок обязателен и не должен превышать 255 символов.';
    }
    if (strlen($data['body']) > 1000000 || preg_match('//u', $data['body']) !== 1) {
        $errors[] = 'Текст материала должен быть корректным и не превышать 1 МБ.';
    }
    if (!valid_material_date($data['material_date'])) {
        $errors[] = 'Введите корректную дату.';
    }
    if (!in_array($data['status'], ['draft', 'review', 'published'], true)) {
        $errors[] = 'Некорректный статус.';
    }
    return $errors;
}

function material_find(int $id, bool $publishedOnly = false): ?array
{
    $stmt = database()->prepare('SELECT * FROM cms_materials WHERE id = ?' . ($publishedOnly ? " AND status = 'published'" : ''));
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function material_list(bool $publishedOnly = false, int $page = 1, string $filter = '', int $typeId = 0): array
{
    $conditions=[];
    if($publishedOnly){$conditions[]="m.status = 'published'";}
    elseif(in_array($filter,['draft','review','published'],true)){$conditions[]='m.status = :status';}
    if($typeId){$conditions[]='t.id = :type';}
    $where=$conditions?' WHERE '.implode(' AND ',$conditions):'';
    $stmt=database()->prepare('SELECT m.id,m.title,m.material_date,m.status,m.image_name,LEFT(m.body,360) AS excerpt,t.label AS type_label,t.id AS type_id FROM cms_materials m JOIN cms_material_type_map mt ON mt.material_id=m.id JOIN cms_content_types t ON t.id=mt.type_id'.$where.' ORDER BY m.material_date DESC,m.id DESC LIMIT 21 OFFSET :offset');
    if(!$publishedOnly&&in_array($filter,['draft','review','published'],true)){$stmt->bindValue(':status',$filter);}
    if($typeId){$stmt->bindValue(':type',$typeId,PDO::PARAM_INT);}
    $stmt->bindValue(':offset', (max(1, min($page, 100000)) - 1) * 20, PDO::PARAM_INT);
    $stmt->execute();
    return material_excerpts($stmt->fetchAll());
}

function material_save(int $id, array $data, ?string $image, int $author): int
{
    $pdo = database();
    if ($id) {
        $stmt = $pdo->prepare('UPDATE cms_materials SET title=?,body=?,material_date=?,status=?,image_name=? WHERE id=?');
        $stmt->execute([$data['title'], $data['body'], $data['material_date'], $data['status'], $image, $id]);
        return $id;
    }
    $stmt = $pdo->prepare('INSERT INTO cms_materials (title,body,material_date,status,image_name,author_id) VALUES (?,?,?,?,?,?)');
    $stmt->execute([$data['title'], $data['body'], $data['material_date'], $data['status'], $image, $author]);
    return (int) $pdo->lastInsertId();
}

function material_delete(int $id): void
{
    $stmt = database()->prepare('DELETE FROM cms_materials WHERE id=?');
    $stmt->execute([$id]);
}

function managed_material_list(array $user,int $page,string $filter='',int $typeId=0): array
{
    [$condition,$params]=material_access_sql($user);
    $conditions=[$condition];
    if(in_array($filter,['draft','review','published'],true)){$conditions[]='m.status=?';$params[]=$filter;}
    if($typeId){$conditions[]='t.id=?';$params[]=$typeId;}
    $offset=(max(1,min(100000,$page))-1)*20;
    $stmt=database()->prepare('SELECT m.id,m.title,m.material_date,m.status,m.author_id,u.username,t.label AS type_label,t.id AS type_id FROM cms_materials m JOIN cms_material_type_map mt ON mt.material_id=m.id JOIN cms_content_types t ON t.id=mt.type_id JOIN cms_users u ON u.id=m.author_id WHERE '.implode(' AND ',$conditions).' ORDER BY m.material_date DESC,m.id DESC LIMIT 21 OFFSET '.$offset);
    $stmt->execute($params);return $stmt->fetchAll();
}

function delete_managed_material(int $id): ?string
{
    $pdo=database();$pdo->beginTransaction();
    try{
        $q=$pdo->prepare('SELECT m.*,mm.type_id FROM cms_materials m JOIN cms_material_type_map mm ON mm.material_id=m.id WHERE m.id=? FOR UPDATE');
        $q->execute([$id]);$row=$q->fetch();$actor=current_user();
        if(!$row||!material_permission($actor,'delete',$row,(int)$row['type_id'])){throw new InvalidArgumentException('Нет разрешения на удаление материала.');}
        $sidebar=material_sidebar_image($id);
        material_delete($id);$pdo->commit();remove_image($sidebar);return $row['image_name'];
    }catch(Throwable $error){if($pdo->inTransaction()){$pdo->rollBack();}throw $error;}
}


function material_can_change_status(?array $user,array $row,int $typeId,string $target='published'): bool
{
    return material_status_transition_allowed($row['status'],$target)&&$typeId>0&&material_permission($user,'edit',$row,$typeId)
        &&($target!=='published'||has_permission($user,'publish',$typeId));
}

function material_display_path(int $id,string $status): string
{
    return $status==='published'?'material.php?id='.$id:'admin/material-preview.php?id='.$id;
}

// Change only publication status. Never rewrite text, images, fields or relations.
function material_change_status(int $id,string $target): void
{
    if(!in_array($target,['draft','review','published'],true)){throw new InvalidArgumentException('Некорректный статус.');}
    $type=content_type_for_material($id);
    if(!$type){throw new OutOfBoundsException('Материал не найден.');}
    $typeId=(int)$type['id'];
    $pdo=database();$pdo->beginTransaction();
    try{
        // Use the same lock order as save_typed_material.
        $q=$pdo->prepare('SELECT id FROM cms_content_types WHERE id=? FOR UPDATE');
        $q->execute([$typeId]);if(!$q->fetchColumn()){throw new OutOfBoundsException('Тип не найден.');}
        $q=$pdo->prepare('SELECT type_id FROM cms_material_type_map WHERE material_id=? FOR UPDATE');
        $q->execute([$id]);if((int)$q->fetchColumn()!==$typeId){throw new OutOfBoundsException('Материал не найден.');}
        $q=$pdo->prepare('SELECT * FROM cms_materials WHERE id=? FOR UPDATE');$q->execute([$id]);$row=$q->fetch();
        if(!$row){throw new OutOfBoundsException('Материал не найден.');}
        if(!material_status_transition_allowed($row['status'],$target)){throw new InvalidArgumentException('Недопустимый переход: публикация возможна только после редактуры.');}
        if(!material_can_change_status(current_user(),$row,$typeId,$target)){throw new DomainException('Нет разрешения на смену статуса.');}
        if($row['status']!==$target){
            if($target==='published'){
                $errors=validate_material($row);
                [, $fieldErrors]=submitted_fields(content_fields($typeId),field_values($id),$id);
                $errors=array_merge($errors,$fieldErrors);
                validated_term_ids(taxonomy_groups($typeId),material_term_ids($id));
                if($errors){throw new InvalidArgumentException(implode(' ',$errors));}
            }
            $pdo->prepare('UPDATE cms_materials SET status=? WHERE id=?')->execute([$target,$id]);
        }
        $pdo->commit();
    }catch(Throwable $error){if($pdo->inTransaction()){$pdo->rollBack();}throw $error;}
}

// Aggregate only: no visitor identifiers or request metadata are stored.
function material_record_view(int $id): void
{
    try{
        $q=database()->prepare("INSERT INTO cms_material_views(material_id,view_count) SELECT id,1 FROM cms_materials WHERE id=? AND status='published' ON DUPLICATE KEY UPDATE view_count=LEAST(view_count+1,9223372036854775807)");
        $q->execute([$id]);
    }catch(Throwable $error){error_log('CMS material views: '.get_class($error));}
}
