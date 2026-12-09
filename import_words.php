<?php
/**
 * IMPORT DATA PER KATA (word-by-word) — Kamus Al-Quran
 * ------------------------------------------------------------
 * Langkah 1 (morfologi: akar kata, lemma, bentuk kata) — sumber: Quranic Arabic Corpus
 *            (via github.com/mustafa0x/quran-morphology)
 * Langkah 2 (arti per kata ID/EN + transliterasi) — sumber: api.quran.com v4
 *
 * CARA PAKAI (jalankan database_v2.sql lebih dulu, lalu buka):
 *   http://localhost/KamusQuran/import_words.php?key=words_import_2024
 * Tekan tombol "Mulai" — halaman menjalankan kedua langkah otomatis.
 */
define('IMPORT_KEY', 'words_import_2024');
set_time_limit(0);
ini_set('memory_limit', '1024M');
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

if (($_GET['key'] ?? '') !== IMPORT_KEY) { http_response_code(403); die('<h2>403</h2><p>Tambahkan <code>?key=' . IMPORT_KEY . '</code></p>'); }

function httpGet(string $url, int $retries = 3): ?string {
    for ($i = 0; $i < $retries; $i++) {
        $ctx = stream_context_create(['http' => ['timeout' => 60, 'ignore_errors' => true, 'header' => "User-Agent: KamusQuran/1.0\r\nAccept: */*\r\n"],
                                      'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw !== false && $raw !== '') return $raw;
        sleep(2);
    }
    return null;
}

$step = $_GET['step'] ?? '';

// ───────────────────────── Langkah 1: morfologi ─────────────────────────
if ($step === 'morph') {
    header('Content-Type: application/json; charset=utf-8');
    $url = 'https://raw.githubusercontent.com/mustafa0x/quran-morphology/master/quran-morphology.txt';
    $raw = httpGet($url);
    if (!$raw) { echo json_encode(['ok' => false, 'msg' => 'Gagal mengunduh file morfologi. Periksa koneksi internet / allow_url_fopen & openssl di php.ini.']); exit; }

    $map = [];
    foreach (DB::fetchAll('SELECT id, surah_number, ayah_number FROM ayahs') as $r) $map[$r['surah_number'] . ':' . $r['ayah_number']] = (int)$r['id'];
    if (!$map) { echo json_encode(['ok' => false, 'msg' => 'Tabel ayahs kosong. Jalankan import_quran.php dulu.']); exit; }

    $words = []; // "s:a:w" => segmen[]
    foreach (explode("\n", $raw) as $line) {
        $line = rtrim($line, "\r");
        if ($line === '') continue;
        $c = explode("\t", $line);
        if (count($c) < 4) continue;
        $loc = explode(':', $c[0]);
        if (count($loc) < 4) continue;
        $words[$loc[0] . ':' . $loc[1] . ':' . $loc[2]][] = ['form' => $c[1], 'tag' => $c[2], 'feat' => $c[3]];
    }

    DB::connect()->exec('DELETE FROM words');
    $pdo = DB::connect();
    $batch = []; $count = 0; $missing = 0;
    $flush = function () use (&$batch, $pdo) {
        if (!$batch) return;
        $ph = rtrim(str_repeat('(?,?,?,?,?,?,?,?,?,?,?,?,?),', count($batch)), ',');
        $vals = [];
        foreach ($batch as $b) foreach ($b as $v) $vals[] = $v;
        $pdo->prepare("INSERT INTO words (ayah_id,surah_number,ayah_number,position,arabic,root,root_norm,lemma,pos,tense,deriv,vform,features) VALUES $ph")->execute($vals);
        $batch = [];
    };
    $strip = ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا'];

    foreach ($words as $key => $segs) {
        [$s, $a, $w] = array_map('intval', explode(':', $key));
        $ayahId = $map["$s:$a"] ?? null;
        if (!$ayahId) { $missing++; continue; }
        $arabic = ''; foreach ($segs as $sg) $arabic .= $sg['form'];
        // segmen inti (bukan prefiks/sufiks)
        $stem = $segs[0];
        foreach ($segs as $sg) {
            $f = explode('|', $sg['feat']);
            if (!in_array('PREF', $f, true) && !in_array('SUFF', $f, true)) { $stem = $sg; break; }
        }
        $f = explode('|', $stem['feat']);
        $root = ''; $lemma = ''; $tense = ''; $deriv = ''; $vform = null; $keep = [];
        foreach ($f as $x) {
            if (strpos($x, 'ROOT:') === 0) $root = substr($x, 5);
            elseif (strpos($x, 'LEM:') === 0) $lemma = substr($x, 4);
            elseif (in_array($x, ['PERF', 'IMPF', 'IMPV'], true)) { $tense = $x; $keep[] = $x; }
            elseif (in_array($x, ['ACT_PCPL', 'PASS_PCPL', 'VN'], true)) { $deriv = $x; $keep[] = $x; }
            elseif (strpos($x, 'VF:') === 0) $vform = (int)substr($x, 3);
            else $keep[] = $x;
        }
        $batch[] = [$ayahId, $s, $a, $w, $arabic, $root ?: null, $root ? strtr($root, $strip) : null, $lemma ?: null,
                    $stem['tag'], $tense ?: null, $deriv ?: null, $vform, mb_substr(implode('|', $keep), 0, 250)];
        $count++;
        if (count($batch) >= 400) $flush();
    }
    $flush();
    echo json_encode(['ok' => true, 'words' => $count, 'missing_ayahs' => $missing]);
    exit;
}

// ───────────────────────── Langkah 2: arti per kata ─────────────────────────
if ($step === 'trans') {
    header('Content-Type: application/json; charset=utf-8');
    $s = (int)($_GET['s'] ?? 0);
    if ($s < 1 || $s > 114) { echo json_encode(['ok' => false, 'msg' => 'surah?']); exit; }
    $ayahMap = [];
    foreach (DB::fetchAll('SELECT id, ayah_number FROM ayahs WHERE surah_number=?', [$s]) as $r) $ayahMap[(int)$r['ayah_number']] = (int)$r['id'];

    $upd = DB::connect()->prepare('UPDATE words SET transliteration=?, translation_id=?, translation_en=? WHERE ayah_id=? AND position=?');
    $data = []; // ayah => pos => [translit, id, en]
    foreach (['id', 'en'] as $lg) {
        $page = 1;
        do {
            $url = "https://api.quran.com/api/v4/verses/by_chapter/$s?language=$lg&words=true&word_fields=text_uthmani&per_page=50&page=$page";
            $raw = httpGet($url);
            $j = $raw ? json_decode($raw, true) : null;
            if (!$j || !isset($j['verses'])) { echo json_encode(['ok' => false, 'msg' => "Gagal mengambil surah $s ($lg) halaman $page dari api.quran.com"]); exit; }
            foreach ($j['verses'] as $v) {
                $an = (int)($v['verse_number'] ?? 0); $p = 0;
                foreach ($v['words'] as $w) {
                    if (($w['char_type_name'] ?? '') !== 'word') continue;
                    $p++;
                    $data[$an][$p]['t'] = $w['transliteration']['text'] ?? null;
                    $data[$an][$p][$lg] = $w['translation']['text'] ?? null;
                }
            }
            $next = $j['pagination']['next_page'] ?? null;
            $page++;
        } while ($next);
    }
    $n = 0;
    foreach ($data as $an => $ps) {
        if (!isset($ayahMap[$an])) continue;
        foreach ($ps as $p => $d) { $upd->execute([$d['t'] ?? null, $d['id'] ?? null, $d['en'] ?? null, $ayahMap[$an], $p]); $n += $upd->rowCount(); }
    }
    // pemeriksaan keselarasan jumlah kata dengan quran.com
    $mismatch = 0;
    foreach ($data as $an => $ps) {
        if (!isset($ayahMap[$an])) continue;
        $c = (int)DB::fetchColumn('SELECT COUNT(*) FROM words WHERE ayah_id=?', [$ayahMap[$an]]);
        if ($c !== count($ps)) $mismatch++;
    }
    echo json_encode(['ok' => true, 'surah' => $s, 'updated' => $n, 'mismatch_ayahs' => $mismatch]);
    exit;
}

// ───────────────────────── UI ─────────────────────────
$have = 0;
try { $have = (int)DB::fetchColumn('SELECT COUNT(*) FROM words'); } catch (Throwable $e) { $err = $e->getMessage(); }
?>
<!DOCTYPE html><html><head><meta charset="utf-8"><title>Import Data Per Kata</title>
<style>body{font-family:Segoe UI,sans-serif;max-width:760px;margin:2rem auto;padding:0 1rem;color:#222}
button{background:#0D4A3A;color:#E8C875;border:0;padding:.7rem 1.4rem;border-radius:6px;font-size:1rem;cursor:pointer}
#log{background:#111;color:#9f9;padding:1rem;border-radius:6px;font:13px/1.6 monospace;height:300px;overflow:auto;white-space:pre-wrap;margin-top:1rem}
.bar{height:14px;background:#ddd;border-radius:7px;margin-top:1rem;overflow:hidden}.bar i{display:block;height:100%;width:0;background:#C9A84C}</style></head><body>
<h2>📚 Import Data Per Kata</h2>
<p>Baris saat ini di tabel <code>words</code>: <b><?= number_format($have) ?></b><?= isset($err) ? ' — <span style="color:#c00">' . htmlspecialchars($err) . ' (jalankan database_v2.sql dulu)</span>' : '' ?></p>
<p>Langkah 1 mengunduh morfologi (~6 MB) dan mengisi akar kata/bentuk kata. Langkah 2 mengambil arti ID/EN &amp; transliterasi per kata untuk 114 surah (beberapa menit).</p>
<button id="go">▶ Mulai Import</button> <label><input type="checkbox" id="skip1"> lewati langkah 1</label>
<div class="bar"><i id="pb"></i></div><div id="log"></div>
<script>
const KEY='<?= IMPORT_KEY ?>', log=m=>{const l=document.getElementById('log');l.textContent+=m+'\n';l.scrollTop=l.scrollHeight};
async function call(q){const r=await fetch('?key='+KEY+'&'+q);const t=await r.text();try{return JSON.parse(t)}catch(e){return{ok:false,msg:t.slice(0,300)}}}
document.getElementById('go').onclick=async()=>{
  if(!document.getElementById('skip1').checked){log('Langkah 1: morfologi…');const r=await call('step=morph');if(!r.ok){log('✗ '+r.msg);return}log('✓ '+r.words+' kata dimuat (ayat tak cocok: '+r.missing_ayahs+')');}
  let mm=0;
  for(let s=1;s<=114;s++){let r=await call('step=trans&s='+s);if(!r.ok){log('✗ surah '+s+': '+r.msg+' — mencoba lagi');r=await call('step=trans&s='+s);}
    if(r.ok){mm+=r.mismatch_ayahs;log('✓ surah '+s+' ('+r.updated+' kata'+(r.mismatch_ayahs?', '+r.mismatch_ayahs+' ayat beda jumlah kata':'')+')')}else log('✗ surah '+s+' dilewati: '+r.msg);
    document.getElementById('pb').style.width=(s/114*100)+'%'}
  log('SELESAI. Total ayat dengan jumlah kata berbeda dari quran.com: '+mm);
};
</script></body></html>
