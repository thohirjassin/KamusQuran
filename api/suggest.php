<?php
// api/suggest.php — saran otomatis pencarian (fonetik, surah, ayat terkenal, akar kata)
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
$q    = trim($_GET['q'] ?? '');
$lang = ($_GET['lang'] ?? 'id') === 'en' ? 'en' : 'id';
$mode = $_GET['mode'] ?? '';
try {
    if ($mode === 'root') {
        $rn = arNormalizeRoot($q); $items = [];
        if ($rn !== '') {
            foreach (DB::fetchAll('SELECT root, root_norm, COUNT(*) c FROM words WHERE root_norm LIKE ? GROUP BY root, root_norm ORDER BY c DESC LIMIT 8', [$rn . '%']) as $r)
                $items[] = ['type' => 'root', 'icon' => '🌱', 'label' => spacedRoot($r['root']), 'sub' => $r['c'] . '×', 'url' => 'root.php?r=' . urlencode($r['root_norm'])];
        }
        echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['items' => buildSuggestions($q, $lang)], JSON_UNESCAPED_UNICODE);
    }
} catch (Throwable $e) {
    echo json_encode(['items' => [], 'error' => $e->getMessage()]);
}
