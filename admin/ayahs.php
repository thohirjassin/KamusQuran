<?php
$pageTitle = 'Kelola Ayat';
require_once __DIR__ . '/includes/header.php';

$action  = $_GET['action'] ?? 'list';
$id      = (int)($_GET['id'] ?? 0);
$message = '';
$msgType = 'success';
$surahFilter = (int)($_GET['surah'] ?? 0);

// Daftar semua surah untuk dropdown
$surahList = DB::fetchAll('SELECT id, number, name_latin, name_arabic FROM surahs ORDER BY number');

// ── Handle POST ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $surahId = (int)$_POST['surah_id'];
    $surahRow = DB::fetchOne('SELECT * FROM surahs WHERE id=?', [$surahId]);

    $data = [
        'surah_id'        => $surahId,
        'surah_number'    => $surahRow ? (int)$surahRow['number'] : 0,
        'ayah_number'     => (int)$_POST['ayah_number'],
        'juz_number'      => (int)$_POST['juz_number'],
        'hizb'            => $_POST['hizb'] !== '' ? (int)$_POST['hizb'] : null,
        'page'            => $_POST['page'] !== '' ? (int)$_POST['page'] : null,
        'arabic_text'     => trim($_POST['arabic_text']),
        'arabic_clean'    => trim($_POST['arabic_clean']),
        'transliteration' => trim($_POST['transliteration']),
        'translation_id'  => trim($_POST['translation_id']),
        'translation_en'  => trim($_POST['translation_en']),
        'audio_url'       => trim($_POST['audio_url']),
    ];

    try {
        if (!empty($_POST['id'])) {
            DB::query('UPDATE ayahs SET surah_id=?,surah_number=?,ayah_number=?,juz_number=?,
                hizb=?,page=?,arabic_text=?,arabic_clean=?,transliteration=?,
                translation_id=?,translation_en=?,audio_url=?,updated_at=NOW() WHERE id=?',
                array_merge(array_values($data), [(int)$_POST['id']]));
            $message = '✅ Ayat berhasil diperbarui.';
        } else {
            DB::query('INSERT INTO ayahs (surah_id,surah_number,ayah_number,juz_number,hizb,page,
                arabic_text,arabic_clean,transliteration,translation_id,translation_en,audio_url)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', array_values($data));
            $message = '✅ Ayat berhasil ditambahkan.';
        }
        $action = 'list';
    } catch (Exception $e) {
        $message = '❌ Error: ' . $e->getMessage();
        $msgType = 'danger';
        $action  = isset($_POST['id']) ? 'edit' : 'add';
    }
}

// ── Handle DELETE ─────────────────────────────────────────────
if ($action === 'delete' && $id > 0) {
    try {
        DB::query('DELETE FROM ayahs WHERE id=?', [$id]);
        $message = '✅ Ayat berhasil dihapus.';
    } catch (Exception $e) {
        $message = '❌ Error: ' . $e->getMessage();
        $msgType = 'danger';
    }
    $action = 'list';
}

// ── Fetch for Edit ────────────────────────────────────────────
$editRow = null;
if ($action === 'edit' && $id > 0) {
    $editRow = DB::fetchOne('SELECT * FROM ayahs WHERE id=?', [$id]);
    if (!$editRow) $action = 'list';
}

