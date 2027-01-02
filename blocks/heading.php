<?php
// Стандартный блок ядра «Заголовок»: надпись-кик + H1–H4.
// Тема переопределяет своим файлом theme/blocks/heading.php.
$lv = (int)($data['level'] ?? 2);
if ($lv < 1 || $lv > 4) $lv = 2;
$tag = 'h' . $lv;
if (trim((string)($data['title'] ?? '')) === '') return;
?>
<div class="lyx-heading">
  <?php if (!empty($data['kick'])): ?><span class="lyx-kick"><?= e($data['kick']) ?></span><?php endif; ?>
  <<?= $tag ?>><?= $data['title'] ?></<?= $tag ?>>
</div>