<?php
require_once __DIR__ . '/../auth.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$token = $input['csrf_token'] ?? '';
if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    echo json_encode(['ok' => false, 'error' => 'CSRF']);
    exit;
}

$rows = $input['rows'] ?? [];
if (!is_array($rows)) { echo json_encode(['ok' => false]); exit; }

$allowed = ['home','uslugi','prices','gallery','page','service','service_cat'];
foreach ($rows as $r) {
    $type = $r['type'] ?? '';
    if (!in_array($type, $allowed, true)) continue;
    $id = isset($r['id']) && $r['id'] !== null ? (int)$r['id'] : null;
    save_seo($type, $id, $r['title'] ?? '', $r['desc'] ?? '');
}
echo json_encode(['ok' => true]);