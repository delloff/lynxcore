<?php
require_once __DIR__ . '/auth.php';
$active = 'stats';
$page_title = 'Статистика';

$allowed = [7, 30, 90];
$days = (int)($_GET['days'] ?? 30);
if (!in_array($days, $allowed, true)) $days = 30;
$from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
$step = max(1, (int)ceil($days / 10));

$st = $pdo->prepare("SELECT date, SUM(views) AS v FROM visit_stats WHERE date >= ? GROUP BY date ORDER BY date");
$st->execute([$from]);
$viewsByDay = [];
foreach ($st->fetchAll() as $r) $viewsByDay[$r['date']] = (int)$r['v'];

$st = $pdo->prepare("SELECT date, COUNT(DISTINCT vid) AS v FROM visit_uniques WHERE date >= ? GROUP BY date ORDER BY date");
$st->execute([$from]);
$visByDay = [];
foreach ($st->fetchAll() as $r) $visByDay[$r['date']] = (int)$r['v'];

$series = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $series[] = ['date' => $d, 'views' => $viewsByDay[$d] ?? 0, 'visitors' => $visByDay[$d] ?? 0];
}
$maxViews   = max(1, max(array_column($series, 'views')));
$totalViews = array_sum(array_column($series, 'views'));
$st = $pdo->prepare("SELECT COUNT(DISTINCT vid) FROM visit_uniques WHERE date >= ?");
$st->execute([$from]);
$totalVisitors = (int)$st->fetchColumn();
$avg  = (int)round($totalViews / $days);
$peak = null;
foreach ($series as $s) if ($peak === null || $s['views'] > $peak['views']) $peak = $s;

$st = $pdo->prepare("SELECT path, SUM(views) AS v FROM visit_stats WHERE date >= ? GROUP BY path ORDER BY v DESC, path LIMIT 15");
$st->execute([$from]);
$top = $st->fetchAll();
$maxTop = max(1, (int)($top[0]['v'] ?? 1));

require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>Статистика <span class="muted" style="font-size:15px">за <?= $days ?> дней</span></h1>
  <div class="stats-period">
    <?php foreach ($allowed as $d): ?>
      <a class="stats-period-btn <?= $d === $days ? 'active' : '' ?>" href="?days=<?= $d ?>"><?= $d ?> дн</a>
    <?php endforeach; ?>
  </div>
</div>

<div class="dash-grid stats-kpi">
  <div class="dash-card"><b><?= number_format($totalViews, 0, ',', ' ') ?></b><span>просмотров</span></div>
  <div class="dash-card"><b><?= number_format($totalVisitors, 0, ',', ' ') ?></b><span>посетителей</span></div>
  <div class="dash-card"><b><?= $avg ?></b><span>просмотров в день</span></div>
  <div class="dash-card"><b><?= $peak && $peak['views'] > 0 ? date('d.m', strtotime($peak['date'])) : '—' ?></b><span>пиковый день<?= $peak && $peak['views'] > 0 ? ' · ' . $peak['views'] : '' ?></span></div>
</div>

<?php if ($totalViews === 0): ?>
  <div class="stats-empty">📈 Данных пока нет — покликай сайт в обычном окне (не из-под админа), и здесь появятся графики.</div>
<?php else: ?>

<div class="stats-card">
  <div class="stats-card-head">
    <span class="stats-title">Динамика по дням</span>
    <span class="stats-legend"><i class="lg views"></i>просмотры <i class="lg visitors"></i>посетители</span>
  </div>
  <div class="stats-chart">
    <?php foreach ($series as $s): ?>
      <div class="stats-col" title="<?= date('d.m.Y', strtotime($s['date'])) ?> · <?= $s['views'] ?> просм. · <?= $s['visitors'] ?> пос.">
        <div class="stats-bar views" style="height:<?= round($s['views'] / $maxViews * 100) ?>%"></div>
        <div class="stats-bar visitors" style="height:<?= round($s['visitors'] / $maxViews * 100) ?>%"></div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="stats-x">
    <?php foreach ($series as $i => $s): ?>
      <span><?= ($i % $step === 0) ? date('d.m', strtotime($s['date'])) : '' ?></span>
    <?php endforeach; ?>
  </div>
</div>

<div class="stats-grid">
  <div class="stats-card">
    <div class="stats-card-head"><span class="stats-title">По дням</span></div>
    <table class="admin-table">
      <thead><tr><th>Дата</th><th>Просмотры</th><th>Посетители</th></tr></thead>
      <tbody>
        <?php foreach (array_reverse($series) as $s): ?>
          <?php if ($s['views'] === 0 && $s['visitors'] === 0) continue; ?>
          <tr>
            <td><?= date('d.m.Y', strtotime($s['date'])) ?></td>
            <td><?= $s['views'] ?></td>
            <td><?= $s['visitors'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="stats-card">
    <div class="stats-card-head"><span class="stats-title">Топ страниц</span></div>
    <table class="admin-table">
      <thead><tr><th>Адрес</th><th style="width:70px">Просм.</th><th style="width:34%"></th></tr></thead>
      <tbody>
        <?php foreach ($top as $t): ?>
          <tr>
            <td class="stats-path"><?= e($t['path']) ?></td>
            <td><?= (int)$t['v'] ?></td>
            <td><span class="stats-meter"><i style="width:<?= round((int)$t['v'] / $maxTop * 100) ?>%"></i></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php endif; ?>
<?php require_once __DIR__ . '/footer.php'; ?>