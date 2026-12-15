<?php
// Generic-резолвер ядра: категории услуг, услуги, рубрики галереи, страницы, 404.
// Про конкретный сайт ничего не знает.

$path_parts = array_filter(explode('/', trim($url, '/')));
$category = null;
$service = null;

if (count($path_parts) === 2) {
    [$cat_slug, $svc_slug] = $path_parts;

    // /gallery/<slug>/ — рубрика галереи
    if ($cat_slug === 'gallery') {
        $gc_stmt = $pdo->prepare("SELECT * FROM gallery_cats WHERE slug = ? LIMIT 1");
        $gc_stmt->execute([$svc_slug]);
        $gallery_category = $gc_stmt->fetch();
        if ($gallery_category) {
            $gi_stmt = $pdo->prepare("SELECT * FROM gallery_images WHERE category = ? ORDER BY `order`, id");
            $gi_stmt->execute([$gallery_category['name']]);
            $gallery_images = $gi_stmt->fetchAll();
            require_once THEME_DIR . '/templates/header.php';
            require_once THEME_DIR . '/templates/gallery_category.php';
            require_once THEME_DIR . '/templates/footer.php';
            exit;
        }
    }

    // /<category>/<service>/
    $cat_stmt = $pdo->prepare("SELECT * FROM service_cats WHERE slug = ? AND published = 1 LIMIT 1");
    $cat_stmt->execute([$cat_slug]);
    $category = $cat_stmt->fetch();
    if ($category) {
        $svc_stmt = $pdo->prepare("
            SELECT * FROM services
            WHERE slug = ? AND category = ? AND published = 1
            LIMIT 1
        ");
        $svc_stmt->execute([$svc_slug, $category['name']]);
        $service = $svc_stmt->fetch();
        if ($service) {
            $seo = get_seo('service', (int)$service['id']);
            $page_meta_title = $seo['meta_title'];
            $page_meta_desc = $seo['meta_desc'] ?: $service['short'];
            require_once THEME_DIR . '/templates/header.php';
            require_once THEME_DIR . '/templates/service_detail.php';
            require_once THEME_DIR . '/templates/footer.php';
            exit;
        }
    }
}

if (count($path_parts) === 1) {
    $slug = $path_parts[0];

    // Пробуем как категорию услуг
    $cat_stmt = $pdo->prepare("SELECT * FROM service_cats WHERE slug = ? AND published = 1 LIMIT 1");
    $cat_stmt->execute([$slug]);
    $category = $cat_stmt->fetch();
    if ($category) {
        $svcs = $pdo->prepare("SELECT * FROM services WHERE category = ? AND published = 1 ORDER BY `order`, id");
        $svcs->execute([$category['name']]);
        $services = $svcs->fetchAll();
        if (count($services) === 1) {
            $service = $services[0];
            $seo = get_seo('service', (int)$service['id']);
            $page_meta_title = $seo['meta_title'];
            $page_meta_desc = $seo['meta_desc'] ?: $service['short'];
            require_once THEME_DIR . '/templates/header.php';
            require_once THEME_DIR . '/templates/service_detail.php';
            require_once THEME_DIR . '/templates/footer.php';
            exit;
        }
        $seo = get_seo('service_cat', (int)$category['id']);
        $page_meta_title = $seo['meta_title'];
        $page_meta_desc = $seo['meta_desc'] ?: $category['description'];
        require_once THEME_DIR . '/templates/header.php';
        require_once THEME_DIR . '/templates/category.php';
        require_once THEME_DIR . '/templates/footer.php';
        exit;
    }

    // Пробуем как обычную страницу
    $page = get_page_by_slug($slug);
    if ($page && !in_array($page['slug'], ['home', 'uslugi', 'prices', 'gallery'], true)) {
        $seo = get_seo('page', (int)$page['id']);
        $page_meta_title = $seo['meta_title'];
        $page_meta_desc = $seo['meta_desc'];
        require_once THEME_DIR . '/templates/header.php';
        require_once THEME_DIR . '/templates/page.php';
        require_once THEME_DIR . '/templates/footer.php';
        exit;
    }
}

// --- 404 ---
http_response_code(404);
$site = get_site_settings();
require_once THEME_DIR . '/templates/header.php';
require_once THEME_DIR . '/templates/404.php';
require_once THEME_DIR . '/templates/footer.php';
exit;