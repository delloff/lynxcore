<?php
require_once __DIR__ . '/db.php';

/** Безопасный вывод HTML */
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Все настройки сайта */
function get_site_settings(): array {
    $pdo = db();
    $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
    return $stmt->fetch() ?: [];
}

/** Системные слаги: эти адреса обслуживает роутер, в авто-меню они не попадают.
 *  Сайт расширяет список хуком site_system_slugs() в своём app-слое. */
function get_system_slugs(): array {
    $slugs = ['home', 'uslugi', 'prices', 'gallery'];
    if (function_exists('site_system_slugs')) {
        $slugs = array_merge($slugs, site_system_slugs());
    }
    return array_values(array_unique($slugs));
}

/** Префикс URL рубрик галереи: по умолчанию /gallery/<slug>, сайт меняет хуком site_gallery_prefix() */
function get_gallery_prefix(): string {
    return function_exists('site_gallery_prefix') ? site_gallery_prefix() : 'gallery';
}

/** Страницы для меню */
function get_menu_pages(): array {
    $pdo = db();
    $slugs = get_system_slugs();
    $in = implode(',', array_fill(0, count($slugs), '?'));
    $stmt = $pdo->prepare("SELECT * FROM pages WHERE published = 1 AND show_in_menu = 1 AND slug NOT IN ($in) ORDER BY menu_order, title");
    $stmt->execute($slugs);
    return $stmt->fetchAll();
}

