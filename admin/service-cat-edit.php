<?php
require_once __DIR__ . '/auth.php';
$active = 'service-cats';

$id    = (int)($_GET['id'] ?? 0);
$isNew = ($id === 0);

if ($isNew) {
    $cat = ['id' => 0, 'name' => '', 'slug' => '', 'icon' => '', 'description' => '', 'content' => '', 'published' => 0];
} else {
    $stmt = $pdo->prepare("SELECT * FROM service_cats WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $cat = $stmt->fetch();
    if (!$cat) { header('Location: /admin/service-cats.php'); exit; }
}

$msg = !empty($_GET['saved']) ? '✅ Сохранено' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $slug    = trim($_POST['slug'] ?? '');
    if ($slug === '') {
        $slug = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $name))), '-');
    }
    $icon    = trim($_POST['icon'] ?? '');
    $desc    = trim($_POST['description'] ?? '');
    $content = $_POST['content'] ?? '';
    $publ    = isset($_POST['published']) ? 1 : 0;

    if ($isNew) {
        $pdo->prepare("INSERT INTO service_cats (name, slug, icon, description, content, `order`, published)
                       VALUES (?, ?, ?, ?, ?, 999, ?)")
            ->execute([$name, $slug, $icon, $desc, $content, $publ]);
        $newId = (int)$pdo->lastInsertId();
        save_seo('service_cat', $newId, $_POST['seo_title'] ?? '', $_POST['seo_desc'] ?? '');
        header('Location: /admin/service-cat-edit.php?id=' . $newId . '&saved=1');
        exit;
    }

    $pdo->prepare("UPDATE service_cats SET name=?, slug=?, icon=?, description=?, content=?, published=? WHERE id=?")
        ->execute([$name, $slug, $icon, $desc, $content, $publ, $id]);
    save_seo('service_cat', $id, $_POST['seo_title'] ?? '', $_POST['seo_desc'] ?? '');
    $msg = '✅ Сохранено';
    $stmt = $pdo->prepare("SELECT * FROM service_cats WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $cat = $stmt->fetch();
}

$seo = $isNew ? ['meta_title' => '', 'meta_desc' => ''] : get_seo('service_cat', (int)$cat['id']);
$page_title = ($isNew ? 'Новая категория' : 'Категория: ' . $cat['name']) . ' — ' . SITE_NAME . ' CMS';
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1><a href="/admin/service-cats.php" style="color:var(--muted);text-decoration:none">← Категории</a> / <?= $isNew ? 'Новая категория' : e($cat['name']) ?></h1>
  <?php if ($msg): ?><span style="color:var(--toggle);font-size:15px"><?= $msg ?></span><?php endif; ?>
</div>

<form method="post" class="edit-form">
  <div class="edit-grid" style="grid-template-columns:1fr 1fr">
    <div class="edit-col">
      <label>Название<input type="text" name="name" value="<?= e($cat['name']) ?>" required></label>
      <label>Slug (адрес страницы)<input type="text" name="slug" value="<?= e($cat['slug']) ?>" placeholder="пусто = сгенерируется"></label>
    </div>
    <div class="edit-col">
      <label>Иконка (эмодзи)<input type="text" name="icon" value="<?= e($cat['icon']) ?>"></label>
      <label>Описание (для карточки)<input type="text" name="description" value="<?= e($cat['description']) ?>"></label>
    </div>
  </div>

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

  <label class="check-row"><input type="checkbox" name="published" <?= $cat['published'] ? 'checked' : '' ?>> Опубликовано</label>

  <label>Контент страницы категории (HTML)
    <textarea name="content" rows="14"><?= e($cat['content']) ?></textarea>
  </label>
  <button class="btn-save" type="submit">Сохранить</button>
</form>
<script src="/admin/js/seo-live.js"></script>
<?php require_once __DIR__ . '/footer.php'; ?>