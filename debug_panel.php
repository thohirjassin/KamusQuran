<?php
/**
 * debug_panel.php — Halaman diagnosa masalah tafsir/tajwid/asbab
 * Akses: http://localhost/KamusQuran/debug_panel.php
 * HAPUS file ini setelah masalah terselesaikan!
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

// Koneksi DB dengan error handling — tidak crash jika DB bermasalah
$dbError = null;
try {
    $db = DB::connect();
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

if ($dbError) {
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>DB Error</title>
    <style>body{font-family:sans-serif;padding:2rem;background:#fff0f0}
    .err{background:#f8d7da;border:1px solid #f5c6cb;border-radius:8px;padding:1.5rem;color:#721c24}
    code{background:#f0f0f0;padding:.2rem .4rem;border-radius:3px;font-size:.9rem}</style></head><body>
    <h2>❌ Koneksi Database Gagal</h2>
    <div class="err">' . htmlspecialchars($dbError) . '</div>
    <br><p>Periksa konfigurasi di <code>includes/config.php</code>:</p>
    <ul>
      <li>DB_HOST = <code>' . DB_HOST . '</code></li>
      <li>DB_NAME = <code>' . DB_NAME . '</code></li>
      <li>DB_USER = <code>' . DB_USER . '</code></li>
      <li>Pastikan MySQL/MariaDB XAMPP sudah berjalan (cek XAMPP Control Panel)</li>
      <li>Pastikan database <code>' . DB_NAME . '</code> sudah dibuat</li>
    </ul>
    </body></html>';
    exit;
}

// ── Cek jumlah data di setiap tabel ──────────────────────────
$counts = [
    'surahs'         => $db->query('SELECT COUNT(*) FROM surahs')->fetchColumn(),
    'ayahs'          => $db->query('SELECT COUNT(*) FROM ayahs')->fetchColumn(),
    'tafsir'         => $db->query('SELECT COUNT(*) FROM tafsir')->fetchColumn(),
    'tafsir_id'      => $db->query("SELECT COUNT(*) FROM tafsir WHERE language='id'")->fetchColumn(),
    'tafsir_en'      => $db->query("SELECT COUNT(*) FROM tafsir WHERE language='en'")->fetchColumn(),
    'tajwid'         => $db->query('SELECT COUNT(*) FROM tajwid')->fetchColumn(),
    'tajwid_rules'   => $db->query('SELECT COUNT(*) FROM tajwid_rules')->fetchColumn(),
    'asbabun_nuzul'  => $db->query('SELECT COUNT(*) FROM asbabun_nuzul')->fetchColumn(),
];

// ── Ambil 5 ayat pertama ──────────────────────────────────────
$firstAyahs = $db->query('SELECT id, surah_number, ayah_number FROM ayahs ORDER BY surah_number, ayah_number LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);

// ── Cek data untuk ayat pertama ──────────────────────────────
$testAyahId = (int)($_GET['ayah_id'] ?? ($firstAyahs[0]['id'] ?? 1));
$testAyah   = $db->prepare('SELECT * FROM ayahs WHERE id=?');
$testAyah->execute([$testAyahId]);
$ayahRow    = $testAyah->fetch(PDO::FETCH_ASSOC);

$tafsirRows = $db->prepare('SELECT id, source_name, language, LEFT(content,100) as preview FROM tafsir WHERE ayah_id=? LIMIT 10');
$tafsirRows->execute([$testAyahId]);
$tafsirData = $tafsirRows->fetchAll(PDO::FETCH_ASSOC);

$tajwidRows = $db->prepare('SELECT id, position, length, rule_code, rule_name_id, color_hex FROM tajwid WHERE ayah_id=? LIMIT 10');
$tajwidRows->execute([$testAyahId]);
$tajwidData = $tajwidRows->fetchAll(PDO::FETCH_ASSOC);

$asbabRow = $db->prepare('SELECT id, LEFT(content_id,150) as preview_id, source FROM asbabun_nuzul WHERE ayah_id=?');
$asbabRow->execute([$testAyahId]);
$asbabData = $asbabRow->fetch(PDO::FETCH_ASSOC);

// ── Sumber tafsir yang ada ────────────────────────────────────
$sources = $db->query('SELECT source_name, language, COUNT(*) as cnt FROM tafsir GROUP BY source_name, language ORDER BY cnt DESC')->fetchAll(PDO::FETCH_ASSOC);

// ── Cek apakah ayah_id di tafsir cocok dengan ayahs.id ────────
$orphanTafsir = $db->query('SELECT COUNT(*) FROM tafsir t LEFT JOIN ayahs a ON t.ayah_id=a.id WHERE a.id IS NULL')->fetchColumn();
$orphanTajwid = $db->query('SELECT COUNT(*) FROM tajwid t LEFT JOIN ayahs a ON t.ayah_id=a.id WHERE a.id IS NULL')->fetchColumn();
$orphanAsbab  = $db->query('SELECT COUNT(*) FROM asbabun_nuzul an LEFT JOIN ayahs a ON an.ayah_id=a.id WHERE a.id IS NULL')->fetchColumn();

// ── Hitung base URL (pakai __DIR__, tidak bergantung APP_ROOT) ───
$docRoot  = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
$thisDir  = rtrim(str_replace('\\', '/', __DIR__), '/');
$basePath = str_replace($docRoot, '', $thisDir);
$apiUrl   = 'http://' . $_SERVER['HTTP_HOST'] . $basePath . '/api/get_panel.php?ayah_id=' . $testAyahId . '&lang=id';

?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Debug Panel — Kamus Al-Quran</title>
<style>
*{box-sizing:border-box}
body{font-family:'Segoe UI',sans-serif;background:#f0f2f5;margin:0;padding:20px;color:#1a1a2e}
h1{color:#0d4a3a;margin-bottom:.3rem}
h2{color:#155a47;font-size:1rem;margin:1.5rem 0 .5rem;border-bottom:2px solid #c9a84c;padding-bottom:.3rem}
.card{background:white;border-radius:10px;padding:1.25rem;margin-bottom:1rem;box-shadow:0 2px 8px rgba(0,0,0,.08);border:1px solid #e0e7ef}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.75rem;margin-bottom:1rem}
.stat{text-align:center;padding:.75rem;background:#f8fafc;border-radius:8px;border:1px solid #e0e7ef}
.stat-num{font-size:1.8rem;font-weight:700;color:#0d4a3a}
.stat-label{font-size:.75rem;color:#6b7a99;font-weight:600;text-transform:uppercase}
.ok{color:#155724;background:#d4edda;padding:.2rem .6rem;border-radius:4px;font-size:.8rem;font-weight:600}
.warn{color:#856404;background:#fff3cd;padding:.2rem .6rem;border-radius:4px;font-size:.8rem;font-weight:600}
.err{color:#721c24;background:#f8d7da;padding:.2rem .6rem;border-radius:4px;font-size:.8rem;font-weight:600}
table{width:100%;border-collapse:collapse;font-size:.85rem}
th{background:#f0f2f5;padding:.5rem .75rem;text-align:left;font-weight:600;color:#6b7a99;font-size:.75rem;text-transform:uppercase}
td{padding:.5rem .75rem;border-bottom:1px solid #e0e7ef;vertical-align:top}
tr:last-child td{border-bottom:none}
.code{font-family:monospace;background:#f0f2f5;padding:.15rem .4rem;border-radius:3px;font-size:.82rem}
.api-box{background:#1a1a2e;color:#e0e0e0;padding:1rem;border-radius:8px;font-family:monospace;font-size:.8rem;overflow-x:auto;white-space:pre-wrap;max-height:300px;overflow-y:auto}
a.btn{display:inline-block;padding:.4rem .9rem;background:#0d4a3a;color:#c9a84c;border-radius:6px;text-decoration:none;font-weight:600;font-size:.85rem;margin:.25rem}
a.btn:hover{background:#155a47}
select{padding:.4rem .7rem;border:1px solid #d0d7de;border-radius:6px;font-size:.9rem}
</style>
</head>
<body>
<h1>🔍 Debug Panel — Kamus Al-Quran</h1>
<p style="color:#6b7a99;font-size:.88rem">⚠️ Hapus file ini setelah selesai debugging.</p>

<!-- JUMLAH DATA -->
<div class="card">
  <h2>📊 Jumlah Data di Database</h2>
  <div class="grid">
    <?php foreach([
      'Surah'=>$counts['surahs'],'Ayat'=>$counts['ayahs'],
      'Tafsir (ID)'=>$counts['tafsir_id'],'Tafsir (EN)'=>$counts['tafsir_en'],
      'Tajwid'=>$counts['tajwid'],'Kaidah Tajwid'=>$counts['tajwid_rules'],
      'Asbabun Nuzul'=>$counts['asbabun_nuzul'],
    ] as $label=>$val): ?>
    <div class="stat">
      <div class="stat-num" style="color:<?= $val>0?'#0d4a3a':'#c62828' ?>"><?= number_format((int)$val) ?></div>
      <div class="stat-label"><?= $label ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <?php if($counts['tafsir']==0): ?>
  <div class="err">❌ Tabel tafsir KOSONG! Jalankan import_tafsir.php terlebih dahulu.</div>
  <?php elseif($counts['tajwid']==0): ?>
  <div class="warn">⚠️ Tabel tajwid kosong. Jalankan import_tajwid.php.</div>
  <?php else: ?>
  <div class="ok">✅ Data tersedia di database.</div>
  <?php endif; ?>
</div>

<!-- ORPHAN CHECK -->
<div class="card">
  <h2>🔗 Cek Integritas (Orphan Records)</h2>
  <table>
    <tr><th>Tabel</th><th>Orphan (ayah_id tidak cocok)</th><th>Status</th></tr>
    <tr><td>tafsir</td><td><?= $orphanTafsir ?></td><td><?= $orphanTafsir>0?'<span class="err">❌ Ada data orphan!</span>':'<span class="ok">✅ OK</span>' ?></td></tr>
    <tr><td>tajwid</td><td><?= $orphanTajwid ?></td><td><?= $orphanTajwid>0?'<span class="err">❌ Ada data orphan!</span>':'<span class="ok">✅ OK</span>' ?></td></tr>
    <tr><td>asbabun_nuzul</td><td><?= $orphanAsbab ?></td><td><?= $orphanAsbab>0?'<span class="err">❌ Ada data orphan!</span>':'<span class="ok">✅ OK</span>' ?></td></tr>
  </table>
  <?php if($orphanTafsir>0||$orphanTajwid>0||$orphanAsbab>0): ?>
  <div style="margin-top:.75rem" class="err">
    ❌ <strong>Masalah ditemukan!</strong> Data tafsir/tajwid/asbab memakai ayah_id yang tidak ada di tabel ayahs.
    Ini terjadi jika import_tafsir.php / import_asbab.php dijalankan sebelum import_quran.php selesai,
    atau jika tabel ayahs di-truncate lalu diisi ulang sehingga ID berubah.
    <br><br>
    <strong>Solusi:</strong> Hapus semua data tafsir/tajwid/asbab, lalu import ulang setelah ayat sudah terisi.
  </div>
  <a class="btn" href="?fix_orphan=1" onclick="return confirm('Hapus semua data tafsir, tajwid, asbab yang orphan?')">🔧 Hapus Orphan</a>
  <?php endif; ?>
</div>

<!-- TEST AYAT SPESIFIK -->
<div class="card">
  <h2>🔬 Test per Ayat</h2>
  <form method="GET" style="display:flex;gap:.5rem;align-items:center;margin-bottom:1rem;flex-wrap:wrap">
    <label>Pilih Ayat (ID):</label>
    <select name="ayah_id" onchange="this.form.submit()">
      <?php foreach($firstAyahs as $fa): ?>
      <option value="<?= $fa['id'] ?>" <?= $fa['id']==$testAyahId?'selected':'' ?>>
        QS. <?= $fa['surah_number'] ?>:<?= $fa['ayah_number'] ?> (ID: <?= $fa['id'] ?>)
      </option>
      <?php endforeach; ?>
    </select>
    <input type="number" name="ayah_id" value="<?= $testAyahId ?>" style="width:80px;padding:.4rem .7rem;border:1px solid #d0d7de;border-radius:6px" placeholder="ID ayat">
    <button type="submit" style="padding:.4rem .9rem;background:#0d4a3a;color:#c9a84c;border:none;border-radius:6px;cursor:pointer;font-weight:600">Cek</button>
  </form>

  <?php if($ayahRow): ?>
  <table style="margin-bottom:1rem">
    <tr><th>Field</th><th>Nilai</th></tr>
    <tr><td>ayahs.id</td><td><span class="code"><?= $ayahRow['id'] ?></span></td></tr>
    <tr><td>surah_number : ayah_number</td><td><strong><?= $ayahRow['surah_number'] ?>:<?= $ayahRow['ayah_number'] ?></strong></td></tr>
    <tr><td>arabic_text (50 char)</td><td style="font-family:'Amiri',serif;font-size:1.1rem;direction:rtl"><?= e(mb_substr($ayahRow['arabic_text'],0,50)) ?></td></tr>
    <tr><td>translation_id (50 char)</td><td><?= e(mb_substr($ayahRow['translation_id'],0,80)) ?></td></tr>
  </table>
  <?php else: ?>
  <div class="err">❌ Ayat dengan ID <?= $testAyahId ?> tidak ditemukan!</div>
  <?php endif; ?>

  <!-- Tafsir -->
  <h2>📖 Tafsir untuk ayah_id = <?= $testAyahId ?></h2>
  <?php if(count($tafsirData)>0): ?>
  <div class="ok">✅ Ditemukan <?= count($tafsirData) ?> baris tafsir</div>
  <table>
    <tr><th>ID</th><th>source_name</th><th>language</th><th>preview</th></tr>
    <?php foreach($tafsirData as $t): ?>
    <tr>
      <td><?= $t['id'] ?></td>
      <td><?= e($t['source_name']) ?></td>
      <td><span class="code"><?= $t['language'] ?></span></td>
      <td style="max-width:300px"><?= e($t['preview']) ?>...</td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php else: ?>
  <div class="err">❌ Tidak ada tafsir untuk ayah_id = <?= $testAyahId ?></div>
  <div style="margin-top:.5rem;font-size:.85rem;color:#6b7a99">
    Total tafsir di DB: <?= $counts['tafsir'] ?>. Coba cek apakah ayah_id cocok dengan tabel tafsir:
    <br><span class="code">SELECT * FROM tafsir LIMIT 5;</span> — lihat kolom ayah_id-nya.
  </div>
  <?php endif; ?>

  <!-- Tajwid -->
  <h2>🎨 Tajwid untuk ayah_id = <?= $testAyahId ?></h2>
  <?php if(count($tajwidData)>0): ?>
  <div class="ok">✅ Ditemukan <?= count($tajwidData) ?> penanda tajwid</div>
  <table>
    <tr><th>pos</th><th>len</th><th>rule_code</th><th>rule_name_id</th><th>color</th></tr>
    <?php foreach($tajwidData as $t): ?>
    <tr>
      <td><?= $t['position'] ?></td>
      <td><?= $t['length'] ?></td>
      <td><span class="code"><?= e($t['rule_code']) ?></span></td>
      <td><?= e($t['rule_name_id']) ?></td>
      <td><div style="width:20px;height:20px;background:<?= e($t['color_hex']) ?>;border-radius:50%;display:inline-block;border:1px solid #ddd"></div></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php else: ?>
  <div class="warn">⚠️ Tidak ada tajwid untuk ayah_id = <?= $testAyahId ?></div>
  <?php endif; ?>

  <!-- Asbab -->
  <h2>📜 Asbabun Nuzul untuk ayah_id = <?= $testAyahId ?></h2>
  <?php if($asbabData): ?>
  <div class="ok">✅ Ditemukan asbabun nuzul</div>
  <table>
    <tr><th>Field</th><th>Nilai</th></tr>
    <tr><td>id</td><td><?= $asbabData['id'] ?></td></tr>
    <tr><td>source</td><td><?= e($asbabData['source']) ?></td></tr>
    <tr><td>content_id (150 char)</td><td><?= e($asbabData['preview_id']) ?>...</td></tr>
  </table>
  <?php else: ?>
  <div style="color:#6b7a99;font-size:.85rem">ℹ️ Tidak ada asbabun nuzul untuk ayat ini (normal — tidak semua ayat punya).</div>
  <?php endif; ?>
</div>

<!-- SUMBER TAFSIR -->
<?php if(count($sources)>0): ?>
<div class="card">
  <h2>📚 Sumber Tafsir yang Tersedia</h2>
  <table>
    <tr><th>Sumber</th><th>Bahasa</th><th>Jumlah Ayat</th></tr>
    <?php foreach($sources as $s): ?>
    <tr>
      <td><?= e($s['source_name']) ?></td>
      <td><span class="code"><?= $s['language'] ?></span></td>
      <td><?= number_format($s['cnt']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php endif; ?>

<!-- TEST API LANGSUNG -->
<div class="card">
  <h2>🌐 Test API get_panel.php Langsung</h2>
  <p style="font-size:.85rem;color:#6b7a99">URL yang akan dipanggil JS:</p>
  <div class="code" style="padding:.5rem;margin-bottom:.75rem;word-break:break-all"><?= htmlspecialchars($apiUrl) ?></div>
  <a class="btn" href="<?= htmlspecialchars($apiUrl) ?>" target="_blank">🔗 Buka API di Tab Baru</a>
  <a class="btn" href="<?= htmlspecialchars(str_replace('lang=id','lang=en',$apiUrl)) ?>" target="_blank">🔗 Buka API (EN)</a>

  <div id="api-result" style="margin-top:1rem">
    <div class="api-box" id="api-box">Klik tombol "Test API" untuk melihat response...</div>
  </div>
  <br>
  <button onclick="testApi()" style="padding:.5rem 1rem;background:#0d4a3a;color:#c9a84c;border:none;border-radius:6px;cursor:pointer;font-weight:600;font-size:.9rem">
    ▶ Test API Sekarang
  </button>

  <script>
  async function testApi() {
    const box = document.getElementById('api-box');
    box.textContent = 'Mengambil data...';
    try {
      const res  = await fetch('<?= htmlspecialchars($apiUrl) ?>');
      const text = await res.text();
      try {
        const json = JSON.parse(text);
        box.textContent = JSON.stringify(json, null, 2);
        // Tampilkan hasil analisis
        const tafsirCount = json.tafsir ? json.tafsir.length : 0;
        const tajwidCount = json.tajwid ? json.tajwid.length : 0;
        const hasAsbab    = json.asbab  ? 'Ya' : 'Tidak';
        document.getElementById('api-result').insertAdjacentHTML('afterbegin',
          `<div style="margin-bottom:.5rem">
            ${tafsirCount>0?'<span class="ok">✅ Tafsir: '+tafsirCount+' data</span>':'<span class="err">❌ Tafsir: kosong</span>'}
            &nbsp;
            ${tajwidCount>0?'<span class="ok">✅ Tajwid: '+tajwidCount+' data</span>':'<span class="warn">⚠️ Tajwid: kosong</span>'}
            &nbsp;
            <span class="${hasAsbab==='Ya'?'ok':'warn'}">${hasAsbab==='Ya'?'✅':'ℹ️'} Asbab: ${hasAsbab}</span>
          </div>`
        );
      } catch(e) {
        box.textContent = 'Response bukan JSON:\n' + text;
      }
    } catch(e) {
      box.textContent = 'GAGAL fetch: ' + e.message + '\nPastikan XAMPP Apache berjalan.';
    }
  }
  </script>
</div>

<!-- SOLUSI CEPAT -->
<div class="card" style="background:#fff8e1;border-color:#ffc107">
  <h2 style="color:#856404">⚡ Solusi Berdasarkan Kondisi</h2>
  <div style="font-size:.9rem;line-height:2">
    <strong>Jika tafsir/tajwid/asbab = 0 di database:</strong><br>
    → Jalankan ulang script import yang belum dijalankan.<br><br>
    <strong>Jika ada Orphan Records:</strong><br>
    → Tabel ayahs di-truncate setelah import. Semua data tafsir/tajwid/asbab jadi orphan.<br>
    → Solusi: Hapus tafsir, tajwid, asbab → import ulang dalam urutan yang benar.<br><br>
    <strong>Jika API mengembalikan data tapi tidak tampil:</strong><br>
    → Cek Console browser (F12 → Console) untuk error JavaScript.<br>
    → Pastikan file <code>assets/js/app.js</code> terbaru sudah diupload.<br><br>
    <strong>Jika API gagal (HTTP error):</strong><br>
    → Pastikan <code>api/get_panel.php</code> ada dan bisa diakses.<br>
    → Cek error_log XAMPP di <code>C:\xampp\apache\logs\error.log</code>
  </div>
  <br>
  <strong>Perintah SQL untuk cek sample tafsir:</strong>
  <div class="code" style="padding:.5rem;margin-top:.3rem">
    SELECT t.id, t.ayah_id, a.surah_number, a.ayah_number, t.source_name, t.language, LEFT(t.content,50)<br>
    FROM tafsir t JOIN ayahs a ON t.ayah_id=a.id LIMIT 10;
  </div>
</div>

<?php
// Handle fix_orphan
if (isset($_GET['fix_orphan'])) {
    $db->exec('DELETE t FROM tafsir t LEFT JOIN ayahs a ON t.ayah_id=a.id WHERE a.id IS NULL');
    $db->exec('DELETE t FROM tajwid t LEFT JOIN ayahs a ON t.ayah_id=a.id WHERE a.id IS NULL');
    $db->exec('DELETE an FROM asbabun_nuzul an LEFT JOIN ayahs a ON an.ayah_id=a.id WHERE a.id IS NULL');
    echo '<div class="card ok" style="padding:1rem">✅ Orphan records berhasil dihapus. <a href="debug_panel.php">Refresh</a></div>';
}

?>

</body>
</html>
