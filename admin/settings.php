<?php
require_once __DIR__ . '/auth.php';
$active = 'settings';
$page_title = 'Настройки сайта';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare("UPDATE settings SET phone=?, phone_display=?, phone2=?, phone2_display=?, email=?, address=?, work_time=?, telegram_token=?, telegram_chat_id=? WHERE id=1")
        ->execute([
            trim($_POST['phone'] ?? ''),          trim($_POST['phone_display'] ?? ''),
            trim($_POST['phone2'] ?? ''),         trim($_POST['phone2_display'] ?? ''),
            trim($_POST['email'] ?? ''),          trim($_POST['address'] ?? ''),
            trim($_POST['work_time'] ?? ''),      trim($_POST['telegram_token'] ?? ''),
            trim($_POST['telegram_chat_id'] ?? ''),
        ]);
    $msg = '✅ Сохранено';
}

$s = get_site_settings();
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>Настройки сайта</h1>
  <?php if ($msg): ?><span style="color:var(--toggle);font-size:15px"><?= $msg ?></span><?php endif; ?>
</div>

<form method="post" class="edit-form">
  <div class="edit-grid" style="grid-template-columns:1fr 1fr">
    <div class="edit-col">
      <label>Телефон A1 (для звонка, без пробелов)<input type="text" name="phone" value="<?= e($s['phone'] ?? '') ?>"></label>
      <label>Телефон A1 (как показывать на сайте)<input type="text" name="phone_display" value="<?= e($s['phone_display'] ?? '') ?>"></label>
      <label>Телефон МТС (для звонка)<input type="text" name="phone2" value="<?= e($s['phone2'] ?? '') ?>"></label>
      <label>Телефон МТС (как показывать)<input type="text" name="phone2_display" value="<?= e($s['phone2_display'] ?? '') ?>"></label>
      <label>E-mail<input type="text" name="email" value="<?= e($s['email'] ?? '') ?>"></label>
    </div>
    <div class="edit-col">
      <label>Адрес<input type="text" name="address" value="<?= e($s['address'] ?? '') ?>"></label>
      <label>Режим работы<input type="text" name="work_time" value="<?= e($s['work_time'] ?? '') ?>"></label>
      <label>Telegram-токен бота<input type="text" name="telegram_token" value="<?= e($s['telegram_token'] ?? '') ?>"></label>
      <label>Telegram chat_id<input type="text" name="telegram_chat_id" value="<?= e($s['telegram_chat_id'] ?? '') ?>"></label>
    </div>
  </div>
  <button class="btn-save" type="submit">Сохранить</button>
</form>
<?php require_once __DIR__ . '/footer.php'; ?>