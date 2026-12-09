<?php
$pageTitle = 'Kelola Surah';
require_once __DIR__ . '/includes/header.php';

$action  = $_GET['action'] ?? 'list';
$id      = (int)($_GET['id'] ?? 0);
$message = '';
$msgType = 'success';

// ── Handle POST (Save) ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'number'        => (int)$_POST['number'],
        'name_arabic'   => trim($_POST['name_arabic']),
        'name_latin'    => trim($_POST['name_latin']),
        'name_id'       => trim($_POST['name_id']),
        'name_en'       => trim($_POST['name_en']),
        'revelation'    => $_POST['revelation'] === 'Madaniyah' ? 'Madaniyah' : 'Makkiyah',
        'juz_start'     => (int)$_POST['juz_start'],
        'total_ayahs'   => (int)$_POST['total_ayahs'],
        'description_id'=> trim($_POST['description_id']),
        'description_en'=> trim($_POST['description_en']),
    ];

    try {
        if (!empty($_POST['id'])) {
            // UPDATE
            DB::query('UPDATE surahs SET number=?,name_arabic=?,name_latin=?,name_id=?,name_en=?,
                revelation=?,juz_start=?,total_ayahs=?,description_id=?,description_en=?,updated_at=NOW()
                WHERE id=?',
                array_merge(array_values($data), [(int)$_POST['id']]));
            $message = '✅ Surah berhasil diperbarui.';
        } else {
            // INSERT
            DB::query('INSERT INTO surahs (number,name_arabic,name_latin,name_id,name_en,
                revelation,juz_start,total_ayahs,description_id,description_en)
                VALUES (?,?,?,?,?,?,?,?,?,?)', array_values($data));
            $message = '✅ Surah berhasil ditambahkan.';
        }
        $action = 'list';
    } catch (Exception $e) {
        $message = '❌ Error: ' . $e->getMessage();
        $msgType = 'danger';
    }
}

// ── Handle DELETE ─────────────────────────────────────────────
if ($action === 'delete' && $id > 0) {
    try {
        DB::query('DELETE FROM surahs WHERE id=?', [$id]);
        $message = '✅ Surah berhasil dihapus.';
    } catch (Exception $e) {
        $message = '❌ Error: ' . $e->getMessage();
        $msgType = 'danger';
    }
    $action = 'list';
}

// ── Fetch for Edit ────────────────────────────────────────────
$editRow = null;
if ($action === 'edit' && $id > 0) {
    $editRow = DB::fetchOne('SELECT * FROM surahs WHERE id=?', [$id]);
    if (!$editRow) { $action = 'list'; }
}

