<?php
require_once __DIR__ . '/auth.php';
$slug = preg_replace('/[^a-z0-9_-]/', '', $_GET['slug'] ?? $_POST['slug'] ?? 'home');
$upDir = dirname(__DIR__, 2) . '/uploads/blocks';
$types = ['heading' => 'Заголовок', 'cards' => 'Карточки с фото', 'text' => 'Текстовый блок', 'cta' => 'Призыв к действию', 'faq' => 'Вопрос/ответ', 'stickers' => 'Стикеры-задачи'];
$blocks = get_page_blocks($pdo, $slug);
$return = $_POST['return'] ?? ($_GET['return'] ?? '');
if (!$return || strpos($return, '/admin/') !== 0) $return = '/admin/page-blocks.php?slug=' . $slug;

$ga = $_GET['act'] ?? '';
$gt = $_GET['type'] ?? '';
if ($ga === 'add' && isset($types[$gt])) {
    if ($gt === 'heading') {
        $data = ['kick'=>'','level'=>2,'title'=>'Заголовок секции'];
    } elseif ($gt === 'cards') {
        $data = ['cards'=>[['title'=>'Карточка','body'=>'Текст карточки','image'=>null]]];
    } elseif ($gt === 'text') {
        $data = ['html'=>'<p>Текст блока.</p>'];
    } elseif ($gt === 'faq') {
        $data = ['items'=>[['q'=>'Вопрос?','a'=>'Ответ.']]];
    } elseif ($gt === 'stickers') {
        // Стартовый набор стикеров как в макете
        $data = ['items'=>[
            ['text'=>'⚡ Замена розетки','category'=>'Электрика','color'=>'yellow'],
            ['text'=>'💧 Течет кран','category'=>'Сантехника','color'=>'cyan'],
            ['text'=>'🪚 Собрать шкаф','category'=>'Сборка мебели','color'=>'orange'],
            ['text'=>'📺 Повесить ТВ','category'=>'Мелкий ремонт','color'=>'green'],
        ]];
    } else {
        $data = ['text'=>'Готовы начать?','btn'=>'Оставить заявку','url'=>'/#contacts'];
    }
    $blocks[] = ['type'=>$gt, 'data'=>$data];
    save_page_blocks($pdo, $slug, $blocks);
    header('Location: ' . $return); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    $i = (int)($_POST['i'] ?? -1);
    if ($act === 'reorder') {
        $order = array_map('intval', explode(',', (string)($_POST['order'] ?? '')));
        $new = [];
        foreach ($order as $idx) if (isset($blocks[$idx])) $new[] = $blocks[$idx];
        if (count($new) === count($blocks)) $blocks = $new;
    } elseif ($act === 'del' && isset($blocks[$i])) {
        array_splice($blocks, $i, 1);
    } elseif ($act === 'move' && isset($blocks[$i])) {
        $j = $i + (int)($_POST['dir'] ?? 0);
        if (isset($blocks[$j])) { $t = $blocks[$i]; $blocks[$i] = $blocks[$j]; $blocks[$j] = $t; }
    } elseif ($act === 'save' && isset($blocks[$i])) {
        $t = $blocks[$i]['type'];
        if ($t === 'heading') {
            $lv = (int)($_POST['level'] ?? 2);
            if ($lv < 1 || $lv > 4) $lv = 2;
            $blocks[$i]['data'] = ['kick'=>trim($_POST['kick'] ?? ''), 'level'=>$lv, 'title'=>trim($_POST['title'] ?? '')];
        } elseif ($t === 'cards') {
            $cards = [];
            foreach (($_POST['card_title'] ?? []) as $k => $title) {
                if (!empty($_POST['card_del'][$k])) continue;
                $img = null;
                if (!empty($_POST['card_drop'][$k])) {
                    $old = $_POST['card_old'][$k] ?? '';
                    if ($old) @unlink($upDir . '/' . $old);
                } else {
                    $file = ['tmp_name' => $_FILES['card_image']['tmp_name'][$k] ?? '', 'name' => $_FILES['card_image']['name'][$k] ?? ''];
                    $img = block_upload($file, $upDir) ?: ($_POST['card_old'][$k] ?? null);
                }
                $cards[] = ['title'=>trim($title), 'body'=>trim($_POST['card_body'][$k] ?? ''), 'image'=>$img];
            }
            if (!empty($_POST['card_new'])) $cards[] = ['title'=>'Новая карточка','body'=>'','image'=>null];
            $blocks[$i]['data'] = ['cards'=>$cards];
        } elseif ($t === 'text') {
            $blocks[$i]['data'] = ['html'=>$_POST['html'] ?? ''];
        } elseif ($t === 'faq') {
            // Список вопрос/ответ: удалённые пропускаем, по галочке добавляем пустую строку
            $items = [];
            foreach (($_POST['faq_q'] ?? []) as $k => $q) {
                if (!empty($_POST['faq_del'][$k])) continue;
                $items[] = ['q'=>trim($q), 'a'=>trim($_POST['faq_a'][$k] ?? '')];
            }
            if (!empty($_POST['faq_new'])) $items[] = ['q'=>'Новый вопрос','a'=>''];
            $blocks[$i]['data'] = ['items'=>$items];
        } elseif ($t === 'stickers') {
            // Стикеры-задачи: текст, категория, цвет; удалённые пропускаем
            $items = [];
            foreach (($_POST['stick_text'] ?? []) as $k => $txt) {
                if (!empty($_POST['stick_del'][$k])) continue;
                $color = $_POST['stick_color'][$k] ?? 'yellow';
                if (!in_array($color, ['yellow','cyan','orange','green'], true)) $color = 'yellow';
                $items[] = ['text'=>trim($txt), 'category'=>trim($_POST['stick_cat'][$k] ?? ''), 'color'=>$color];
            }
            if (!empty($_POST['stick_new'])) $items[] = ['text'=>'⚡ Новая задача','category'=>'','color'=>'yellow'];
            $blocks[$i]['data'] = ['items'=>$items];
        } else {
            $blocks[$i]['data'] = ['text'=>trim($_POST['text'] ?? ''), 'btn'=>trim($_POST['btn'] ?? ''), 'url'=>trim($_POST['url'] ?? '')];
        }
    }
    save_page_blocks($pdo, $slug, $blocks);
    header('Location: ' . $return); exit;
}
include __DIR__ . '/header.php';
?>
<h1>Блоки страницы: <?= e($slug) ?></h1>
<p><a class="btn ghost sm" href="/admin/pages.php">← К страницам</a></p>
<?php include __DIR__ . '/blocks-ui.php'; ?>
<?php include __DIR__ . '/footer.php'; ?>