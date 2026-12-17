<?php
declare(strict_types=1);
require __DIR__.'/../core/bootstrap.php';
require_installation();
$errorMessage='';
try{
 require_permission('manage_blocks');if(!materials_ready()){redirect('admin/');}
 $id=material_id($_GET['id']??'');$row=$id?block_find($id):null;if(isset($_GET['id'])&&!$row){not_found();}
 $regions=block_regions();$kinds=block_kinds();$scopes=block_scopes();
 $views=views_list();$vocabs=vocabularies();$types=content_types();
 $data=$row??block_defaults();
 if(!$row){$region=$_GET['region']??'';if(is_string($region)&&isset($regions[$region])){$data['region']=$region;}$data['weight']=block_next_weight($data['region']);$scope=$_GET['scope']??'all';if(is_string($scope)&&region_scope_compatible($data['region'],$scope)){$data['page_scope']=$scope;}}
 if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $raw=[];foreach(array_keys(block_defaults()) as $key){$raw[$key]=post_string($key);}
  $data=array_replace($data,$raw);
  try{
   if(post_string('form_complete')!=='1'){throw new InvalidArgumentException('Форма передана не полностью.');}
   $data=block_normalize($raw,$views,$vocabs,$types);
   block_save($id,$data);redirect('admin/blocks.php?saved=1');
  }catch(InvalidArgumentException $error){$errorMessage=$error->getMessage();}
 }
}catch(Throwable $error){unavailable($error);}
page_start($id?'Настройка блока':'Новый блок',true);
?>
<p><a href="<?= e(url('admin/blocks.php')) ?>">Блоки и регионы</a></p><h1><?= $id?'Настройка блока':'Новый блок' ?></h1>
<?php if($errorMessage): ?><p class="notice error" role="alert"><?= e($errorMessage) ?></p><?php endif; ?>
<form method="post" id="block-editor"><?= csrf_field() ?>
<section class="panel"><h2>Содержимое</h2>
<label for="label">Название блока</label><input id="label" name="label" required maxlength="160" value="<?= e($data['label']) ?>">
<label class="checkbox-label"><input type="checkbox" name="show_title" value="1" <?= $data['show_title']?'checked':'' ?>> Показывать название блока</label>
<label for="kind">Вид блока</label><select name="kind" id="kind"><?php foreach($kinds as $key=>$label): ?><option value="<?= e($key) ?>" <?= $data['kind']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select>
<div data-block-kind="text"><label for="body">Текст</label><textarea id="body" name="body" rows="6"><?= e($data['body']) ?></textarea><small>Обычный текст, без HTML. Переносы строк сохраняются.</small></div>
<div data-block-kind="view"><label for="view_id">Представление</label><select id="view_id" name="view_id"><option value="">— Выберите —</option><?php foreach($views as $view): ?><option value="<?= e($view['id']) ?>" <?= (int)$data['view_id']===(int)$view['id']?'selected':'' ?>><?= e($view['label'].($view['enabled']?'':' (отключено)')) ?></option><?php endforeach; ?></select><small>Отключённое представление не выводится в блоке.</small></div>
<div data-block-kind="taxonomy"><label for="vocabulary_id">Словарь</label><select id="vocabulary_id" name="vocabulary_id"><option value="">— Выберите —</option><?php foreach($vocabs as $vocab): ?><option value="<?= e($vocab['id']) ?>" <?= (int)$data['vocabulary_id']===(int)$vocab['id']?'selected':'' ?>><?= e($vocab['label']) ?></option><?php endforeach; ?></select><small>Иерархический список терминов со ссылками на рубрики.</small></div>
<label for="item_limit">Число материалов в блоке Views (1–20)</label><input id="item_limit" name="item_limit" type="number" min="1" max="20" required value="<?= e($data['item_limit']) ?>">
</section>
<section class="panel"><h2>Размещение</h2>
<label for="region">Регион</label><select name="region" id="region"><?php foreach($regions as $key=>$label): ?><option value="<?= e($key) ?>" <?= $data['region']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select>
<p class="muted"><a href="<?= e(url('admin/regions.php')) ?>">Справочник регионов</a>. Внутренние регионы материала доступны только при выводе материала.</p>
<label for="weight">Порядок в регионе</label><input id="weight" name="weight" type="number" min="-10000" max="10000" required value="<?= e($data['weight']) ?>"><small>Меньшее число — раньше; значение можно изменить вручную.</small>
<label class="checkbox-label"><input type="checkbox" name="enabled" value="1" <?= $data['enabled']?'checked':'' ?>> Включён</label>
</section>
<section class="panel"><h2>Видимость</h2>
<label for="page_scope">Тип страницы</label><select name="page_scope" id="page_scope"><?php foreach($scopes as $key=>$label): ?><option value="<?= e($key) ?>" <?= $data['page_scope']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select>
<label for="page_key">Конкретная страница (необязательно)</label><input id="page_key" name="page_key" maxlength="64" value="<?= e($data['page_key']) ?>"><small>Для материала, термина или словаря — ID; для раздела — ID типа материала; для представления — системное имя. Пусто означает все страницы выбранного типа.</small>
<label for="material_type_id">Только материалы определённого типа</label><select id="material_type_id" name="material_type_id"><option value="">— Без ограничения —</option><?php foreach($types as $type): ?><option value="<?= e($type['id']) ?>" <?= (int)$data['material_type_id']===(int)$type['id']?'selected':'' ?>><?= e($type['label']) ?></option><?php endforeach; ?></select><small>Если тип выбран, блок показывается только на страницах материалов этого типа; выберите «Все публичные страницы» или «Страница материала».</small>
</section>
<input type="hidden" name="form_complete" value="1"><div class="form-actions"><button>Сохранить блок</button><a href="<?= e(url('admin/blocks.php')) ?>">Отмена</a></div>
</form><script src="<?= e(url('assets/js/blocks.js')) ?>" defer></script><?php page_end(); ?>
