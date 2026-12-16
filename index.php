<?php
declare(strict_types=1);
require __DIR__ . '/core/bootstrap.php';
require_installation();
try {
    $settings = site_settings();
    $ready = materials_ready();
    $page = max(1, min(100000, material_id($_GET['page'] ?? '1')));
    if($ready){
        $kind=$settings['home_kind']??'';$target=material_id($settings['home_id']??'');
        $catalog=theme_public_state()['key']==='postmo'&&($_GET['catalog']??'')==='1';
        if(!$catalog&&in_array($kind,['material','view'],true)&&$target){
            $path=site_target_path($kind,$target);
            if($path!==null){
                $parts=explode('?',$path,2);parse_str($parts[1]??'',$identity);
                unset($_GET['id'],$_GET['name']);$_GET=$identity+$_GET;
                $GLOBALS['cms_home_dispatch']=true;
                require __DIR__.'/'.$parts[0];exit;
            }
        }
    }
    $rows = $ready ? material_list(true, $page) : [];
} catch (Throwable $error) {
    unavailable($error);
}
$title = $settings['site_name'] ?? 'Мой сайт';
page_start($title,false,$ready?['scope'=>'home','home_listing'=>true]:[]);
require theme_template('home');
page_end();
