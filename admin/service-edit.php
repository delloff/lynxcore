<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../includes/upload.php';
$active = 'services';

$id    = (int)($_GET['id'] ?? 0);
$isNew = ($id === 0);

if ($isNew) {
    // Режим создания: записи в БД ещё нет
    $svc = ['id' => 0, 'title' => '', 'slug' => '', 'category' => '', 'short' => '',
            'content' => '', 'image' => '', 'show_on_home' => 0, 'published' => 0];
} else {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $svc = $stmt->fetch();
    if (!$svc) { header('Location: /admin/services.php'); exit; }
}

$msg = !empty($_GET['saved']) ? '✅ Сохранено' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title    = trim($_POST['title'] ?? '');
    $slug     = trim($_POST['slug'] ?? '');
    if ($slug === '') {
        $slug = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $title))), '-');
    }
    $category = $_POST['category'] ?? '';
    $short    = trim($_POST['short'] ?? '');
    $content  = $_POST['content'] ?? '';
    $showHome = isset($_POST['show_on_home']) ? 1 : 0;
    $publ     = isset($_POST['published']) ? 1 : 0;

    $image = $svc['image'];
    if (!empty($_FILES['image']['name'])) {
        $name = upload_image($_FILES['image'], 'services');
        if ($name) $image = $name;
    }
    if (!empty($_POST['delete_image']) && $image) {
        $old = UPLOADS_DIR . '/services/' . $image;
        if (is_file($old)) @unlink($old);
        $image = '';
    }

    if ($isNew) {
        // СОЗДАНИЕ записи — только сейчас
        $pdo->prepare("INSERT INTO services (title, slug, category, short, content, image, show_on_home, published, `order`)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, 999)")
            ->execute([$title, $slug, $category, $short, $content, $image, $showHome, $publ]);
        header('Location: /admin/service-edit.php?id=' . $pdo->lastInsertId() . '&saved=1');
        exit;
    }

    // ОБНОВЛЕНИЕ существующей
    $pdo->prepare("UPDATE services SET title=?, slug=?, category=?, short=?, content=?, image=?, show_on_home=?, published=? WHERE id=?")
        ->execute([$title, $slug, $category, $short, $content, $image, $showHome, $publ, $id]);
    $msg = '✅ Сохранено';
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $svc = $stmt->fetch();
}

$cats = $pdo->query("SELECT name FROM service_cats ORDER BY `order`, id")->fetchAll(PDO::FETCH_COLUMN);
$page_title = ($isNew ? 'Новая услуга' : 'Услуга: ' . $svc['title']) . '';
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1><a href="/admin/services.php" style="color:var(--muted);text-decoration:none">← Услуги</a> / <?= $isNew ? 'Новая услуга' : e($svc['title']) ?></h1>
  <?php if ($msg): ?><span style="color:var(--toggle);font-size:15px"><?= $msg ?></span><?php endif; ?>
</div>

<form method="post" enctype="multipart/form-data" class="edit-form">
  <div class="edit-grid">
    <div class="edit-col">
      <label>Название<input type="text" name="title" value="<?= e($svc['title']) ?>" required></label>
      <label>Slug (адрес страницы)<input type="text" name="slug" value="<?= e($svc['slug']) ?>" placeholder="пусто = сгенерируется из названия"></label>
      <label>Категория
        <select name="category">
          <option value="">— без категории —</option>
          <?php foreach ($cats as $c): ?>
          <option value="<?= e($c) ?>" <?= $svc['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Короткое описание (для карточки)<input type="text" name="short" value="<?= e($svc['short']) ?>"></label>
      <label class="check-row"><input type="checkbox" name="show_on_home" <?= $svc['show_on_home'] ? 'checked' : '' ?>> Показывать на главной</label>
      <label class="check-row"><input type="checkbox" name="published" <?= $svc['published'] ? 'checked' : '' ?>> Опубликовано</label>
    </div>
    <div class="edit-col">
      <label>Фото услуги
        <?php if ($svc['image']): ?>
        <div class="thumb"><img src="<?= UPLOADS_URL ?>/services/<?= e($svc['image']) ?>" alt=""></div>
        <label class="check-row"><input type="checkbox" name="delete_image" value="1"> Удалить текущее фото</label>
        <?php endif; ?>
        <input type="file" name="image" accept="image/*">
        <small>Большие фото сжимаются до 1200px автоматически</small>
      </label>
    </div>
  </div>
  <label>Контент страницы (HTML)
    <textarea name="content" rows="18"><?= e($svc['content']) ?></textarea>
  </label>
  <button class="btn-save" type="submit">Сохранить</button>
</form>
<?php require_once __DIR__ . '/footer.php'; ?>