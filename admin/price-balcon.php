<?php
require_once __DIR__ . '/auth.php';
$active = 'price-balcon';
$page_title = 'Прайс: балкон';

$items = $pdo->query("SELECT * FROM price_balcon ORDER BY `order`, id")->fetchAll();
require_once __DIR__ . '/header.php';
?>
<div class="admin-header">
  <h1>Прайс: балкон</h1>
  <div class="admin-search"><input type="text" id="searchInput" placeholder="Поиск по названию…"></div>
</div>

<table class="admin-table" id="adminTable" data-table="price_balcon">
  <thead>
    <tr>
      <th style="width:38%">Наименование</th>
      <th>Цена базовая</th>
      <th>Цена за 1 м</th>
      <th>Калькулятор</th>
      <th>Опубликовано</th>
      <th>Порядок</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($items as $it): ?>
    <tr data-id="<?= (int)$it['id'] ?>">
      <td><input type="text" name="name" value="<?= e($it['name']) ?>"></td>
      <td><input type="number" name="price_base" class="w-sm" value="<?= (int)$it['price_base'] ?>"></td>
      <td><input type="number" name="price_per_m" class="w-sm" value="<?= (int)$it['price_per_m'] ?>"></td>
      <td>
        <select name="row_type">
          <option value="work"    <?= $it['row_type'] === 'work'    ? 'selected' : '' ?>>Вид работ</option>
          <option value="glazing" <?= $it['row_type'] === 'glazing' ? 'selected' : '' ?>>Вид остекления</option>
          <option value="extra"   <?= $it['row_type'] === 'extra'   ? 'selected' : '' ?>>Доп. работа</option>
        </select>
      </td>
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