<?php
require_once __DIR__ . '/auth.php';
$active = 'services';
$page_title = 'Услуги';


// Удалить услугу (+ её фото с диска)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'delete') {
    $id = (int)($_POST['rid'] ?? 0);
    $stmt = $pdo->prepare("SELECT image FROM services WHERE id = ?");
    $stmt->execute([$id]);
    $img = $stmt->fetchColumn();
    if ($img && is_file(UPLOADS_DIR . '/services/' . $img)) @unlink(UPLOADS_DIR . '/services/' . $img);
    $pdo->prepare("DELETE FROM services WHERE id = ?")->execute([$id]);
    header('Location: /admin/services.php');
    exit;
}


$items = $pdo->query("SELECT * FROM services ORDER BY `order`, id")->fetchAll();
$cats  = $pdo->query("SELECT name FROM service_cats ORDER BY `order`, id")->fetchAll(PDO::FETCH_COLUMN);
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>Услуги <span class="muted" style="font-size:15px">(<?= count($items) ?>)</span></h1>
  <div style="display:flex;gap:12px;align-items:center">
    <div class="admin-search"><input type="text" id="searchInput" placeholder="Поиск…"></div>
    <a class="btn-add" style="text-decoration:none" href="/admin/service-edit.php?new=1">+ Добавить услугу</a>
  </div>
</div>

<table class="admin-table" id="adminTable" data-table="services">
  <thead>
    <tr>
      <th style="width:24%">Название</th>
      <th style="width:16%">Категория</th>
      <th style="width:26%">Короткое описание</th>
      <th>На главной</th>
      <th>Опубликовано</th>
      <th>Порядок</th>
      <th></th>
      <th></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($items as $it): ?>
    <tr data-id="<?= (int)$it['id'] ?>">
      <td><input type="text" name="title" value="<?= e($it['title']) ?>"></td>
      <td>
        <select name="category">
          <option value="">— без категории —</option>
          <?php foreach ($cats as $c): ?>
          <option value="<?= e($c) ?>" <?= $it['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
          <?php endforeach; ?>
        </select>
      </td>
      <td><input type="text" name="short" value="<?= e($it['short']) ?>"></td>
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
        <a class="btn-add" style="text-decoration:none" href="/admin/service-edit.php?id=<?= (int)$it['id'] ?>">✏️ Контент</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Удалить услугу вместе с её фото?')">
          <input type="hidden" name="rid" value="<?= (int)$it['id'] ?>">
          <input type="hidden" name="act" value="delete">
          <button class="btn-danger" type="submit">Удалить</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<button class="btn-save" id="saveBtn">Сохранить</button>
<?php require_once __DIR__ . '/footer.php'; ?>