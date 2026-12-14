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
    if (trim($data['body']) === '' || strlen($data['body']) > 1000000 || preg_match('//u', $data['body']) !== 1) {
        $errors[] = 'Введите текст материала (не более 1 МБ).';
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

function material_list(bool $publishedOnly = false, int $page = 1, string $filter = ''): array
{
    $where = $publishedOnly ? " WHERE status = 'published'" : '';
    if (!$publishedOnly && in_array($filter, ['draft', 'published'], true)) {
        $where = ' WHERE status = :status';
    }
    $stmt = database()->prepare('SELECT id,title,material_date,status,image_name,LEFT(body, 360) AS excerpt FROM cms_materials' . $where . ' ORDER BY material_date DESC,id DESC LIMIT 21 OFFSET :offset');
    if (!$publishedOnly && in_array($filter, ['draft', 'published'], true)) {
        $stmt->bindValue(':status', $filter);
    }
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
