<?php
require_once __DIR__ . '/auth.php';
$active = 'price-extra';
$page_title = 'Прайс: допы';

$items = $pdo->query("SELECT * FROM price_extra ORDER BY `order`, id")->fetchAll();
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>Прайс: доп. работы</h1>
  <div class="admin-search"><input type="text" id="searchInput" placeholder="Поиск по названию…"></div>
</div>

<table class="admin-table" id="adminTable" data-table="price_extra">
  <thead>
    <tr>
      <th style="width:45%">Наименование</th>
      <th>Цена базовая</th>
      <th>Цена за единицу</th>
      <th>Опубликовано</th>
      <th>Порядок</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($items as $it): ?>
    <tr data-id="<?= (int)$it['id'] ?>">
      <td><input type="text" name="name" value="<?= e($it['name']) ?>"></td>
      <td><input type="number" name="price_base" class="w-sm" value="<?= (int)$it['price_base'] ?>"></td>
      <td><input type="number" name="price_unit" class="w-sm" value="<?= (int)$it['price_unit'] ?>"></td>
      <td>
        <label class="toggle">
          <input type="checkbox" name="published" <?= $it['published'] ? 'checked' : '' ?>>
          <span class="toggle-slider"></span>
        </label>
      </td>
      <td>
        <div class="row-order">
          <button type="button" data-dir="up" title="Выше">↑</button>
          <button type="button" data-dir="down" title="Ниже">↓</button>
          <input type="number" name="order" class="w-sm" value="<?= (int)$it['order'] ?>">
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<button class="btn-save" id="saveBtn">Сохранить</button>
<?php require_once __DIR__ . '/footer.php'; ?>