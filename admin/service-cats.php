<?php
require_once __DIR__ . '/auth.php';
$active = 'service-cats';
$page_title = 'Категории услуг';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'add') {
    $pdo->prepare("INSERT INTO service_cats (name, slug, icon, description, `order`, published)
                   VALUES ('Новая категория', ?, '', '', 999, 0)")
        ->execute(['novaya-kategoriya-' . time()]);
    header('Location: /admin/service-cats.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'delete') {
    $pdo->prepare("DELETE FROM service_cats WHERE id = ?")->execute([(int)($_POST['rid'] ?? 0)]);
    header('Location: /admin/service-cats.php');
    exit;
}

$items = $pdo->query("SELECT * FROM service_cats ORDER BY `order`, id")->fetchAll();
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>Категории услуг <span class="muted" style="font-size:15px">(<?= count($items) ?>)</span></h1>
  <div style="display:flex;gap:12px;align-items:center">
    <div class="admin-search"><input type="text" id="searchInput" placeholder="Поиск…"></div>
    <form method="post"><input type="hidden" name="act" value="add"><button class="btn-add" type="submit">+ Добавить категорию</button></form>
  </div>
</div>

<?php $counts = get_page_counts(); ?>
<div class="tabs">
  <a class="tab <?= $active === 'all-pages' ? 'active' : '' ?>" href="/admin/all-pages.php">Все <span><?= $counts['all'] ?></span></a>
  <a class="tab <?= $active === 'services' ? 'active' : '' ?>" href="/admin/services.php">Услуги <span><?= $counts['services'] ?></span></a>
  <a class="tab <?= $active === 'service-cats' ? 'active' : '' ?>" href="/admin/service-cats.php">Категории <span><?= $counts['cats'] ?></span></a>
  <a class="tab <?= $active === 'pages' ? 'active' : '' ?>" href="/admin/pages.php">Инфо-страницы <span><?= $counts['pages'] ?></span></a>
</div>

<table class="admin-table" id="adminTable" data-table="service_cats">
  <thead>
    <tr>
      <th style="width:22%">Название</th>
      <th style="width:60px">Иконка</th>
      <th>Описание</th>
      <th>Опубликовано</th>
      <th>Порядок</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($items as $it): ?>
    <tr data-id="<?= (int)$it['id'] ?>">
      <td><input type="text" name="name" value="<?= e($it['name']) ?>"></td>
      <td><input type="text" name="icon" style="width:52px;text-align:center" value="<?= e($it['icon']) ?>"></td>
      <td><input type="text" name="description" value="<?= e($it['description']) ?>"></td>
      <td><label class="toggle"><input type="checkbox" name="published" <?= $it['published'] ? 'checked' : '' ?>><span class="toggle-slider"></span></label></td>
      <td>
        <div class="row-order">
          <button type="button" data-dir="up">↑</button>
          <button type="button" data-dir="down">↓</button>
          <input type="number" name="order" class="w-sm" value="<?= (int)$it['order'] ?>">
        </div>
      </td>
      <td style="white-space:nowrap">
        <a href="/<?= e($it['slug']) ?>/" target="_blank" class="action-icon" title="Просмотр">👁</a>
        <a href="/admin/service-cat-edit.php?id=<?= (int)$it['id'] ?>" class="action-icon" title="Редактировать">✏️</a>
        <form method="post" style="display:inline" data-confirm="Удалить категорию <b>«<?= e($it['name']) ?>»</b>?<br>Услуги внутри этой категории не удалятся, но останутся без категории.">
          <input type="hidden" name="rid" value="<?= (int)$it['id'] ?>">
          <input type="hidden" name="act" value="delete">
          <button type="submit" class="action-icon action-delete" title="Удалить">🗑</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<button class="btn-save" id="saveBtn">Сохранить</button>
<?php require_once __DIR__ . '/footer.php'; ?>