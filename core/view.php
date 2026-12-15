<?php
declare(strict_types=1);

function page_start(string $title,bool $admin=false,array $context=[]): void
{
    // Installation, administration and error pages retain the base interface.
    $themed=!$admin&&$context!==[]&&installed();
    $state=$themed?theme_public_state():['key'=>'','site_name'=>'CMS','logo'=>'','config'=>theme_defaults()];
    $GLOBALS['cms_render_theme']=$themed?$state['key']:'';
    $regions=$themed?prepare_public_regions($context):[];
    $columns=(!empty($regions['left'])?' has-left':'').(!empty($regions['right'])?' has-right':'');
    $GLOBALS['cms_page_layout']=['regions'=>$regions,'state'=>$state,'themed'=>$themed];
    $navUser=null;
    if($admin&&installed()){try{$navUser=current_user();}catch(Throwable $error){error_log('CMS navigation: '.get_class($error));}}
    require theme_template('page-start');
}

function page_end(): void
{
    $layout=$GLOBALS['cms_page_layout']??[];
    $regions=$layout['regions']??[];$state=$layout['state']??['site_name'=>'CMS'];$themed=$layout['themed']??false;
    require theme_template('page-end');
}
