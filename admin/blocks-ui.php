<?php
$rb = rtrim(preg_replace('/[?&]bedit=\d+/', '', $return), '?&');
$edit = isset($_GET['bedit']) ? (int)$_GET['bedit'] : (isset($_GET['edit']) ? (int)$_GET['edit'] : null);
$actUrl = '/admin/page-blocks.php';
$meta = [
    'heading' => ['🏷️', 'Заголовок', 'Надпись-кик и заголовок H1–H4'],
    'cards'   => ['🖼️', 'Карточки с фото', 'Колонки: фото, заголовок, текст'],
    'text'    => ['📝', 'Текстовый блок', 'Произвольный HTML-текст'],
    'cta'     => ['📣', 'Призыв к действию', 'Полоса с текстом и кнопкой'],
    'faq'     => ['❓', 'Вопрос/ответ', 'Аккордеон: вопросы и ответы'],
    'stickers'=> ['📌', 'Стикеры-задачи', 'Клейкие закладки вокруг мастера (главная)'],
];
$qs = strpos($return, '?') === false ? '?' : '&';
?>
<div class="blk-layout">
<div class="blk-main">
<div class="blk-panel">
  <div class="blk-head">
    <h3>Блоки страницы</h3>
    <span class="blk-count"><?= count($blocks) ?></span>
  </div>

  <?php if ($blocks): ?>
  <ol class="blk-list">
    <?php foreach ($blocks as $i => $b): ?>
    <li class="blk-item<?= $edit === $i ? ' open' : '' ?>" data-i="<?= $i ?>">
      <span class="blk-item-top"><span class="blk-grip" title="Перетащите, чтобы поменять порядок">⠿</span><span class="blk-num"><?= $i + 1 ?></span></span>
      <span class="blk-ico"><?= ($meta[$b['type']] ?? ['🧩'])[0] ?></span>
      <span class="blk-mid">
        <span class="blk-type"><?= e($types[$b['type']] ?? $b['type']) ?></span>
        <span class="blk-title"><?= $b['type'] === 'cards' ? e(count($b['data']['cards'] ?? []) . ' карточек') : e(strip_tags($b['data']['title'] ?? $b['data']['text'] ?? '—')) ?></span>
      </span>
      <span class="blk-actions">
        <a class="blk-btn primary" href="<?= e($return . $qs . 'bedit=' . $i) ?>">Править</a>
        <form method="post" action="<?= $actUrl ?>" data-confirm="Удалить этот блок со страницы?"><input type="hidden" name="slug" value="<?= e($slug) ?>"><input type="hidden" name="return" value="<?= e($return) ?>"><input type="hidden" name="act" value="del"><input type="hidden" name="i" value="<?= $i ?>"><button class="blk-btn danger" type="submit">Удалить</button></form>
      </span>
    </li>
    <?php endforeach; ?>
  </ol>
  <form method="post" action="<?= $actUrl ?>" id="blkOrderForm" class="blk-order-form">
    <input type="hidden" name="slug" value="<?= e($slug) ?>">
    <input type="hidden" name="return" value="<?= e($return) ?>">
    <input type="hidden" name="act" value="reorder">
    <input type="hidden" name="order" id="blkOrder" value="">
  </form>
  <script>
  (function () {
    var list = document.querySelector('.blk-list');
    if (!list) return;
    var dragEl = null;
    list.addEventListener('mousedown', function (e) {
      var li = e.target.closest('.blk-item');
      if (li) li.draggable = !!e.target.closest('.blk-grip');
    });
    list.addEventListener('dragstart', function (e) {
      var li = e.target.closest('.blk-item');
      if (!li || !li.draggable) return;
      dragEl = li; li.classList.add('drag');
      e.dataTransfer.effectAllowed = 'move';
      try { e.dataTransfer.setData('text/plain', li.dataset.i); } catch (err) {}
    });
    list.addEventListener('dragover', function (e) {
      if (!dragEl) return;
      e.preventDefault();
      var li = e.target.closest('.blk-item');
      if (!li || li === dragEl) return;
      var r = li.getBoundingClientRect();
      list.insertBefore(dragEl, (e.clientY - r.top) < r.height / 2 ? li : li.nextSibling);
    });
    list.addEventListener('drop', function (e) { e.preventDefault(); });
    list.addEventListener('dragend', function () {
      if (!dragEl) return;
      dragEl.classList.remove('drag'); dragEl.draggable = false; dragEl = null;
      var order = [];
      list.querySelectorAll('.blk-item').forEach(function (li) { order.push(li.dataset.i); });
      document.getElementById('blkOrder').value = order.join(',');
      document.getElementById('blkOrderForm').submit();
    });
  })();
  </script>
  <?php else: ?>
  <p class="blk-empty">Блоков пока нет — добавь первый ниже.</p>
  <?php endif; ?>

  <div class="blk-add">
    <button type="button" class="blk-btn primary" id="blkAddOpen">+ Добавить блок</button>
  </div>

  <div class="blk-modal" id="blkModal" role="dialog" aria-modal="true">
    <form method="get" action="<?= $actUrl ?>" class="blk-modal-card">
      <input type="hidden" name="slug" value="<?= e($slug) ?>">
      <input type="hidden" name="return" value="<?= e($return) ?>">
      <input type="hidden" name="act" value="add">
      <div class="blk-modal-head">
        <h3>Выбрать блок</h3>
        <button type="button" class="blk-btn" data-blk-close title="Закрыть">×</button>
      </div>
      <div class="blk-pick">
        <?php $first = true; foreach ($types as $k => $v): $m = $meta[$k] ?? ['🧩', $v, '']; ?>
        <label class="blk-pick-item-form">
          <input type="radio" name="type" value="<?= e($k) ?>"<?= $first ? ' checked' : '' ?> hidden>
          <span class="blk-pick-item">
            <span class="blk-pick-ico"><?= $m[0] ?></span>
            <b><?= e($m[1]) ?></b>
            <small lang="ru"><?= e($m[2]) ?></small>
          </span>
        </label>
        <?php $first = false; endforeach; ?>
      </div>
      <div class="blk-modal-foot">
        <button type="button" class="blk-btn" data-blk-close>Отмена</button>
        <button type="submit" class="blk-btn primary">Добавить</button>
      </div>
    </form>
  </div>
    <script>
  (function () {
    var m = document.getElementById('blkModal');
    if (!m) return;
    document.getElementById('blkAddOpen').addEventListener('click', function () { m.classList.add('open'); });
    m.addEventListener('click', function (e) { if (e.target === m) m.classList.remove('open'); });
    m.querySelectorAll('[data-blk-close]').forEach(function (b) { b.addEventListener('click', function () { m.classList.remove('open'); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') m.classList.remove('open'); });
  })();
  </script>
</div>

<?php if ($edit !== null && isset($blocks[$edit])): $b = $blocks[$edit]; $d = $b['data']; ?>
<form method="post" action="<?= $actUrl ?>" enctype="multipart/form-data" class="blk-editor">
  <input type="hidden" name="slug" value="<?= e($slug) ?>">
  <input type="hidden" name="return" value="<?= e($return) ?>">
  <input type="hidden" name="act" value="save">
  <input type="hidden" name="i" value="<?= $edit ?>">

  <div class="blk-editor-head">
    <h3>Править блок: <?= e($types[$b['type']]) ?></h3>
    <div class="blk-actions">
      <button class="blk-btn primary" type="submit">Сохранить блок</button>
      <a class="blk-btn" href="<?= e($rb) ?>">Отмена</a>
    </div>
  </div>

  <div class="blk-fields">
  <?php if ($b['type'] === 'heading'): ?>
    <div class="blk-field"><label>Надпись-кик</label><input class="blk-in" name="kick" value="<?= e($d['kick'] ?? '') ?>"></div>
    <div class="blk-field"><label>Уровень заголовка
      <select class="blk-in" name="level">
        <?php foreach ([1 => 'H1', 2 => 'H2', 3 => 'H3', 4 => 'H4'] as $lv => $ln): ?>
        <option value="<?= $lv ?>"<?= (int)($d['level'] ?? 2) === $lv ? ' selected' : '' ?>><?= $ln ?></option>
        <?php endforeach; ?>
      </select>
    </label></div>
    <div class="blk-field"><label>Заголовок (можно &lt;em&gt;)</label><input class="blk-in" name="title" value="<?= e($d['title'] ?? '') ?>"></div>
  <?php elseif ($b['type'] === 'cards'): ?>
    <div class="blk-cards-grid">
    <?php foreach (($d['cards'] ?? []) as $k => $c): ?>
    <div class="blk-card">
      <div class="blk-card-photo">
        <?php if (!empty($c['image'])): ?>
        <img src="<?= UPLOADS_URL ?>/blocks/<?= e($c['image']) ?>" alt="">
        <label class="blk-card-del"><input type="checkbox" name="card_drop[<?= $k ?>]" value="1"> удалить фото</label>
        <?php endif; ?>
        <input type="file" name="card_image[]" accept="image/*">
        <input type="hidden" name="card_old[]" value="<?= e($c['image'] ?? '') ?>">
      </div>
      <div class="blk-card-fields">
        <div class="blk-field"><label>Карточка <?= $k + 1 ?> — заголовок</label><input class="blk-in" name="card_title[]" value="<?= e($c['title'] ?? '') ?>"></div>
        <div class="blk-field"><label>Текст</label><textarea class="blk-in" name="card_body[]" rows="4"><?= e($c['body'] ?? '') ?></textarea></div>
        <label class="blk-card-del"><input type="checkbox" name="card_del[<?= $k ?>]" value="1"> удалить карточку</label>
      </div>
    </div>
    <?php endforeach; ?>
    </div>
    <label class="blk-card-del"><input type="checkbox" name="card_new" value="1"> добавить пустую карточку при сохранении</label>
  <?php elseif ($b['type'] === 'text'): ?>
    <div class="blk-field"><label>HTML-текст</label><textarea class="blk-in" name="html" rows="10"><?= e($d['html'] ?? '') ?></textarea></div>
<?php elseif ($b['type'] === 'faq'): ?>
  <?php foreach (($d['items'] ?? []) as $k => $it): ?>
  <div class="blk-card">
    <div class="blk-card-fields">
      <div class="blk-field"><label>Вопрос <?= $k + 1 ?></label><input class="blk-in" name="faq_q[]" value="<?= e($it['q'] ?? '') ?>"></div>
      <div class="blk-field"><label>Ответ</label><textarea class="blk-in" name="faq_a[]" rows="3"><?= e($it['a'] ?? '') ?></textarea></div>
      <label class="blk-card-del"><input type="checkbox" name="faq_del[<?= $k ?>]" value="1"> удалить вопрос</label>
    </div>
  </div>
  <?php endforeach; ?>
  <label class="blk-card-del"><input type="checkbox" name="faq_new" value="1"> добавить пустой вопрос при сохранении</label>
<?php elseif ($b['type'] === 'stickers'): ?>
  <?php foreach (($d['items'] ?? []) as $k => $it): ?>
  <div class="blk-card">
    <div class="blk-card-fields">
      <div class="blk-field"><label>Текст стикера <?= $k + 1 ?> (можно с эмодзи в начале)</label><input class="blk-in" name="stick_text[]" value="<?= e($it['text'] ?? '') ?>"></div>
      <div class="blk-field"><label>Категория (подпись на стикере, можно пусто)</label><input class="blk-in" name="stick_cat[]" value="<?= e($it['category'] ?? '') ?>"></div>
      <div class="blk-field"><label>Цвет
        <select class="blk-in" name="stick_color[]">
          <?php foreach (['yellow'=>'Жёлтый','cyan'=>'Голубой','orange'=>'Оранжевый','green'=>'Зелёный','purple'=>'Фиолетовый','pink'=>'Розовый'] as $ck => $cn): ?>
          <option value="<?= $ck ?>"<?= ($it['color'] ?? 'yellow') === $ck ? ' selected' : '' ?>><?= $cn ?></option>
          <?php endforeach; ?>
        </select>
      </label></div>
      <label class="blk-card-del"><input type="checkbox" name="stick_del[<?= $k ?>]" value="1"> удалить стикер</label>
    </div>
  </div>
  <?php endforeach; ?>
  <label class="blk-card-del"><input type="checkbox" name="stick_new" value="1"> добавить пустой стикер при сохранении</label>
<?php else: ?>
  <div class="blk-field"><label>Текст призыва</label><input class="blk-in" name="text" value="<?= e($d['text'] ?? '') ?>"></div>
    <div class="blk-field"><label>Надпись кнопки</label><input class="blk-in" name="btn" value="<?= e($d['btn'] ?? '') ?>"></div>
    <div class="blk-field"><label>Ссылка кнопки</label><input class="blk-in" name="url" value="<?= e($d['url'] ?? '') ?>"></div>
  <?php endif; ?>
  </div>

  <div class="blk-editor-foot">
    <button class="blk-btn primary" type="submit">Сохранить блок</button>
    <a class="blk-btn" href="<?= e($rb) ?>">Отмена</a>
  </div>
</form>
<?php endif; ?>
</div>
<aside class="blk-side"><!-- место под боковую панель с доп. информацией --></aside>
</div>