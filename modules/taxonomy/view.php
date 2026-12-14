<?php
declare(strict_types=1);

function render_taxonomy_fields(array $groups,array $selected): void
{
    if(!$groups){return;}
    ?><h2 class="field-heading">Таксономия</h2>
    <?php foreach($groups as $group): ?>
    <fieldset class="taxonomy-group"><legend><?= e($group['label']) ?></legend>
    <?php if(!$group['terms']): ?><p class="muted">В словаре пока нет терминов.</p><?php endif; ?>
    <?php foreach($group['terms'] as $term): ?>
    <label class="checkbox-label"><input type="checkbox" name="terms[]" value="<?= e($term['id']) ?>" <?= in_array((int)$term['id'],$selected,true)?'checked':'' ?>> <?= e(str_repeat('— ',min(20,$term['depth'])).$term['label']) ?></label>
    <?php endforeach; ?></fieldset><?php endforeach;
}

function render_material_terms(array $terms): void
{
    if(!$terms){return;}
    $groups=[];
    foreach($terms as $term){$groups[$term['vocabulary_id']][]=$term;}
    ?><section class="taxonomy-links"><h2>Классификация</h2><?php foreach($groups as $group): ?>
    <div class="term-row"><strong><?= e($group[0]['vocabulary_label']) ?>:</strong>
    <?php foreach($group as $term): ?><a class="term-chip" href="<?= e(url('term.php?id='.$term['id'])) ?>"><?= e($term['label']) ?></a><?php endforeach; ?></div>
    <?php endforeach; ?></section><?php
}
