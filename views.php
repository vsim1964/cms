<?php
declare(strict_types=1);
require_once __DIR__.'/core/bootstrap.php';
require_installation();
try{$rows=materials_ready()?views_list(true):[];}catch(Throwable $error){unavailable($error);}
page_start('Представления',false,page_target_context('views'));
require theme_template('views');
page_end();
