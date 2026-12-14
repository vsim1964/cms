<?php
declare(strict_types=1);

function content_types(): array
{
    return database()->query('SELECT * FROM cms_content_types ORDER BY label,id')->fetchAll();
}

function content_type(int $id): ?array
{
    $stmt = database()->prepare('SELECT * FROM cms_content_types WHERE id=?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function default_content_type_id(): int
{
    return (int) database()->query("SELECT id FROM cms_content_types WHERE machine_name='material'")->fetchColumn();
}

function content_type_for_material(int $id): ?array
{
    $stmt = database()->prepare('SELECT t.* FROM cms_content_types t JOIN cms_material_type_map m ON m.type_id=t.id WHERE m.material_id=?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function content_fields(int $typeId): array
{
    $stmt = database()->prepare('SELECT * FROM cms_content_fields WHERE type_id=? ORDER BY weight,id');
    $stmt->execute([$typeId]);
    return $stmt->fetchAll();
}

function content_field(int $typeId, int $fieldId): ?array
{
    $stmt = database()->prepare('SELECT * FROM cms_content_fields WHERE type_id=? AND id=?');
    $stmt->execute([$typeId,$fieldId]);
    return $stmt->fetch() ?: null;
}

function field_values(int $materialId): array
{
    $stmt = database()->prepare('SELECT field_id,field_value FROM cms_field_values WHERE material_id=?');
    $stmt->execute([$materialId]);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

function field_types(): array
{
    return ['text'=>'Короткий текст','textarea'=>'Длинный текст','integer'=>'Целое число','decimal'=>'Десятичное число','date'=>'Дата','url'=>'Ссылка','select'=>'Список значений','boolean'=>'Да / нет'];
}

function valid_machine_name(string $value): bool
{
    return preg_match('/\A[a-z][a-z0-9_]{0,63}\z/D', $value) === 1;
}

function valid_label(string $value): bool
{
    return trim($value) !== '' && preg_match('/\A.{1,160}\z/us', $value) === 1;
}

function field_options(array $field): array
{
    $options = json_decode($field['options_json'], true);
    return is_array($options) ? $options : [];
}

function parse_field_options(string $input): array
{
    $options = [];
    foreach (preg_split('/\R/u', $input) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') { continue; }
        if (!valid_label($line)) { throw new InvalidArgumentException('Каждый вариант должен содержать от 1 до 160 символов.'); }
        if (!in_array($line,$options,true)) { $options[] = $line; }
    }
    if (!$options || count($options)>100) { throw new InvalidArgumentException('Укажите от 1 до 100 вариантов списка.'); }
    return $options;
}

function valid_field_value(array $field, string $value): bool
{
    if ($value === '') { return !(bool) $field['required_flag']; }
    if (strlen($value)>100000 || preg_match('//u',$value)!==1) { return false; }
    return match ($field['field_type']) {
        'text' => preg_match('/\A[^\r\n]{1,255}\z/u',$value)===1,
        'textarea' => true,
        'integer' => preg_match('/\A-?\d{1,15}\z/D',$value)===1,
        'decimal' => preg_match('/\A-?\d{1,15}(?:\.\d{1,8})?\z/D',$value)===1,
        'date' => valid_material_date($value),
        'url' => strlen($value)<=2048 && filter_var($value,FILTER_VALIDATE_URL)!==false && in_array(strtolower((string) parse_url($value,PHP_URL_SCHEME)),['http','https'],true),
        'select' => in_array($value,field_options($field),true),
        'boolean' => in_array($value,['0','1'],true),
        default => false
    };
}

function submitted_fields(array $fields, mixed $raw): array
{
    $raw = is_array($raw) ? $raw : [];
    $values = [];
    $errors = [];
    foreach ($fields as $field) {
        $id = (int) $field['id'];
        $value = $raw[$id] ?? '';
        if (!is_string($value)) {
            $errors[] = 'Некорректное поле: ' . $field['label'];
            $value = '';
        }
        $value = $field['field_type']==='textarea' && trim($value)!=='' ? $value : trim($value);
        $values[$id] = $value;
        if (!valid_field_value($field,$value)) {
            $errors[] = 'Заполните корректное значение поля «' . $field['label'] . '».';
        }
    }
    return [$values,$errors];
}

function save_typed_material(int $id, array $data, ?string $image, int $author, int $typeId, array $values, array $termIds): int
{
    $pdo=database();
    $pdo->beginTransaction();
    try {
        $typeLock=$pdo->prepare('SELECT id FROM cms_content_types WHERE id=? FOR UPDATE');
        $typeLock->execute([$typeId]);
        if (!$typeLock->fetchColumn()) { throw new InvalidArgumentException('Тип материала удалён.'); }
        $definitions=content_fields($typeId);
        [$checked,$errors]=submitted_fields($definitions,$values);
        if ($errors) { throw new InvalidArgumentException(implode(' ',$errors)); }
        if ($id) {
            $stmt=$pdo->prepare('SELECT type_id FROM cms_material_type_map WHERE material_id=? FOR UPDATE');
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn()!==$typeId) { throw new InvalidArgumentException('Материал больше не существует или его тип изменился.'); }
        }
        $saved=material_save($id,$data,$image,$author);
        if (!$id) {
            $pdo->prepare('INSERT INTO cms_material_type_map (material_id,type_id) VALUES (?,?)')->execute([$saved,$typeId]);
        }
        $pdo->prepare('DELETE FROM cms_field_values WHERE material_id=?')->execute([$saved]);
        $insert=$pdo->prepare('INSERT INTO cms_field_values (material_id,field_id,field_value) VALUES (?,?,?)');
        foreach ($checked as $fieldId=>$value) {
            if ($value!=='') { $insert->execute([$saved,$fieldId,$value]); }
        }
        save_material_terms($pdo,$saved,$typeId,$termIds);
        $pdo->commit();
        return $saved;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $error;
    }
}

function public_field_values(int $materialId): array
{
    $stmt=database()->prepare('SELECT f.label,f.field_type,v.field_value FROM cms_field_values v JOIN cms_content_fields f ON f.id=v.field_id JOIN cms_material_type_map m ON m.material_id=v.material_id AND m.type_id=f.type_id WHERE v.material_id=? AND f.public_flag=1 ORDER BY f.weight,f.id');
    $stmt->execute([$materialId]);
    return $stmt->fetchAll();
}
