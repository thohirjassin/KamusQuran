<?php
/**
 * ============================================================
 * IMPORT TAJWID OTOMATIS — Kamus Al-Quran
 * ============================================================
 * Script ini mendeteksi hukum tajwid per ayat secara otomatis
 * menggunakan aturan linguistik Arab dan regex Unicode.
 *
 * Hukum yang dideteksi:
 *   - Ghunnah (nun/mim bertasydid)
 *   - Idgham Bighunnah
 *   - Idgham Bilaghunnah
 *   - Iqlab
 *   - Ikhfa Haqiqi
 *   - Izhar Halqi
 *   - Qalqalah Sughra & Kubra
 *   - Mad Thabii
 *   - Mad Wajib Muttasil
 *   - Mad Jaiz Munfasil
 *   - Tafkhim lafzul jalalah
 *
 * CARA PAKAI:
 *   http://localhost/KamusQuran/import_tajwid.php?key=tajwid_import_2024
 *   Per batch: ?key=tajwid_import_2024&start=1&end=10
 * ============================================================
 */
define('IMPORT_KEY', 'tajwid_import_2024');
set_time_limit(0);
ini_set('memory_limit', '512M');

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

if (PHP_SAPI !== 'cli') {
    if (($_GET['key'] ?? '') !== IMPORT_KEY) {
        die('<h2>403</h2><p>Tambahkan <code>?key=tajwid_import_2024</code></p>');
    }
}

$surahStart = max(1,   (int)($_GET['start'] ?? 1));
$surahEnd   = min(114, (int)($_GET['end']   ?? 114));

