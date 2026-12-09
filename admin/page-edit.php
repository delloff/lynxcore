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
        $newId = (int)$pdo->lastInsertId();
        save_seo('page', $newId, $_POST['seo_title'] ?? '', $_POST['seo_desc'] ?? '');
        header('Location: /admin/page-edit.php?id=' . $newId . '&saved=1');
        exit;
    }
    $pdo->prepare("UPDATE pages SET content = ? WHERE id = ?")->execute([$_POST['content'] ?? '', $id]);
    save_seo('page', $id, $_POST['seo_title'] ?? '', $_POST['seo_desc'] ?? '');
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
  <?php $seo = $isNew ? ['meta_title' => '', 'meta_desc' => ''] : get_seo('page', (int)$page['id']); ?>
  <div class="seo-box">
    <div class="seo-box-grid">
      <div>
        <label>meta title
          <input type="text" name="seo_title" id="seoTitle" value="<?= e($seo['meta_title']) ?>" maxlength="255">
          <span class="seo-count" id="seoTitleCount"></span>
        </label>
        <label>meta description
          <textarea name="seo_desc" id="seoDesc" rows="4" maxlength="500"><?= e($seo['meta_desc']) ?></textarea>
          <span class="seo-count" id="seoDescCount"></span>
        </label>
        <?php if (!$isNew && isset($svc)): ?>
        <button type="button" class="seo-autogen" id="seoAutogen">⚡ Взять заголовок услуги</button>
        <?php endif; ?>
      </div>
      <div>
        <div class="seo-box-head">🔍 SEO — так страницу увидят в поиске</div>
        <div class="seo-preview" data-domain="<?= e(SITE_DOMAIN) ?>">
          <div class="seo-p-title" id="seoPTitle"></div>
          <div class="seo-p-url" id="seoPUrl"></div>
          <div class="seo-p-desc" id="seoPDesc"></div>
        </div>
      </div>
    </div>
  </div>
  <label>Контент страницы (HTML)
    <textarea name="content" rows="24"><?= e($page['content']) ?></textarea>
  </label>
  <?php $seo = $isNew ? ['meta_title' => '', 'meta_desc' => ''] : get_seo('page', (int)$page['id']); ?>
  <fieldset class="seo-fieldset">
    <legend>🔍 SEO (мета-теги страницы)</legend>
    <div class="edit-grid" style="grid-template-columns:1fr 1fr">
      <label>meta title <small class="muted">(до 70 символов)</small>
        <input type="text" name="seo_title" value="<?= e($seo['meta_title']) ?>" maxlength="255">
      </label>
      <label>meta description <small class="muted">(140–160 символов)</small>
        <textarea name="seo_desc" rows="3" maxlength="500"><?= e($seo['meta_desc']) ?></textarea>
      </label>
    </div>
  </fieldset>
  <button class="btn-save" type="submit">Сохранить</button>
</form>
<script src="/admin/js/seo-live.js"></script>
<?php require_once __DIR__ . '/footer.php'; ?>