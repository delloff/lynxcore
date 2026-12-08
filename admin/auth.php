<?php
// Защита всех страниц админки
require_once __DIR__ . '/../includes/functions.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: /admin/login.php');
    exit;
}

// Все POST-запросы админки (кроме JSON) обязаны нести CSRF-токен
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && !str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    csrf_check();
}