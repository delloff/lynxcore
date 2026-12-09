<?php
require_once __DIR__ . '/auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'delete') {
    $type = $_POST['type'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($type === 'svc') {
        $pdo->prepare("DELETE FROM services WHERE id = ?")->execute([$id]);
    } elseif ($type === 'cat') {
        $pdo->prepare("DELETE FROM service_cats WHERE id = ?")->execute([$id]);
    } elseif ($type === 'page') {
        $pdo->prepare("DELETE FROM pages WHERE id = ? AND slug NOT IN ('home','uslugi','prices','gallery')")->execute([$id]);
    }
    header('Location: /admin/all-pages.php');
    exit;
}
$active = 'all-pages';
$tab = $_GET['tab'] ?? '';
$page_title = 'Страницы';

$rows = [];
foreach ($pdo->query("SELECT id,name,slug,published FROM service_cats ORDER BY `order`,id")->fetchAll() as $c) {
    $rows[] = ['type'=>'cat','id'=>(int)$c['id'],'title'=>$c['name'],'url'=>'/'.$c['slug'].'/','published'=>(int)$c['published'],'edit'=>'/admin/service-cat-edit.php?id='.$c['id']];
}
foreach ($pdo->query("SELECT s.id,s.title,s.slug,s.published,sc.slug AS cslug FROM services s LEFT JOIN service_cats sc ON s.category=sc.name ORDER BY s.`order`,s.id")->fetchAll() as $s) {
    $rows[] = ['type'=>'svc','id'=>(int)$s['id'],'title'=>$s['title'],'url'=>'/'.($s['cslug']?:'usluga').'/'.$s['slug'].'/','published'=>(int)$s['published'],'edit'=>'/admin/service-edit.php?id='.$s['id']];
}
foreach ($pdo->query("SELECT id,title,slug,published FROM pages ORDER BY menu_order,id")->fetchAll() as $p) {
    $rows[] = ['type'=>'page','id'=>(int)$p['id'],'title'=>$p['title'],'url'=>'/'.$p['slug'].'/','slug'=>$p['slug'],'published'=>(int)$p['published'],'edit'=>'/admin/page-edit.php?id='.$p['id']];
}

$seoMap = [];
foreach ($pdo->query("SELECT entity_type,entity_id,meta_title,meta_desc FROM seo_meta")->fetchAll() as $m) {
    $seoMap[$m['entity_type'].':'.($m['entity_id'] ?? '')] = $m;
}
$typeToSeo = ['cat'=>'service_cat','svc'=>'service','page'=>'page'];
foreach ($rows as &$r) {
    $m = $seoMap[$typeToSeo[$r['type']] . ':' . $r['id']] ?? null;
    $r['seo_title'] = !empty($m['meta_title']) ? '✓' : '—';
    $r['seo_desc']  = !empty($m['meta_desc'])  ? '✓' : '—';
    $r['updated_at'] = $m['updated_at'] ?? null;
}
unset($r);
foreach ($rows as &$r) {
    if ($r['type'] === 'sys') { $key = $typeToSeo['sys'][$sysIdx++].':'; }
    else { $key = $typeToSeo[$r['type']].':'.$r['id']; }
    $m = $seoMap[$key] ?? null;
    $r['seo'] = $m ? '✓' : '—';
}
unset($r);

$labels = ['cat'=>'Категория','svc'=>'Услуга','page'=>'Информация'];
require_once __DIR__ . '/header.php';
?>

<div class="admin-header">
  <h1>Страницы <span class="muted" style="font-size:15px">(<?= count($rows) ?>)</span></h1>
  <div style="display:flex;gap:12px;align-items:center">
    <select id="typeFilter" style="padding:9px 12px;background:var(--card);border:1px solid var(--border);color:var(--text);border-radius:8px;font-family:inherit">
      <option value="">Все типы</option>
      <option value="svc">Услуги</option>
      <option value="cat">Категории</option>
      <option value="page">Инфо-страницы</option>
    </select>
    <select id="seoFilter" style="padding:9px 12px;background:var(--card);border:1px solid var(--border);color:var(--text);border-radius:8px;font-family:inherit">
      <option value="">SEO: не важно</option>
      <option value="no">Без мета-тегов</option>
      <option value="yes">С мета-тегами</option>
    </select>
    <div class="admin-search"><input type="text" id="searchInput" placeholder="Поиск по названию или URL…"></div>
  </div>
