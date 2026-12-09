<?php
require_once __DIR__ . '/auth.php';
$active = 'services';
$page_title = 'Услуги';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'delete') {
    $pdo->prepare("DELETE FROM services WHERE id = ?")->execute([(int)($_POST['rid'] ?? 0)]);
    header('Location: /admin/services.php');
    exit;
}

$items = $pdo->query("SELECT * FROM services ORDER BY `order`, id")->fetchAll();
$cats  = $pdo->query("SELECT name FROM service_cats ORDER BY `order`, id")->fetchAll(PDO::FETCH_COLUMN);
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>Услуги <span class="muted" style="font-size:15px">(<?= count($items) ?>)</span></h1>
  <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
    <select id="catFilter" style="padding:9px 12px;background:var(--card);border:1px solid var(--border);color:var(--text);border-radius:8px;font-family:inherit">
      <option value="">Все категории</option>
      <?php foreach ($cats as $c): ?>
      <option value="<?= e($c) ?>"><?= e($c) ?></option>
      <?php endforeach; ?>
    </select>
    <div class="admin-search"><input type="text" id="searchInput" placeholder="Поиск…"></div>
    <a class="btn-add" style="text-decoration:none" href="/admin/service-edit.php?new=1">+ Добавить услугу</a>
  </div>
</div>

<?php $counts = get_page_counts(); ?>
<div class="tabs">
  <a class="tab <?= $active === 'all-pages' ? 'active' : '' ?>" href="/admin/all-pages.php">Все <span><?= $counts['all'] ?></span></a>
  <a class="tab <?= $active === 'services' ? 'active' : '' ?>" href="/admin/services.php">Услуги <span><?= $counts['services'] ?></span></a>
  <a class="tab <?= $active === 'service-cats' ? 'active' : '' ?>" href="/admin/service-cats.php">Категории <span><?= $counts['cats'] ?></span></a>
  <a class="tab <?= $active === 'pages' ? 'active' : '' ?>" href="/admin/pages.php">Инфо-страницы <span><?= $counts['pages'] ?></span></a>
</div>

<table class="admin-table" id="adminTable" data-table="services">
  <thead>
    <tr>
      <th style="width:18%">Категория</th>
      <th style="width:26%">Название</th>
      <th>На главной</th>
      <th>Опубликовано</th>
      <th>Порядок</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($items as $it): ?>
    <tr data-id="<?= (int)$it['id'] ?>" data-category="<?= e($it['category']) ?>">
      <td>
        <select name="category">
          <option value="">— без категории —</option>
          <?php foreach ($cats as $c): ?>
          <option value="<?= e($c) ?>" <?= $it['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
          <?php endforeach; ?>
        </select>
      </td>
      <td><input type="text" name="title" value="<?= e($it['title']) ?>"></td>
      <td><label class="toggle"><input type="checkbox" name="show_on_home" <?= $it['show_on_home'] ? 'checked' : '' ?>><span class="toggle-slider"></span></label></td>
      <td><label class="toggle"><input type="checkbox" name="published" <?= $it['published'] ? 'checked' : '' ?>><span class="toggle-slider"></span></label></td>
      <td>
        <div class="row-order">
          <button type="button" data-dir="up">↑</button>
          <button type="button" data-dir="down">↓</button>
          <input type="number" name="order" class="w-sm" value="<?= (int)$it['order'] ?>">
        </div>
      </td>
      <td style="white-space:nowrap">
        <a href="/<?= e($it['category'] ?: 'usluga') ?>/<?= e($it['slug']) ?>/" target="_blank" class="action-icon" title="Просмотр">👁</a>
        <a href="/admin/service-edit.php?id=<?= (int)$it['id'] ?>" class="action-icon" title="Редактировать">✏️</a>
        <form method="post" style="display:inline" data-confirm="Удалить услугу <b>«<?= e($it['title']) ?>»</b> безвозвратно?">
          <input type="hidden" name="rid" value="<?= (int)$it['id'] ?>">
          <input type="hidden" name="act" value="delete">
          <button type="submit" class="action-icon action-delete" title="Удалить">🗑</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<button class="btn-save" id="saveBtn">Сохранить</button>

<script>
(function(){
  const sel = document.getElementById('catFilter');
  if (!sel) return;
  const rows = document.querySelectorAll('#adminTable tbody tr');
  function apply(){
    const v = sel.value;
    rows.forEach(tr => tr.classList.toggle('cat-hidden', v !== '' && tr.dataset.category !== v));
  }
  sel.addEventListener('change', apply);
  apply();
})();
</script>
<?php require_once __DIR__ . '/footer.php'; ?>