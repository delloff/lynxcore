<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../includes/upload.php';
$active = 'gallery';
$page_title = 'Галерея';

// Загрузка нового фото
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'upload') {
    $name = upload_image($_FILES['image'] ?? [], 'gallery');
    if ($name) {
        $pdo->prepare("INSERT INTO gallery_images (image, category, title, `order`) VALUES (?, ?, ?, 999)")
            ->execute(['gallery/' . $name, $_POST['category'] ?? '', trim($_POST['title'] ?? '')]);
    }
    header('Location: /admin/gallery.php');
    exit;
}
// Удаление фото
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'delete') {
    $id = (int)($_POST['rid'] ?? 0);
    $stmt = $pdo->prepare("SELECT image FROM gallery_images WHERE id = ?");
    $stmt->execute([$id]);
    $img = $stmt->fetchColumn();
    if ($img && is_file(UPLOADS_DIR . '/' . $img)) @unlink(UPLOADS_DIR . '/' . $img);
    $pdo->prepare("DELETE FROM gallery_images WHERE id = ?")->execute([$id]);
    header('Location: /admin/gallery.php');
    exit;
}

$items = $pdo->query("SELECT * FROM gallery_images ORDER BY `order`, id")->fetchAll();
$cats  = $pdo->query("SELECT name FROM gallery_cats ORDER BY `order`, id")->fetchAll(PDO::FETCH_COLUMN);
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>Галерея <span class="muted" style="font-size:15px">(<?= count($items) ?> фото)</span></h1>
  <div class="admin-search"><input type="text" id="searchInput" placeholder="Поиск…"></div>
</div>

<form method="post" enctype="multipart/form-data" class="upload-bar">
  <input type="hidden" name="act" value="upload">
  <input type="file" name="image" accept="image/*" required>
  <select name="category" style="width:220px">
    <option value="">— без рубрики —</option>
    <?php foreach ($cats as $c): ?>
    <option value="<?= e($c) ?>"><?= e($c) ?></option>
    <?php endforeach; ?>
  </select>
  <input type="text" name="title" placeholder="Подпись (необязательно)" style="width:260px">
  <button class="btn-add" type="submit">⬆ Загрузить фото</button>
</form>

<table class="admin-table" id="adminTable" data-table="gallery_images">
  <thead>
    <tr>
      <th style="width:90px">Фото</th>
      <th style="width:22%">Рубрика</th>
      <th>Подпись</th>
      <th>Порядок</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($items as $it): ?>
    <tr data-id="<?= (int)$it['id'] ?>">
      <td><img src="<?= UPLOADS_URL ?>/<?= e($it['image']) ?>" alt="" style="width:70px;height:52px;object-fit:cover;border-radius:6px;border:1px solid var(--border)"></td>
      <td>
        <select name="category">
          <option value="">— без рубрики —</option>
          <?php foreach ($cats as $c): ?>
          <option value="<?= e($c) ?>" <?= $it['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
          <?php endforeach; ?>
        </select>
      </td>
      <td><input type="text" name="title" value="<?= e($it['title']) ?>"></td>
      <td>
        <div class="row-order">
          <button type="button" data-dir="up">↑</button>
          <button type="button" data-dir="down">↓</button>
          <input type="number" name="order" class="w-sm" value="<?= (int)$it['order'] ?>">
        </div>
      </td>
      <td>
        <form method="post" style="display:inline" onsubmit="return confirm('Удалить фото вместе с файлом?')">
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