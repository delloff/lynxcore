<?php
// Роутер для встроенного PHP-сервера
// Запуск из корня проекта: php -S 127.0.0.1:8000 core/router.php

$base = dirname(__DIR__);   // корень проекта
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

/** Отдача файла с правильным MIME-типом */
function serve_file(string $file): void {
    $types = [
        'css'  => 'text/css',
        'js'   => 'text/javascript',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/x-icon',
        'txt'  => 'text/plain',
        'xml'  => 'application/xml',
    ];
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
    readfile($file);
}

// прямой доступ к ядру, php-файлам темы и скриптам в uploads закрыт
if (str_starts_with($path, '/core/')
    || str_starts_with($path, '/app/')
    || (str_starts_with($path, '/theme/') && str_ends_with($path, '.php'))
    || (str_starts_with($path, '/uploads/') && str_ends_with($path, '.php'))) {
    http_response_code(403);
    exit;
}

// /admin/* — сначала страницы сайта (app/admin), затем ядро (core/admin)
if (str_starts_with($path, '/admin/')) {
    $tail = str_replace('/', DIRECTORY_SEPARATOR, substr($path, 6));
    $siteAdmin = $base . '/app/admin' . $tail;
    $file = is_file($siteAdmin)
        ? $siteAdmin
        : $base . '/core' . str_replace('/', DIRECTORY_SEPARATOR, $path);
} elseif (str_starts_with($path, '/assets/')) {
    // /assets/* физически лежит в theme/assets/*
    $file = $base . '/theme' . str_replace('/', DIRECTORY_SEPARATOR, $path);
} else {
    $file = $base . str_replace('/', DIRECTORY_SEPARATOR, $path);
}

if ($path !== '/') {
    if (is_file($file)) {
        if (str_ends_with($file, '.php')) {
            require $file;
            return;
        }
        serve_file($file);
        return;
    }
    if (is_dir($file) && is_file($file . '/index.php')) {
        require $file . '/index.php';
        return;
    }
}

require $base . '/core/index.php';