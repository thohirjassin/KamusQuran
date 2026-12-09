<?php
// api/get_panel.php — Returns tafsir, tajwid, asbab for an ayah
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache');

// Load eksplisit — jangan andalkan require_once yang sudah loaded
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$ayahId = (int)($_GET['ayah_id'] ?? 0);
$lang   = in_array($_GET['lang'] ?? 'id', ['id','en']) ? $_GET['lang'] : 'id';

if ($ayahId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid ayah_id', 'tafsir'=>[], 'tajwid'=>[], 'asbab'=>null]);
    exit;
}

try {
    $tafsir = getTafsirForAyah($ayahId, $lang);
    $tajwid = getTajwidForAyah($ayahId);
    $asbab  = getAsbabForAyah($ayahId);

    echo json_encode([
        'tafsir' => $tafsir  ?: [],
        'tajwid' => $tajwid  ?: [],
        'asbab'  => $asbab   ?: null,
        'ayah_id'=> $ayahId,
        'lang'   => $lang,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error'  => $e->getMessage(),
        'tafsir' => [],
        'tajwid' => [],
        'asbab'  => null,
    ], JSON_UNESCAPED_UNICODE);
}
