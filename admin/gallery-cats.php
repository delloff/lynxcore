<?php
require_once __DIR__ . '/auth.php';
$active = 'gallery-cats';
$page_title = 'Рубрики фото';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'add') {
    $pdo->prepare("INSERT INTO gallery_cats (name, slug, `order`) VALUES ('Новая рубрика', ?, 999)")
        ->execute(['novaya-rubrika-' . time()]);
    header('Location: /admin/gallery-cats.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'delete') {
    $pdo->prepare("DELETE FROM gallery_cats WHERE id = ?")->execute([(int)($_POST['rid'] ?? 0)]);
    header('Location: /admin/gallery-cats.php');
    exit;
}

$items = $pdo->query("SELECT * FROM gallery_cats ORDER BY `order`, id")->fetchAll();
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>Рубрики фото <span class="muted" style="font-size:15px">(<?= count($items) ?>)</span></h1>
  <div style="display:flex;gap:12px;align-items:center">
    <div class="admin-search"><input type="text" id="searchInput" placeholder="Поиск…"></div>
    <form method="post"><input type="hidden" name="act" value="add"><button class="btn-add" type="submit">+ Добавить рубрику</button></form>
  </div>
</div>

<table class="admin-table" id="adminTable" data-table="gallery_cats">
  <thead>
    <tr>
      <th style="width:40%">Название</th>
      <th style="width:35%">Slug (адрес)</th>
      <th>Порядок</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($items as $it): ?>
    <tr data-id="<?= (int)$it['id'] ?>">
      <td><input type="text" name="name" value="<?= e($it['name']) ?>"></td>
      <td><input type="text" name="slug" value="<?= e($it['slug']) ?>"></td>
      <td>
        <div class="row-order">
          <button type="button" data-dir="up">↑</button>
          <button type="button" data-dir="down">↓</button>
          <input type="number" name="order" class="w-sm" value="<?= (int)$it['order'] ?>">
        </div>
      </td>
      <td>
        <form method="post" style="display:inline" onsubmit="return confirm('Удалить рубрику? Фото не удалятся.')">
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