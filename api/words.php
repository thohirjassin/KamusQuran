<?php
// api/words.php — analisis per kata sebuah ayat
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
$ayahId = (int)($_GET['ayah_id'] ?? 0);
$lang   = ($_GET['lang'] ?? 'id') === 'en' ? 'en' : 'id';
if ($ayahId <= 0) { http_response_code(400); echo json_encode(['words' => [], 'error' => 'Invalid ayah_id']); exit; }
try {
    echo json_encode(['words' => getWordsForAyah($ayahId, $lang)], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['words' => [], 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
