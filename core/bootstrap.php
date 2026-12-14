<?php
declare(strict_types=1);

const CMS_VERSION = '0.1.0';
const CMS_ROOT = __DIR__ . '/..';
const CMS_CONFIG = CMS_ROOT . '/config/local.php';

require_once __DIR__ . '/http.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/view.php';

date_default_timezone_set('UTC');
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");

function installed(): bool
{
    return is_file(CMS_CONFIG);
}

function config(): array
{
    static $config;
    return $config ??= require CMS_CONFIG;
}

function database(): PDO
{
    static $pdo;
    return $pdo ??= connect_database(config()['database']);
}

function require_installation(): void
{
    if (!installed()) {
        redirect('install/');
    }
}

function site_settings(): array
{
    return database()->query('SELECT name, value FROM cms_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
}

function unavailable(Throwable $error): never
{
    error_log('CMS: ' . get_class($error) . ' (code ' . $error->getCode() . ')');
    http_response_code(503);
    page_start('Сайт недоступен');
    echo '<section class="panel"><h1>Сайт временно недоступен</h1><p>Проверьте подключение к базе данных и локальную конфигурацию. Подробности не выводятся в браузер.</p></section>';
    page_end();
    exit;
}
