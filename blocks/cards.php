<?php
// Стандартный блок ядра «Карточки с фото».
// Данные: $data['cards'] — [['title'=>..., 'body'=>..., 'image'=>...], ...]
$cards = $data['cards'] ?? [];
if (!$cards) return;
?>
<div class="lyx-cards">
  <?php foreach ($cards as $c): ?>
  <div class="lyx-card">
    <?php if (!empty($c['image'])): ?>
    <img class="lyx-card__img" src="<?= UPLOADS_URL ?>/blocks/<?= e($c['image']) ?>" alt="<?= e($c['title'] ?? '') ?>" loading="lazy">
    <?php endif; ?>
    <div class="lyx-card__body">
      <?php if (!empty($c['title'])): ?><h3><?= e($c['title']) ?></h3><?php endif; ?>
      <?php if (!empty($c['body'])): ?><p><?= nl2br(e($c['body'])) ?></p><?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>