<?php
require_once __DIR__ . '/auth.php';
$active = 'pages';

$id    = (int)($_GET['id'] ?? 0);
$isNew = ($id === 0);

if ($isNew) {
    $page = ['id' => 0, 'title' => 'Новая страница', 'slug' => '', 'content' => ''];
} else {
    $stmt = $pdo->prepare("SELECT * FROM pages WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $page = $stmt->fetch();
    if (!$page) { header('Location: /admin/pages.php'); exit; }
}

$msg = !empty($_GET['saved']) ? '✅ Сохранено' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isNew) {
        $pdo->prepare("INSERT INTO pages (title, slug, content, menu_order, published) VALUES (?, ?, ?, 999, 0)")
            ->execute([trim($_POST['title'] ?? 'Новая страница'), trim($_POST['slug'] ?? '') ?: ('stranica-' . time()), $_POST['content'] ?? '']);
        header('Location: /admin/page-edit.php?id=' . $pdo->lastInsertId() . '&saved=1');
        exit;
    }
    $pdo->prepare("UPDATE pages SET content = ? WHERE id = ?")->execute([$_POST['content'] ?? '', $id]);
    $msg = '✅ Сохранено';
    $stmt->execute([$id]);
    $page = $stmt->fetch();
}

$page_title = 'Страница: ' . $page['title'] . '';
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1><a href="/admin/pages.php" style="color:var(--muted);text-decoration:none">← Инфо</a> / <?= e($page['title']) ?></h1>
  <div style="display:flex;gap:16px;align-items:center">
    <?php if (!$isNew): ?><a href="/<?= e($page['slug']) ?>/" target="_blank" style="color:var(--toggle);font-size:14px">Открыть на сайте ↗</a><?php endif; ?>
    <?php if ($msg): ?><span style="color:var(--toggle);font-size:15px"><?= $msg ?></span><?php endif; ?>
  </div>
</div>

<form method="post" class="edit-form">
  <?php if ($isNew): ?>
  <div class="edit-grid">
    <div class="edit-col">
      <label>Заголовок<input type="text" name="title" value="<?= e($page['title']) ?>" required></label>
      <label>Slug (адрес)<input type="text" name="slug" placeholder="пусто = сгенерируется"></label>
    </div>
  </div>
  <?php endif; ?>
  <label>Контент страницы (HTML)
    <textarea name="content" rows="24"><?= e($page['content']) ?></textarea>
  </label>
  <button class="btn-save" type="submit">Сохранить</button>
</form>
<?php require_once __DIR__ . '/footer.php'; ?>