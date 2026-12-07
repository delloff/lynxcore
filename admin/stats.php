<?php
require_once __DIR__ . '/auth.php';
$active = 'stats';
$page_title = 'Статистика';

$days = $pdo->query("
    SELECT date, SUM(views) AS total, COUNT(DISTINCT path) AS pages
    FROM visit_stats
    WHERE date >= CURDATE() - INTERVAL 30 DAY
    GROUP BY date ORDER BY date DESC
")->fetchAll();

$top = $pdo->query("
    SELECT path, SUM(views) AS total
    FROM visit_stats
    WHERE date >= CURDATE() - INTERVAL 30 DAY
    GROUP BY path ORDER BY total DESC LIMIT 15
")->fetchAll();

$total30 = (int)array_sum(array_map(fn($d) => (int)$d['total'], $days));
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>Статистика <span class="muted" style="font-size:15px">за 30 дней</span></h1>
  <div class="dash-card" style="padding:12px 22px"><b style="font-size:26px"><?= $total30 ?></b><span>просмотров</span></div>
</div>

<div class="price-grid">
  <div class="est">
    <span class="stamp">По дням</span>
    <div class="prow head"><span>Дата</span><span class="v">Просмотры</span></div>
    <?php foreach ($days as $d): ?>
    <div class="prow"><span><?= date('d.m.Y', strtotime($d['date'])) ?></span><span class="v"><?= (int)$d['total'] ?></span></div>
    <?php endforeach; ?>
    <?php if (!$days): ?><div class="prow"><span class="muted">Данных пока нет — покликай сайт</span><span></span></div><?php endif; ?>
  </div>
  <div class="est">
    <span class="stamp">Топ страниц</span>
    <div class="prow head"><span>Адрес</span><span class="v">Просмотры</span></div>
    <?php foreach ($top as $t): ?>
    <div class="prow"><span><?= e($t['path']) ?></span><span class="v"><?= (int)$t['total'] ?></span></div>
    <?php endforeach; ?>
  </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>