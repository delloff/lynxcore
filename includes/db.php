<?php
// Подключение к БД. Единая точка доступа — функция db().
// Все функции-хелперы живут в functions.php.

require_once __DIR__ . '/../../config.php';

/** Возвращает общее PDO-подключение (создаётся один раз за запрос) */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            die("Ошибка подключения к БД: " . $e->getMessage());
        }
    }
    return $pdo;
}

// Совместимость: глобальный $pdo для темы, админки и контроллеров
$pdo = db();