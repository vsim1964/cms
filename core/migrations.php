<?php
declare(strict_types=1);

function schema_version(PDO $pdo): int
{
    return (int) $pdo->query('SELECT COALESCE(MAX(version), 0) FROM cms_schema_migrations')->fetchColumn();
}

function update_schema(PDO $pdo): void
{
    // MySQL DDL commits implicitly. A named lock serializes schema upgrades;
    // the CREATE IF NOT EXISTS statement allows retry after an interrupted upgrade.
    $lock = 'cms_schema_' . substr(hash('sha256', (string) $pdo->query('SELECT DATABASE()')->fetchColumn()), 0, 40);
    $stmt = $pdo->prepare('SELECT GET_LOCK(?, 10)');
    $stmt->execute([$lock]);
    if ((int) $stmt->fetchColumn() !== 1) {
        throw new RuntimeException('Не удалось заблокировать обновление схемы.');
    }
    try {
        $version = schema_version($pdo);
        if ($version > CMS_SCHEMA_VERSION || $version < 1) {
            throw new RuntimeException('Неподдерживаемая версия схемы.');
        }
        if ($version === 1) {
            $sql = file_get_contents(CMS_ROOT . '/database/migrations/002_materials.sql');
            if ($sql === false) {
                throw new RuntimeException('Файл миграции не найден.');
            }
            $pdo->exec($sql);
            $pdo->exec('INSERT INTO cms_schema_migrations (version) VALUES (2)');
        }
    } finally {
        $stmt = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $stmt->execute([$lock]);
    }
}

function materials_ready(): bool
{
    return schema_version(database()) === CMS_SCHEMA_VERSION;
}
