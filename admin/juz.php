<?php
$pageTitle = 'Kelola Juz';
require_once __DIR__ . '/includes/header.php';

$action  = $_GET['action'] ?? 'list';
$id      = (int)($_GET['id'] ?? 0);
$message = '';
$msgType = 'success';

// ── POST ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'number'      => (int)$_POST['number'],
        'surah_start' => (int)$_POST['surah_start'],
        'ayah_start'  => (int)$_POST['ayah_start'],
        'surah_end'   => (int)$_POST['surah_end'],
        'ayah_end'    => (int)$_POST['ayah_end'],
    ];
    try {
        if (!empty($_POST['id'])) {
            DB::query('UPDATE juz SET number=?,surah_start=?,ayah_start=?,surah_end=?,ayah_end=? WHERE id=?',
                [...array_values($data),(int)$_POST['id']]);
            $message = '✅ Data Juz diperbarui.';
        } else {
            DB::query('INSERT INTO juz (number,surah_start,ayah_start,surah_end,ayah_end) VALUES (?,?,?,?,?)',
                array_values($data));
            $message = '✅ Data Juz ditambahkan.';
        }
        $action = 'list';
    } catch (Exception $e) { $message = '❌ '.$e->getMessage(); $msgType='danger'; }
}

if ($action === 'delete' && $id > 0) {
    try { DB::query('DELETE FROM juz WHERE id=?', [$id]); $message = '✅ Juz dihapus.'; }
    catch (Exception $e) { $message = '❌ '.$e->getMessage(); $msgType='danger'; }
    $action = 'list';
}

$editRow = null;
if ($action === 'edit' && $id > 0) {
    $editRow = DB::fetchOne('SELECT * FROM juz WHERE id=?', [$id]);
    if (!$editRow) $action = 'list';
}

$rows = DB::fetchAll('SELECT j.*,
    (SELECT COUNT(*) FROM ayahs WHERE juz_number=j.number) as ayah_count
    FROM juz j ORDER BY j.number');
$surahList = DB::fetchAll('SELECT number, name_latin FROM surahs ORDER BY number');
?>

<?php if ($message): ?><div class="alert alert-<?= $msgType ?>"><?= e($message) ?></div><?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card">
  <div class="card-head">
    <span class="card-title"><?= $action==='edit' ? '✏️ Edit Juz' : '➕ Tambah Juz' ?></span>
    <a href="juz.php" class="btn btn-secondary btn-sm">← Kembali</a>
  </div>
  <div class="card-body">
    <form method="POST">
      <?php if ($editRow): ?><input type="hidden" name="id" value="<?= $editRow['id'] ?>"><?php endif; ?>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nomor Juz *</label>
          <input type="number" name="number" class="form-control" min="1" max="30" required
            value="<?= e($editRow['number'] ?? '') ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Surah Awal *</label>
          <select name="surah_start" class="form-control" required>
            <?php foreach ($surahList as $s): ?>
            <option value="<?= $s['number'] ?>" <?= ($editRow['surah_start']??'') == $s['number'] ? 'selected':'' ?>>
              <?= $s['number'] ?>. <?= e($s['name_latin']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Nomor Ayat Awal *</label>
          <input type="number" name="ayah_start" class="form-control" min="1" required
            value="<?= e($editRow['ayah_start'] ?? '') ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Surah Akhir *</label>
          <select name="surah_end" class="form-control" required>
            <?php foreach ($surahList as $s): ?>
            <option value="<?= $s['number'] ?>" <?= ($editRow['surah_end']??'') == $s['number'] ? 'selected':'' ?>>
              <?= $s['number'] ?>. <?= e($s['name_latin']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Nomor Ayat Akhir *</label>
          <input type="number" name="ayah_end" class="form-control" min="1" required
            value="<?= e($editRow['ayah_end'] ?? '') ?>">
        </div>
      </div>
      <button type="submit" class="btn btn-primary">💾 Simpan</button>
      <a href="juz.php" class="btn btn-secondary">Batal</a>
    </form>
  </div>
</div>

<?php else: ?>
<div class="card">
  <div class="card-head">
    <span class="card-title">🗂️ Data Juz Al-Quran (<?= count($rows) ?>/30)</span>
    <a href="juz.php?action=add" class="btn btn-primary btn-sm">➕ Tambah Juz</a>
  </div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead>
        <tr><th>Juz</th><th>Awal</th><th>Akhir</th><th>Jumlah Ayat (DB)</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td>
            <div style="width:36px;height:36px;background:var(--admin-accent);color:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.9rem">
              <?= $r['number'] ?>
            </div>
          </td>
          <td>Q.S. <strong><?= $r['surah_start'] ?></strong>:<strong><?= $r['ayah_start'] ?></strong></td>
          <td>Q.S. <strong><?= $r['surah_end'] ?></strong>:<strong><?= $r['ayah_end'] ?></strong></td>
          <td>
            <span class="badge <?= $r['ayah_count'] > 0 ? 'badge-success' : 'badge-danger' ?>">
              <?= $r['ayah_count'] ?> ayat
            </span>
          </td>
          <td style="white-space:nowrap">
            <a href="../juz.php?j=<?= $r['number'] ?>" class="btn btn-info btn-sm" target="_blank" title="Lihat di website">👁️</a>
            <a href="juz.php?action=edit&id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm">✏️</a>
            <button class="btn btn-danger btn-sm"
              onclick="if(confirm('Hapus data Juz <?= $r['number'] ?>?')) location.href='juz.php?action=delete&id=<?= $r['id'] ?>'">🗑️</button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?>
        <tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--admin-muted)">Belum ada data juz</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Info Card -->
<div class="card" style="margin-top:1.5rem">
  <div class="card-head"><span class="card-title">ℹ️ Ringkasan per Juz</span></div>
  <div class="card-body">
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(90px,1fr));gap:.5rem">
      <?php for ($j=1;$j<=30;$j++):
        $exists = false;
        $count  = 0;
        foreach ($rows as $r) {
            if ($r['number'] == $j) { $exists = true; $count = $r['ayah_count']; break; }
        }
      ?>
      <div style="text-align:center;padding:.6rem .3rem;background:<?= $exists ? ($count>0?'#E8F5E9':'#FFF3E0') : '#FFEBEE' ?>;
           border-radius:8px;border:1px solid <?= $exists ? ($count>0?'#A5D6A7':'#FFCC80') : '#EF9A9A' ?>">
        <div style="font-weight:700;font-size:1rem;color:<?= $exists ? ($count>0?'#2E7D32':'#E65100') : '#C62828' ?>"><?= $j ?></div>
        <div style="font-size:.68rem;color:var(--admin-muted)"><?= $exists ? ($count>0?"$count ayat":'terdaftar') : 'kosong' ?></div>
      </div>
      <?php endfor; ?>
    </div>
    <div style="display:flex;gap:1rem;margin-top:1rem;font-size:.82rem;color:var(--admin-muted)">
      <span style="display:flex;align-items:center;gap:.4rem"><span style="width:12px;height:12px;background:#E8F5E9;border:1px solid #A5D6A7;border-radius:2px;display:inline-block"></span>Ada ayat</span>
      <span style="display:flex;align-items:center;gap:.4rem"><span style="width:12px;height:12px;background:#FFF3E0;border:1px solid #FFCC80;border-radius:2px;display:inline-block"></span>Terdaftar, tanpa ayat</span>
      <span style="display:flex;align-items:center;gap:.4rem"><span style="width:12px;height:12px;background:#FFEBEE;border:1px solid #EF9A9A;border-radius:2px;display:inline-block"></span>Belum terdaftar</span>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
