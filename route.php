<?php
declare(strict_types=1);
require_once __DIR__.'/core/bootstrap.php';require_installation();
try{
    if(!materials_ready()){not_found();}
    $slug=$_GET['path']??'';
    // The path in the request URI wins over a user-supplied query argument.
    $request=parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);
    if(is_string($request)&&str_starts_with($request,base_path())){
        $relative=substr($request,strlen(base_path()));
        if($relative!=='route.php'){$slug=$relative;}
    }
    if(!is_string($slug)||!valid_alias($slug)){not_found();}
    $alias=alias_find($slug);
    if(!$alias){not_found();}
    $path=site_target_path($alias['target_kind'],(int)$alias['target_id']);
    if($path===null){not_found();}
    $parts=explode('?',$path,2);
    if(!in_array($parts[0],['material.php','term.php','vocabulary.php','view.php'],true)){not_found();}
    parse_str($parts[1]??'',$identity);
    unset($_GET['path'],$_GET['id'],$_GET['name']);
    $_GET=$identity+$_GET;
}catch(Throwable $e){unavailable($e);}
require __DIR__.'/'.$parts[0];
