<?php
// Стандартный блок ядра «Призыв к действию»: полоса с текстом и кнопкой.
$text = trim((string)($data['text'] ?? ''));
$btn  = trim((string)($data['btn'] ?? ''));
$url  = trim((string)($data['url'] ?? ''));
if ($text === '' && $btn === '') return;
if ($url === '') $url = '/#contacts';
?>
<div class="lyx-cta">
  <div class="lyx-cta__text"><?= e($text) ?></div>
  <?php if ($btn !== ''): ?><a class="lyx-cta__btn" href="<?= e($url) ?>"><?= e($btn) ?></a><?php endif; ?>
</div>