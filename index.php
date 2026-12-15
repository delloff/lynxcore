<?php
// Front controller lynxcore: диспетчер, не знающий бизнес-логику сайта.
require_once __DIR__ . '/includes/routes.php';
require_once __DIR__ . '/includes/functions.php';

$url = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($url !== '/' && str_ends_with($url, '/')) {
    $url = rtrim($url, '/');
}
if ($url === '') {
    $url = '/';
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Точные маршруты сайта (регистрируются в app/routes.php)
$route = LynxRouter::match($method, $url);
if ($route !== null) {
    if ($route['track']) {
        track_visit($url);
    }
    require $route['file'];
    exit;
}

// Generic-резолвер: категории, услуги, страницы, 404
track_visit($url);
require __DIR__ . '/includes/dispatch.php';