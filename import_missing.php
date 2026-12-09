<?php
/**
 * IMPORT SURAH YANG BELUM LENGKAP — Kamus Al-Quran
 * ------------------------------------------------------------
 * Memeriksa 114 surah, lalu mengimpor HANYA surah yang belum ada / ayatnya kurang,
 * satu per satu (aman untuk koneksi lambat, bisa diulang sampai lengkap).
 * Sumber: api.alquran.cloud (Arab Utsmani, terjemahan ID & EN, transliterasi Latin).
 * Audio per ayat: diperiksa ketersediaannya di everyayah.com (pemutar memakai URL yang sama).
 *
 * Buka: http://localhost/KamusQuran/import_missing.php?key=missing_import_2024
 */
define('IMPORT_KEY', 'missing_import_2024');
set_time_limit(0);
ini_set('memory_limit', '512M');
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/quran_meta.php';

if (($_GET['key'] ?? '') !== IMPORT_KEY) { http_response_code(403); die('<h2>403</h2><p>Tambahkan <code>?key=' . IMPORT_KEY . '</code></p>'); }

$API_BASE = getenv('QURAN_API_BASE') ?: 'https://api.alquran.cloud/v1';
$AUDIO_QARI = 'Alafasy_128kbps';

function apiGet(string $url, int $retries = 3): ?array {
    for ($i = 0; $i < $retries; $i++) {
        $ctx = stream_context_create(['http' => ['timeout' => 40, 'ignore_errors' => true, 'header' => "Accept: application/json\r\nUser-Agent: KamusQuran/1.0\r\n"],
                                      'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw !== false) { $j = json_decode($raw, true); if (is_array($j) && ($j['code'] ?? 0) == 200) return $j; }
        if ($i < $retries - 1) sleep(2);
    }
    return null;
}
function stripHarakat(string $t): string {
    return preg_replace('/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06DC}\x{06DF}-\x{06E4}\x{06E7}\x{06E8}\x{06EA}-\x{06ED}]/u', '', $t);
}
/** Ayat 1 dari API sering berawalan basmalah; buang agar sama dengan teks ayat sebenarnya. */
function stripBasmalah(string $text, int $s, int $a): string {
    if ($a !== 1 || $s === 1 || $s === 9) return $text;
    $tok = preg_split('/\s+/u', trim($text));
    if (count($tok) <= 4) return $text;
    $norm = strtr(stripHarakat(implode(' ', array_slice($tok, 0, 4))), ['ٱ' => 'ا']);
    return $norm === 'بسم الله الرحمن الرحيم' ? implode(' ', array_slice($tok, 4)) : $text;
}
function audioCheck(string $qari, int $s, int $a): bool {
    $url = sprintf('https://everyayah.com/data/%s/%03d%03d.mp3', $qari, $s, $a);
    $ctx = stream_context_create(['http' => ['method' => 'HEAD', 'timeout' => 10, 'ignore_errors' => true], 'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
    $h = @get_headers($url, false, $ctx);
    return $h && strpos($h[0], '200') !== false;
}

$pdo = DB::connect();

/** Pastikan 114 surah & 30 juz ada di tabel. */
function ensureMeta(PDO $pdo, array $SURAH_DATA, array $JUZ_DATA): void {
    $st = $pdo->prepare('INSERT INTO surahs (number,name_arabic,name_latin,name_id,name_en,revelation,juz_start,total_ayahs) VALUES (?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE name_arabic=VALUES(name_arabic),name_latin=VALUES(name_latin),name_id=VALUES(name_id),name_en=VALUES(name_en),
        revelation=VALUES(revelation),juz_start=VALUES(juz_start),total_ayahs=VALUES(total_ayahs)');
    foreach ($SURAH_DATA as $n => $d) $st->execute([$n, $d[0], $d[1], $d[2], $d[3], $d[4], $d[5], $d[6]]);
    $sj = $pdo->prepare('INSERT INTO juz (number,surah_start,ayah_start,surah_end,ayah_end) VALUES (?,?,?,?,?)
        ON DUPLICATE KEY UPDATE surah_start=VALUES(surah_start),ayah_start=VALUES(ayah_start),surah_end=VALUES(surah_end),ayah_end=VALUES(ayah_end)');
    foreach ($JUZ_DATA as $n => $d) $sj->execute([$n, $d[0], $d[1], $d[2], $d[3]]);
}

function statusRows(PDO $pdo, array $SURAH_DATA): array {
    $have = [];
    foreach ($pdo->query('SELECT surah_number, COUNT(*) c FROM ayahs GROUP BY surah_number')->fetchAll(PDO::FETCH_ASSOC) as $r) $have[(int)$r['surah_number']] = (int)$r['c'];
    $empty = [];
    foreach ($pdo->query("SELECT surah_number, SUM(translation_id IS NULL OR translation_id='') ti, SUM(translation_en IS NULL OR translation_en='') te
                          FROM ayahs GROUP BY surah_number")->fetchAll(PDO::FETCH_ASSOC) as $r) $empty[(int)$r['surah_number']] = (int)$r['ti'] + (int)$r['te'];
    $rows = [];
    foreach ($SURAH_DATA as $n => $d) {
        $c = $have[$n] ?? 0;
        $rows[] = ['number' => $n, 'name' => $d[1], 'expected' => $d[6], 'have' => $c, 'blank_trans' => $empty[$n] ?? 0,
                   'complete' => $c === $d[6] && ($empty[$n] ?? 0) === 0];
    }
    return $rows;
}

$step = $_GET['step'] ?? '';

if ($step === 'status') {
    header('Content-Type: application/json; charset=utf-8');
    try { ensureMeta($pdo, $SURAH_DATA, $JUZ_DATA); echo json_encode(['ok' => true, 'rows' => statusRows($pdo, $SURAH_DATA)]); }
    catch (Throwable $e) { echo json_encode(['ok' => false, 'msg' => $e->getMessage()]); }
    exit;
}

if ($step === 'surah') {
    header('Content-Type: application/json; charset=utf-8');
    $s = (int)($_GET['s'] ?? 0);
    if ($s < 1 || $s > 114) { echo json_encode(['ok' => false, 'msg' => 'Nomor surah tidak valid']); exit; }
    try {
        ensureMeta($pdo, $SURAH_DATA, $JUZ_DATA);
        $surahId = (int)$pdo->query("SELECT id FROM surahs WHERE number=$s")->fetchColumn();
        $res = apiGet("$API_BASE/surah/$s/editions/quran-uthmani,id.indonesian,en.asad,en.transliteration");
        $eds = [];
        if ($res && isset($res['data']) && is_array($res['data'])) {
            foreach ($res['data'] as $e) $eds[$e['edition']['identifier'] ?? ''] = $e;
        }
        // fallback per edisi bila ada yang gagal
        $fallback = ['quran-uthmani' => ['quran-simple'], 'id.indonesian' => ['id.muntakhab'], 'en.asad' => ['en.sahih'], 'en.transliteration' => []];
        foreach ($fallback as $id => $alts) {
            if (isset($eds[$id])) continue;
            foreach (array_merge([$id], $alts) as $try) {
                $r = apiGet("$API_BASE/surah/$s/$try");
                if ($r && isset($r['data']['ayahs'])) { $eds[$id] = $r['data']; break; }
            }
        }
        if (!isset($eds['quran-uthmani'])) { echo json_encode(['ok' => false, 'msg' => "Gagal mengambil teks Arab surah $s (periksa internet)."]); exit; }

        $idx = function (string $id) use ($eds): array {
            $m = [];
            foreach (($eds[$id]['ayahs'] ?? []) as $a) $m[(int)$a['numberInSurah']] = $a['text'];
            return $m;
        };
        $tId = $idx('id.indonesian'); $tEn = $idx('en.asad'); $tTr = $idx('en.transliteration');

        $st = $pdo->prepare('INSERT INTO ayahs (surah_id,surah_number,ayah_number,juz_number,page,arabic_text,arabic_clean,transliteration,translation_id,translation_en)
            VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE
            arabic_text=VALUES(arabic_text),arabic_clean=VALUES(arabic_clean),
            transliteration=COALESCE(VALUES(transliteration),transliteration),
            translation_id=IF(VALUES(translation_id)<>\'\',VALUES(translation_id),translation_id),
            translation_en=IF(VALUES(translation_en)<>\'\',VALUES(translation_en),translation_en),
            juz_number=VALUES(juz_number),page=VALUES(page)');
        $pdo->beginTransaction();
        $n = 0;
        foreach ($eds['quran-uthmani']['ayahs'] as $a) {
            $an = (int)$a['numberInSurah'];
            $ar = stripBasmalah($a['text'], $s, $an);
            $st->execute([$surahId, $s, $an, getJuzForAyah($s, $an, $JUZ_DATA), (int)($a['page'] ?? 0) ?: null,
                          $ar, stripHarakat($ar), $tTr[$an] ?? null, $tId[$an] ?? '', $tEn[$an] ?? '']);
            $n++;
        }
        $pdo->commit();
        $expected = $SURAH_DATA[$s][6];
        $audio = audioCheck($AUDIO_QARI, $s, 1) && audioCheck($AUDIO_QARI, $s, $expected);
        echo json_encode(['ok' => true, 'surah' => $s, 'ayahs' => $n, 'expected' => $expected, 'audio' => $audio,
                          'missing_translit' => empty($tTr), 'missing_id' => empty($tId), 'missing_en' => empty($tEn)]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
    }
    exit;
}

// ───────── UI ─────────
?>
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Import Surah yang Belum Lengkap</title>
<style>
body{font-family:Segoe UI,sans-serif;max-width:900px;margin:1.5rem auto;padding:0 1rem;color:#222;background:#f4f6f8}
h1{color:#0D4A3A;font-size:1.4rem}.box{background:#fff;border:1px solid #dde;border-radius:10px;padding:1rem 1.2rem;margin-bottom:1rem}
button{background:#0D4A3A;color:#E8C875;border:0;padding:.65rem 1.2rem;border-radius:6px;font-size:.95rem;cursor:pointer;margin-right:.4rem}
button:disabled{opacity:.5}.bar{height:14px;background:#ddd;border-radius:7px;overflow:hidden;margin:.8rem 0}.bar i{display:block;height:100%;width:0;background:#C9A84C;transition:width .3s}
table{border-collapse:collapse;width:100%;font-size:.85rem}td,th{border-bottom:1px solid #eee;padding:.3rem .5rem;text-align:left}
.ok{color:#1b7a3a}.bad{color:#c62828;font-weight:600}.warn{color:#b26a00}
#log{background:#111;color:#9f9;padding:.8rem;border-radius:6px;font:12px/1.6 monospace;height:200px;overflow:auto;white-space:pre-wrap}
</style></head><body>
<h1>☪ Import Surah yang Belum Lengkap</h1>
<div class="box">
  <p id="sum">Memeriksa database…</p>
  <div class="bar"><i id="pb"></i></div>
  <button id="go" disabled>▶ Impor surah yang belum lengkap</button>
  <label><input type="checkbox" id="force"> paksa impor ulang semua 114 surah</label>
  <div id="log" style="margin-top:.8rem"></div>
</div>
<div class="box"><table><thead><tr><th>#</th><th>Surah</th><th>Ayat (ada/seharusnya)</th><th>Terjemah kosong</th><th>Status</th><th>Audio</th></tr></thead><tbody id="tb"></tbody></table></div>
<p style="font-size:.85rem;color:#555">Setelah selesai, jalankan <code>import_words.php</code> (data per kata), <code>import_tafsir.php</code>, <code>import_tajwid.php</code>, dan <code>import_asbab.php</code> agar surah baru ikut memiliki tafsir/tajwid/asbabun nuzul/per-kata.
Audio per ayat otomatis tersedia di pemutar murottal begitu ayatnya ada di database.</p>
<script>
const KEY='<?= IMPORT_KEY ?>', $=id=>document.getElementById(id), log=m=>{$('log').textContent+=m+'\n';$('log').scrollTop=1e9};
let rows=[];
async function call(q){const r=await fetch('?key='+KEY+'&'+q);const t=await r.text();try{return JSON.parse(t)}catch(e){return{ok:false,msg:t.slice(0,300)}}}
function render(){
  $('tb').innerHTML=rows.map(r=>`<tr id="r${r.number}"><td>${r.number}</td><td>${r.name}</td><td>${r.have}/${r.expected}</td><td>${r.blank_trans}</td>
   <td class="${r.complete?'ok':'bad'}">${r.complete?'✓ lengkap':(r.have===0?'✗ belum ada':'✗ kurang / terjemah kosong')}</td><td class="aud">${r.audio===undefined?'—':(r.audio?'<span class=ok>✓</span>':'<span class=warn>?</span>')}</td></tr>`).join('');
  const bad=rows.filter(r=>!r.complete).length;
  $('sum').innerHTML=`Surah lengkap: <b>${114-bad}</b> / 114 &nbsp;•&nbsp; Ayat tersimpan: <b>${rows.reduce((a,r)=>a+r.have,0)}</b> / 6236 &nbsp;•&nbsp; Perlu diimpor: <b>${bad}</b> surah`;
  $('go').disabled=false;
}
async function refresh(){const r=await call('step=status');if(!r.ok){$('sum').textContent='Gagal: '+r.msg;return}rows=r.rows;render()}
$('go').onclick=async()=>{
  $('go').disabled=true;
  const todo=rows.filter(r=>$('force').checked||!r.complete).map(r=>r.number);
  if(!todo.length){log('Semua surah sudah lengkap 🎉');$('go').disabled=false;return}
  let done=0;
  for(const s of todo){
    let r=await call('step=surah&s='+s); if(!r.ok){log('✗ surah '+s+': '+r.msg+' — mencoba lagi');r=await call('step=surah&s='+s)}
    if(r.ok){log('✓ surah '+s+': '+r.ayahs+'/'+r.expected+' ayat'+(r.audio?' • audio OK':' • audio belum terverifikasi')+(r.missing_id?' • terjemah ID kosong':'')+(r.missing_en?' • terjemah EN kosong':''));
      const row=rows.find(x=>x.number===s); if(row) row.audio=r.audio;}
    else log('✗ surah '+s+' dilewati: '+r.msg);
    $('pb').style.width=(++done/todo.length*100)+'%';
  }
  const aud=rows.reduce((m,r)=>({...m,[r.number]:r.audio}),{});
  await refresh(); rows.forEach(r=>r.audio=aud[r.number]); render();
  log('SELESAI. Jika masih ada yang merah, klik tombol lagi (aman diulang).');
};
refresh();
</script></body></html>
