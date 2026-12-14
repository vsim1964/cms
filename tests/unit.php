<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../core/http.php';
require __DIR__ . '/../core/database.php';
require __DIR__ . '/../modules/materials/model.php';
require __DIR__ . '/../modules/materials/images.php';
const CMS_ROOT = __DIR__ . '/..';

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
check(valid_material_date('2024-02-29'), 'leap day');
check(!valid_material_date('2025-02-29'), 'invalid leap day');
check(!valid_material_date('2026-13-01'), 'invalid month');
check(material_id('12') === 12, 'valid id');
check(material_id('-1') === 0 && material_id(['1']) === 0, 'invalid ids');
$valid = ['title'=>'История','body'=>'Текст','material_date'=>'2026-12-14','status'=>'draft'];
check(validate_material($valid) === [], 'valid material');
check(count(validate_material(array_replace($valid, ['status'=>'other']))) === 1, 'invalid status');
check(count(validate_material(array_replace($valid, ['body'=>' ']))) === 1, 'empty body');
check(count(validate_material(array_replace($valid, ['title'=>str_repeat('я',256)]))) === 1, 'long title');
check(image_path('../secret.php') === null, 'reject unsafe image path');
check(image_path(str_repeat('a',32).'.png') !== null, 'safe image path');
echo "All unit checks passed.\n";