/** Категории услуг + счётчик услуг в каждой */
function get_nav_categories(): array {
    $pdo = db();
    return $pdo->query("
        SELECT sc.*,
               (SELECT COUNT(*) FROM services s WHERE s.category = sc.name AND s.published = 1) AS svc_count
        FROM service_cats sc ORDER BY sc.`order`, sc.id
    ")->fetchAll();
}

/** Услуги конкретной категории */
function get_services_by_category(string $catName): array {
    $pdo = db();
    $stmt = $pdo->prepare("SELECT * FROM services WHERE category = ? AND published = 1 ORDER BY `order`, id");
    $stmt->execute([$catName]);
    return $stmt->fetchAll();
}

/** Категории галереи */
function get_gallery_cats(): array {
    $pdo = db();
    return $pdo->query("SELECT * FROM gallery_cats ORDER BY `order`, id")->fetchAll();
}

/** Услуги для главной (show_on_home) */
function get_home_services(): array {
    $pdo = db();
    return $pdo->query("
        SELECT s.*, sc.slug AS category_slug
        FROM services s
        LEFT JOIN service_cats sc ON s.category = sc.name
        WHERE s.published = 1 AND s.show_on_home = 1
        ORDER BY s.`order`, s.id
    ")->fetchAll();
}

/** Отзывы для главной (все опубликованные, по 3 в строке) */
function get_home_reviews(): array {
    $pdo = db();
    return $pdo->query("SELECT * FROM reviews WHERE published = 1 ORDER BY `order`, id")->fetchAll();
}

/** Первый слайдер до/после */
function get_first_before_after(): ?array {
    $pdo = db();
    $stmt = $pdo->query("SELECT * FROM before_after WHERE published = 1 AND before_img != '' AND after_img != '' ORDER BY `order`, id LIMIT 1");
    return $stmt->fetch() ?: null;
}

/** Инициалы для аватарки отзыва */
function get_initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $out = '';
    foreach ($parts as $p) {
        if ($p !== '') $out .= mb_strtoupper(mb_substr($p, 0, 1));
        if (mb_strlen($out) >= 2) break;
    }
    return $out;
}

/** Страница (Инфо) по slug */
function get_page_by_slug(string $slug): ?array {
    $pdo = db();
    $stmt = $pdo->prepare("SELECT * FROM pages WHERE slug = ? AND published = 1 LIMIT 1");
    $stmt->execute([$slug]);
    return $stmt->fetch() ?: null;
}

/** Склонение: 1 услуга / 2 услуги / 5 услуг */
function plural(int $n, string $one, string $few, string $many): string {
    $m10 = $n % 10;
    $m100 = $n % 100;
    if ($m10 === 1 && $m100 !== 11) return $n . ' ' . $one;
    if ($m10 >= 2 && $m10 <= 4 && ($m100 < 10 || $m100 >= 20)) return $n . ' ' . $few;
    return $n . ' ' . $many;
}

// ===== CSRF-защита =====
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void {
    $t = $_POST['csrf_token'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf_token'] ?? '', $t)) {
        http_response_code(403);
        exit('CSRF-проверка не пройдена. Обнови страницу и повтори.');
    }
}

// ===== SEO =====
function get_seo(string $type, ?int $id = null): array {
    $pdo = db();
    $stmt = $pdo->prepare("SELECT meta_title, meta_desc FROM seo_meta WHERE entity_type = ? AND entity_id <=> ?");
    $stmt->execute([$type, $id]);
    return $stmt->fetch() ?: ['meta_title' => '', 'meta_desc' => ''];
}

function save_seo(string $type, ?int $id, string $title, string $desc): void {
    $pdo = db();
    $title = trim($title);
    $desc  = trim($desc);
    // Сначала чистим ВСЕ записи этого типа+id (включая NULL-дубли, которые не ловит UNIQUE)
    $pdo->prepare("DELETE FROM seo_meta WHERE entity_type = ? AND entity_id <=> ?")
        ->execute([$type, $id]);
    if ($title === '' && $desc === '') {
        return;
    }
    $pdo->prepare("INSERT INTO seo_meta (entity_type, entity_id, meta_title, meta_desc)
                   VALUES (?, ?, ?, ?)")
        ->execute([$type, $id, $title, $desc]);
}

// Счётчики страниц для табов раздела "Страницы"
function get_page_counts(): array {
    $pdo = db();
    $svc = (int)$pdo->query("SELECT COUNT(*) FROM services")->fetchColumn();
    $cat = (int)$pdo->query("SELECT COUNT(*) FROM service_cats")->fetchColumn();
    $pag = (int)$pdo->query("SELECT COUNT(*) FROM pages")->fetchColumn();
    return ['services' => $svc, 'cats' => $cat, 'pages' => $pag,
            'all' => $svc + $cat + $pag];
}

/** Учёт просмотра: +1 только если этот посетитель ещё не смотрел эту страницу сегодня.
 *  Админы и боты не считаются. Посетитель узнаётся по постоянной cookie lynx_vid. */
function track_visit(string $path): void {
    $pdo = db();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
    if (!empty($_SESSION['admin_id'])) return;                 // админов не считаем

    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if ($ua === '' || preg_match('~bot|crawl|spider|slurp|preview|fetch|monitor|curl|wget~i', $ua)) return;

    // постоянный идентификатор посетителя (год)
    $vid = $_COOKIE['lynx_vid'] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/', $vid)) {
        $vid = bin2hex(random_bytes(16));
        setcookie('lynx_vid', $vid, [
            'expires'  => time() + 365 * 86400,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE['lynx_vid'] = $vid;
    }

    $path = mb_substr($path, 0, 255);
    try {
        // первая ли это viewing этого (день, страница, посетитель)?
        $ins = $pdo->prepare("INSERT IGNORE INTO visit_uniques (date, path, vid) VALUES (CURDATE(), ?, ?)");
        $ins->execute([$path, $vid]);
        if ($ins->rowCount() === 1) {
            $pdo->prepare("INSERT INTO visit_stats (date, path, views) VALUES (CURDATE(), ?, 1)
                           ON DUPLICATE KEY UPDATE views = views + 1")->execute([$path]);
        }
    } catch (Throwable $e) {
        // таблиц ещё нет — не роняем страницу
    }
}

function ensure_page_blocks(PDO $pdo): void {
    if (!$pdo->query("SHOW COLUMNS FROM pages LIKE 'blocks'")->fetch()) {
        $pdo->exec("ALTER TABLE pages ADD COLUMN blocks LONGTEXT NULL AFTER content");
    }
    if (!$pdo->query("SHOW COLUMNS FROM pages LIKE 'blocks'")->fetch()) {
        throw new RuntimeException('Не удалось создать колонку pages.blocks — выполни ALTER TABLE pages ADD COLUMN blocks LONGTEXT NULL AFTER content вручную.');
    }
}
/** Хранилище блоков: таблица page_blocks — slug любой страницы (обычные страницы, услуги, категории) */
function ensure_blocks_table(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS page_blocks (
        slug VARCHAR(255) NOT NULL PRIMARY KEY,
        blocks LONGTEXT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // Перенос старых блоков из pages.blocks: INSERT IGNORE уже перенесённые не трогает
    ensure_page_blocks($pdo);
    $pdo->exec("INSERT IGNORE INTO page_blocks (slug, blocks) SELECT slug, blocks FROM pages WHERE blocks IS NOT NULL AND blocks <> ''");
    $done = true;
}

function get_page_blocks(PDO $pdo, string $slug): array {
    ensure_blocks_table($pdo);
    $st = $pdo->prepare("SELECT blocks FROM page_blocks WHERE slug=?"); $st->execute([$slug]);
    $raw = $st->fetchColumn();
    $arr = $raw ? json_decode($raw, true) : [];
    if (!is_array($arr)) $arr = [];
        foreach ($arr as &$bb) {
        if (($bb['type'] ?? '') === 'head') { $bb['type'] = 'heading'; $bb['data']['level'] = $bb['data']['level'] ?? 2; }
    }
    unset($bb);
    // Стартовый набор блоков главной задаёт сайт хуком site_default_home_blocks().
    // Ядро контент конкретных сайтов не знает.
    if (!$arr && $slug === 'home' && function_exists('site_default_home_blocks')) {
        $arr = site_default_home_blocks();
        if ($arr) save_page_blocks($pdo, $slug, $arr);
    }
    return $arr;
}
function save_page_blocks(PDO $pdo, string $slug, array $blocks): void {
    ensure_blocks_table($pdo);
    $json = json_encode($blocks, JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        throw new RuntimeException('blocks: json_encode error ' . json_last_error_msg());
    }
    // Upsert: блоки можно вешать на любой slug — страница, услуга, категория
    $st = $pdo->prepare("INSERT INTO page_blocks (slug, blocks) VALUES (?, ?) ON DUPLICATE KEY UPDATE blocks = VALUES(blocks)");
    $ok = $st->execute([$slug, $json]);
    if (!$ok) {
        throw new RuntimeException('blocks: сохранение не выполнено: ' . implode(' / ', $st->errorInfo()));
    }
}
function render_page_blocks(PDO $pdo, string $slug, string $onlyType = '', array $excludeTypes = []): string {
    $out = '';
    $usedCore = false;
    foreach (get_page_blocks($pdo, $slug) as $b) {
        $type = preg_replace('/[^a-z0-9_-]/', '', $b['type'] ?? '');
        if (!in_array($type, ['heading','cards','text','cta','faq','stickers'], true)) continue;
        if ($onlyType !== '' && $type !== $onlyType) continue;
        // Типы-исключения (например, стикеры уже отрисованы в hero главной)
        if (in_array($type, $excludeTypes, true)) continue;
        // Сначала шаблон темы (свой дизайн сайта), иначе стандартный шаблон ядра
        $themeFile = dirname(__DIR__, 2) . '/theme/blocks/' . $type . '.php';
        $coreFile  = __DIR__ . '/../blocks/' . $type . '.php';
        if (is_file($themeFile)) {
            $file = $themeFile;
        } elseif (is_file($coreFile)) {
            $file = $coreFile;
            $usedCore = true;
        } else {
            continue;
        }
        $data = $b['data'] ?? [];
        ob_start(); include $file; $out .= ob_get_clean();
    }
    // Базовые стили стандартных блоков: один раз за запрос и только если они использованы
    static $coreCssDone = false;
    if ($usedCore && !$coreCssDone) {
        $css = @file_get_contents(__DIR__ . '/../blocks/blocks.css');
        if ($css !== false && $css !== '') {
            $out = '<style>' . $css . '</style>' . $out;
            $coreCssDone = true;
        }
    }
    return $out;
}
function block_upload(array $f, string $dir): ?string {
    if (empty($f['tmp_name']) || !is_uploaded_file($f['tmp_name'])) return null;
    $src = @imagecreatefromstring(file_get_contents($f['tmp_name']));
    if (!$src) return null;
    $w = imagesx($src); $h = imagesy($src);
    if ($w > 1920) { $nw = 1920; $nh = (int)round($h*1920/$w); $dst = imagecreatetruecolor($nw,$nh); imagecopyresampled($dst,$src,0,0,0,0,$nw,$nh,$w,$h); imagedestroy($src); $src = $dst; }
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $name = uniqid('blk_') . '.webp';
    imagewebp($src, $dir . '/' . $name, 82);
    imagedestroy($src);
    return $name;
}

/** Generic sitemap: статические страницы сайта + все опубликованные сущности */
function lynx_sitemap(array $static = []): void {
    $pdo = db();
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/xml; charset=UTF-8');
    $base = 'https://' . SITE_DOMAIN;
    $items = $static;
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
}

// ===== App-слой сайта =====
// Бизнес-логика конкретного сайта живёт в /app и подключается ядром автоматически.
$__lynx_app = dirname(__DIR__, 2) . '/app/bootstrap.php';
if (is_file($__lynx_app)) {
    require_once $__lynx_app;
}
unset($__lynx_app);