// ── LIST ──────────────────────────────────────────────────────
$search = trim($_GET['q'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 15;
$offset = ($page - 1) * $limit;

$conditions = [];
$params     = [];
if ($surahFilter > 0) { $conditions[] = 'a.surah_number=?'; $params[] = $surahFilter; }
if ($search)          { $conditions[] = '(a.translation_id LIKE ? OR a.arabic_text LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$total = (int)DB::fetchColumn("SELECT COUNT(*) FROM ayahs a $where", $params);
$rows  = DB::fetchAll("SELECT a.*, s.name_latin FROM ayahs a
    JOIN surahs s ON a.surah_id = s.id $where
    ORDER BY a.surah_number, a.ayah_number LIMIT $limit OFFSET $offset", $params);
$pages = max(1, ceil($total / $limit));
$surahName = $surahFilter ? (DB::fetchColumn('SELECT name_latin FROM surahs WHERE number=?', [$surahFilter]) ?: '') : '';
?>

<?php if ($message): ?>
<div class="alert alert-<?= $msgType ?>"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- ══════════ FORM ══════════ -->
<div class="card">
  <div class="card-head">
    <span class="card-title"><?= $action === 'edit' ? '✏️ Edit Ayat' : '➕ Tambah Ayat Baru' ?></span>
    <a href="ayahs.php" class="btn btn-secondary btn-sm">← Kembali</a>
  </div>
  <div class="card-body">
    <form method="POST">
      <?php if ($editRow): ?><input type="hidden" name="id" value="<?= $editRow['id'] ?>"><?php endif; ?>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Surah *</label>
          <select name="surah_id" class="form-control" required>
            <option value="">-- Pilih Surah --</option>
            <?php foreach ($surahList as $s): ?>
            <option value="<?= $s['id'] ?>" <?= ($editRow['surah_id'] ?? ($surahFilter ? DB::fetchColumn('SELECT id FROM surahs WHERE number=?',[$surahFilter]) : '')) == $s['id'] ? 'selected' : '' ?>>
              <?= $s['number'] ?>. <?= e($s['name_latin']) ?> (<?= e($s['name_arabic']) ?>)
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Nomor Ayat *</label>
          <input type="number" name="ayah_number" class="form-control" min="1" required
            value="<?= e($editRow['ayah_number'] ?? '') ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Juz *</label>
          <input type="number" name="juz_number" class="form-control" min="1" max="30" required
            value="<?= e($editRow['juz_number'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Hizb</label>
          <input type="number" name="hizb" class="form-control" min="1" max="60"
            value="<?= e($editRow['hizb'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Halaman Mushaf</label>
          <input type="number" name="page" class="form-control" min="1"
            value="<?= e($editRow['page'] ?? '') ?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Teks Arab (dengan harakat) *</label>
        <textarea name="arabic_text" class="form-control" dir="rtl" style="font-family:'Amiri',serif;font-size:1.4rem;line-height:2.2;min-height:100px" required><?= e($editRow['arabic_text'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label class="form-label">Teks Arab (tanpa harakat, untuk pencarian) *</label>
        <textarea name="arabic_clean" class="form-control" dir="rtl" style="font-family:'Amiri',serif;font-size:1.2rem;min-height:70px" required><?= e($editRow['arabic_clean'] ?? '') ?></textarea>
        <div class="form-hint">Hapus semua tanda harakat (fathah, kasrah, dhammah, sukun, dll.)</div>
      </div>

      <div class="form-group">
        <label class="form-label">Transliterasi Latin</label>
        <textarea name="transliteration" class="form-control" style="min-height:70px;font-style:italic"><?= e($editRow['transliteration'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label class="form-label">Terjemahan Bahasa Indonesia *</label>
        <textarea name="translation_id" class="form-control" style="min-height:90px" required><?= e($editRow['translation_id'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label class="form-label">Terjemahan Bahasa Inggris *</label>
        <textarea name="translation_en" class="form-control" style="min-height:90px" required><?= e($editRow['translation_en'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label class="form-label">URL Audio (opsional)</label>
        <input type="url" name="audio_url" class="form-control"
          placeholder="https://..." value="<?= e($editRow['audio_url'] ?? '') ?>">
      </div>

      <div style="display:flex;gap:.5rem;margin-top:.5rem">
        <button type="submit" class="btn btn-primary">💾 Simpan Ayat</button>
        <a href="ayahs.php<?= $surahFilter ? '?surah='.$surahFilter : '' ?>" class="btn btn-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php else: ?>
<!-- ══════════ LIST ══════════ -->
<div class="card">
  <div class="card-head">
    <span class="card-title">
      📖 <?= $surahName ? "Ayat Surah $surahName" : "Semua Ayat" ?> (<?= $total ?>)
    </span>
    <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
      <form method="GET" style="display:flex;gap:.4rem;align-items:center;flex-wrap:wrap">
        <select name="surah" class="form-control" style="width:180px;padding:.4rem .7rem"
          onchange="this.form.submit()">
          <option value="">-- Semua Surah --</option>
          <?php foreach ($surahList as $s): ?>
          <option value="<?= $s['number'] ?>" <?= $surahFilter == $s['number'] ? 'selected' : '' ?>>
            <?= $s['number'] ?>. <?= e($s['name_latin']) ?>
          </option>
          <?php endforeach; ?>
        </select>
        <input type="text" name="q" class="form-control" style="width:180px;padding:.4rem .7rem"
          placeholder="Cari terjemahan..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-secondary btn-sm">🔍</button>
        <?php if ($search || $surahFilter): ?>
        <a href="ayahs.php" class="btn btn-secondary btn-sm">✕ Reset</a>
        <?php endif; ?>
      </form>
      <a href="ayahs.php?action=add<?= $surahFilter ? '&surah='.$surahFilter : '' ?>"
         class="btn btn-primary btn-sm">➕ Tambah Ayat</a>
    </div>
  </div>

  <div style="overflow-x:auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Surah</th><th>Ayat</th><th>Juz</th><th>Hal.</th>
          <th>Teks Arab</th><th>Terjemahan (ID)</th><th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><strong><?= $r['surah_number'] ?></strong>. <?= e($r['name_latin']) ?></td>
          <td><span class="badge badge-dark"><?= $r['ayah_number'] ?></span></td>
          <td><?= $r['juz_number'] ?></td>
          <td><?= $r['page'] ?? '-' ?></td>
          <td class="arabic" style="max-width:160px"><?= e(mb_substr($r['arabic_text'],0,25)) ?>…</td>
          <td style="max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
            <?= e(mb_substr($r['translation_id'],0,55)) ?>…
          </td>
          <td style="white-space:nowrap">
            <a href="tafsir.php?ayah=<?= $r['id'] ?>" class="btn btn-gold btn-sm" title="Tafsir">📖</a>
            <a href="tajwid.php?ayah=<?= $r['id'] ?>" class="btn btn-info btn-sm" title="Tajwid">🎨</a>
            <a href="asbab.php?ayah=<?= $r['id'] ?>" class="btn btn-warning btn-sm" title="Asbabun Nuzul">📜</a>
            <a href="ayahs.php?action=edit&id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm">✏️</a>
            <button class="btn btn-danger btn-sm"
              onclick="if(confirm('Hapus ayat <?= $r['surah_number'] ?>:<?= $r['ayah_number'] ?>?')) location.href='ayahs.php?action=delete&id=<?= $r['id'] ?><?= $surahFilter ? '&surah='.$surahFilter : '' ?>'">🗑️</button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?>
        <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--admin-muted)">Tidak ada ayat ditemukan</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pages > 1): ?>
  <div style="padding:1rem 1.25rem;border-top:1px solid var(--admin-border)">
    <div class="pagination">
      <?php for ($p = 1; $p <= min($pages, 20); $p++): ?>
      <a href="?page=<?= $p ?><?= $surahFilter ? '&surah='.$surahFilter : '' ?><?= $search ? '&q='.urlencode($search) : '' ?>"
         class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
      <?php endfor; ?>
      <?php if ($pages > 20): ?><span style="padding:.4rem">… <?= $pages ?></span><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
