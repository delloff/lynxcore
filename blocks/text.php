<?php
// Стандартный блок ядра «Текстовый блок»: произвольный HTML из админки.
$html = trim((string)($data['html'] ?? ''));
if ($html === '') return;
?>
<div class="lyx-text"><?= $html ?></div>