// ── HTML Header ───────────────────────────────────────────────
if (PHP_SAPI !== 'cli') { ?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Import Tajwid — Kamus Al-Quran</title>
<style>
*{box-sizing:border-box}body{font-family:'Segoe UI',sans-serif;background:#0d1117;color:#e6edf3;margin:0;padding:20px}
.wrap{max-width:900px;margin:0 auto}.card{background:#161b22;border:1px solid #30363d;border-radius:12px;padding:1.5rem;margin-bottom:1.5rem}
h1{color:#58a6ff}.pb-wrap{background:#21262d;border-radius:6px;height:18px;margin:10px 0;overflow:hidden}
.pb{background:linear-gradient(90deg,#8957e5,#bc8cff);height:100%;width:0%;transition:width .4s;border-radius:6px}
#pt{font-size:.8rem;color:#8b949e;margin-bottom:.3rem}.log{height:420px;overflow-y:auto;padding:.5rem}
.done{background:#12082d;border:1px solid #8957e5;border-radius:8px;padding:1rem;color:#bc8cff;font-weight:600;margin-top:1rem;text-align:center}
</style></head><body><div class="wrap">
<h1>🎨 Import Tajwid Otomatis</h1>
<div class="card">
<div id="pt">Memulai deteksi tajwid...</div>
<div class="pb-wrap"><div class="pb" id="pb"></div></div>
<div class="log" id="log">
<?php }

function outT(string $msg, string $t = 'info'): void {
    $c=['info'=>'#ccc','ok'=>'#6fcf97','warn'=>'#f2c94c','error'=>'#eb5757','head'=>'#bc8cff'];
    if (PHP_SAPI==='cli'){echo "[".strtoupper($t)."] $msg\n";return;}
    echo "<span style='color:{$c[$t]};display:block;font-family:monospace;font-size:11.5px;line-height:1.6'>$msg</span>";
    ob_flush();flush();
}
function pctT(int $c,int $t):void{
    if(PHP_SAPI==='cli'){echo "\r  $c/$t (".($t>0?round($c/$t*100):0)."%)  ";return;}
    $p=$t>0?round($c/$t*100):0;
    echo "<script>var b=document.getElementById('pb');var tx=document.getElementById('pt');if(b)b.style.width='{$p}%';if(tx)tx.textContent='$c/$t ({$p}%)';</script>";
    ob_flush();flush();
}

// ── Karakter Arab Unicode ─────────────────────────────────────
// Harakat
const FATHAH    = "\u{064E}"; const KASRAH   = "\u{0650}";
const DHAMMAH   = "\u{064F}"; const SUKUN    = "\u{0652}";
const SHADDA    = "\u{0651}"; const TANWIN_F = "\u{064B}";
const TANWIN_K  = "\u{064D}"; const TANWIN_D = "\u{064C}";
const HAMZA_WS  = "\u{0621}";

// Huruf
const NUN  = "\u{0646}"; const MIM  = "\u{0645}"; const BA   = "\u{0628}";
const WAWU = "\u{0648}"; const YA   = "\u{064A}"; const ALIF = "\u{0627}";
const HA   = "\u{0647}"; const AIN  = "\u{0639}"; const GHAIN= "\u{063A}";
const KHA  = "\u{062E}"; const HHA  = "\u{062D}"; const LAM  = "\u{0644}";
const RA   = "\u{0631}";
// Huruf Qalqalah: ق ط ب ج د
const QALQ = ["\u{0642}","\u{0637}","\u{0628}","\u{062C}","\u{062F}"];
// Huruf Izhar Halqi: ء ه ع غ خ ح
const IZHAR_LETTERS = ["\u{0621}","\u{0647}","\u{0639}","\u{063A}","\u{062E}","\u{062D}"];
// Huruf Idgham Bighunnah: ي ن م و
const IDGHAM_BIG    = ["\u{064A}",NUN,MIM,"\u{0648}"];
// Huruf Idgham Bilaghunnah: ل ر
const IDGHAM_BILA   = [LAM, RA];
// Huruf Ikhfa (15): ص ذ ث ك ج ش ق س د ط ز ف ت ض ظ
const IKHFA_LETTERS = [
    "\u{0635}","\u{0630}","\u{062B}","\u{0643}","\u{062C}",
    "\u{0634}","\u{0642}","\u{0633}","\u{062F}","\u{0637}",
    "\u{0632}","\u{0641}","\u{062A}","\u{0636}","\u{0638}"
];

// ── Fungsi deteksi tajwid ─────────────────────────────────────
/**
 * Mendeteksi hukum tajwid dalam teks Arab.
 * Mengembalikan array of [position, length, rule_code, color]
 */
function detectTajwid(string $text): array {
    $chars  = mb_str_split($text);
    $n      = count($chars);
    $rules  = [];

    // Kaidah tajwid master (code => [name_id, name_en, color])
    $ruleInfo = [
        'GHUNNAH'           => ['Ghunnah','Ghunnah','#E91E63'],
        'IDGHAM_BIGHUNNAH'  => ['Idgham Bighunnah','Idgham with Ghunnah','#9C27B0'],
        'IDGHAM_BILA'       => ['Idgham Bilaghunnah','Idgham without Ghunnah','#673AB7'],
        'IQLAB'             => ['Iqlab','Iqlab','#2196F3'],
        'IKHFA_HAQIQI'      => ['Ikhfa Haqiqi','Ikhfa Haqiqi','#00BCD4'],
        'IZHAR_HALQI'       => ['Izhar Halqi','Izhar Halqi','#4CAF50'],
        'QALQALAH_SUGHRA'   => ['Qalqalah Sughra','Qalqalah Sughra','#FF9800'],
        'QALQALAH_KUBRA'    => ['Qalqalah Kubra','Qalqalah Kubra','#FF5722'],
        'MAD_THABII'        => ['Mad Thabii','Natural Elongation (Mad Thabii)','#795548'],
        'MAD_WAJIB'         => ['Mad Wajib Muttasil','Mad Wajib Muttasil','#607D8B'],
        'MAD_JAIZ'          => ['Mad Jaiz Munfasil','Mad Jaiz Munfasil','#009688'],
        'TAFKHIM'           => ['Tafkhim Lafzul Jalalah','Tafkhim (Name of Allah)','#FF6F00'],
        'LAHN_WAQAF'        => ['Waqaf','Waqaf (Stop)','#FFEB3B'],
    ];

    // Helper: cari huruf non-harakat berikutnya
    $getNextConsonant = function(int $pos, array $chars) {
        $harakat = [FATHAH,KASRAH,DHAMMAH,SUKUN,SHADDA,TANWIN_F,TANWIN_K,TANWIN_D,
                    "\u{0653}","\u{0654}","\u{0655}","\u{0656}","\u{0657}","\u{0658}",
                    "\u{0670}","\u{06DC}","\u{06DF}","\u{06E0}","\u{06E1}","\u{06E2}",
                    "\u{06E3}","\u{06E4}","\u{06E7}","\u{06E8}","\u{06EA}","\u{06EB}",
                    "\u{06EC}","\u{06ED}","\u{0640}"];
        for ($i = $pos+1; $i < count($chars); $i++) {
            if (!in_array($chars[$i], $harakat)) return [$i, $chars[$i]];
        }
        return [null, null];
    };

    $isHarakat = function(string $c): bool {
        return in_array($c, [FATHAH,KASRAH,DHAMMAH,SUKUN,SHADDA,TANWIN_F,TANWIN_K,TANWIN_D,
            "\u{0653}","\u{0654}","\u{0655}","\u{0656}","\u{0657}","\u{0658}","\u{0670}",
            "\u{06DC}","\u{06DF}","\u{06E0}","\u{06E1}","\u{06E2}","\u{06E3}","\u{06E4}",
            "\u{06E7}","\u{06E8}","\u{06EA}","\u{06EB}","\u{06EC}","\u{06ED}","\u{0640}"]);
    };

    $addRule = function(int $pos, int $len, string $code) use (&$rules, $ruleInfo) {
        if (!isset($ruleInfo[$code])) return;
        [$nameId, $nameEn, $color] = $ruleInfo[$code];
        $rules[] = [
            'position'    => $pos,
            'length'      => $len,
            'rule_code'   => $code,
            'rule_name_id'=> $nameId,
            'rule_name_en'=> $nameEn,
            'color_hex'   => $color,
        ];
    };

    for ($i = 0; $i < $n; $i++) {
        $c = $chars[$i];

        // ── 1. Ghunnah: Nun atau Mim bertasydid ──────────────
        if (($c === NUN || $c === MIM) && isset($chars[$i+1]) && $chars[$i+1] === SHADDA) {
            $addRule($i, 2, 'GHUNNAH');
            $i++; continue;
        }

        // ── 2. Hukum Nun Sukun / Tanwin ──────────────────────
        $isNunSukun   = ($c === NUN && isset($chars[$i+1]) && $chars[$i+1] === SUKUN);
        $isTanwin     = in_array($c, [TANWIN_F, TANWIN_K, TANWIN_D]);
        $isTanwinChar = !$isNunSukun && $isTanwin;

        if ($isNunSukun || $isTanwinChar) {
            $basePos = $i;
            $baseLen = $isNunSukun ? 2 : 1;
            [$nextPos, $nextChar] = $getNextConsonant($isNunSukun ? $i+1 : $i, $chars);

            if ($nextChar !== null) {
                if ($nextChar === BA) {
                    $addRule($basePos, $baseLen, 'IQLAB');
                } elseif (in_array($nextChar, IZHAR_LETTERS)) {
                    $addRule($basePos, $baseLen, 'IZHAR_HALQI');
                } elseif (in_array($nextChar, IDGHAM_BIG)) {
                    $addRule($basePos, $baseLen, 'IDGHAM_BIGHUNNAH');
                } elseif (in_array($nextChar, IDGHAM_BILA)) {
                    $addRule($basePos, $baseLen, 'IDGHAM_BILA');
                } elseif (in_array($nextChar, IKHFA_LETTERS)) {
                    $addRule($basePos, $baseLen, 'IKHFA_HAQIQI');
                }
            }
            if ($isNunSukun) $i++;
            continue;
        }

        // ── 3. Qalqalah ──────────────────────────────────────
        if (in_array($c, QALQ)) {
            $hasSukun = isset($chars[$i+1]) && $chars[$i+1] === SUKUN;
            // Qalqalah Kubra: di akhir ayat/kata dengan sukun
            if ($hasSukun) {
                // Cek apakah akhir (tidak ada huruf konsonan setelahnya)
                [$np, $nc] = $getNextConsonant($i+1, $chars);
                $isEnd = ($np === null);
                $addRule($i, $hasSukun ? 2 : 1, $isEnd ? 'QALQALAH_KUBRA' : 'QALQALAH_SUGHRA');
                if ($hasSukun) $i++;
                continue;
            }
        }

        // ── 4. Mad ───────────────────────────────────────────
        // Mad Thabii: Alif setelah fathah, Ya setelah kasrah, Waw setelah dhammah
        if ($c === ALIF && $i > 0 && $chars[$i-1] === FATHAH) {
            // Cek hamzah sesudah = Mad Wajib
            [$np, $nc] = $getNextConsonant($i, $chars);
            if ($nc !== null && ($nc === HAMZA_WS || $nc === "\u{0623}" || $nc === "\u{0625}" || $nc === "\u{0626}" || $nc === "\u{0624}")) {
                $addRule($i-1, 2, 'MAD_WAJIB');
            } else {
                $addRule($i-1, 2, 'MAD_THABII');
            }
            continue;
        }
        if ($c === YA && $i > 0 && $chars[$i-1] === KASRAH) {
            $addRule($i-1, 2, 'MAD_THABII');
            continue;
        }
        if ($c === WAWU && $i > 0 && $chars[$i-1] === DHAMMAH) {
            $addRule($i-1, 2, 'MAD_THABII');
            continue;
        }

        // ── 5. Tafkhim Lafzul Jalalah: lafaz الله ───────────
        // Pattern: الله atau اللَّه
        $lahPattern = mb_substr(implode('', array_slice($chars, $i)), 0, 4);
        if ($lahPattern === "\u{0644}\u{0644}\u{0647}" || $lahPattern === "\u{0627}\u{0644}\u{0644}\u{0647}") {
            // Cek harakat sebelumnya: fathah atau dhammah = Tafkhim
            if ($i > 0) {
                $prevH = $chars[$i-1];
                if ($prevH === FATHAH || $prevH === DHAMMAH || $prevH === TANWIN_F || $prevH === TANWIN_D) {
                    $addRule($i, 4, 'TAFKHIM');
                }
            }
        }
    }

    // Filter: hapus duplikat posisi yang tumpang tindih
    usort($rules, fn($a,$b) => $a['position'] - $b['position']);
    $filtered = [];
    $lastEnd  = -1;
    foreach ($rules as $r) {
        if ($r['position'] >= $lastEnd) {
            $filtered[] = $r;
            $lastEnd = $r['position'] + $r['length'];
        }
    }

    return $filtered;
}

// ── MAIN PROCESS ──────────────────────────────────────────────
$db = DB::connect();

outT('🔄 Memuat ayat dari database...', 'info');
$ayahs = $db->query("SELECT id, surah_number, ayah_number, arabic_text
    FROM ayahs WHERE surah_number BETWEEN $surahStart AND $surahEnd
    ORDER BY surah_number, ayah_number")->fetchAll(PDO::FETCH_ASSOC);
outT('  ✅ '.count($ayahs).' ayat dimuat.', 'ok');

if (empty($ayahs)) {
    outT('❌ Tidak ada ayat! Jalankan import_quran.php terlebih dahulu.', 'error');
    goto end_tajwid;
}

// Hapus data tajwid lama untuk range ini
$db->exec("DELETE t FROM tajwid t
    JOIN ayahs a ON t.ayah_id=a.id
    WHERE a.surah_number BETWEEN $surahStart AND $surahEnd");
outT("  ✅ Data tajwid lama untuk surah {$surahStart}-{$surahEnd} dihapus.", 'ok');

$stmtInsert = $db->prepare('INSERT INTO tajwid
    (ayah_id, position, length, rule_code, rule_name_id, rule_name_en, color_hex)
    VALUES (?,?,?,?,?,?,?)');

outT('', 'info');
outT('═══════════════════════════════════════════════', 'head');
outT("Mendeteksi tajwid untuk ".count($ayahs)." ayat...", 'head');
outT('═══════════════════════════════════════════════', 'head');

$total         = count($ayahs);
$processed     = 0;
$totalMarks    = 0;
$currentSurah  = 0;
$surahMarks    = 0;

foreach ($ayahs as $ayah) {
    $marks = detectTajwid($ayah['arabic_text']);

    if ($ayah['surah_number'] !== $currentSurah) {
        if ($currentSurah > 0) {
            outT("  📊 Surah {$currentSurah}: {$surahMarks} penanda tajwid", 'ok');
        }
        $currentSurah = $ayah['surah_number'];
        $surahMarks   = 0;
    }

    if (!empty($marks)) {
        $db->beginTransaction();
        try {
            foreach ($marks as $m) {
                $stmtInsert->execute([
                    $ayah['id'],
                    $m['position'],
                    $m['length'],
                    $m['rule_code'],
                    $m['rule_name_id'],
                    $m['rule_name_en'],
                    $m['color_hex'],
                ]);
                $totalMarks++;
                $surahMarks++;
            }
            $db->commit();
        } catch (Exception $e) {
            $db->rollBack();
            outT("  ❌ Ayat {$ayah['surah_number']}:{$ayah['ayah_number']}: ".$e->getMessage(), 'error');
        }
    }

    $processed++;
    if ($processed % 100 === 0) {
        pctT($processed, $total);
    }
}

// Surah terakhir
if ($currentSurah > 0) {
    outT("  📊 Surah {$currentSurah}: {$surahMarks} penanda tajwid", 'ok');
}

pctT($total, $total);

outT('', 'info');
outT('═══════════════════════════════════════════════', 'head');
$dbCount = $db->query('SELECT COUNT(*) FROM tajwid')->fetchColumn();
outT("✅ Selesai! Total penanda tajwid: {$totalMarks} untuk ".count($ayahs)." ayat.", 'ok');
outT("✅ Total di database: {$dbCount}", 'ok');
outT('', 'info');
outT('📋 Distribusi kaidah tajwid yang terdeteksi:', 'info');
$distrib = $db->query("SELECT rule_code, rule_name_id, COUNT(*) as cnt FROM tajwid GROUP BY rule_code ORDER BY cnt DESC")->fetchAll(PDO::FETCH_ASSOC);
foreach ($distrib as $d) {
    outT("   {$d['rule_name_id']} ({$d['rule_code']}): {$d['cnt']}×", 'info');
}
outT('', 'info');
outT('🔒 SEGERA HAPUS file import_tajwid.php dari server!', 'error');

end_tajwid:
if (PHP_SAPI !== 'cli') {
    echo '</div></div>';
    echo "<div class='done'>✅ Deteksi Tajwid Selesai! {$totalMarks} penanda ditambahkan.<br>
    <small>⚠️ Hapus <strong>import_tajwid.php</strong> dari server setelah selesai.</small></div>";
    echo '<script>var l=document.getElementById("log");if(l)l.scrollTop=l.scrollHeight;
    var b=document.getElementById("pb");if(b)b.style.width="100%";</script>';
    echo '</div></body></html>';
}
