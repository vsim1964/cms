<?php
declare(strict_types=1);

function image_path(string $name): ?string
{
    if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp|gif)\z/D', $name)) {
        return null;
    }
    return CMS_ROOT . '/uploads/' . $name;
}

function save_image(array $file): ?string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('Не удалось загрузить изображение. Проверьте ограничения PHP.');
    }
    $size = filesize($file['tmp_name']);
    if ($size === false || $size < 1 || $size > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Размер изображения не должен превышать 5 МБ.');
    }
    $info = @getimagesize($file['tmp_name']);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!$info || !isset($types[$mime]) || ($info['mime'] ?? '') !== $mime || $info[0] > 10000 || $info[1] > 10000) {
        throw new InvalidArgumentException('Допустимы изображения JPEG, PNG, WebP и GIF до 10000 пикселей по каждой стороне.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], image_path($name))) {
        throw new InvalidArgumentException('Не удалось сохранить изображение. Проверьте папку uploads.');
    }
    return $name;
}

function remove_image(?string $name): void
{
    $path = $name === null ? null : image_path($name);
    if ($path && is_file($path) && !@unlink($path)) {
        error_log('CMS: could not remove unused image');
    }
}
