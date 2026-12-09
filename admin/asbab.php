<?php
$pageTitle = 'Asbabun Nuzul';
require_once __DIR__ . '/includes/header.php';

$action     = $_GET['action'] ?? 'list';
$id         = (int)($_GET['id'] ?? 0);
$ayahFilter = (int)($_GET['ayah'] ?? 0);
$message    = '';
$msgType    = 'success';

$ayahInfo    = $ayahFilter ? DB::fetchOne(
    'SELECT a.*, s.name_latin FROM ayahs a JOIN surahs s ON a.surah_id=s.id WHERE a.id=?', [$ayahFilter]) : null;
$ayahOptions = DB::fetchAll('SELECT a.id, a.surah_number, a.ayah_number, s.name_latin
    FROM ayahs a JOIN surahs s ON a.surah_id=s.id ORDER BY a.surah_number, a.ayah_number LIMIT 500');

// ── POST ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'ayah_id'    => (int)$_POST['ayah_id'],
        'content_id' => trim($_POST['content_id']),
        'content_en' => trim($_POST['content_en']),
        'source'     => trim($_POST['source']),
    ];
    try {
        if (!empty($_POST['id'])) {
            DB::query('UPDATE asbabun_nuzul SET ayah_id=?,content_id=?,content_en=?,source=?,updated_at=NOW() WHERE id=?',
                [...array_values($data),(int)$_POST['id']]);
            $message = '✅ Asbabun Nuzul diperbarui.';
        } else {
            // Cek duplikat
            $exists = DB::fetchOne('SELECT id FROM asbabun_nuzul WHERE ayah_id=?', [$data['ayah_id']]);
            if ($exists) {
                $message = '⚠️ Ayat ini sudah memiliki Asbabun Nuzul. Silakan edit yang sudah ada.';
                $msgType = 'warning';
                $action  = 'add';
            } else {
                DB::query('INSERT INTO asbabun_nuzul (ayah_id,content_id,content_en,source) VALUES (?,?,?,?)',
                    array_values($data));
                $message = '✅ Asbabun Nuzul ditambahkan.';
                $action  = 'list';
            }
        }
        if ($action !== 'add') $action = 'list';
    } catch (Exception $e) { $message = '❌ '.$e->getMessage(); $msgType='danger'; }
}

// ── DELETE ────────────────────────────────────────────────────
if ($action === 'delete' && $id > 0) {
    try { DB::query('DELETE FROM asbabun_nuzul WHERE id=?', [$id]); $message = '✅ Data dihapus.'; }
    catch (Exception $e) { $message = '❌ '.$e->getMessage(); $msgType='danger'; }
    $action = 'list';
}

