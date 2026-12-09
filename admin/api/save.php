<?php
require_once __DIR__ . '/../auth.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$token = $input['csrf_token'] ?? '';
if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    echo json_encode(['ok' => false, 'error' => 'CSRF-проверка не пройдена']);
    exit;
}

$table = $input['table'] ?? '';
$rows  = $input['rows'] ?? [];

// Белый список таблиц и полей — всё остальное отклоняем
$schema = [
    'price_balcon' => ['name'=>'str','price_base'=>'int','price_per_m'=>'int','row_type'=>'str','published'=>'bool','order'=>'int'],
    'price_loggia' => ['name'=>'str','price_base'=>'int','price_per_m'=>'int','row_type'=>'str','published'=>'bool','order'=>'int'],
    'price_extra'  => ['name'=>'str','price_base'=>'int','price_unit'=>'int','published'=>'bool','order'=>'int'],
    'price_other'  => ['name'=>'str','price'=>'int','unit'=>'str','published'=>'bool','order'=>'int'],
    'services' => ['title'=>'str','slug'=>'str','category'=>'str','short'=>'str','show_on_home'=>'bool','published'=>'bool','order'=>'int'],
    'service_cats'   => ['name'=>'str','slug'=>'str','icon'=>'str','description'=>'str','published'=>'bool','order'=>'int'],
    'reviews'  => ['name'=>'str','meta'=>'str','text'=>'str','order'=>'int','published'=>'bool'],
    'pages'          => ['title'=>'str','slug'=>'str','show_in_menu'=>'bool','menu_order'=>'int','published'=>'bool'],
    'gallery_images' => ['category'=>'str','title'=>'str','order'=>'int'],
    'gallery_cats'   => ['name'=>'str','slug'=>'str','order'=>'int'],
    'before_after'   => ['title'=>'str','order'=>'int','published'=>'bool'],
];

if (!isset($schema[$table]) || !is_array($rows)) {
    echo json_encode(['ok' => false, 'error' => 'Неизвестная таблица']);
    exit;
}

$fields = $schema[$table];

try {
    $pdo->beginTransaction();
    foreach ($rows as $r) {
        $id = (int)($r['id'] ?? 0);
        if (!$id) continue;
        $sets = [];
        $vals = [];
        foreach ($fields as $f => $type) {
            if (!array_key_exists($f, $r)) continue;
            $v = $r[$f];
            if ($type === 'int')       $v = (int)$v;
            elseif ($type === 'bool')  $v = $v ? 1 : 0;
            else                       $v = (string)$v;
            $sets[] = "`$f` = ?";
            $vals[] = $v;
        }
        if (!$sets) continue;
        $vals[] = $id;
        $pdo->prepare("UPDATE `$table` SET " . implode(', ', $sets) . " WHERE id = ?")->execute($vals);
    }
    $pdo->commit();
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    $pdo->rollBack();
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}