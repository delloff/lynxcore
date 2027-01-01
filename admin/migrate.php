<?php
// Установка и обновление схемы БД ядра lynxcore
// URL: /admin/migrate.php
require_once __DIR__ . '/../includes/functions.php';

// Защита: если админы уже есть — нужен вход; если база пустая — это установка
$needAuth = false;
$adminCount = 0;
try {
    $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
    if ($adminCount > 0 && empty($_SESSION['admin_id'])) $needAuth = true;
} catch (Throwable $e) {
    $adminCount = 0; // таблицы admins ещё нет — режим установки
}
if ($needAuth) { header('Location: /admin/login.php'); exit; }

$report = [];

// служебная таблица учёта применённых миграций
$pdo->exec("CREATE TABLE IF NOT EXISTS core_migrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    applied_at DATETIME NOT NULL,
    UNIQUE KEY uq_filename (filename)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$applied = $pdo->query("SELECT filename FROM core_migrations")->fetchAll(PDO::FETCH_COLUMN);

// Сначала миграции ядра, затем миграции сайта (app/migrations).
// Имена файлов app-миграций не должны совпадать с ядровыми.
$files = glob(__DIR__ . '/../migrations/*.sql');
sort($files);
$appDir = dirname(__DIR__, 2) . '/app/migrations';
if (is_dir($appDir)) {
    $appFiles = glob($appDir . '/*.sql');
    sort($appFiles);
    $files = array_merge($files, $appFiles);
}

foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $applied, true)) {
        $report[] = "— $name (уже применена, пропускаю)";
        continue;
    }
    $sql = file_get_contents($file);
    $statements = preg_split('/;\s*$/m', $sql);
    // DDL-команды (CREATE/ALTER) MySQL фиксирует сам и закрывает транзакцию,
    // поэтому миграции выполняем без beginTransaction/commit — иначе ошибка
    // "There is no active transaction".
    try {
        foreach ($statements as $st) {
            $st = trim($st);
            if ($st === '') continue;
            $pdo->exec($st);
        }
        $pdo->prepare("INSERT INTO core_migrations (filename, applied_at) VALUES (?, NOW())")->execute([$name]);
        $report[] = "✅ $name — применена";
    } catch (Throwable $e) {
        $report[] = "❌ $name — ошибка: " . $e->getMessage();
        break;
    }
}

// Папки uploads + защитный .htaccess (запрет выполнения PHP в загрузках)
if (!is_dir(UPLOADS_DIR)) mkdir(UPLOADS_DIR, 0777, true);
foreach (['services', 'gallery', 'before_after'] as $d) {
    if (!is_dir(UPLOADS_DIR . '/' . $d)) mkdir(UPLOADS_DIR . '/' . $d, 0777, true);
}
$upHt = UPLOADS_DIR . '/.htaccess';
if (!is_file($upHt)) {
    $htContent = <<<HT
<FilesMatch "\\.(?i:php|php3|php4|php5|phtml|pl|py|cgi|sh)$">
    Require all denied
</FilesMatch>
HT;
    file_put_contents($upHt, $htContent);
}
$report[] = '✅ uploads: папки и защитный .htaccess на месте';


// Создание первого админа (только пока таблица admins пуста)
$adminCreated = '';
if ($adminCount === 0 && $_SERVER['REQUEST_METHOD'] === 'POST'
    && !empty($_POST['username']) && !empty($_POST['password'])) {
    $pdo->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)")
        ->execute([trim($_POST['username']), password_hash($_POST['password'], PASSWORD_DEFAULT)]);
    $adminCreated = trim($_POST['username']);
    $adminCount = 1;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Миграции — lynxcore</title>
<style>
body{font-family:monospace;background:#171817;color:#e8eaf0;padding:40px;line-height:1.6}
h1{color:#FFC531;font-size:20px}h2{font-size:16px;margin-top:26px}
li{margin:6px 0}a{color:#465fff}
form{margin-top:12px}input{display:block;padding:9px 12px;margin:6px 0;background:#202120;border:1px solid #3a3b3a;color:#e8eaf0;border-radius:6px;font-family:inherit}
button{margin-top:8px;padding:10px 22px;background:#FFC531;border:0;border-radius:6px;font-weight:700;cursor:pointer}
</style>
</head>
<body>
<h1><img src="/admin/images/lynx.png" alt="" style="width:26px;height:26px;vertical-align:-5px;margin-right:9px">lynxcore v<?= e(CORE_VERSION) ?> — миграции базы данных</h1>
<ul>
<?php foreach ($report as $r): ?><li><?= e($r) ?></li><?php endforeach; ?>
</ul>

<?php if ($adminCount === 0): ?>
<h2>База пустая: создай первого администратора</h2>
<form method="post">
  <?= csrf_field() ?>
  <input name="username" placeholder="Логин" required>
  <input name="password" type="password" placeholder="Пароль" required>
  <button type="submit">Создать админа</button>
</form>
<?php elseif ($adminCreated !== ''): ?>
<p style="color:#FFC531">Админ <b><?= e($adminCreated) ?></b> создан → <a href="/admin/login.php">войти в админку</a></p>
<?php else: ?>
<p>Схема актуальна, обновлений нет. <a href="/admin/">В админку</a></p>
<?php endif; ?>
</body>
</html>