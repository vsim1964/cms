<?php
declare(strict_types=1);

function render_custom_field(array $field, mixed $value,int $sourceId=0): void
{
    if($field['field_type']==='entity_reference'){render_reference_field($field,is_array($value)?$value:[],$sourceId);return;}
    $value=is_string($value)?$value:'';
    $id=(int)$field['id'];
    $name='custom['.$id.']';
    $required=(bool)$field['required_flag'];
    $kind=$field['field_type'];
    ?>
    <label for="custom_<?= $id ?>"><?= e($field['label']) ?><?= $required?' *':'' ?></label>
    <?php if ($kind==='textarea'): ?>
    <textarea id="custom_<?= $id ?>" name="<?= e($name) ?>" rows="5" <?= $required?'required':'' ?>><?= e($value) ?></textarea>
    <?php elseif ($kind==='select' || $kind==='boolean'): ?>
    <select id="custom_<?= $id ?>" name="<?= e($name) ?>" <?= $required?'required':'' ?>>
    <option value="">— Не выбрано —</option>
    <?php $choices=$kind==='boolean'?['0'=>'Нет','1'=>'Да']:array_map(fn($v)=>$v,field_options($field));
    foreach ($choices as $key=>$label): $option=$kind==='boolean'?(string)$key:(string)$label; ?>
    <option value="<?= e($option) ?>" <?= $value===$option?'selected':'' ?>><?= e($label) ?></option>
    <?php endforeach; ?></select>
    <?php else: ?>
    <?php $inputType=match($kind){'date'=>'date','url'=>'url','integer','decimal'=>'number',default=>'text'}; ?>
    <input id="custom_<?= $id ?>" name="<?= e($name) ?>" type="<?= e($inputType) ?>" value="<?= e($value) ?>" <?= $required?'required':'' ?> <?= $kind==='integer'?'step="1"':($kind==='decimal'?'step="any"':($kind==='text'?'maxlength="255"':'')) ?>>
    <?php endif; ?>
    <?php if ($field['help_text']!==''): ?><small><?= e($field['help_text']) ?></small><?php endif; ?>
    <?php
}

function render_public_fields(array $fields): void
{
    if (!$fields) { return; }
    ?><dl class="custom-values"><?php foreach($fields as $field): ?>
    <dt><?= e($field['label']) ?></dt><dd class="article-body">
    <?php if ($field['field_type']==='entity_reference'): ?><?php render_reference_links($field['links']); ?>
    <?php elseif ($field['field_type']==='url' && valid_field_value(['field_type'=>'url','required_flag'=>0],$field['field_value'])): ?>
    <a href="<?= e($field['field_value']) ?>" rel="nofollow noreferrer"><?= e($field['field_value']) ?></a>
    <?php elseif($field['field_type']==='boolean'): ?><?= $field['field_value']==='1'?'Да':'Нет' ?>
    <?php else: ?><?= e($field['field_value']) ?><?php endif; ?></dd>
    <?php endforeach; ?></dl><?php
}
