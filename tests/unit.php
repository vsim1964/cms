<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../core/http.php';
require __DIR__ . '/../core/database.php';

function check(bool $condition, string $name): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: $name\n");
        exit(1);
    }
    echo "OK: $name\n";
}
foreach (['/index.php' => '/', '/CMS/index.php' => '/CMS/', '/CMS/admin/index.php' => '/CMS/', '/CMS/install/index.php' => '/CMS/', '/sub/CMS/admin/login.php' => '/sub/CMS/'] as $script => $expected) {
    $_SERVER['SCRIPT_NAME'] = $script;
    check(base_path() === $expected, 'base path ' . $script);
}
check(url('assets/css/main.css') === '/sub/CMS/assets/css/main.css', 'asset URL');
check(e('<script>"&') === '&lt;script&gt;&quot;&amp;', 'HTML escaping');
check(valid_database_name('cms_test_01'), 'valid database');
check(!valid_database_name('cms;DROP'), 'reject database injection');
check(!valid_database_name(''), 'reject empty database');
check(!valid_database_name(str_repeat('a', 65)), 'reject long database');
echo "All unit checks passed.\n";
