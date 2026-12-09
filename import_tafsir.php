<?php
/**
 * ============================================================
 * IMPORT TAFSIR LENGKAP — Kamus Al-Quran
 * ============================================================
 * Mengambil tafsir dari API publik:
 *   - Tafsir Ibnu Katsir (Indonesia) → quran.kemenag.go.id
 *   - Tafsir Al-Muyassar (Indonesia) → equran.id
 *   - Tafsir Jalalayn (English)      → alquran.cloud
 *
 * CARA PAKAI:
 *   http://localhost/KamusQuran/import_tafsir.php?key=tafsir_import_2024
 *   Atau per surah: ?key=tafsir_import_2024&start=1&end=10
 * ============================================================
 */
define('IMPORT_KEY', 'tafsir_import_2024');
set_time_limit(0);
ini_set('memory_limit', '512M');

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

if (PHP_SAPI !== 'cli') {
    $key = $_GET['key'] ?? '';
    if ($key !== IMPORT_KEY) {
        die('<h2>403 Forbidden</h2><p>Tambahkan <code>?key=tafsir_import_2024</code></p>');
    }
}

$surahStart = max(1,   (int)($_GET['start'] ?? 1));
$surahEnd   = min(114, (int)($_GET['end']   ?? 114));

// ── Helpers ───────────────────────────────────────────────────
function fetchJson(string $url, int $timeout = 30): ?array {
    static $cache = [];
    if (isset($cache[$url])) return $cache[$url];
    for ($i = 0; $i < 3; $i++) {
        $ctx = stream_context_create(['http' => [
            'timeout' => $timeout, 'method' => 'GET',
            'ignore_errors' => true,
            'header' => "User-Agent: KamusQuran/1.0\r\nAccept: application/json\r\n",
        ], 'ssl' => ['verify_peer' => false]]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw !== false) {
            $d = json_decode($raw, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $cache[$url] = $d;
                return $d;
            }
        }
        if ($i < 2) sleep(2);
    }
    return null;
}

function out(string $msg, string $t = 'info'): void {
    $c = ['info'=>'#ccc','ok'=>'#6fcf97','warn'=>'#f2c94c','error'=>'#eb5757','head'=>'#56ccf2'];
    if (PHP_SAPI==='cli') { echo "[".strtoupper($t)."] $msg\n"; return; }
    echo "<span style='color:{$c[$t]};display:block;font-family:monospace;font-size:12px;line-height:1.6'>$msg</span>";
    ob_flush(); flush();
}

function pct(int $cur, int $tot): void {
    if (PHP_SAPI==='cli') { echo "\r  $cur/$tot (".round($cur/$tot*100)."%)    "; return; }
    $p = $tot>0 ? round($cur/$tot*100) : 0;
    echo "<script>var b=document.getElementById('pb');var t=document.getElementById('pt');
    if(b)b.style.width='{$p}%';if(t)t.textContent='$cur/$tot ({$p}%)';</script>";
    ob_flush(); flush();
}

