<?php
// D:\laragon\www\balkonika\core\index.php

require_once __DIR__ . '/includes/functions.php';

$url = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
// Убираем trailing slash кроме корня
if ($url !== '/' && str_ends_with($url, '/')) {
    $url = rtrim($url, '/');
}

// --- Счётчик просмотров (дашборд + статистика) ---
if (!in_array($url, ['/callback', '/sitemap.xml'], true)) {
    track_visit($url === '' ? '/' : $url);
}

// --- Главная страница ---
if ($url === '' || $url === '/') {
    $services = get_home_services();
    $reviews = get_home_reviews();
    $calc_data = get_calc_data();
    $before_after = get_first_before_after();
    $site = get_site_settings();
    $sys_page = get_page_by_slug('home');
    $seo = get_seo('page', (int)$sys_page['id']);
    $page_meta_title = $seo['meta_title'];
    $page_meta_desc  = $seo['meta_desc'];
    require_once THEME_DIR . '/templates/header.php';
    require_once THEME_DIR . '/templates/home.php';
    require_once THEME_DIR . '/templates/footer.php';
    exit;
}

// --- Обработчик формы заявки ---
if ($url === '/callback' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $comment = trim($_POST['comment'] ?? '');
    $type = trim($_POST['type'] ?? '');

    if ($type) {
        $comment = ($comment ? $comment . "\n" : '') . 'Тип работ: ' . $type;
    }

    // Валидация телефона
    $digits = preg_replace('/\D/', '', $phone);
    if (strlen($digits) < 12) {
        echo json_encode(['ok' => false, 'error' => 'Укажите корректный телефон']);
        exit;
    }

    // Сохраняем в БД и сразу получаем номер заявки
    $stmt = $pdo->prepare("
        INSERT INTO requests (name, phone, comment, created_at, processed)
        VALUES (?, ?, ?, NOW(), 0)
    ");
    $stmt->execute([$name, $phone, $comment]);
    $newId = (int)$pdo->lastInsertId();

    // Отправка в Telegram (если настроен)
    $settings = get_site_settings();
    $token = $settings['telegram_token'] ?? '';
    $chat_id = $settings['telegram_chat_id'] ?? '';

    if ($token && $chat_id) {
        $tel = '+' . preg_replace('/\D/', '', $phone);
        $text = "🔔 Заявка №" . $newId . "\n";
        $text .= "👤 Имя: " . e($name ?: '—') . "\n";
        $text .= "📞 Телефон: <a href=\"tel:" . $tel . "\">" . e($tel) . "</a>";
        if ($comment) {
            $lines = preg_split('/\r\n|\r|\n/', trim($comment));
            if (count($lines) > 1) {
                $text .= "\n🧾 " . e(array_shift($lines));
                $total = null;
                $last = end($lines);
                if (mb_stripos($last, 'ИТОГО') === 0) $total = array_pop($lines);
                foreach ($lines as $ln) $text .= "\n   • " . e($ln);
                if ($total !== null) $text .= "\n💰 " . e($total);
            } else {
                $text .= "\n💬 " . e($comment);
            }
        }

        $url_tg = "https://api.telegram.org/bot{$token}/sendMessage";
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url_tg,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode([
                'chat_id'    => $chat_id,
                'text'       => $text,
                'parse_mode' => 'HTML',
            ]),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);
        curl_exec($ch);
        curl_close($ch);
    }

    echo json_encode(['ok' => true, 'id' => $newId]);
    exit;
}

// --- Страница услуг (список) ---
if ($url === '/uslugi') {
    $categories = [];
    $cats = $pdo->query("SELECT * FROM service_cats WHERE published = 1 ORDER BY `order`, id");
    foreach ($cats->fetchAll() as $cat) {
        $svcs = $pdo->prepare("SELECT * FROM services WHERE category = ? AND published = 1 ORDER BY `order`, id");
        $svcs->execute([$cat['name']]);
        $categories[] = ['cat' => $cat, 'services' => $svcs->fetchAll()];
    }

    $sys_page = get_page_by_slug('uslugi');
    $seo = get_seo('page', (int)$sys_page['id']);
    $page_meta_title = $seo['meta_title'];
    $page_meta_desc  = $seo['meta_desc'];
    require_once THEME_DIR . '/templates/header.php';
    require_once THEME_DIR . '/templates/services.php';
    require_once THEME_DIR . '/templates/footer.php';
    exit;
}