// ── EDIT FETCH ────────────────────────────────────────────────
$editRow = null;
if ($action === 'edit' && $id > 0) {
    $editRow = DB::fetchOne('SELECT an.*, a.surah_number, a.ayah_number, s.name_latin
        FROM asbabun_nuzul an JOIN ayahs a ON an.ayah_id=a.id JOIN surahs s ON a.surah_id=s.id
        WHERE an.id=?', [$id]);
    if (!$editRow) $action = 'list';
}

// ── LIST ──────────────────────────────────────────────────────
$search = trim($_GET['q'] ?? '');
$page   = max(1,(int)($_GET['page']??1));
$limit  = 15; $offset = ($page-1)*$limit;
$conds  = []; $params = [];
if ($ayahFilter) { $conds[] = 'an.ayah_id=?'; $params[] = $ayahFilter; }
if ($search)     { $conds[] = '(an.content_id LIKE ? OR an.content_en LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
$where  = $conds ? 'WHERE '.implode(' AND ',$conds) : '';
$total  = (int)DB::fetchColumn("SELECT COUNT(*) FROM asbabun_nuzul an $where", $params);
$rows   = DB::fetchAll("SELECT an.*, a.surah_number, a.ayah_number, s.name_latin
    FROM asbabun_nuzul an JOIN ayahs a ON an.ayah_id=a.id JOIN surahs s ON a.surah_id=s.id
    $where ORDER BY a.surah_number, a.ayah_number LIMIT $limit OFFSET $offset", $params);
$pages  = max(1,ceil($total/$limit));
?>

<?php if ($message): ?><div class="alert alert-<?= $msgType ?>"><?= e($message) ?></div><?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- ══════════ FORM ══════════ -->
<div class="card">
  <div class="card-head">
    <span class="card-title"><?= $action==='edit' ? '✏️ Edit Asbabun Nuzul' : '➕ Tambah Asbabun Nuzul' ?></span>
    <a href="asbab.php<?= $ayahFilter ? '?ayah='.$ayahFilter : '' ?>" class="btn btn-secondary btn-sm">← Kembali</a>
  </div>
  <div class="card-body">
    <?php if ($editRow): ?>
    <div class="alert alert-warning" style="margin-bottom:1rem">
      📖 Ayat: <strong><?= e($editRow['name_latin']) ?> <?= $editRow['surah_number'] ?>:<?= $editRow['ayah_number'] ?></strong>
    </div>
    <?php endif; ?>
    <form method="POST">
      <?php if ($editRow): ?><input type="hidden" name="id" value="<?= $editRow['id'] ?>"><?php endif; ?>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Pilih Ayat *</label>
          <select name="ayah_id" class="form-control" required <?= $editRow ? 'disabled' : '' ?>>
            <option value="">-- Pilih Ayat --</option>
            <?php foreach ($ayahOptions as $ao): ?>
            <option value="<?= $ao['id'] ?>"
              <?= ($editRow['ayah_id'] ?? $ayahFilter) == $ao['id'] ? 'selected' : '' ?>>
              <?= $ao['surah_number'] ?>:<?= $ao['ayah_number'] ?> — <?= e($ao['name_latin']) ?>
            </option>
            <?php endforeach; ?>
          </select>
          <?php if ($editRow): ?><input type="hidden" name="ayah_id" value="<?= $editRow['ayah_id'] ?>"><?php endif; ?>
          <div class="form-hint">Catatan: setiap ayat hanya dapat memiliki 1 data asbabun nuzul.</div>
        </div>
        <div class="form-group">
          <label class="form-label">Sumber Rujukan</label>
          <input type="text" name="source" class="form-control"
            placeholder="Tafsir Ibnu Katsir, Shahih Muslim, ..."
            value="<?= e($editRow['source'] ?? '') ?>">
          <div class="form-hint">Tuliskan nama kitab atau hadits yang menjadi sumber.</div>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Isi Asbabun Nuzul — Bahasa Indonesia *</label>
        <textarea name="content_id" class="form-control" style="min-height:200px;line-height:1.9" required><?= e($editRow['content_id'] ?? '') ?></textarea>
        <div class="form-hint">Tuliskan latar belakang/sebab turunnya ayat dalam bahasa Indonesia.</div>
      </div>
      <div class="form-group">
        <label class="form-label">Isi Asbabun Nuzul — English *</label>
        <textarea name="content_en" class="form-control" style="min-height:200px;line-height:1.9" required><?= e($editRow['content_en'] ?? '') ?></textarea>
        <div class="form-hint">Write the occasion/background of the verse's revelation in English.</div>
      </div>
      <div style="display:flex;gap:.5rem">
        <button type="submit" class="btn btn-primary">💾 Simpan</button>
        <a href="asbab.php" class="btn btn-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php else: ?>
<!-- ══════════ LIST ══════════ -->
<?php if ($ayahInfo): ?>
<div class="alert alert-warning" style="margin-bottom:1rem">
  📜 Filter: <strong><?= e($ayahInfo['name_latin']) ?> <?= $ayahInfo['surah_number'] ?>:<?= $ayahInfo['ayah_number'] ?></strong>
  <a href="asbab.php">✕ Reset</a>
</div>
<?php endif; ?>
<div class="card">
  <div class="card-head">
    <span class="card-title">📜 Data Asbabun Nuzul (<?= $total ?>)</span>
    <div style="display:flex;gap:.5rem;align-items:center">
      <form method="GET" style="display:flex;gap:.4rem">
        <input type="text" name="q" class="form-control" style="width:200px;padding:.4rem .7rem"
          placeholder="Cari konten..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-secondary btn-sm">🔍</button>
        <?php if ($search): ?><a href="asbab.php" class="btn btn-secondary btn-sm">✕</a><?php endif; ?>
      </form>
      <a href="asbab.php?action=add<?= $ayahFilter ? '&ayah='.$ayahFilter : '' ?>" class="btn btn-primary btn-sm">➕ Tambah</a>
    </div>
  </div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead><tr><th>Ayat</th><th>Ringkasan Konten (ID)</th><th>Sumber</th><th>Terakhir Diperbarui</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td>
            <strong><?= $r['surah_number'] ?>:<?= $r['ayah_number'] ?></strong><br>
            <small style="color:var(--admin-muted)"><?= e($r['name_latin']) ?></small>
          </td>
          <td style="max-width:300px;font-size:.85rem;color:var(--admin-text)">
            <?= e(mb_substr($r['content_id'],0,100)) ?>…
          </td>
          <td style="font-size:.82rem;color:var(--admin-muted)"><?= e($r['source'] ?? '-') ?></td>
          <td style="font-size:.78rem;color:var(--admin-muted)"><?= date('d/m/Y H:i', strtotime($r['updated_at'])) ?></td>
          <td style="white-space:nowrap">
            <a href="asbab.php?action=edit&id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm">✏️</a>
            <button class="btn btn-danger btn-sm"
              onclick="if(confirm('Hapus asbabun nuzul <?= $r['surah_number'] ?>:<?= $r['ayah_number'] ?>?')) location.href='asbab.php?action=delete&id=<?= $r['id'] ?>'">🗑️</button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?>
        <tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--admin-muted)">Belum ada data asbabun nuzul</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
  <div style="padding:1rem 1.25rem;border-top:1px solid var(--admin-border)">
    <div class="pagination">
      <?php for ($p=1;$p<=min($pages,15);$p++): ?>
      <a href="?page=<?= $p ?><?= $search ? '&q='.urlencode($search) : '' ?>"
         class="page-btn <?= $p===$page?'active':'' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
