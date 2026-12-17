<?php
declare(strict_types=1);
require_once __DIR__.'/core/bootstrap.php';
require_installation();
try{$rows=materials_ready()?vocabularies():[];}catch(Throwable $error){unavailable($error);}
page_start('Рубрики',false,page_target_context('taxonomy'));
require theme_template('taxonomy');
page_end();
