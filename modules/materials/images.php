<?php
declare(strict_types=1);

function image_path(string $name): ?string
{
    if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp|gif)\z/D', $name)) {
        return null;
    }
    return CMS_ROOT . '/uploads/' . $name;
}

function save_image(array $file,bool $original=false): ?string
{
    $image=image_uploaded_raster($file);
    if($image===null){return null;}
    $options=image_optimization_settings(site_settings());
    if($original){$options['enabled']=false;}
    $result=image_optimized_raster($image,$options);
    $types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
    $name=bin2hex(random_bytes(16)).'.'.$types[$result['mime']];
    $path=image_path($name);
    $stream=@fopen($path,'xb');
    if(!$stream){throw new InvalidArgumentException('Не удалось сохранить изображение. Проверьте папку uploads.');}
    try{
        if(fwrite($stream,$result['raw'])!==strlen($result['raw'])){throw new InvalidArgumentException('Не удалось записать изображение.');}
    }catch(Throwable $error){fclose($stream);@unlink($path);throw $error;}
    fclose($stream);
    return $name;
}

function remove_image(?string $name): void
{
    $path = $name === null ? null : image_path($name);
    if ($path && is_file($path) && !@unlink($path)) {
        error_log('CMS: could not remove unused image');
    }
}
