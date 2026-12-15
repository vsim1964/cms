<?php
declare(strict_types=1);
require __DIR__.'/../core/bootstrap.php';require_installation();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit;}
$id=0;$errorMessage='';
try{
    require_material_access();
    if(!materials_ready()){redirect('admin/');}
    verify_csrf();
    $id=material_id(post_string('id'));
    $status=post_string('status');
    if(!$id){not_found();}
    material_change_status($id,$status);
    redirect(material_display_path($id,$status));
}catch(OutOfBoundsException $error){not_found();}
catch(DomainException $error){access_denied();}
catch(InvalidArgumentException $error){$errorMessage=$error->getMessage();http_response_code(422);}
catch(Throwable $error){unavailable($error);}
page_start('Статус не изменён',true);
?>
<section class="panel narrow"><h1>Статус не изменён</h1><p class="notice error"><?= e($errorMessage) ?></p>
<div class="form-actions"><a class="button" href="<?= e(url('admin/material-edit.php?id='.$id)) ?>">Редактировать</a><a href="<?= e(url('admin/materials.php')) ?>">К списку материалов</a></div></section>
<?php page_end(); ?>
