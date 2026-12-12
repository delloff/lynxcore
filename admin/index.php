<?php
require_once __DIR__ . '/auth.php';
$active = 'dashboard';
$page_title = 'Дашборд';

$requests_new   = $pdo->query("SELECT COUNT(*) FROM requests WHERE processed = 0")->fetchColumn();
$requests_all   = $pdo->query("SELECT COUNT(*) FROM requests")->fetchColumn();
$views_today    = $pdo->query("SELECT COALESCE(SUM(views),0) FROM visit_stats WHERE date = CURDATE()")->fetchColumn();
$visitors_today = $pdo->query("SELECT COUNT(DISTINCT vid) FROM visit_uniques WHERE date = CURDATE()")->fetchColumn();
$services_cnt   = $pdo->query("SELECT COUNT(*) FROM services")->fetchColumn();

require_once __DIR__ . '/header.php';
?>
<div class="admin-header"><h1>Дашборд</h1><span class="muted">Привет, <?= e($_SESSION['admin_name']) ?>!</span></div>
<div class="dash-grid">
  <a class="dash-card" href="/admin/requests.php"><b><?= (int)$requests_new ?></b><span>новых заявок</span></a>
  <a class="dash-card" href="/admin/requests.php"><b><?= (int)$requests_all ?></b><span>всего заявок</span></a>
  <a class="dash-card" href="/admin/stats.php"><b><?= (int)$views_today ?></b><span>просмотров сегодня</span></a>
  <a class="dash-card" href="/admin/stats.php"><b><?= (int)$visitors_today ?></b><span>посетителей сегодня</span></a>
  <a class="dash-card" href="/admin/services.php"><b><?= (int)$services_cnt ?></b><span>услуг в базе</span></a>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>