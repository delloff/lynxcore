<?php
require_once __DIR__ . '/auth.php';
$active = 'pages';
$page_title = 'Инфо-страницы';

// Удалить страницу
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'delete') {
    $pdo->prepare("DELETE FROM pages WHERE id = ?")->execute([(int)($_POST['rid'] ?? 0)]);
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
      <th style="width:24%">Slug (адрес)</th>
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
      <td><input type="text" name="slug" value="<?= e($it['slug']) ?>"></td>
      <td><label class="toggle"><input type="checkbox" name="show_in_menu" <?= $it['show_in_menu'] ? 'checked' : '' ?>><span class="toggle-slider"></span></label></td>
      <td><label class="toggle"><input type="checkbox" name="published" <?= $it['published'] ? 'checked' : '' ?>><span class="toggle-slider"></span></label></td>
      <td><input type="number" name="menu_order" class="w-sm" value="<?= (int)$it['menu_order'] ?>"></td>
      <td style="white-space:nowrap">
        <a class="btn-add" style="text-decoration:none" href="/admin/page-edit.php?id=<?= (int)$it['id'] ?>">✏️ Контент</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Удалить страницу?')">
          <input type="hidden" name="rid" value="<?= (int)$it['id'] ?>">
          <input type="hidden" name="act" value="delete">
          <button class="btn-danger" type="submit">Удалить</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<button class="btn-save" id="saveBtn">Сохранить</button>
<?php require_once __DIR__ . '/footer.php'; ?>