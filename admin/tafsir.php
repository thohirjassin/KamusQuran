<?php
$pageTitle = 'Kelola Tafsir';
require_once __DIR__ . '/includes/header.php';

$action    = $_GET['action'] ?? 'list';
$id        = (int)($_GET['id'] ?? 0);
$ayahFilter = (int)($_GET['ayah'] ?? 0);
$message   = '';
$msgType   = 'success';

$ayahInfo = $ayahFilter ? DB::fetchOne(
    'SELECT a.*, s.name_latin, s.name_arabic FROM ayahs a JOIN surahs s ON a.surah_id=s.id WHERE a.id=?',
    [$ayahFilter]) : null;

// ── Handle POST ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'ayah_id'     => (int)$_POST['ayah_id'],
        'source_name' => trim($_POST['source_name']),
        'language'    => in_array($_POST['language'], ['id','en']) ? $_POST['language'] : 'id',
        'content'     => trim($_POST['content']),
        'author'      => trim($_POST['author']),
    ];

    try {
        if (!empty($_POST['id'])) {
            DB::query('UPDATE tafsir SET ayah_id=?,source_name=?,language=?,content=?,author=?,updated_at=NOW() WHERE id=?',
                [...array_values($data), (int)$_POST['id']]);
            $message = '✅ Tafsir berhasil diperbarui.';
        } else {
            DB::query('INSERT INTO tafsir (ayah_id,source_name,language,content,author) VALUES (?,?,?,?,?)',
                array_values($data));
            $message = '✅ Tafsir berhasil ditambahkan.';
        }
        $action = 'list';
    } catch (Exception $e) {
        $message = '❌ Error: ' . $e->getMessage(); $msgType = 'danger';
    }
}

// ── DELETE ────────────────────────────────────────────────────
if ($action === 'delete' && $id > 0) {
    try {
        DB::query('DELETE FROM tafsir WHERE id=?', [$id]);
        $message = '✅ Tafsir dihapus.';
    } catch (Exception $e) { $message = '❌ ' . $e->getMessage(); $msgType = 'danger'; }
    $action = 'list';
}

