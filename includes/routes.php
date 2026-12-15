<?php
// Реестр маршрутов. Сайт регистрирует свои страницы в app/routes.php.

final class LynxRouter {
    private static array $routes = [];

    public static function add(string $method, string $path, string $file, bool $track = true): void {
        self::$routes[$method . ' ' . $path] = ['file' => $file, 'track' => $track];
    }

    public static function match(string $method, string $path): ?array {
        return self::$routes[$method . ' ' . $path] ?? null;
    }
}

function lynx_get(string $path, string $file, bool $track = true): void {
    LynxRouter::add('GET', $path, $file, $track);
}

function lynx_post(string $path, string $file, bool $track = true): void {
    LynxRouter::add('POST', $path, $file, $track);
}