</div>

<?php $counts = get_page_counts(); ?>
<div class="tabs">
  <a class="tab <?= $tab === '' ? 'active' : '' ?>" href="/admin/all-pages.php">Все <span><?= $counts['all'] ?></span></a>
  <a class="tab" href="/admin/services.php">Услуги <span><?= $counts['services'] ?></span></a>
  <a class="tab" href="/admin/service-cats.php">Категории <span><?= $counts['cats'] ?></span></a>
  <a class="tab" href="/admin/pages.php">Инфо-страницы <span><?= $counts['pages'] ?></span></a>
</div>

<table class="admin-table" id="adminTable">
  <thead>
    <tr>
      <th style="width:130px">Тип</th>
      <th style="width:30%">Название</th>
      <th>URL</th>
      <th style="width:60px">Title</th>
      <th style="width:60px">Desc</th>
      <th style="width:110px">Изменено</th>
      <th style="width:110px">Статус</th>
      <th style="width:120px"></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
    <tr data-type="<?= $r['type'] ?>" data-seo="<?= $r['seo'] === '✓' ? 'yes' : 'no' ?>" data-search="<?= e(mb_strtolower($r['title'].' '.$r['url'])) ?>">
      <td><span class="muted"><?= $labels[$r['type']] ?></span></td>
      <td><b><?= e($r['title']) ?></b></td>
      <td><span class="muted" style="font-size:13px"><?= e($r['url']) ?></span></td>
      <td><?= $r['seo_title'] === '✓' ? '<span style="color:var(--toggle)">✓</span>' : '<span class="muted">—</span>' ?></td>
      <td><?= $r['seo_desc'] === '✓' ? '<span style="color:var(--toggle)">✓</span>' : '<span class="muted">—</span>' ?></td>
      <td><span class="muted" style="font-size:13px"><?= $r['updated_at'] ? date('d.m.Y', strtotime($r['updated_at'])) : '—' ?></span></td>
      <td><?= $r['published'] ? '<span style="color:var(--toggle)">опубл.</span>' : '<span class="muted">черновик</span>' ?></td>
      <td style="white-space:nowrap">
        <a href="<?= e($r['url']) ?>" target="_blank" class="action-icon" title="Просмотр">👁</a>
        <a href="<?= e($r['edit']) ?>" class="action-icon" title="Редактировать">✏️</a>
        <?php $reserved = ($r['type'] === 'page' && in_array($r['slug'] ?? '', ['home','uslugi','prices','gallery'], true)); ?>
        <?php if (!$reserved): ?>
        <form method="post" style="display:inline" data-confirm="Удалить <b>«<?= e($r['title']) ?>»</b> безвозвратно?">
          <input type="hidden" name="act" value="delete">
          <input type="hidden" name="type" value="<?= $r['type'] ?>">
          <input type="hidden" name="id" value="<?= $r['id'] ?>">
          <button type="submit" class="action-icon action-delete" title="Удалить">🗑</button>
        </form>
        <?php else: ?>
        <span class="action-icon action-disabled" title="Нельзя удалить">🗑</span>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<script>
(function(){
  const typeF = document.getElementById('typeFilter');
  const seoF  = document.getElementById('seoFilter');
  const q     = document.getElementById('searchInput');
  const rows  = document.querySelectorAll('#adminTable tbody tr');
  function apply(){
    const t = typeF.value, s = seoF.value, text = (q.value||'').toLowerCase();
    rows.forEach(tr => {
      const okT = !t || tr.dataset.type === t;
      const okS = !s || tr.dataset.seo === s;
      const okQ = !text || tr.dataset.search.includes(text);
      tr.style.display = (okT && okS && okQ) ? '' : 'none';
    });
  }
  typeF.addEventListener('change', apply);
  seoF.addEventListener('change', apply);
  q.addEventListener('input', apply);
  apply();
})();
</script>
<?php require_once __DIR__ . '/footer.php'; ?>