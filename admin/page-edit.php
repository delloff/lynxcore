<?php
require_once __DIR__ . '/auth.php';
$active = 'pages';

$id = (int)($_GET['id'] ?? 0);
if ($id === 0 && !empty($_GET['slug'])) {
    $st = $pdo->prepare("SELECT id FROM pages WHERE slug = ? LIMIT 1");
    $st->execute([preg_replace('/[^a-z0-9_-]/', '', $_GET['slug'])]);
    $id = (int)$st->fetchColumn();
}
$isNew = ($id === 0);

if ($isNew) {
    $page = ['id' => 0, 'title' => 'Новая страница', 'slug' => '', 'content' => '', 'show_in_menu' => 0, 'published' => 0];
} else {
    $stmt = $pdo->prepare("SELECT * FROM pages WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $page = $stmt->fetch();
    if (!$page) { header('Location: /admin/pages.php'); exit; }
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['slug'])) {
        $q = ['slug' => $page['slug']];
        if (!empty($_GET['saved'])) $q['saved'] = 1;
        if (isset($_GET['bedit'])) $q['bedit'] = (int)$_GET['bedit'];
        header('Location: /admin/page-edit.php?' . http_build_query($q));
        exit;
    }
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
    if (isset($_POST['content'])) {
        $pdo->prepare("UPDATE pages SET content = ? WHERE id = ?")->execute([$_POST['content'], $id]);
    }
    save_seo('page', $id, $_POST['seo_title'] ?? '', $_POST['seo_desc'] ?? '');
    $msg = '✅ Сохранено';
    $stmt->execute([$id]);
    $page = $stmt->fetch();
}

$page_title = 'Страница: ' . $page['title'];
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
      <?php $reserved = in_array($page['slug'], ['home','uslugi','prices','gallery'], true); ?>
      <label>Slug (адрес страницы)
        <input type="text" name="slug" value="<?= e($page['slug']) ?>" <?= $reserved ? 'readonly style="opacity:.55"' : '' ?>>
        <?php if ($reserved): ?><small>🔒 служебный ключ — адрес страницы задаёт маршрутизатор</small><?php endif; ?>
      </label>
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

  <?php if (!$isNew && $page['slug'] === 'home'): ?>
  <p style="margin:6px 0 14px;color:var(--muted);font-size:14px">Главная собирается из блоков ниже — HTML-контент для неё не используется.</p>
  <?php else: ?>
  <label>Контент страницы (HTML)
    <textarea name="content" rows="24"><?= e($page['content']) ?></textarea>
  </label>
  <?php endif; ?>
  <button class="btn-save" type="submit">Сохранить</button>
</form>
<script src="/admin/js/seo-live.js"></script>

<?php if (!$isNew && !empty($page['slug'])):
    $slug   = $page['slug'];
    $blocks = get_page_blocks($pdo, $slug);
    $types  = ['heading' => 'Заголовок', 'cards' => 'Карточки с фото', 'text' => 'Текстовый блок', 'cta' => 'Призыв к действию', 'faq' => 'Вопрос/ответ', 'stickers' => 'Стикеры-задачи'];
    $return = '/admin/page-edit.php?slug=' . urlencode($page['slug']);
?>
<h2 style="margin-top:34px">Блоки страницы</h2>
<p class="muted">Заготовки блоков: добавляй, правь, двигай и удаляй. HTML-контент выше не затрагивается.</p>
<?php require __DIR__ . '/blocks-ui.php'; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>