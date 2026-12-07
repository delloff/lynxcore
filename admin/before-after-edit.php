<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../includes/upload.php';
$active = 'before-after';

$id    = (int)($_GET['id'] ?? 0);
$isNew = ($id === 0);

if ($isNew) {
    $row = ['id' => 0, 'title' => '', 'before_img' => '', 'after_img' => ''];
} else {
    $stmt = $pdo->prepare("SELECT * FROM before_after WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { header('Location: /admin/before-after.php'); exit; }
}

$msg = !empty($_GET['saved']) ? '✅ Сохранено' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title  = trim($_POST['title'] ?? '');
    $before = $row['before_img'];
    $after  = $row['after_img'];
    if (!empty($_FILES['before']['name'])) {
        $n = upload_image($_FILES['before'], 'before_after');
        if ($n) $before = $n;
    }
    if (!empty($_FILES['after']['name'])) {
        $n = upload_image($_FILES['after'], 'before_after');
        if ($n) $after = $n;
    }
    if ($isNew) {
        $pdo->prepare("INSERT INTO before_after (title, before_img, after_img, `order`, published) VALUES (?, ?, ?, 999, 1)")
            ->execute([$title, $before, $after]);
        header('Location: /admin/before-after-edit.php?id=' . $pdo->lastInsertId() . '&saved=1');
        exit;
    }
    $pdo->prepare("UPDATE before_after SET title=?, before_img=?, after_img=? WHERE id=?")
        ->execute([$title, $before, $after, $id]);
    $msg = '✅ Сохранено';
    $stmt->execute([$id]);
    $row = $stmt->fetch();
}

$page_title = 'Слайдер до/после';
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1><a href="/admin/before-after.php" style="color:var(--muted);text-decoration:none">← Слайдеры</a> / <?= $isNew ? 'Новый слайдер' : e($row['title'] ?: 'Слайдер #' . $row['id']) ?></h1>
  <?php if ($msg): ?><span style="color:var(--toggle);font-size:15px"><?= $msg ?></span><?php endif; ?>
</div>

<form method="post" enctype="multipart/form-data" class="edit-form">
  <label>Заголовок (необязательно)<input type="text" name="title" value="<?= e($row['title']) ?>"></label>
  <div class="edit-grid" style="grid-template-columns:1fr 1fr">
    <div class="edit-col">
      <label>Фото ДО
        <?php if ($row['before_img']): ?>
        <div class="thumb"><img src="<?= UPLOADS_URL ?>/before_after/<?= e($row['before_img']) ?>" alt=""></div>
        <?php endif; ?>
        <input type="file" name="before" accept="image/*">
      </label>
    </div>
    <div class="edit-col">
      <label>Фото ПОСЛЕ
        <?php if ($row['after_img']): ?>
        <div class="thumb"><img src="<?= UPLOADS_URL ?>/before_after/<?= e($row['after_img']) ?>" alt=""></div>
        <?php endif; ?>
        <input type="file" name="after" accept="image/*">
      </label>
    </div>
  </div>
  <button class="btn-save" type="submit">Сохранить</button>
</form>
<?php require_once __DIR__ . '/footer.php'; ?>