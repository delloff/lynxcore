<?php
require_once __DIR__ . '/auth.php';
$active = 'before-after';
$page_title = 'Слайдеры до/после';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'delete') {
    $id = (int)($_POST['rid'] ?? 0);
    $stmt = $pdo->prepare("SELECT before_img, after_img FROM before_after WHERE id = ?");
    $stmt->execute([$id]);
    $r = $stmt->fetch();
    if ($r) {
        foreach ([$r['before_img'], $r['after_img']] as $f) {
            if ($f && is_file(UPLOADS_DIR . '/before_after/' . $f)) @unlink(UPLOADS_DIR . '/before_after/' . $f);
        }
    }
    $pdo->prepare("DELETE FROM before_after WHERE id = ?")->execute([$id]);
    header('Location: /admin/before-after.php');
    exit;
}

$items = $pdo->query("SELECT * FROM before_after ORDER BY `order`, id")->fetchAll();
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>Слайдеры до/после <span class="muted" style="font-size:15px">(<?= count($items) ?>)</span></h1>
  <a class="btn-add" style="text-decoration:none" href="/admin/before-after-edit.php?new=1">+ Добавить слайдер</a>
</div>

<table class="admin-table" id="adminTable" data-table="before_after">
  <thead>
    <tr>
      <th style="width:140px">До / После</th>
      <th>Заголовок</th>
      <th>Опубликовано</th>
      <th>Порядок</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($items as $it): ?>
    <tr data-id="<?= (int)$it['id'] ?>">
      <td>
        <div style="display:flex;gap:6px">
          <?php if ($it['before_img']): ?><img src="<?= UPLOADS_URL ?>/before_after/<?= e($it['before_img']) ?>" alt="" style="width:60px;height:44px;object-fit:cover;border-radius:6px;border:1px solid var(--border)"><?php endif; ?>
          <?php if ($it['after_img']): ?><img src="<?= UPLOADS_URL ?>/before_after/<?= e($it['after_img']) ?>" alt="" style="width:60px;height:44px;object-fit:cover;border-radius:6px;border:1px solid var(--toggle)"><?php endif; ?>
        </div>
      </td>
      <td><input type="text" name="title" value="<?= e($it['title']) ?>"></td>
      <td><label class="toggle"><input type="checkbox" name="published" <?= $it['published'] ? 'checked' : '' ?>><span class="toggle-slider"></span></label></td>
      <td>
        <div class="row-order">
          <button type="button" data-dir="up">↑</button>
          <button type="button" data-dir="down">↓</button>
          <input type="number" name="order" class="w-sm" value="<?= (int)$it['order'] ?>">
        </div>
      </td>
      <td style="white-space:nowrap">
        <a class="btn-add" style="text-decoration:none" href="/admin/before-after-edit.php?id=<?= (int)$it['id'] ?>">✏️ Фото</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Удалить слайдер вместе с фото?')">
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