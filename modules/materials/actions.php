<?php
declare(strict_types=1);

// Called before any page output, so a logged-in visitor has a valid CSRF token
// and the personalised page is not cached. Do not start sessions for anonymous readers.
function material_page_user(): ?array
{
    header('Vary: Cookie',false);
    header('Cache-Control: private, no-store');
    $cookie='cms_'.substr(hash('sha256',base_path()),0,16);
    if(session_status()!==PHP_SESSION_ACTIVE&&!isset($_COOKIE[$cookie])){return null;}
    return current_user();
}

function render_material_actions(?array $user,array $row,int $typeId,bool $onPage=true): void
{
    if(!$user||!material_permission($user,'edit',$row,$typeId)){return;}
    $id=(int)$row['id'];
    $edit='admin/material-edit.php?id='.$id.($onPage?'&return=material':'');
    if($onPage){echo '<div class="panel material-page-actions" aria-label="Управление материалом">';}
    echo '<a'.($onPage?' class="button"':'').' href="'.e(url($edit)).'">Редактировать</a>';
    $targets=match($row['status']){
        'draft'=>['review'=>'На редактуру','published'=>'Опубликовать'],
        'review'=>['draft'=>'Вернуть в черновик','published'=>'Опубликовать'],
        'published'=>['review'=>'На редактуру','draft'=>'Перевести в черновик'],
        default=>[],
    };
    foreach($targets as $target=>$label){
        if(!material_can_change_status($user,$row,$typeId,$target)){continue;}
        echo '<form class="inline material-status-form" method="post" action="'.e(url('admin/material-status.php')).'">'.csrf_field()
            .'<input type="hidden" name="id" value="'.e($id).'"><input type="hidden" name="status" value="'.e($target).'">'
            .'<button type="submit"'.($target!=='published'?' class="secondary"':'').'>'.e($label).'</button></form>';
    }
    if($onPage){echo '</div>';}
}