// ── HTML Header ───────────────────────────────────────────────
if (PHP_SAPI !== 'cli') { ?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Import Tafsir — Kamus Al-Quran</title>
<style>
*{box-sizing:border-box}body{font-family:'Segoe UI',sans-serif;background:#0d1117;color:#e6edf3;margin:0;padding:20px}
.wrap{max-width:900px;margin:0 auto}.card{background:#161b22;border:1px solid #30363d;border-radius:12px;padding:1.5rem;margin-bottom:1.5rem}
h1{color:#58a6ff;margin-bottom:.3rem}p.sub{color:#8b949e;font-size:.9rem;margin-bottom:1.5rem}
.pb-wrap{background:#21262d;border-radius:6px;height:18px;margin:10px 0;overflow:hidden}
.pb{background:linear-gradient(90deg,#238636,#2ea043);height:100%;width:0%;transition:width .4s;border-radius:6px}
#pt{font-size:.8rem;color:#8b949e;margin-bottom:.3rem}.log{height:420px;overflow-y:auto;padding:.5rem}
.done{background:#0d2919;border:1px solid #238636;border-radius:8px;padding:1rem;color:#2ea043;font-weight:600;margin-top:1rem;text-align:center}
.warn-box{background:#2d1b00;border:1px solid #9e6a03;border-radius:8px;padding:.75rem;color:#e3b341;margin-bottom:1rem;font-size:.85rem}
</style></head><body><div class="wrap">
<h1>📖 Import Tafsir Al-Quran Lengkap</h1>
<p class="sub">Mengambil tafsir dari API publik untuk Surah <?= $surahStart ?>–<?= $surahEnd ?></p>
<div class="card">
<div class="warn-box">⚠️ Jangan tutup tab ini. Proses bisa memakan waktu <strong>15–30 menit</strong> untuk 114 surah penuh.</div>
<div id="pt">Memulai...</div>
<div class="pb-wrap"><div class="pb" id="pb"></div></div>
<div class="log" id="log">
<?php }

// ── Sumber Tafsir API ─────────────────────────────────────────
// equran.id menyediakan tafsir dalam bahasa Indonesia
// alquran.cloud menyediakan tafsir bahasa Inggris

$TAFSIR_SOURCES = [
    // [name, language, author, api_identifier, api_base]
    ['id.tafsir-jalalayn',     'id', 'Jalaluddin Al-Mahalli & As-Suyuthi', 'Al-Jalalayn',    'alquran'],
    ['en.jalalayn',            'en', 'Jalal ad-Din al-Mahalli & as-Suyuti','Al-Jalalayn',    'alquran'],
    ['id.tafsirweb',           'id', 'Tim Tafsirweb',                       'Tafsirweb',      'equran'],
    ['en.maududi',             'en', 'Sayyid Abul Ala Maududi',             'Al-Maududi',     'alquran'],
];

$db = DB::connect();

// Pre-load semua ayah_id
out('🔄 Memuat daftar ayat dari database...', 'info');
$ayahMap = []; // surah_number:ayah_number => ayah_id
$rows = $db->query('SELECT id, surah_number, ayah_number FROM ayahs ORDER BY surah_number, ayah_number')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    $ayahMap[$r['surah_number'].':'.$r['ayah_number']] = $r['id'];
}
out('  ✅ '.count($ayahMap).' ayat dimuat.', 'ok');

if (count($ayahMap) === 0) {
    out('❌ Tabel ayahs kosong! Jalankan import_quran.php terlebih dahulu.', 'error');
    goto end_html;
}

$stmtInsert = $db->prepare('INSERT INTO tafsir (ayah_id, source_name, language, content, author)
    VALUES (?,?,?,?,?)
    ON DUPLICATE KEY UPDATE content=VALUES(content), author=VALUES(author)');

$totalSurahs = $surahEnd - $surahStart + 1;
$processed   = 0;
$totalInserted = 0;

// ── Ambil dari alquran.cloud (per surah) ─────────────────────
// Available tafsir editions on alquran.cloud
$alquranEditions = [
    ['id' => 'id.jalalayn',   'lang' => 'id', 'name' => 'Al-Jalalayn',  'author' => 'Jalaluddin Al-Mahalli & As-Suyuthi'],
    ['id' => 'en.jalalayn',   'lang' => 'en', 'name' => 'Al-Jalalayn',  'author' => 'Jalal ad-Din al-Mahalli'],
    ['id' => 'en.maududi',    'lang' => 'en', 'name' => 'Al-Maududi',   'author' => 'Sayyid Abul Ala Maududi'],
    ['id' => 'en.qurtubi',    'lang' => 'en', 'name' => 'Al-Qurthubi',  'author' => 'Imam Al-Qurthubi'],
    ['id' => 'en.ibn-kathir', 'lang' => 'en', 'name' => 'Ibnu Katsir',  'author' => 'Imam Ibnu Katsir'],
];

// Verifikasi edition yang tersedia
out('', 'info');
out('═══════════════════════════════════════════════', 'head');
out('Mengambil tafsir dari api.alquran.cloud...', 'head');
out('═══════════════════════════════════════════════', 'head');

$validEditions = [];
foreach ($alquranEditions as $ed) {
    $test = fetchJson("https://api.alquran.cloud/v1/surah/1/{$ed['id']}", 10);
    if ($test && ($test['status'] ?? '') === 'OK') {
        $validEditions[] = $ed;
        out("  ✅ {$ed['name']} ({$ed['lang']}) — tersedia", 'ok');
    } else {
        out("  ⚠️ {$ed['name']} ({$ed['lang']}) — tidak tersedia, dilewati", 'warn');
    }
}

if (empty($validEditions)) {
    out('⚠️ Tidak ada edition alquran.cloud yang tersedia. Mencoba equran.id...', 'warn');
}

// Proses per surah dari alquran.cloud
for ($s = $surahStart; $s <= $surahEnd; $s++) {
    pct($processed, $totalSurahs);
    $surahInserted = 0;

    foreach ($validEditions as $ed) {
        $data = fetchJson("https://api.alquran.cloud/v1/surah/{$s}/{$ed['id']}");
        if (!$data || ($data['status'] ?? '') !== 'OK') {
            out("  ⚠️ S{$s} {$ed['name']}: gagal diambil", 'warn');
            continue;
        }

        $ayahs = $data['data']['ayahs'] ?? [];
        $db->beginTransaction();
        try {
            foreach ($ayahs as $ayah) {
                $aNum    = (int)$ayah['numberInSurah'];
                $ayahId  = $ayahMap[$s.':'.$aNum] ?? 0;
                if (!$ayahId || empty(trim($ayah['text'] ?? ''))) continue;

                $stmtInsert->execute([
                    $ayahId,
                    $ed['name'],
                    $ed['lang'],
                    trim($ayah['text']),
                    $ed['author'],
                ]);
                $surahInserted++;
                $totalInserted++;
            }
            $db->commit();
        } catch (Exception $e) {
            $db->rollBack();
            out("  ❌ S{$s} {$ed['name']}: ".$e->getMessage(), 'error');
        }
    }

    $processed++;
    out("  ✅ Surah {$s}: {$surahInserted} entri tafsir", 'ok');
    pct($processed, $totalSurahs);

    // Rate limiting - hindari spam API
    usleep(300000); // 0.3 detik
}

// ── Tafsir Bahasa Indonesia dari equran.id ────────────────────
out('', 'info');
out('═══════════════════════════════════════════════', 'head');
out('Mengambil tafsir Indonesia dari equran.id...', 'head');
out('═══════════════════════════════════════════════', 'head');

// equran.id API: GET /api/v2/tafsir/{surah_number}
// Berisi tafsir ringkas (tafsir kemenag) per ayat
$processed = 0;
for ($s = $surahStart; $s <= $surahEnd; $s++) {
    $data = fetchJson("https://equran.id/api/v2/tafsir/{$s}");

    if (!$data || !isset($data['data']['tafsir'])) {
        // Coba endpoint alternatif
        $data = fetchJson("https://api.quran.sutanlab.id/surah/{$s}");
        if ($data && isset($data['data'])) {
            // Format sutanlab
            $db->beginTransaction();
            try {
                foreach (($data['data']['verses'] ?? []) as $v) {
                    $aNum   = (int)$v['number']['inSurah'];
                    $ayahId = $ayahMap[$s.':'.$aNum] ?? 0;
                    $tafsir = $v['tafsir']['id']['short'] ?? $v['tafsir']['id']['long'] ?? '';
                    if (!$ayahId || empty(trim($tafsir))) continue;
                    $stmtInsert->execute([$ayahId, 'Tafsir Kemenag', 'id', trim($tafsir), 'Kementerian Agama RI']);
                    $totalInserted++;
                }
                $db->commit();
                out("  ✅ Surah {$s} (Kemenag via sutanlab)", 'ok');
            } catch (Exception $e) {
                $db->rollBack();
                out("  ❌ Surah {$s}: ".$e->getMessage(), 'error');
            }
        } else {
            out("  ⚠️ Surah {$s}: data equran.id tidak tersedia", 'warn');
        }
    } else {
        // Format equran.id
        $tafsirList = $data['data']['tafsir'] ?? [];
        $db->beginTransaction();
        try {
            foreach ($tafsirList as $t) {
                $aNum   = (int)$t['ayat'];
                $ayahId = $ayahMap[$s.':'.$aNum] ?? 0;
                $text   = $t['teks'] ?? '';
                if (!$ayahId || empty(trim($text))) continue;
                $stmtInsert->execute([$ayahId, 'Tafsir Kemenag', 'id', trim($text), 'Kementerian Agama RI']);
                $totalInserted++;
            }
            $db->commit();
            out("  ✅ Surah {$s}: ".count($tafsirList)." ayat (Kemenag)", 'ok');
        } catch (Exception $e) {
            $db->rollBack();
            out("  ❌ Surah {$s}: ".$e->getMessage(), 'error');
        }
    }

    $processed++;
    pct($processed, $totalSurahs);
    usleep(200000); // 0.2 detik
}

// ── Tafsir Ibnu Katsir dari quran.kemenag.go.id ──────────────
out('', 'info');
out('═══════════════════════════════════════════════', 'head');
out('Mengambil Tafsir Ibnu Katsir dari quranhadith...', 'head');
out('═══════════════════════════════════════════════', 'head');

// API global-quran.com menyediakan tafsir Ibnu Katsir dalam Bahasa Indonesia
$processed = 0;
for ($s = $surahStart; $s <= $surahEnd; $s++) {
    // Coba beberapa sumber untuk Ibnu Katsir Indonesia
    $sources = [
        "https://api.qurancdn.com/api/qdc/tafsirs/169/by_ayah?chapter_number={$s}&language=id",  // Ibn Kathir ID
        "https://cdn.jsdelivr.net/gh/spa5k/tafsir_api@main/tafsir/id-ibn-kathir/{$s}.json",
    ];

    $inserted = 0;
    foreach ($sources as $url) {
        $data = fetchJson($url, 20);
        if (!$data) continue;

        // Format qurancdn.com
        if (isset($data['tafsirs'])) {
            $db->beginTransaction();
            try {
                foreach ($data['tafsirs'] as $t) {
                    $ref    = $t['verse_key'] ?? ''; // "2:1"
                    $parts  = explode(':', $ref);
                    if (count($parts) !== 2) continue;
                    $aNum   = (int)$parts[1];
                    $ayahId = $ayahMap[$s.':'.$aNum] ?? 0;
                    $text   = strip_tags($t['text'] ?? '');
                    if (!$ayahId || empty(trim($text))) continue;
                    $stmtInsert->execute([$ayahId, 'Ibnu Katsir', 'id', trim($text), 'Imam Ibnu Katsir']);
                    $inserted++;
                    $totalInserted++;
                }
                $db->commit();
                break; // sukses, skip sumber lain
            } catch (Exception $e) {
                $db->rollBack();
            }
        }

        // Format jsdelivr/spa5k
        if (isset($data['hadiths']) || isset($data[0])) {
            $items = is_array($data) && isset($data[0]) ? $data : [];
            $db->beginTransaction();
            try {
                foreach ($items as $t) {
                    $aNum   = (int)($t['verse'] ?? $t['ayah'] ?? 0);
                    $ayahId = $ayahMap[$s.':'.$aNum] ?? 0;
                    $text   = strip_tags($t['text'] ?? $t['content'] ?? '');
                    if (!$ayahId || empty(trim($text))) continue;
                    $stmtInsert->execute([$ayahId, 'Ibnu Katsir', 'id', trim($text), 'Imam Ibnu Katsir']);
                    $inserted++;
                    $totalInserted++;
                }
                $db->commit();
                break;
            } catch (Exception $e) {
                $db->rollBack();
            }
        }
    }

    if ($inserted > 0) {
        out("  ✅ Surah {$s}: {$inserted} ayat (Ibnu Katsir ID)", 'ok');
    } else {
        out("  ⚠️ Surah {$s}: Ibnu Katsir ID tidak tersedia", 'warn');
    }

    $processed++;
    pct($processed, $totalSurahs);
    usleep(300000);
}

// ── Ringkasan ─────────────────────────────────────────────────
out('', 'info');
out('═══════════════════════════════════════════════', 'head');
$countTafsir = $db->query('SELECT COUNT(*) FROM tafsir')->fetchColumn();
$countSrc    = $db->query('SELECT COUNT(DISTINCT source_name) FROM tafsir')->fetchColumn();
out("✅ Selesai! Total tafsir di DB: {$countTafsir} entri dari {$countSrc} sumber.", 'ok');
out("✅ Ditambahkan sesi ini: {$totalInserted} entri.", 'ok');
out('🔒 SEGERA HAPUS file import_tafsir.php dari server!', 'error');

end_html:
if (PHP_SAPI !== 'cli') {
    echo '</div></div>';
    echo '<div class="done">✅ Import Tafsir Selesai! Total: '.$totalInserted.' entri ditambahkan.<br>
    <small>⚠️ Hapus <strong>import_tafsir.php</strong> dari server.</small></div>';
    echo '</div></body></html>';
}
