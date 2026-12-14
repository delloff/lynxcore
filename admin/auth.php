<?php
// Защита всех страниц админки
require_once __DIR__ . '/../includes/functions.php';

// Абсолютный путь к админке ядра — нужен страницам админки сайта (app/admin)
if (!defined('CORE_ADMIN_DIR')) {
    define('CORE_ADMIN_DIR', __DIR__);
}

// Абсолютный путь к админке ядра — нужен страницам админки сайта (app/admin)
if (!defined('CORE_ADMIN_DIR')) {
    define('CORE_ADMIN_DIR', __DIR__);
}

if (empty($_SESSION['admin_id'])) {
    header('Location: /admin/login.php');
    exit;
}

// Все POST-запросы админки (кроме JSON) обязаны нести CSRF-токен
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && !str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    csrf_check();
}