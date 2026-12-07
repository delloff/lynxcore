<?php
require_once __DIR__ . '/auth.php';
$active = 'reviews';
$page_title = 'Отзывы';

// Действия: добавить / удалить
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'add') {
        $pdo->prepare("INSERT INTO reviews (name, meta, text, `order`, published) VALUES ('Новый отзыв', '', '', 999, 0)")->execute();
        header('Location: /admin/reviews.php');
        exit;
    }
    if ($act === 'delete') {
        $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([(int)($_POST['rid'] ?? 0)]);
        header('Location: /admin/reviews.php');
        exit;
    }
}

$items = $pdo->query("SELECT * FROM reviews ORDER BY `order`, id")->fetchAll();
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>Отзывы <span class="muted" style="font-size:15px">(<?= count($items) ?>)</span></h1>
  <div style="display:flex;gap:12px;align-items:center">
    <div class="admin-search"><input type="text" id="searchInput" placeholder="Поиск…"></div>
    <form method="post"><input type="hidden" name="act" value="add"><button class="btn-add" type="submit">+ Добавить отзыв</button></form>
  </div>
</div>

<table class="admin-table" id="adminTable" data-table="reviews">
  <thead>
    <tr>
      <th style="width:13%">Имя</th>
      <th style="width:13%">Подпись (район, дата)</th>
      <th>Текст отзыва</th>
      <th>Опубликовано</th>
      <th>Порядок</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($items as $it): ?>
    <tr data-id="<?= (int)$it['id'] ?>">
      <td><input type="text" name="name" value="<?= e($it['name']) ?>"></td>
      <td><input type="text" name="meta" value="<?= e($it['meta']) ?>"></td>
      <td><textarea name="text" rows="3"><?= e($it['text']) ?></textarea></td>
      <td><label class="toggle"><input type="checkbox" name="published" <?= $it['published'] ? 'checked' : '' ?>><span class="toggle-slider"></span></label></td>
      <td>
        <div class="row-order">
          <button type="button" data-dir="up">↑</button>
          <button type="button" data-dir="down">↓</button>
          <input type="number" name="order" class="w-sm" value="<?= (int)$it['order'] ?>">
        </div>
      </td>
      <td>
        <form method="post" style="display:inline" onsubmit="return confirm('Удалить отзыв?')">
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