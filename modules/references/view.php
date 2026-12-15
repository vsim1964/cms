<?php
declare(strict_types=1);

function render_reference_field(array $field,array $selected,int $sourceId): void
{
    $id=(int)$field['id'];$settings=reference_settings($id);
    if(!$settings){echo '<p class="notice error">Настройки ссылки отсутствуют.</p>';return;}
    $multiple=(bool)$settings['multiple_flag'];$candidates=reference_candidates((int)$settings['target_type_id'],false,$sourceId);
    $visible=array_map('intval',array_column($candidates,'id'));
    foreach($selected as $selectedId){if(!in_array($selectedId,$visible,true)){$candidates[]=['id'=>$selectedId,'title'=>'Недоступный связанный материал','status'=>'draft'];}}
    ?><fieldset class="reference-picker" data-reference-picker><legend><?= e($field['label']) ?><?= $field['required_flag']?' *':'' ?></legend>
    <p class="muted">Тип: <?= e($settings['target_label']) ?> · <?= $multiple?'Несколько материалов (до 100)':'Один материал' ?></p>
    <label>Поиск по названию<input type="search" data-reference-search placeholder="Введите часть названия" autocomplete="off"></label>
    <div class="reference-options" data-reference-options>
    <?php if(!$multiple): ?><label class="checkbox-label"><input type="radio" name="custom[<?= $id ?>][]" value="" <?= !$selected?'checked':'' ?>> — Не выбрано —</label><?php endif; ?>
    <?php foreach($candidates as $candidate): $cid=(int)$candidate['id']; ?><label class="checkbox-label" data-reference-option><input type="<?= $multiple?'checkbox':'radio' ?>" name="custom[<?= $id ?>][]" value="<?= $cid ?>" <?= in_array($cid,$selected,true)?'checked':'' ?>> <?= e($candidate['title']) ?> <span class="muted">(№<?= $cid ?><?= $candidate['status']==='draft'?', черновик':'' ?>)</span></label><?php endforeach; ?>
    <?php if(!$candidates): ?><p>Нет материалов подходящего типа. Создайте их в разделе «Материалы».</p><?php endif; ?>
    </div><small data-reference-count></small><?php if($field['help_text']!==''): ?><small><?= e($field['help_text']) ?></small><?php endif; ?></fieldset><?php
}

function render_reference_links(array $rows): void
{
    foreach($rows as $i=>$row){if($i){echo ', ';}?><a href="<?= e(url('material.php?id='.$row['id'])) ?>"><?= e($row['title']) ?></a><?php }
}

function render_reverse_references(array $rows,int $id,int $page): void
{
    if(!$rows&&$page===1){return;}
    ?><section class="taxonomy-links"><h2>Связанные материалы</h2><p class="muted">Опубликованные материалы, которые ссылаются на этот материал.</p>
    <?php $last=null;foreach(array_slice($rows,0,50) as $row): $key=$row['field_id'];if($key!==$last): if($last!==null){echo '</ul>';}?><h3><?= e($row['type_label'].' — '.$row['field_label']) ?></h3><ul><?php $last=$key;endif; ?><li><a href="<?= e(url('material.php?id='.$row['id'])) ?>"><?= e($row['title']) ?></a></li><?php endforeach;if($last!==null){echo '</ul>';} ?>
    <div class="pagination"><?php if($page>1): ?><a href="<?= e(url('material.php?id='.$id.'&related_page='.($page-1))) ?>">Назад</a><?php endif; ?><?php if(count($rows)>50&&$page<100000): ?><a href="<?= e(url('material.php?id='.$id.'&related_page='.($page+1))) ?>">Далее</a><?php endif; ?></div></section><?php
}
