<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../includes/upload.php';
$active = 'services';

$id    = (int)($_GET['id'] ?? 0);
$isNew = ($id === 0);

if ($isNew) {
    $svc = ['id' => 0, 'title' => '', 'slug' => '', 'category' => '', 'short' => '',
            'content' => '', 'image' => '', 'show_on_home' => 0, 'published' => 0,
            'price_from' => 0, 'unit' => ''];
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
    // Цена «от»: сайт может отключить эти поля хуком site_service_price_enabled()
    if (!function_exists('site_service_price_enabled') || site_service_price_enabled()) {
        // Запятую меняем на точку: 39,90 → 39.90
        $priceFrom = (float)str_replace(',', '.', trim($_POST['price_from'] ?? ''));
        if ($priceFrom < 0) $priceFrom = 0;
        $unit = trim($_POST['unit'] ?? '');
    } else {
        // Поля скрыты — сохраняем прежние значения
        $priceFrom = (float)($svc['price_from'] ?? 0);
        $unit      = (string)($svc['unit'] ?? '');
    }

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
        $pdo->prepare("INSERT INTO services (title, slug, category, short, content, image, show_on_home, published, price_from, unit, `order`)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 999)")
            ->execute([$title, $slug, $category, $short, $content, $image, $showHome, $publ, $priceFrom, $unit]);
        $newId = (int)$pdo->lastInsertId();
        save_seo('service', $newId, $_POST['seo_title'] ?? '', $_POST['seo_desc'] ?? '');
        header('Location: /admin/service-edit.php?id=' . $newId . '&saved=1');
        exit;
    }

    $pdo->prepare("UPDATE services SET title=?, slug=?, category=?, short=?, content=?, image=?, show_on_home=?, published=?, price_from=?, unit=? WHERE id=?")
        ->execute([$title, $slug, $category, $short, $content, $image, $showHome, $publ, $priceFrom, $unit, $id]);
    save_seo('service', $id, $_POST['seo_title'] ?? '', $_POST['seo_desc'] ?? '');
    $msg = '✅ Сохранено';
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $svc = $stmt->fetch();
}

$cats = $pdo->query("SELECT name FROM service_cats ORDER BY `order`, id")->fetchAll(PDO::FETCH_COLUMN);
$seo  = $isNew ? ['meta_title' => '', 'meta_desc' => ''] : get_seo('service', (int)$svc['id']);
$page_title = ($isNew ? 'Новая услуга' : 'Услуга: ' . $svc['title']) . ' — ' . SITE_NAME . ' CMS';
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

  <div class="edit-grid">
    <div class="edit-col">
      <label>Короткое описание (для карточки)<input type="text" name="short" value="<?= e($svc['short']) ?>"></label>
      <label class="check-row"><input type="checkbox" name="show_on_home" <?= $svc['show_on_home'] ? 'checked' : '' ?>> Показывать на главной</label>
      <label class="check-row"><input type="checkbox" name="published" <?= $svc['published'] ? 'checked' : '' ?>> Опубликовано</label>
    </div>
    <?php // Поля цены: сайт отключает их хуком (у балконики свои прайс-таблицы) ?>
    <?php if (!function_exists('site_service_price_enabled') || site_service_price_enabled()): ?>
    <div class="edit-col">
      <label>Цена «от», руб. (0 = не показывать)
        <input type="text" name="price_from" value="<?= e((string)(float)($svc['price_from'] ?? 0)) ?>" placeholder="например 40 или 39.90">
      </label>
      <label>Единица измерения
        <input type="text" name="unit" value="<?= e($svc['unit'] ?? '') ?>" placeholder="шт / час / м² / точка — можно пусто">
      </label>
    </div>
    <?php else: ?>
    <div class="edit-col"></div>
    <?php endif; ?>
  </div>

  <label>Контент страницы (HTML)
    <textarea name="content" rows="18"><?= e($svc['content']) ?></textarea>
  </label>
  <button class="btn-save" type="submit">Сохранить</button>
</form>

<?php // Блоки страницы услуги (FAQ и др.) — конструктор ядра, как у обычных страниц ?>
<?php if (!$isNew && !empty($svc['slug'])):
    $slug   = $svc['slug'];
    $blocks = get_page_blocks($pdo, $slug);
    $types  = ['heading' => 'Заголовок', 'cards' => 'Карточки с фото', 'text' => 'Текстовый блок', 'cta' => 'Призыв к действию', 'faq' => 'Вопрос/ответ', 'stickers' => 'Стикеры-задачи'];
    $return = '/admin/service-edit.php?id=' . (int)$svc['id'];
?>
<h2 style="margin-top:34px">Блоки страницы</h2>
<p class="muted">FAQ и другие блоки этой услуги. Добавляй, правь, двигай и удаляй.</p>
<?php require __DIR__ . '/blocks-ui.php'; ?>
<?php endif; ?>

<script src="/admin/js/seo-live.js"></script>
<?php require_once __DIR__ . '/footer.php'; ?>