// --- Страница цен ---
if ($url === '/prices') {
    $balcon = $pdo->query("SELECT * FROM price_balcon WHERE published = 1 ORDER BY `order`, id")->fetchAll();
    $loggia = $pdo->query("SELECT * FROM price_loggia WHERE published = 1 ORDER BY `order`, id")->fetchAll();
    $extras = $pdo->query("SELECT * FROM price_extra WHERE published = 1 ORDER BY `order`, id")->fetchAll();

    $sys_page = get_page_by_slug('prices');
    $seo = get_seo('page', (int)$sys_page['id']);
    $page_meta_title = $seo['meta_title'];
    $page_meta_desc  = $seo['meta_desc'];
    require_once THEME_DIR . '/templates/header.php';
    require_once THEME_DIR . '/templates/prices.php';
    require_once THEME_DIR . '/templates/footer.php';
    exit;
}

// --- Галерея (все фото) ---
if ($url === '/gallery') {
    $gallery_categories = $pdo->query("
        SELECT gc.*, (SELECT COUNT(*) FROM gallery_images gi WHERE gi.category = gc.name) AS photos_count
        FROM gallery_cats gc ORDER BY gc.`order`, gc.id
    ")->fetchAll();
    $gallery_images = $pdo->query("SELECT * FROM gallery_images ORDER BY `order`, id")->fetchAll();

    $sys_page = get_page_by_slug('gallery');
    $seo = get_seo('page', (int)$sys_page['id']);
    $page_meta_title = $seo['meta_title'];
    $page_meta_desc  = $seo['meta_desc'];
    require_once THEME_DIR . '/templates/header.php';
    require_once THEME_DIR . '/templates/gallery.php';
    require_once THEME_DIR . '/templates/footer.php';
    exit;
}

// --- Динамическая страница: /<категория>/<услуга>/ или /<slug>/ ---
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
            $page_meta_desc  = $seo['meta_desc'] ?: $service['short'];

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
            $page_meta_desc  = $seo['meta_desc'] ?: $service['short'];

            require_once THEME_DIR . '/templates/header.php';
            require_once THEME_DIR . '/templates/service_detail.php';
            require_once THEME_DIR . '/templates/footer.php';
            exit;
        }

        $seo = get_seo('service_cat', (int)$category['id']);
        $page_meta_title = $seo['meta_title'];
        $page_meta_desc  = $seo['meta_desc'] ?: $category['description'];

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
        $page_meta_desc  = $seo['meta_desc'];

        require_once THEME_DIR . '/templates/header.php';
        require_once THEME_DIR . '/templates/page.php';
        require_once THEME_DIR . '/templates/footer.php';
        exit;
    }
}

// --- sitemap.xml ---
if ($url === '/sitemap.xml') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/xml; charset=UTF-8');
    $base = 'http://' . $_SERVER['HTTP_HOST'];
    $items = [
        ['/', '1.0', 'daily'],
        ['/uslugi/', '0.9', 'weekly'],
        ['/prices/', '0.8', 'monthly'],
        ['/gallery/', '0.8', 'weekly'],
    ];
    foreach ($pdo->query("SELECT slug FROM service_cats WHERE published = 1 ORDER BY `order`, id")->fetchAll() as $c) {
        $items[] = ['/' . $c['slug'] . '/', '0.9', 'monthly'];
    }
    foreach ($pdo->query("SELECT s.slug, sc.slug AS cslug FROM services s LEFT JOIN service_cats sc ON s.category = sc.name WHERE s.published = 1")->fetchAll() as $s) {
        $items[] = ['/' . $s['cslug'] . '/' . $s['slug'] . '/', '0.8', 'monthly'];
    }
    foreach ($pdo->query("SELECT slug FROM gallery_cats ORDER BY `order`, id")->fetchAll() as $c) {
        $items[] = ['/gallery/' . $c['slug'] . '/', '0.7', 'monthly'];
    }
    foreach ($pdo->query("SELECT slug FROM pages WHERE published = 1 AND slug NOT IN ('home','uslugi','prices','gallery')")->fetchAll() as $p) {
        $items[] = ['/' . $p['slug'] . '/', '0.6', 'monthly'];
    }
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($items as $it) {
        echo '<url><loc>' . htmlspecialchars($base . $it[0]) . '</loc><changefreq>' . $it[2] . '</changefreq><priority>' . $it[1] . '</priority></url>' . "\n";
    }
    echo '</urlset>';
    exit;
}

// --- 404 ---
http_response_code(404);
$site = get_site_settings();
require_once THEME_DIR . '/templates/header.php';
require_once THEME_DIR . '/templates/404.php';
require_once THEME_DIR . '/templates/footer.php';
exit;