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
    if (!in_array($data['status'], ['draft', 'published'], true)) {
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
    elseif(in_array($filter,['draft','published'],true)){$conditions[]='m.status = :status';}
    if($typeId){$conditions[]='t.id = :type';}
    $where=$conditions?' WHERE '.implode(' AND ',$conditions):'';
    $stmt=database()->prepare('SELECT m.id,m.title,m.material_date,m.status,m.image_name,LEFT(m.body,360) AS excerpt,t.label AS type_label,t.id AS type_id FROM cms_materials m JOIN cms_material_type_map mt ON mt.material_id=m.id JOIN cms_content_types t ON t.id=mt.type_id'.$where.' ORDER BY m.material_date DESC,m.id DESC LIMIT 21 OFFSET :offset');
    if(!$publishedOnly&&in_array($filter,['draft','published'],true)){$stmt->bindValue(':status',$filter);}
    if($typeId){$stmt->bindValue(':type',$typeId,PDO::PARAM_INT);}
    $stmt->bindValue(':offset', (max(1, min($page, 100000)) - 1) * 20, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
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
    if(in_array($filter,['draft','published'],true)){$conditions[]='m.status=?';$params[]=$filter;}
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
        material_delete($id);$pdo->commit();return $row['image_name'];
    }catch(Throwable $error){if($pdo->inTransaction()){$pdo->rollBack();}throw $error;}
}
