<?php
declare(strict_types=1);

function page_start(string $title,bool $admin=false,array $context=[]): void
{
    // Installation, administration and error pages retain the base interface.
    $themed=!$admin&&$context!==[]&&installed();
    $state=$themed?theme_public_state():['key'=>'','site_name'=>CMS_NAME,'logo'=>'','config'=>theme_defaults()];
    $GLOBALS['cms_render_theme']=$themed?$state['key']:'';
    if($themed&&site_maintenance_active()){http_response_code(503);header('Retry-After: 300');$themed=false;$GLOBALS['cms_render_theme']='';$state=['key'=>'','site_name'=>CMS_NAME,'logo'=>'','config'=>theme_defaults()];$regions=[];$columns='';$GLOBALS['cms_page_layout']=['regions'=>[],'state'=>$state,'themed'=>false];$navUser=null;require theme_template('page-start');echo '<section class="panel"><h1>Техническое обслуживание</h1><p>Сайт временно закрыт.</p><a href="'.e(url('admin/')).'">Управление</a></section>';page_end();exit;}
    $regions=$themed?prepare_site_menus(prepare_public_regions($context)):[];
    $columns=(!empty($regions['left'])?' has-left':'').(!empty($regions['right'])?' has-right':'');
    $GLOBALS['cms_page_layout']=['regions'=>$regions,'state'=>$state,'themed'=>$themed];
    $navUser=null;
    if($admin&&installed()){try{$navUser=current_user();}catch(Throwable $error){error_log('CMS navigation: '.get_class($error));}}
    require theme_template('page-start');
}

function page_end(): void
{
    $layout=$GLOBALS['cms_page_layout']??[];
    $regions=$layout['regions']??[];$state=$layout['state']??['site_name'=>CMS_NAME];$themed=$layout['themed']??false;
    require theme_template('page-end');
}
