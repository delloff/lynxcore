<?php
// Стандартный блок ядра «Вопрос/ответ»: аккордеон на <details>, работает без JS.
// Заголовок секции при желании добавляется отдельным блоком «Заголовок».
$items = $data['items'] ?? [];
if (!$items) return;
?>
<div class="lyx-faq">
  <?php foreach ($items as $it): ?>
  <details class="lyx-faq__item">
    <summary><?= e($it['q'] ?? '') ?></summary>
    <div class="lyx-faq__answer"><?= nl2br(e($it['a'] ?? '')) ?></div>
  </details>
  <?php endforeach; ?>
</div>