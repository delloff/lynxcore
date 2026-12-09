<?php
require_once __DIR__ . '/auth.php';
$active = 'seo';
$page_title = 'SEO оптимизация';

// Все сущности сайта одним списком
$rows = [];

// Инфо-страницы
foreach ($pdo->query("SELECT id, title, slug FROM pages ORDER BY title")->fetchAll() as $p) {
    $rows[] = ['type' => 'page', 'id' => (int)$p['id'], 'title' => $p['title'], 'url' => '/' . $p['slug'] . '/'];
}
// Категории услуг
foreach ($pdo->query("SELECT id, name, slug FROM service_cats ORDER BY name")->fetchAll() as $c) {
    $rows[] = ['type' => 'service_cat', 'id' => (int)$c['id'], 'title' => $c['name'], 'url' => '/' . $c['slug'] . '/'];
}
// Услуги
foreach ($pdo->query("SELECT s.id, s.title, s.slug, sc.slug AS cslug FROM services s LEFT JOIN service_cats sc ON s.category = sc.name ORDER BY s.title")->fetchAll() as $s) {
    $rows[] = ['type' => 'service', 'id' => (int)$s['id'], 'title' => $s['title'], 'url' => '/' . ($s['cslug'] ?: 'usluga') . '/' . $s['slug'] . '/'];
}
// Служебные страницы (без id)
foreach ([
    ['home', 'Главная', '/'],
    ['uslugi', 'Все услуги', '/uslugi/'],
    ['prices', 'Цены', '/prices/'],
    ['gallery', 'Галерея', '/gallery/'],
] as $sys) {
    $rows[] = ['type' => $sys[0], 'id' => null, 'title' => $sys[1], 'url' => $sys[2]];
}

// Подтянуть мета одним запросом
$seoMap = [];
foreach ($pdo->query("SELECT entity_type, entity_id, meta_title, meta_desc FROM seo_meta")->fetchAll() as $m) {
    $seoMap[$m['entity_type'] . ':' . ($m['entity_id'] ?? '')] = $m;
}
foreach ($rows as &$r) {
    $key = $r['type'] . ':' . ($r['id'] ?? '');
    $r['meta_title'] = $seoMap[$key]['meta_title'] ?? '';
    $r['meta_desc']  = $seoMap[$key]['meta_desc']  ?? '';
}
unset($r);

$typeLabels = [
    'home' => 'Главная', 'uslugi' => 'Услуги', 'prices' => 'Цены', 'gallery' => 'Галерея',
    'page' => 'Страница', 'service_cat' => 'Категория', 'service' => 'Услуга',
];
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>🔍 SEO оптимизация <span class="muted" style="font-size:15px">(<?= count($rows) ?> страниц)</span></h1>
  <div style="display:flex;gap:12px;align-items:center">
    <select id="seoTypeFilter" class="w-md" style="padding:9px 12px;background:var(--card);border:1px solid var(--border);color:var(--text);border-radius:8px">
      <option value="">Все типы</option>
      <option value="home,uslugi,prices,gallery">Служебные</option>
      <option value="page">Инфо-страницы</option>
      <option value="service_cat">Категории услуг</option>
      <option value="service">Услуги</option>
    </select>
    <div class="admin-search"><input type="text" id="searchInput" placeholder="Поиск по названию или URL…"></div>
  </div>
</div>

<table class="admin-table" id="seoTable">
  <thead>
    <tr>
      <th style="width:18%">Страница</th>
      <th style="width:12%">Тип</th>
      <th>meta title</th>
      <th>meta description</th>
      <th style="width:110px">Статус</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
    <tr data-type="<?= e($r['type']) ?>" data-id="<?= $r['id'] ?? '' ?>" data-title="<?= e(mb_strtolower($r['title'] . ' ' . $r['url'])) ?>">
      <td>
        <b><?= e($r['title']) ?></b><br>
        <span class="muted" style="font-size:12px"><?= e($r['url']) ?></span>
      </td>
      <td><span class="muted"><?= e($typeLabels[$r['type']] ?? $r['type']) ?></span></td>
      <td><input type="text" name="meta_title" value="<?= e($r['meta_title']) ?>" maxlength="255" placeholder="пусто = берётся из заголовка"></td>
      <td><textarea name="meta_desc" rows="2" maxlength="500" placeholder="пусто = берётся из короткого описания"><?= e($r['meta_desc']) ?></textarea></td>
      <td class="seo-status"><?= $r['meta_title'] || $r['meta_desc'] ? '<span style="color:var(--toggle)">✓ заполнено</span>' : '<span class="muted">— пусто</span>' ?></td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<button class="btn-save" id="seoSaveBtn">Сохранить все SEO-поля</button>

<script src="/admin/js/seo.js"></script>
<?php require_once __DIR__ . '/footer.php'; ?>