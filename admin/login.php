<?php
require_once __DIR__ . '/../includes/functions.php';

// Уже вошёл? Не мешай
if (!empty($_SESSION['admin_id'])) {
    header('Location: /admin/');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['username'];
        header('Location: /admin/');
        exit;
    }
    $error = 'Неверный логин или пароль';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Вход — БАЛКОНИКА CMS</title>
<link rel="stylesheet" href="/admin/css/admin.css">
<link href="https://fonts.googleapis.com/css2?family=Tektur:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="login-page">
<form class="login-card" method="post">
  <?= csrf_field() ?>
  <h1><?= e(SITE_NAME) ?> CMS</h1>
  <p class="login-sub">Вход для администратора</p>
  <?php if ($error): ?><p class="login-err"><?= e($error) ?></p><?php endif; ?>
  <label>Логин<input name="username" autofocus required></label>
  <label>Пароль<input name="password" type="password" required></label>
  <button class="btn-primary" type="submit">Войти</button>
  <p class="login-sub"><a href="/" style="color:var(--muted)">← Вернуться на сайт</a></p>
</form>
</body>
</html>