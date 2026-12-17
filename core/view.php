<?php
declare(strict_types=1);

function page_start(string $title,bool $admin=false,array $context=[]): void
{
    // Installation, administration and error pages retain the base interface.
    $themed=!$admin&&$context!==[]&&installed();
    $state=$themed?theme_public_state():['key'=>'','site_name'=>CMS_NAME,'logo'=>'','config'=>theme_defaults()];
    $GLOBALS['cms_render_theme']=$themed?$state['key']:'';
    if($themed&&site_maintenance_active()){http_response_code(503);header('Retry-After: 300');$themed=false;$GLOBALS['cms_render_theme']='';$state=['key'=>'','site_name'=>CMS_NAME,'logo'=>'','config'=>theme_defaults()];$regions=[];$columns='';$GLOBALS['cms_page_layout']=['regions'=>[],'state'=>$state,'themed'=>false];$navUser=null;require theme_template('page-start');echo '<section class="panel"><h1>Техническое обслуживание</h1><p>Сайт временно закрыт.</p><a href="'.e(url('admin/')).'">Управление</a></section>';page_end();exit;}
    $layout=$themed?layout_resolve($context):null;
    if($layout!==null){
        $context['layout_mode']=$layout['mode'];
        $regions=prepare_public_regions($context,$layout['rows']);
        // A failed required renderer must not make the main content disappear.
        if($layout['mode']==='blocks'){
            $required=layout_required($context['scope']);
            // All mandatory renderers are counted before the wrapper is emitted.
            $source=$context['source']??[];
            if(!$required||!block_context_available($required[0],$context)||!is_array($source['row']??null)){$layout=null;}
        }
        if($layout!==null){
            $columns=region_columns($regions);
            $GLOBALS['cms_page_layout']=['regions'=>$regions,'state'=>$state,'themed'=>true,'context'=>$context,'layout_mode'=>$layout['mode']];
            require CMS_ROOT.'/themes/base/templates/layout-start.php';return;
        }
        unset($context['layout_mode']);
    }
    $regions=$themed?prepare_site_menus(prepare_public_regions($context)):[];
    $columns=region_columns($regions);
    $GLOBALS['cms_page_layout']=['regions'=>$regions,'state'=>$state,'themed'=>$themed,'context'=>$context];
    $navUser=null;
    if($admin&&installed()){try{$navUser=current_user();}catch(Throwable $error){error_log('CMS navigation: '.get_class($error));}}
    require theme_template('page-start');
}

function page_end(): void
{
    $layout=$GLOBALS['cms_page_layout']??[];
    $regions=$layout['regions']??[];$state=$layout['state']??['site_name'=>CMS_NAME];$themed=$layout['themed']??false;
    if(isset($layout['layout_mode'])){require CMS_ROOT.'/themes/base/templates/layout-end.php';return;}
    require theme_template('page-end');
}
