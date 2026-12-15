<?php
declare(strict_types=1);

function render_rich_editor(string $body,?string $html): void
{
    $enabled=class_exists('DOMDocument');
    $initial='';
    if($enabled){
        try{$initial=$html===null?plain_to_rich($body):rich_clean($html);}
        catch(Throwable $e){$enabled=false;}
    }
    ?>
    <label for="body">Текст материала</label>
    <textarea id="body" name="body" rows="14"><?= e($body) ?></textarea>
    <?php if(!$enabled): ?><p class="notice error">Визуальный редактор недоступен. Проверьте PHP DOM и сохранённый текст. Форматированный материал защищён от перезаписи обычным текстом.</p><?php endif; ?>
    <?php if($enabled): ?>
    <div class="rich-editor" data-rich-editor hidden>
      <div class="rich-toolbar" role="toolbar" aria-label="Форматирование текста">
        <select data-command="formatBlock" aria-label="Стиль абзаца"><option value="">Стиль абзаца</option><option value="p">Абзац</option><option value="h2">Заголовок 2</option><option value="h3">Заголовок 3</option><option value="h4">Заголовок 4</option><option value="pre">Моноширинный блок</option></select>
        <select data-command="fontName" aria-label="Шрифт"><option value="">Шрифт</option><option value="Georgia">Georgia</option><option value="Arial">Arial</option><option value="Courier New">Courier New</option></select>
        <select data-command="fontSize" aria-label="Размер текста"><option value="">Размер</option><option value="2">Мелкий</option><option value="3">Обычный</option><option value="4">Крупный</option><option value="5">Очень крупный</option></select>
        <?php foreach(['bold'=>['Полужирный','Ж'],'italic'=>['Курсив','К'],'underline'=>['Подчёркнутый','Ч'],'strikeThrough'=>['Зачёркнутый','З'],'subscript'=>['Нижний индекс','x₂'],'superscript'=>['Верхний индекс','x²'],'justifyLeft'=>['По левому краю','Влево'],'justifyCenter'=>['По центру','Центр'],'justifyRight'=>['По правому краю','Вправо'],'justifyFull'=>['По ширине','По ширине'],'insertUnorderedList'=>['Маркированный список','• Список'],'insertOrderedList'=>['Нумерованный список','1. Список'],'insertHorizontalRule'=>['Разделитель','Линия'],'undo'=>['Отменить','↶'],'redo'=>['Повторить','↷'],'removeFormat'=>['Снять форматирование','Очистить']] as $cmd=>$item): ?>
          <button type="button" data-command="<?= e($cmd) ?>" title="<?= e($item[0]) ?>" aria-label="<?= e($item[0]) ?>"><?= e($item[1]) ?></button>
        <?php endforeach; ?>
        <button type="button" data-action="quote">Цитата</button><button type="button" data-action="epigraph">Эпиграф</button>
        <button type="button" data-action="link">Ссылка</button><button type="button" data-command="unlink">Убрать ссылку</button>
        <button type="button" data-action="table">Таблица</button><button type="button" data-action="row-add" title="Добавить строку после текущей">+ строка</button><button type="button" data-action="col-add">+ столбец</button><button type="button" data-action="row-del">− строка</button><button type="button" data-action="col-del">− столбец</button><button type="button" data-action="table-del">Удалить таблицу</button>
        <button type="button" data-action="image">Фото</button><button type="button" data-action="image-edit">Настроить фото</button><button type="button" data-action="image-del">Удалить фото</button>
        <button type="button" data-action="expand" aria-pressed="false">Развернуть</button>
      </div>
      <div class="rich-content rich-surface" data-rich-surface contenteditable="true" role="textbox" aria-multiline="true" aria-label="Текст материала" spellcheck="true"><?= $initial ?></div>
      <p class="rich-status muted" role="status" data-rich-status>Вставка из буфера — обычный текст. Фото загружаются через кнопку «Фото».</p>
      <input type="file" data-rich-file hidden accept="image/jpeg,image/png,image/webp,image/gif">
      <dialog class="rich-photo-dialog" data-rich-photo-dialog aria-label="Настройки изображения">
        <h2>Изображение в тексте</h2>
        <label>Описание для доступности<input data-photo-alt maxlength="500"></label>
        <label>Подпись под фото<input data-photo-caption maxlength="1000"></label>
        <label>Расположение<select data-photo-position><option value="left">Слева, с обтеканием</option><option value="center">По центру, без обтекания</option><option value="right">Справа, с обтеканием</option></select></label>
        <label>Ширина<select data-photo-width><option value="25">25%</option><option value="50">50%</option><option value="75">75%</option><option value="100">100%</option></select></label>
        <div class="form-actions"><button type="button" data-photo-ok>Применить</button><button type="button" class="secondary" data-photo-cancel>Отмена</button></div>
      </dialog>
      <input type="hidden" name="rich_mode" value="0" data-rich-mode>
      <textarea name="rich_html" data-rich-html hidden></textarea>
    </div>
    <?php endif;
}
