<?php
declare(strict_types=1);
require_once __DIR__ . '/core/bootstrap.php';
require_installation();
try {
    $settings = site_settings();
    $ready = materials_ready();
    $page = max(1, min(100000, material_id($_GET['page'] ?? '1')));
    if($ready){
        $kind=$settings['home_kind']??'';$target=material_id($settings['home_id']??'');
        $types=content_types();
        $profile=page_catalog_profile($settings,$types);
        if(($_GET['catalog']??'')==='1'||isset($_GET['letter'])||($profile==='postmo'&&$page>1&&!in_array($kind,['material','view'],true))){
            require __DIR__.'/catalog.php';exit;
        }
        if(in_array($kind,['material','view'],true)&&$target){
            $path=site_target_path($kind,$target);
            if($path!==null){
                $parts=explode('?',$path,2);parse_str($parts[1]??'',$identity);
                unset($_GET['id'],$_GET['name']);$_GET=$identity+$_GET;
                $GLOBALS['cms_home_dispatch']=true;
                require __DIR__.'/'.$parts[0];exit;
            }
        }
    }
    if($ready&&$profile==='postmo'){
        $letter='';$typeFilter=0;$selectedType=null;$sectionTitle='Алфавитный указатель';
        $items=page_catalog_rows('',0,1,$settings,$types);
        $title=$settings['site_name']??CMS_NAME;
        $context=page_target_context('home')+['home_listing'=>true,'catalog_listing'=>true];
        page_start($title,false,$context);
        require theme_template('catalog');page_end();exit;
    }
    $rows = $ready ? material_list(true, $page) : [];
} catch (Throwable $error) {
    unavailable($error);
}
$title = $settings['site_name'] ?? 'Мой сайт';
page_start($title,false,$ready?page_target_context('home')+['home_listing'=>true]:[]);
require theme_template('home');
page_end();