// ── LIST ──────────────────────────────────────────────────────
$search = trim($_GET['q'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;

$where  = $search ? 'WHERE name_latin LIKE ? OR name_arabic LIKE ? OR name_id LIKE ?' : '';
$params = $search ? ["%$search%", "%$search%", "%$search%"] : [];
$total  = (int)DB::fetchColumn("SELECT COUNT(*) FROM surahs $where", $params);
$rows   = DB::fetchAll("SELECT * FROM surahs $where ORDER BY number LIMIT $limit OFFSET $offset", $params);
$pages  = max(1, ceil($total / $limit));
?>

<?php if ($message): ?>
<div class="alert alert-<?= $msgType ?>"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- ══════════ FORM ADD / EDIT ══════════ -->
<div class="card">
  <div class="card-head">
    <span class="card-title"><?= $action === 'edit' ? '✏️ Edit Surah' : '➕ Tambah Surah Baru' ?></span>
    <a href="surahs.php" class="btn btn-secondary btn-sm">← Kembali</a>
  </div>
  <div class="card-body">
    <form method="POST">
      <?php if ($editRow): ?><input type="hidden" name="id" value="<?= $editRow['id'] ?>"><?php endif; ?>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nomor Surah *</label>
          <input type="number" name="number" class="form-control" min="1" max="114" required
            value="<?= e($editRow['number'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Nama Arab *</label>
          <input type="text" name="name_arabic" class="form-control" dir="rtl" required
            value="<?= e($editRow['name_arabic'] ?? '') ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nama Latin *</label>
          <input type="text" name="name_latin" class="form-control" required
            value="<?= e($editRow['name_latin'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Nama Indonesia *</label>
          <input type="text" name="name_id" class="form-control" required
            value="<?= e($editRow['name_id'] ?? '') ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nama Inggris *</label>
          <input type="text" name="name_en" class="form-control" required
            value="<?= e($editRow['name_en'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Asal Wahyu *</label>
          <select name="revelation" class="form-control">
            <option value="Makkiyah" <?= ($editRow['revelation'] ?? '') === 'Makkiyah' ? 'selected' : '' ?>>Makkiyah</option>
            <option value="Madaniyah" <?= ($editRow['revelation'] ?? '') === 'Madaniyah' ? 'selected' : '' ?>>Madaniyah</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Juz Mulai *</label>
          <input type="number" name="juz_start" class="form-control" min="1" max="30" required
            value="<?= e($editRow['juz_start'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Total Ayat *</label>
          <input type="number" name="total_ayahs" class="form-control" min="1" required
            value="<?= e($editRow['total_ayahs'] ?? '') ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Deskripsi (Indonesia)</label>
        <textarea name="description_id" class="form-control"><?= e($editRow['description_id'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Deskripsi (English)</label>
        <textarea name="description_en" class="form-control"><?= e($editRow['description_en'] ?? '') ?></textarea>
      </div>
      <div style="display:flex;gap:.5rem;margin-top:.5rem">
        <button type="submit" class="btn btn-primary">💾 Simpan</button>
        <a href="surahs.php" class="btn btn-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php else: ?>
<!-- ══════════ LIST ══════════ -->
<div class="card">
  <div class="card-head">
    <span class="card-title">📚 Daftar Surah (<?= $total ?>)</span>
    <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
      <form method="GET" style="display:flex;gap:.4rem">
        <input type="text" name="q" class="form-control" style="width:200px;padding:.4rem .7rem"
          placeholder="Cari surah..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-secondary btn-sm">🔍</button>
        <?php if ($search): ?><a href="surahs.php" class="btn btn-secondary btn-sm">✕</a><?php endif; ?>
      </form>
      <a href="surahs.php?action=add" class="btn btn-primary btn-sm">➕ Tambah Surah</a>
    </div>
  </div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>No.</th>
          <th>Nama Arab</th>
          <th>Latin</th>
          <th>Indonesia</th>
          <th>Wahyu</th>
          <th>Juz</th>
          <th>Ayat</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><strong><?= $r['number'] ?></strong></td>
          <td class="arabic"><?= e($r['name_arabic']) ?></td>
          <td><?= e($r['name_latin']) ?></td>
          <td><?= e($r['name_id']) ?></td>
          <td>
            <span class="badge <?= $r['revelation']==='Makkiyah' ? 'badge-success' : 'badge-info' ?>">
              <?= e($r['revelation']) ?>
            </span>
          </td>
          <td><?= $r['juz_start'] ?></td>
          <td><?= $r['total_ayahs'] ?></td>
          <td style="white-space:nowrap">
            <a href="ayahs.php?surah=<?= $r['number'] ?>" class="btn btn-info btn-sm" title="Lihat Ayat">📖</a>
            <a href="surahs.php?action=edit&id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm">✏️</a>
            <button class="btn btn-danger btn-sm"
              onclick="if(confirm('Hapus Surah <?= e($r['name_latin']) ?>? Semua ayat terkait juga akan terhapus!')) location.href='surahs.php?action=delete&id=<?= $r['id'] ?>'">🗑️</button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?>
        <tr><td colspan="8" style="text-align:center;color:var(--admin-muted);padding:2rem">Tidak ada data</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
  <div style="padding:1rem 1.25rem;border-top:1px solid var(--admin-border)">
    <div class="pagination">
      <?php for ($p = 1; $p <= $pages; $p++): ?>
      <a href="?page=<?= $p ?><?= $search ? '&q='.urlencode($search) : '' ?>"
         class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
