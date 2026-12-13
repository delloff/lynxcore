<?php
require_once __DIR__ . '/db.php';

/** Безопасный вывод HTML */
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Все настройки сайта */
function get_site_settings(): array {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
    return $stmt->fetch() ?: [];
}

/** Страницы для меню */
function get_menu_pages(): array {
    global $pdo;
    return $pdo->query("SELECT * FROM pages WHERE published = 1 AND show_in_menu = 1 AND slug NOT IN ('home','uslugi','prices','gallery') ORDER BY menu_order, title")->fetchAll();
}

/** Категории услуг + счётчик услуг в каждой */
function get_nav_categories(): array {
    global $pdo;
    return $pdo->query("
        SELECT sc.*,
               (SELECT COUNT(*) FROM services s WHERE s.category = sc.name AND s.published = 1) AS svc_count
        FROM service_cats sc ORDER BY sc.`order`, sc.id
    ")->fetchAll();
}

/** Услуги конкретной категории */
function get_services_by_category(string $catName): array {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM services WHERE category = ? AND published = 1 ORDER BY `order`, id");
    $stmt->execute([$catName]);
    return $stmt->fetchAll();
}

/** Категории галереи */
function get_gallery_cats(): array {
    global $pdo;
    return $pdo->query("SELECT * FROM gallery_cats ORDER BY `order`, id")->fetchAll();
}

/** Услуги для главной (show_on_home) */
function get_home_services(): array {
    global $pdo;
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
    global $pdo;
    return $pdo->query("SELECT * FROM reviews WHERE published = 1 ORDER BY `order`, id")->fetchAll();
}

/** Первый слайдер до/после */
function get_first_before_after(): ?array {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM before_after WHERE published = 1 AND before_img != '' AND after_img != '' ORDER BY `order`, id LIMIT 1");
    return $stmt->fetch() ?: null;
}

/** Данные для калькулятора (аналог calc_data в Django) */
function get_calc_data(): array {
    global $pdo;
    return [
        'balcon' => $pdo->query("SELECT name, price_base AS base, price_per_m AS per_m, row_type AS type FROM price_balcon WHERE published = 1 ORDER BY `order`, id")->fetchAll(),
        'loggia' => $pdo->query("SELECT name, price_base AS base, price_per_m AS per_m, row_type AS type FROM price_loggia WHERE published = 1 ORDER BY `order`, id")->fetchAll(),
        'extras' => $pdo->query("SELECT name, price_unit AS price FROM price_extra WHERE published = 1 ORDER BY `order`, id")->fetchAll(),
    ];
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
    global $pdo;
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

/** Соответствие "услуга → строка прайса" (как PRICE_MAP в Django) */
const PRICE_MAP = [
    'теплое остекление ПВХ' => 'теплое остекление ПВХ',
    'Раздвижные рамы алюминий' => 'раздвижные рамы алюминий',
    'Раздвижные рамы ОТК' => 'раздвижные рамы ОТК',
    'Французские рамы' => 'французские рамы',
    'Вынос рамы' => 'вынос рамы наружу',
    'Крыши на балкон' => 'козырек',
    'Натуральное дерево' => 'дерево',
    'Натуральная пробка' => 'пробка',
    'Натуральный бамбук' => 'бамбук',
    'Наружная обшивка' => 'наружная обшивка',
    'Укрепление под раму' => 'укрепление под раму',
    'Покраска' => 'покраска',
    'Ламинат' => 'ламинат',
    'Вагонка' => 'вагонка',
    'ЛДСП' => 'ЛДСП',
    'Блок-хаус' => 'блок-хаус',
    'Декоративный камень' => 'декоративный камень',
    'Декоративный кирпич' => 'декоративный кирпич',
    'Декоративная штукатурка' => 'декоративная штукатурка',
    'Внутренняя отделка' => '@min_work',
    'Утепление балкона' => 'утепление балкона',
    'Присоединение лоджии' => 'объединение с комнатой',
    'Шкафы на балкон' => 'шкаф',
];

/**
 * Поиск строки прайса по ключу (или '@min_work').
 * Возвращает ['amount' => int, 'unit' => string] или null.
 */
function price_lookup(string $target): ?array {
    global $pdo;
    
    // Минимум базовых цен среди всех "видов работ" (балкон + лоджия)
    if ($target === '@min_work') {
        $m = $pdo->query("SELECT MIN(price_base) AS m FROM (
            SELECT price_base FROM price_balcon WHERE published = 1 AND row_type = 'work'
            UNION ALL
            SELECT price_base FROM price_loggia WHERE published = 1 AND row_type = 'work'
        ) t")->fetch()['m'];
        return $m ? ['amount' => (int)$m, 'unit' => 'BYN'] : null;
    }

    $key = mb_strtolower($target);

    // Допы: цена за единицу
    $stmt = $pdo->prepare("SELECT price_unit AS p FROM price_extra WHERE published = 1 AND LOWER(name) = ? LIMIT 1");
    $stmt->execute([$key]);
    if ($r = $stmt->fetch()) return ['amount' => (int)$r['p'], 'unit' => 'BYN'];

    // Прочее: цена + своя единица (BYN/м² и т.п.)
    $stmt = $pdo->prepare("SELECT price AS p, unit FROM price_other WHERE published = 1 AND LOWER(name) = ? LIMIT 1");
    $stmt->execute([$key]);
    if ($r = $stmt->fetch()) return ['amount' => (int)$r['p'], 'unit' => ($r['unit'] ?: 'BYN')];

    // Балкон / лоджия: базовая цена
    $prices = [];
    foreach (['price_balcon', 'price_loggia'] as $t) {
        $stmt = $pdo->prepare("SELECT price_base AS p FROM `$t` WHERE published = 1 AND LOWER(name) = ? LIMIT 1");
        $stmt->execute([$key]);
        if ($r = $stmt->fetch()) $prices[] = (int)$r['p'];
    }
    return $prices ? ['amount' => min($prices), 'unit' => 'BYN'] : null;
}

/**
 * Цена для бейджа карточки на главной.
 * Услуга → её базовая цена; карточка категории → минимум базовых цен её услуг.
 */
function price_for_service_title(string $title): ?array {
    global $pdo;
    $title = trim($title);

    // Если название совпадает с категорией (и не задано явно в PRICE_MAP) —
    // берём минимальную цену среди услуг этой категории
    $catStmt = $pdo->prepare("SELECT name FROM service_cats WHERE LOWER(name) = LOWER(?) LIMIT 1");
    $catStmt->execute([$title]);
    $catName = $catStmt->fetchColumn();
    if ($catName !== false && !isset(PRICE_MAP[$title])) {
        $svcStmt = $pdo->prepare("SELECT title FROM services WHERE category = ? AND published = 1");
        $svcStmt->execute([$catName]);
        $best = null;
        foreach ($svcStmt->fetchAll(PDO::FETCH_COLUMN) as $t) {
            $p = price_lookup(PRICE_MAP[$t] ?? $t);
            if ($p && ($best === null || $p['amount'] < $best['amount'])) $best = $p;
        }
        return $best;
    }

    return price_lookup(PRICE_MAP[$title] ?? $title);
}

/** Строка "от X BYN" для списков и детальной страницы (обёртка) */
function get_price_from(string $title): string {
    $p = price_for_service_title($title);
    return $p ? 'от ' . $p['amount'] . ' ' . $p['unit'] : '';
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
    global $pdo;
    $stmt = $pdo->prepare("SELECT meta_title, meta_desc FROM seo_meta WHERE entity_type = ? AND entity_id <=> ?");
    $stmt->execute([$type, $id]);
    return $stmt->fetch() ?: ['meta_title' => '', 'meta_desc' => ''];
}

function save_seo(string $type, ?int $id, string $title, string $desc): void {
    global $pdo;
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
    global $pdo;
    $svc = (int)$pdo->query("SELECT COUNT(*) FROM services")->fetchColumn();
    $cat = (int)$pdo->query("SELECT COUNT(*) FROM service_cats")->fetchColumn();
    $pag = (int)$pdo->query("SELECT COUNT(*) FROM pages")->fetchColumn();
    return ['services' => $svc, 'cats' => $cat, 'pages' => $pag,
            'all' => $svc + $cat + $pag];
}

/** Учёт просмотра: +1 только если этот посетитель ещё не смотрел эту страницу сегодня.
 *  Админы и боты не считаются. Посетитель узнаётся по постоянной cookie lynx_vid. */
function track_visit(string $path): void {
    global $pdo;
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
function get_page_blocks(PDO $pdo, string $slug): array {
    ensure_page_blocks($pdo);
    $st = $pdo->prepare("SELECT blocks FROM pages WHERE slug=?"); $st->execute([$slug]);
    $raw = $st->fetchColumn();
    $arr = $raw ? json_decode($raw, true) : [];
    if (!is_array($arr)) $arr = [];
        foreach ($arr as &$bb) {
        if (($bb['type'] ?? '') === 'head') { $bb['type'] = 'heading'; $bb['data']['level'] = $bb['data']['level'] ?? 2; }
    }
    unset($bb);
    if (!$arr && $slug === 'home') {
        $arr = [
            ['type'=>'heading','data'=>['level'=>2,
                'kick'=>'Цена и сроки',
                'title'=>'От чего зависят <em>цена и сроки</em>',
                'lead'=>'Три фактора определяют итоговую смету и продолжительность работ — рассказываем честно, без скрытых доплат.',
            ]],
            ['type'=>'cards','data'=>['cards'=>[
                ['title'=>'Технология работ','image'=>null,'body'=>'Гибкая плитка — отличное решение для отделки стен. Благодаря своей гибкости, она легко адаптируется к любой поверхности. Это позволяет создать прочное и эстетически привлекательное покрытие, которое прослужит долгое время.'],
                ['title'=>'Выбранные материалы','image'=>null,'body'=>'Отделка декоративным камнем стоит немного дороже, чем обшивка, т.к. порядок работ более трудоёмкий по подготовке основания и укладке камня. Соответственно объём работ влияет на сроки и стоимость.'],
                ['title'=>'Объём работ','image'=>null,'body'=>'Декоративная штукатурка — стильный вариант для обновления интерьера. Отделка занимает больше времени, но результат впечатляет и сохраняется надолго. Она придаст вашему пространству уникальный и роскошный облик.'],
            ]]],
        ];
        save_page_blocks($pdo, $slug, $arr);
    }
    return $arr;
}
function save_page_blocks(PDO $pdo, string $slug, array $blocks): void {
    ensure_page_blocks($pdo);
    $chk = $pdo->prepare("SELECT COUNT(*) FROM pages WHERE slug=?");
    $chk->execute([$slug]);
    if ((int)$chk->fetchColumn() === 0) {
        throw new RuntimeException('blocks: страница со slug "' . $slug . '" не найдена');
    }
    $json = json_encode($blocks, JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        throw new RuntimeException('blocks: json_encode error ' . json_last_error_msg());
    }
    $st = $pdo->prepare("UPDATE pages SET blocks=? WHERE slug=?");
    $ok = $st->execute([$json, $slug]);
    if (!$ok) {
        throw new RuntimeException('blocks: UPDATE не выполнен: ' . implode(' / ', $st->errorInfo()));
    }
}
function render_page_blocks(PDO $pdo, string $slug): string {
    $out = '';
    foreach (get_page_blocks($pdo, $slug) as $b) {
        $type = preg_replace('/[^a-z0-9_-]/', '', $b['type'] ?? '');
        if (!in_array($type, ['heading','cards','text','cta'], true)) continue;
        $file = dirname(__DIR__, 2) . '/theme/blocks/' . $type . '.php';
        if (!is_file($file)) continue;
        $data = $b['data'] ?? [];
        ob_start(); include $file; $out .= ob_get_clean();
    }
    return $out;
}
function block_upload(array $f, string $dir): ?string {
    if (empty($f['tmp_name']) || !is_uploaded_file($f['tmp_name'])) return null;
    $src = @imagecreatefromstring(file_get_contents($f['tmp_name']));
    if (!$src) return null;
    $w = imagesx($src); $h = imagesy($src);
    if ($w > 1200) { $nw = 1200; $nh = (int)round($h*1200/$w); $dst = imagecreatetruecolor($nw,$nh); imagecopyresampled($dst,$src,0,0,0,0,$nw,$nh,$w,$h); imagedestroy($src); $src = $dst; }
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $name = uniqid('blk_') . '.jpg';
    imagejpeg($src, $dir . '/' . $name, 85);
    imagedestroy($src);
    return $name;
}