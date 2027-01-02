<?php
// Стандартный блок ядра «Стикеры-задачи»: цветные закладки-кнопки.
// data-task / data-category может перехватывать JS сайта (как на masterfix).
$items = $data['items'] ?? [];
if (!$items) return;
?>
<div class="lyx-stickers">
  <?php foreach ($items as $it): ?>
  <button type="button" class="lyx-sticker lyx-sticker--<?= e($it['color'] ?? 'yellow') ?>"
          data-task="<?= e($it['text'] ?? '') ?>" data-category="<?= e($it['category'] ?? '') ?>">
    <?= e($it['text'] ?? '') ?>
  </button>
  <?php endforeach; ?>
</div>