// ── EDIT FETCH ────────────────────────────────────────────────
$editRow = null;
if ($action === 'edit' && $id > 0) {
    $editRow = DB::fetchOne('SELECT t.*, a.surah_number, a.ayah_number, s.name_latin
        FROM tafsir t JOIN ayahs a ON t.ayah_id=a.id JOIN surahs s ON a.surah_id=s.id
        WHERE t.id=?', [$id]);
    if (!$editRow) $action = 'list';
}

// ── LIST ──────────────────────────────────────────────────────
$search  = trim($_GET['q'] ?? '');
$srcFilter = trim($_GET['source'] ?? '');
$langFilter = trim($_GET['lang'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$limit   = 15; $offset = ($page - 1) * $limit;

$conds = []; $params = [];
if ($ayahFilter) { $conds[] = 't.ayah_id=?'; $params[] = $ayahFilter; }
if ($srcFilter)  { $conds[] = 't.source_name=?'; $params[] = $srcFilter; }
if ($langFilter) { $conds[] = 't.language=?'; $params[] = $langFilter; }
if ($search)     { $conds[] = 't.content LIKE ?'; $params[] = "%$search%"; }
$where = $conds ? 'WHERE '.implode(' AND ', $conds) : '';

$total = (int)DB::fetchColumn("SELECT COUNT(*) FROM tafsir t $where", $params);
$rows  = DB::fetchAll("SELECT t.*, a.surah_number, a.ayah_number, s.name_latin
    FROM tafsir t JOIN ayahs a ON t.ayah_id=a.id JOIN surahs s ON a.surah_id=s.id
    $where ORDER BY a.surah_number, a.ayah_number, t.source_name, t.language
    LIMIT $limit OFFSET $offset", $params);
$pages = max(1, ceil($total / $limit));
$sources = DB::fetchAll('SELECT DISTINCT source_name FROM tafsir ORDER BY source_name');

// Autocomplete: ayah search for add form
$ayahSearch = trim($_GET['ayah_q'] ?? '');
$ayahOptions = DB::fetchAll('SELECT a.id, a.surah_number, a.ayah_number, s.name_latin
    FROM ayahs a JOIN surahs s ON a.surah_id=s.id
    ORDER BY a.surah_number, a.ayah_number LIMIT 300');
?>

<?php if ($message): ?><div class="alert alert-<?= $msgType ?>"><?= e($message) ?></div><?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- ══════════ FORM ══════════ -->
<div class="card">
  <div class="card-head">
    <span class="card-title"><?= $action==='edit' ? '✏️ Edit Tafsir' : '➕ Tambah Tafsir' ?></span>
    <a href="tafsir.php<?= $ayahFilter ? '?ayah='.$ayahFilter : '' ?>" class="btn btn-secondary btn-sm">← Kembali</a>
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
          <select name="ayah_id" class="form-control" required>
            <option value="">-- Pilih Ayat --</option>
            <?php foreach ($ayahOptions as $ao): ?>
            <option value="<?= $ao['id'] ?>"
              <?= ($editRow['ayah_id'] ?? $ayahFilter) == $ao['id'] ? 'selected' : '' ?>>
              <?= $ao['surah_number'] ?>:<?= $ao['ayah_number'] ?> — <?= e($ao['name_latin']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Sumber Tafsir *</label>
          <input type="text" name="source_name" class="form-control" required
            list="source-list" placeholder="Ibnu Katsir, Al-Jalalayn, ..."
            value="<?= e($editRow['source_name'] ?? '') ?>">
          <datalist id="source-list">
            <?php foreach (TAFSIR_SOURCES as $k => $v): ?>
            <option value="<?= e($k) ?>">
            <?php endforeach; ?>
          </datalist>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Bahasa *</label>
          <select name="language" class="form-control">
            <option value="id" <?= ($editRow['language'] ?? '') === 'id' ? 'selected' : '' ?>>🇮🇩 Indonesia</option>
            <option value="en" <?= ($editRow['language'] ?? '') === 'en' ? 'selected' : '' ?>>🇬🇧 English</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Nama Penulis/Imam</label>
          <input type="text" name="author" class="form-control"
            placeholder="Imam Ibnu Katsir, Jalaluddin As-Suyuthi, ..."
            value="<?= e($editRow['author'] ?? '') ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Isi Tafsir *</label>
        <textarea name="content" class="form-control" style="min-height:220px;line-height:1.9" required><?= e($editRow['content'] ?? '') ?></textarea>
        <div class="form-hint">Tulis tafsir lengkap. Gunakan baris baru untuk memisahkan paragraf.</div>
      </div>
      <div style="display:flex;gap:.5rem">
        <button type="submit" class="btn btn-primary">💾 Simpan Tafsir</button>
        <a href="tafsir.php" class="btn btn-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php else: ?>
<!-- ══════════ LIST ══════════ -->
<?php if ($ayahInfo): ?>
<div class="alert alert-warning" style="margin-bottom:1rem">
  📖 Menampilkan tafsir untuk: <strong><?= e($ayahInfo['name_latin']) ?> <?= $ayahInfo['surah_number'] ?>:<?= $ayahInfo['ayah_number'] ?></strong>
  <span style="font-family:'Amiri',serif;font-size:1.1rem;margin-right:.5rem"><?= e(mb_substr($ayahInfo['arabic_text'],0,40)) ?>...</span>
  <a href="tafsir.php" style="margin-right:1rem">✕ Hapus filter</a>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-head">
    <span class="card-title">📖 Data Tafsir (<?= $total ?>)</span>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
      <form method="GET" style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center">
        <?php if ($ayahFilter): ?><input type="hidden" name="ayah" value="<?= $ayahFilter ?>"><?php endif; ?>
        <select name="source" class="form-control" style="padding:.4rem .7rem;width:160px" onchange="this.form.submit()">
          <option value="">-- Semua Sumber --</option>
          <?php foreach ($sources as $src): ?>
          <option value="<?= e($src['source_name']) ?>" <?= $srcFilter===$src['source_name'] ? 'selected' : '' ?>>
            <?= e($src['source_name']) ?>
          </option>
          <?php endforeach; ?>
        </select>
        <select name="lang" class="form-control" style="padding:.4rem .7rem;width:120px" onchange="this.form.submit()">
          <option value="">-- Semua Bahasa --</option>
          <option value="id" <?= $langFilter==='id' ? 'selected' : '' ?>>🇮🇩 Indonesia</option>
          <option value="en" <?= $langFilter==='en' ? 'selected' : '' ?>>🇬🇧 English</option>
        </select>
        <input type="text" name="q" class="form-control" style="width:160px;padding:.4rem .7rem"
          placeholder="Cari isi tafsir..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-secondary btn-sm">🔍</button>
        <?php if ($search || $srcFilter || $langFilter): ?><a href="tafsir.php<?= $ayahFilter ? '?ayah='.$ayahFilter : '' ?>" class="btn btn-secondary btn-sm">✕</a><?php endif; ?>
      </form>
      <a href="tafsir.php?action=add<?= $ayahFilter ? '&ayah='.$ayahFilter : '' ?>" class="btn btn-primary btn-sm">➕ Tambah Tafsir</a>
    </div>
  </div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead><tr><th>Ayat</th><th>Sumber</th><th>Bahasa</th><th>Penulis</th><th>Isi (ringkasan)</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><strong><?= $r['surah_number'] ?>:<?= $r['ayah_number'] ?></strong><br><small style="color:var(--admin-muted)"><?= e($r['name_latin']) ?></small></td>
          <td><span class="badge badge-dark"><?= e($r['source_name']) ?></span></td>
          <td><span class="badge <?= $r['language']==='id' ? 'badge-success' : 'badge-info' ?>"><?= strtoupper($r['language']) ?></span></td>
          <td style="font-size:.82rem;color:var(--admin-muted)"><?= e($r['author'] ?? '-') ?></td>
          <td style="max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.85rem">
            <?= e(mb_substr($r['content'],0,80)) ?>…
          </td>
          <td style="white-space:nowrap">
            <a href="tafsir.php?action=edit&id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm">✏️</a>
            <button class="btn btn-danger btn-sm"
              onclick="if(confirm('Hapus tafsir ini?')) location.href='tafsir.php?action=delete&id=<?= $r['id'] ?><?= $ayahFilter ? '&ayah='.$ayahFilter : '' ?>'">🗑️</button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?>
        <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--admin-muted)">Tidak ada data tafsir</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
  <div style="padding:1rem 1.25rem;border-top:1px solid var(--admin-border)">
    <div class="pagination">
      <?php for ($p = 1; $p <= min($pages,15); $p++): ?>
      <a href="?page=<?= $p ?><?= $ayahFilter ? '&ayah='.$ayahFilter : '' ?><?= $srcFilter ? '&source='.urlencode($srcFilter) : '' ?><?= $langFilter ? '&lang='.$langFilter : '' ?>"
         class="page-btn <?= $p===$page ? 'active' : '' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
