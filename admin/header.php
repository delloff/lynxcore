<?php $active = $active ?? ''; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title><?= e(($page_title ?? 'Панель управления') . ' — ' . SITE_NAME . ' CMS') ?></title>
<link rel="stylesheet" href="/admin/css/admin.css">
<link href="https://fonts.googleapis.com/css2?family=Tektur:wght@400;500;600;700&display=swap" rel="stylesheet">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-logo"><?= e(SITE_NAME) ?> CMS</div>
  <nav>
    <a href="/admin/" class="sidebar-item <?= $active === 'dashboard' ? 'active' : '' ?>">🏠 Дашборд</a>
    <?php
    // Разделы меню от сайта (app-слой). Ядро о них ничего не знает.
    $site_menu = function_exists('site_admin_menu') ? site_admin_menu() : [];
    foreach ($site_menu as $section): ?>
      <div class="sidebar-section"><?= e($section['title']) ?></div>
      <?php foreach ($section['items'] as $it): ?>
        <a href="<?= e($it['url']) ?>" class="sidebar-item <?= $active === ($it['active'] ?? '') ? 'active' : '' ?>"><?= e(($it['icon'] ?? '') . ' ' . $it['label']) ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <div class="sidebar-section">Содержание сайта</div>
    <a href="/admin/all-pages.php" class="sidebar-item <?= in_array($active, ['all-pages','services','service-cats','pages'], true) ? 'active' : '' ?>">📄 Страницы</a>
    <a href="/admin/reviews.php" class="sidebar-item <?= $active === 'reviews' ? 'active' : '' ?>">⭐ Отзывы</a>
    <div class="sidebar-section">Фото</div>
    <a href="/admin/gallery.php" class="sidebar-item <?= $active === 'gallery' ? 'active' : '' ?>">🖼 Галерея</a>
    <a href="/admin/gallery-cats.php" class="sidebar-item <?= $active === 'gallery-cats' ? 'active' : '' ?>">🏷 Рубрики фото</a>
    <a href="/admin/before-after.php" class="sidebar-item <?= $active === 'before-after' ? 'active' : '' ?>">🔁 Слайдеры</a>
    <div class="sidebar-section">Заявки и статистика</div>
    <a href="/admin/requests.php" class="sidebar-item <?= $active === 'requests' ? 'active' : '' ?>">📞 Заявки</a>
    <a href="/admin/seo.php" class="sidebar-item <?= $active === 'seo' ? 'active' : '' ?>">🔍 SEO</a>
    <a href="/admin/stats.php" class="sidebar-item <?= $active === 'stats' ? 'active' : '' ?>">📈 Статистика</a>
    <div class="sidebar-section">Настройки</div>
    <a href="/admin/settings.php" class="sidebar-item <?= $active === 'settings' ? 'active' : '' ?>">⚙️ Настройки сайта</a>
  </nav>
  <a href="/admin/logout.php" class="sidebar-logout">🚪 Выход</a>
  <div class="sidebar-core">
    <img class="core-lynx" src="/admin/images/lynx.png" alt="lynxcore">
    <span>lynxcore v<?= e(CORE_VERSION) ?></span>
  </div>
</aside>
<main class="admin-main">