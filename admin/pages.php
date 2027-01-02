<?php
require_once __DIR__ . '/auth.php';
$active = 'pages';
$page_title = 'Инфо-страницы';

// Удалить страницу
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'delete') {
    // Системные слаги: список ядра + хук сайта site_system_slugs()
    $sys = get_system_slugs();
    $ph = implode(',', array_fill(0, count($sys), '?'));
    $pdo->prepare("DELETE FROM pages WHERE id = ? AND slug NOT IN ($ph)")
        ->execute(array_merge([(int)($_POST['rid'] ?? 0)], $sys));
    header('Location: /admin/pages.php');
    exit;
}

$items = $pdo->query("SELECT * FROM pages ORDER BY menu_order, title")->fetchAll();
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>Инфо-страницы <span class="muted" style="font-size:15px">(<?= count($items) ?>)</span></h1>
  <div style="display:flex;gap:12px;align-items:center">
    <div class="admin-search"><input type="text" id="searchInput" placeholder="Поиск…"></div>
    <a class="btn-add" style="text-decoration:none" href="/admin/page-edit.php?new=1">+ Добавить страницу</a>
  </div>
</div>

<?php $counts = get_page_counts(); ?>
<div class="tabs">
  <a class="tab <?= $active === 'all-pages' ? 'active' : '' ?>" href="/admin/all-pages.php">Все <span><?= $counts['all'] ?></span></a>
  <a class="tab <?= $active === 'services' ? 'active' : '' ?>" href="/admin/services.php">Услуги <span><?= $counts['services'] ?></span></a>
  <a class="tab <?= $active === 'service-cats' ? 'active' : '' ?>" href="/admin/service-cats.php">Категории <span><?= $counts['cats'] ?></span></a>
  <a class="tab <?= $active === 'pages' ? 'active' : '' ?>" href="/admin/pages.php">Инфо-страницы <span><?= $counts['pages'] ?></span></a>
</div>

<table class="admin-table" id="adminTable" data-table="pages">
  <thead>
    <tr>
      <th style="width:28%">Заголовок</th>
      <th>В меню</th>
      <th>Опубликовано</th>
      <th>Порядок в меню</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($items as $it): ?>
    <tr data-id="<?= (int)$it['id'] ?>">
      <td><input type="text" name="title" value="<?= e($it['title']) ?>"></td>
      <td>
        <?php if (in_array($it['slug'], get_system_slugs(), true)): ?>
        <span class="muted" style="font-size:12px">— в шапке —</span>
        <?php else: ?>
        <label class="toggle"><input type="checkbox" name="show_in_menu" <?= $it['show_in_menu'] ? 'checked' : '' ?>><span class="toggle-slider"></span></label>
        <?php endif; ?>
      </td>
      <td><label class="toggle"><input type="checkbox" name="published" <?= $it['published'] ? 'checked' : '' ?>><span class="toggle-slider"></span></label></td>
      <td><input type="number" name="menu_order" class="w-sm" value="<?= (int)$it['menu_order'] ?>"></td>
      <td style="white-space:nowrap">
        <?php $reserved = in_array($it['slug'], get_system_slugs(), true); ?>
        <a href="/<?= e($it['slug']) ?>/" target="_blank" class="action-icon" title="Просмотр">👁</a>
        <a href="/admin/page-edit.php?id=<?= (int)$it['id'] ?>" class="action-icon" title="Редактировать">✏️</a>
        <?php if (!$reserved): ?>
        <form method="post" style="display:inline" data-confirm="Удалить страницу <b>«<?= e($it['title']) ?>»</b> безвозвратно?">
          <input type="hidden" name="rid" value="<?= (int)$it['id'] ?>">
          <input type="hidden" name="act" value="delete">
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

<button class="btn-save" id="saveBtn">Сохранить</button>
<?php require_once __DIR__ . '/footer.php'; ?>

<a class="btn sm" href="/admin/page-blocks.php?slug=<?= e($p['slug']) ?>">Блоки</a>