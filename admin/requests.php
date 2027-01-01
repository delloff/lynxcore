<?php
require_once __DIR__ . '/auth.php';
$active = 'requests';
$page_title = 'Заявки';

// Действия над заявкой
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id  = (int)($_POST['id'] ?? 0);
    $act = $_POST['act'] ?? '';
    if ($act === 'toggle') {
        $pdo->prepare("UPDATE requests SET processed = 1 - processed WHERE id = ?")->execute([$id]);
    } elseif ($act === 'delete') {
        $pdo->prepare("DELETE FROM requests WHERE id = ?")->execute([$id]);
    }
    header('Location: /admin/requests.php');
    exit;
}

$items = $pdo->query("SELECT * FROM requests ORDER BY created_at DESC, id DESC")->fetchAll();
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>Заявки <span class="muted" style="font-size:15px">(<?= count($items) ?>)</span></h1>
  <div class="admin-search"><input type="text" id="searchInput" placeholder="Поиск по имени или телефону…"></div>
</div>

<table class="admin-table" id="adminTable">
  <thead>
    <tr>
      <th style="width:70px">№</th>
      <th>Дата</th>
      <th>Имя</th>
      <th>Телефон</th>
      <th>Комментарий</th>
      <?php if (!function_exists('site_requests_source_enabled') || site_requests_source_enabled()): ?><th>Откуда</th><?php endif; ?>
      <th>Статус</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($items as $it): ?>
    <tr>
      <td class="muted">№<?= (int)$it['id'] ?></td>
      <td style="white-space:nowrap;color:var(--muted)"><?= date('d.m.Y H:i', strtotime($it['created_at'])) ?></td>
      <td><?= e($it['name']) ?: '—' ?></td>
      <td><a href="tel:<?= e($it['phone']) ?>" style="color:var(--toggle);text-decoration:none"><?= e($it['phone']) ?></a></td>
      <td style="max-width:420px"><?= nl2br(e($it['comment'])) ?></td>
    <?php if (!function_exists('site_requests_source_enabled') || site_requests_source_enabled()): ?><td class="muted" style="white-space:nowrap"><?= e($it['source'] ?? '') ?: '—' ?></td><?php endif; ?>
      <td>
        <form method="post" style="display:inline">
          <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
          <input type="hidden" name="act" value="toggle">
          <button class="btn-status <?= $it['processed'] ? 'done' : '' ?>" type="submit">
            <?= $it['processed'] ? '✓ обработано' : '● новая' ?>
          </button>
        </form>
      </td>
      <td>
        <form method="post" style="display:inline" data-confirm="Удалить заявку <b>№<?= (int)$it['id'] ?></b> от <?= date('d.m.Y H:i', strtotime($it['created_at'])) ?>?<br>Восстановить будет нельзя.">
          <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
          <input type="hidden" name="act" value="delete">
          <button class="btn-danger" type="submit">Удалить</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?>
    <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:30px">Заявок пока нет. Отправь тестовую с главной!</td></tr>
    <?php endif; ?>
  </tbody>
</table>
<?php require_once __DIR__ . '/footer.php'; ?>