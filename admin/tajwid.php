<?php
$pageTitle = 'Kelola Tajwid';
require_once __DIR__ . '/includes/header.php';

$action     = $_GET['action'] ?? 'list';
$id         = (int)($_GET['id'] ?? 0);
$ayahFilter = (int)($_GET['ayah'] ?? 0);
$tab        = $_GET['tab'] ?? 'marks'; // marks | rules
$message    = '';
$msgType    = 'success';

$ayahInfo = $ayahFilter ? DB::fetchOne(
    'SELECT a.*, s.name_latin FROM ayahs a JOIN surahs s ON a.surah_id=s.id WHERE a.id=?',
    [$ayahFilter]) : null;
$allRules    = DB::fetchAll('SELECT * FROM tajwid_rules ORDER BY category, name_id');
$ayahOptions = DB::fetchAll('SELECT a.id, a.surah_number, a.ayah_number, s.name_latin
    FROM ayahs a JOIN surahs s ON a.surah_id=s.id ORDER BY a.surah_number, a.ayah_number LIMIT 500');

// ── Handle POST marks ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'mark') {
    $ruleRow = DB::fetchOne('SELECT * FROM tajwid_rules WHERE code=?', [trim($_POST['rule_code'])]);
    $data = [
        'ayah_id'     => (int)$_POST['ayah_id'],
        'position'    => (int)$_POST['position'],
        'length'      => max(1,(int)$_POST['length']),
        'rule_code'   => trim($_POST['rule_code']),
        'rule_name_id'=> trim($_POST['rule_name_id']) ?: ($ruleRow['name_id'] ?? ''),
        'rule_name_en'=> trim($_POST['rule_name_en']) ?: ($ruleRow['name_en'] ?? ''),
        'desc_id'     => trim($_POST['desc_id']),
        'desc_en'     => trim($_POST['desc_en']),
        'color_hex'   => trim($_POST['color_hex']) ?: ($ruleRow['color_hex'] ?? '#FF0000'),
    ];
    try {
        if (!empty($_POST['id'])) {
            DB::query('UPDATE tajwid SET ayah_id=?,position=?,length=?,rule_code=?,rule_name_id=?,
                rule_name_en=?,desc_id=?,desc_en=?,color_hex=? WHERE id=?',
                [...array_values($data),(int)$_POST['id']]);
            $message = '✅ Data tajwid diperbarui.';
        } else {
            DB::query('INSERT INTO tajwid (ayah_id,position,length,rule_code,rule_name_id,rule_name_en,desc_id,desc_en,color_hex)
                VALUES (?,?,?,?,?,?,?,?,?)', array_values($data));
            $message = '✅ Data tajwid ditambahkan.';
        }
        $action = 'list'; $tab = 'marks';
    } catch (Exception $e) { $message = '❌ '.$e->getMessage(); $msgType='danger'; }
}

// ── Handle POST rules ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'rule') {
    $rdata = [
        'code'     => strtoupper(trim($_POST['code'])),
        'name_ar'  => trim($_POST['name_ar']),
        'name_id'  => trim($_POST['name_id']),
        'name_en'  => trim($_POST['name_en']),
        'desc_id'  => trim($_POST['desc_id']),
        'desc_en'  => trim($_POST['desc_en']),
        'color_hex'=> trim($_POST['color_hex']),
        'category' => trim($_POST['category']),
    ];
    try {
        if (!empty($_POST['id'])) {
            DB::query('UPDATE tajwid_rules SET code=?,name_ar=?,name_id=?,name_en=?,desc_id=?,desc_en=?,color_hex=?,category=? WHERE id=?',
                [...array_values($rdata),(int)$_POST['id']]);
            $message = '✅ Kaidah tajwid diperbarui.';
        } else {
            DB::query('INSERT INTO tajwid_rules (code,name_ar,name_id,name_en,desc_id,desc_en,color_hex,category)
                VALUES (?,?,?,?,?,?,?,?)', array_values($rdata));
            $message = '✅ Kaidah tajwid ditambahkan.';
        }
        $action = 'list'; $tab = 'rules';
    } catch (Exception $e) { $message = '❌ '.$e->getMessage(); $msgType='danger'; }
}

// ── DELETE ────────────────────────────────────────────────────
if ($action === 'delete' && $id > 0) {
    $tbl = $tab === 'rules' ? 'tajwid_rules' : 'tajwid';
    try { DB::query("DELETE FROM $tbl WHERE id=?", [$id]); $message = '✅ Data dihapus.'; }
    catch (Exception $e) { $message = '❌ '.$e->getMessage(); $msgType='danger'; }
    $action = 'list';
}

// ── EDIT FETCH ────────────────────────────────────────────────
$editRow = null;
if ($action === 'edit' && $id > 0) {
    $editRow = $tab === 'rules'
        ? DB::fetchOne('SELECT * FROM tajwid_rules WHERE id=?', [$id])
        : DB::fetchOne('SELECT t.*, a.surah_number, a.ayah_number, s.name_latin
            FROM tajwid t JOIN ayahs a ON t.ayah_id=a.id JOIN surahs s ON a.surah_id=s.id WHERE t.id=?', [$id]);
    if (!$editRow) $action = 'list';
}

// ── LIST marks ────────────────────────────────────────────────
$page  = max(1,(int)($_GET['page'] ?? 1));
$limit = 20; $offset = ($page-1)*$limit;
$mconds = []; $mparams = [];
if ($ayahFilter) { $mconds[]='t.ayah_id=?'; $mparams[]=$ayahFilter; }
$mwhere = $mconds ? 'WHERE '.implode(' AND ',$mconds) : '';
$mTotal = (int)DB::fetchColumn("SELECT COUNT(*) FROM tajwid t $mwhere", $mparams);
$marks  = DB::fetchAll("SELECT t.*, a.surah_number, a.ayah_number, s.name_latin
    FROM tajwid t JOIN ayahs a ON t.ayah_id=a.id JOIN surahs s ON a.surah_id=s.id
    $mwhere ORDER BY a.surah_number,a.ayah_number,t.position LIMIT $limit OFFSET $offset", $mparams);
$mPages = max(1,ceil($mTotal/$limit));
?>

<?php if ($message): ?><div class="alert alert-<?= $msgType ?>"><?= e($message) ?></div><?php endif; ?>

<!-- Tab switch -->
<?php if ($action === 'list'): ?>
<div style="display:flex;gap:.5rem;margin-bottom:1.5rem;border-bottom:2px solid var(--admin-border);padding-bottom:0">
  <a href="tajwid.php?tab=marks<?= $ayahFilter ? '&ayah='.$ayahFilter : '' ?>"
     style="padding:.6rem 1.2rem;font-weight:600;font-size:.9rem;border-radius:6px 6px 0 0;text-decoration:none;
     <?= $tab!=='rules' ? 'background:white;border:2px solid var(--admin-border);border-bottom:2px solid white;color:var(--admin-accent)' : 'color:var(--admin-muted)' ?>">
    🎨 Penanda Tajwid (<?= $mTotal ?>)
  </a>
  <a href="tajwid.php?tab=rules"
     style="padding:.6rem 1.2rem;font-weight:600;font-size:.9rem;border-radius:6px 6px 0 0;text-decoration:none;
     <?= $tab==='rules' ? 'background:white;border:2px solid var(--admin-border);border-bottom:2px solid white;color:var(--admin-accent)' : 'color:var(--admin-muted)' ?>">
    📋 Kaidah Tajwid (<?= count($allRules) ?>)
  </a>
</div>
<?php endif; ?>

<?php if (($action === 'add' || $action === 'edit') && $tab !== 'rules'): ?>
<!-- ══════ FORM MARK ══════ -->
<div class="card">
  <div class="card-head">
    <span class="card-title"><?= $action==='edit' ? '✏️ Edit Penanda Tajwid' : '➕ Tambah Penanda Tajwid' ?></span>
    <a href="tajwid.php?tab=marks<?= $ayahFilter ? '&ayah='.$ayahFilter : '' ?>" class="btn btn-secondary btn-sm">← Kembali</a>
  </div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="form_type" value="mark">
      <?php if ($editRow): ?><input type="hidden" name="id" value="<?= $editRow['id'] ?>"><?php endif; ?>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Ayat *</label>
          <select name="ayah_id" class="form-control" required>
            <option value="">-- Pilih Ayat --</option>
            <?php foreach ($ayahOptions as $ao): ?>
            <option value="<?= $ao['id'] ?>" <?= ($editRow['ayah_id'] ?? $ayahFilter) == $ao['id'] ? 'selected' : '' ?>>
              <?= $ao['surah_number'] ?>:<?= $ao['ayah_number'] ?> — <?= e($ao['name_latin']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Kaidah Tajwid *</label>
          <select name="rule_code" class="form-control" id="ruleSelect"
            onchange="fillRuleData(this.value)" required>
            <option value="">-- Pilih Kaidah --</option>
            <?php foreach ($allRules as $r): ?>
            <option value="<?= e($r['code']) ?>"
              data-name-id="<?= e($r['name_id']) ?>"
              data-name-en="<?= e($r['name_en']) ?>"
              data-desc-id="<?= e($r['desc_id']) ?>"
              data-desc-en="<?= e($r['desc_en']) ?>"
              data-color="<?= e($r['color_hex']) ?>"
              <?= ($editRow['rule_code'] ?? '') === $r['code'] ? 'selected' : '' ?>>
              <?= e($r['name_id']) ?> (<?= e($r['code']) ?>)
            </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Posisi (offset karakter) *</label>
          <input type="number" name="position" class="form-control" min="0" required value="<?= $editRow['position'] ?? 0 ?>">
          <div class="form-hint">Indeks karakter ke berapa dalam teks Arab (mulai dari 0)</div>
        </div>
        <div class="form-group">
          <label class="form-label">Panjang (jumlah karakter) *</label>
          <input type="number" name="length" class="form-control" min="1" required value="<?= $editRow['length'] ?? 1 ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Warna *</label>
          <input type="color" name="color_hex" id="colorPicker" class="form-control" style="height:42px;padding:.2rem"
            value="<?= e($editRow['color_hex'] ?? '#FF0000') ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nama Kaidah (Indonesia)</label>
          <input type="text" name="rule_name_id" id="ruleNameId" class="form-control" value="<?= e($editRow['rule_name_id'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Nama Kaidah (English)</label>
          <input type="text" name="rule_name_en" id="ruleNameEn" class="form-control" value="<?= e($editRow['rule_name_en'] ?? '') ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Keterangan (Indonesia)</label>
        <textarea name="desc_id" id="descId" class="form-control" style="min-height:70px"><?= e($editRow['desc_id'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Keterangan (English)</label>
        <textarea name="desc_en" id="descEn" class="form-control" style="min-height:70px"><?= e($editRow['desc_en'] ?? '') ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary">💾 Simpan</button>
      <a href="tajwid.php" class="btn btn-secondary">Batal</a>
    </form>
  </div>
</div>
<script>
const ruleData = {};
document.querySelectorAll('#ruleSelect option[data-color]').forEach(o => {
  ruleData[o.value] = {
    nameId: o.dataset.nameId, nameEn: o.dataset.nameEn,
    descId: o.dataset.descId, descEn: o.dataset.descEn, color: o.dataset.color
  };
});
function fillRuleData(code) {
  if (!ruleData[code]) return;
  const d = ruleData[code];
  document.getElementById('ruleNameId').value = d.nameId;
  document.getElementById('ruleNameEn').value = d.nameEn;
  document.getElementById('descId').value     = d.descId;
  document.getElementById('descEn').value     = d.descEn;
  document.getElementById('colorPicker').value = d.color;
}
</script>

<?php elseif (($action === 'add' || $action === 'edit') && $tab === 'rules'): ?>
<!-- ══════ FORM RULE ══════ -->
<div class="card">
  <div class="card-head">
    <span class="card-title"><?= $action==='edit' ? '✏️ Edit Kaidah Tajwid' : '➕ Tambah Kaidah Tajwid' ?></span>
    <a href="tajwid.php?tab=rules" class="btn btn-secondary btn-sm">← Kembali</a>
  </div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="form_type" value="rule">
      <?php if ($editRow): ?><input type="hidden" name="id" value="<?= $editRow['id'] ?>"><?php endif; ?>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Kode Unik (huruf kapital) *</label>
          <input type="text" name="code" class="form-control" required
            placeholder="GHUNNAH, IDGHAM_BIGHUNNAH, ..."
            value="<?= e($editRow['code'] ?? '') ?>" style="text-transform:uppercase">
        </div>
        <div class="form-group">
          <label class="form-label">Nama Arab</label>
          <input type="text" name="name_ar" dir="rtl" class="form-control"
            value="<?= e($editRow['name_ar'] ?? '') ?>" style="font-family:'Amiri',serif;font-size:1.2rem">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nama Indonesia *</label>
          <input type="text" name="name_id" class="form-control" required value="<?= e($editRow['name_id'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Nama English *</label>
          <input type="text" name="name_en" class="form-control" required value="<?= e($editRow['name_en'] ?? '') ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Kategori</label>
          <select name="category" class="form-control">
            <?php foreach (['nun_tanwin','nun_mim','qalqalah','mad','makhraj','general'] as $cat): ?>
            <option value="<?= $cat ?>" <?= ($editRow['category'] ?? '') === $cat ? 'selected' : '' ?>><?= $cat ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Warna *</label>
          <input type="color" name="color_hex" class="form-control" style="height:42px;padding:.2rem"
            value="<?= e($editRow['color_hex'] ?? '#FF0000') ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Penjelasan (Indonesia)</label>
        <textarea name="desc_id" class="form-control" style="min-height:80px"><?= e($editRow['desc_id'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Penjelasan (English)</label>
        <textarea name="desc_en" class="form-control" style="min-height:80px"><?= e($editRow['desc_en'] ?? '') ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary">💾 Simpan Kaidah</button>
      <a href="tajwid.php?tab=rules" class="btn btn-secondary">Batal</a>
    </form>
  </div>
</div>

<?php elseif ($tab === 'rules'): ?>
<!-- ══════ LIST RULES ══════ -->
<div class="card" style="margin-bottom:1.5rem">
  <div class="card-head">
    <span class="card-title">📋 Kaidah Tajwid Master (<?= count($allRules) ?>)</span>
    <a href="tajwid.php?action=add&tab=rules" class="btn btn-primary btn-sm">➕ Tambah Kaidah</a>
  </div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead><tr><th>Kode</th><th>Nama Arab</th><th>Indonesia</th><th>English</th><th>Kategori</th><th>Warna</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($allRules as $r): ?>
        <tr>
          <td><code style="background:var(--admin-bg);padding:.2rem .4rem;border-radius:4px;font-size:.8rem"><?= e($r['code']) ?></code></td>
          <td style="font-family:'Amiri',serif;font-size:1.2rem;direction:rtl"><?= e($r['name_ar']) ?></td>
          <td><?= e($r['name_id']) ?></td>
          <td><?= e($r['name_en']) ?></td>
          <td><span class="badge badge-dark"><?= e($r['category']) ?></span></td>
          <td>
            <div style="display:flex;align-items:center;gap:.5rem">
              <div style="width:20px;height:20px;border-radius:50%;background:<?= e($r['color_hex']) ?>;border:1px solid #ddd"></div>
              <code style="font-size:.75rem"><?= e($r['color_hex']) ?></code>
            </div>
          </td>
          <td style="white-space:nowrap">
            <a href="tajwid.php?action=edit&tab=rules&id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm">✏️</a>
            <button class="btn btn-danger btn-sm"
              onclick="if(confirm('Hapus kaidah <?= e($r['code']) ?>?')) location.href='tajwid.php?action=delete&tab=rules&id=<?= $r['id'] ?>'">🗑️</button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php else: ?>
<!-- ══════ LIST MARKS ══════ -->
<?php if ($ayahInfo): ?>
<div class="alert alert-warning" style="margin-bottom:1rem">
  🎨 Filter ayat: <strong><?= e($ayahInfo['name_latin']) ?> <?= $ayahInfo['surah_number'] ?>:<?= $ayahInfo['ayah_number'] ?></strong>
  <a href="tajwid.php" style="margin-right:1rem">✕ Hapus filter</a>
</div>
<?php endif; ?>
<div class="card">
  <div class="card-head">
    <span class="card-title">🎨 Penanda Tajwid per Ayat (<?= $mTotal ?>)</span>
    <a href="tajwid.php?action=add&tab=marks<?= $ayahFilter ? '&ayah='.$ayahFilter : '' ?>" class="btn btn-primary btn-sm">➕ Tambah Penanda</a>
  </div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead><tr><th>Ayat</th><th>Posisi</th><th>Panjang</th><th>Kaidah</th><th>Nama ID</th><th>Warna</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($marks as $m): ?>
        <tr>
          <td><strong><?= $m['surah_number'] ?>:<?= $m['ayah_number'] ?></strong><br><small><?= e($m['name_latin']) ?></small></td>
          <td><?= $m['position'] ?></td>
          <td><?= $m['length'] ?></td>
          <td><code style="font-size:.78rem;background:var(--admin-bg);padding:.15rem .4rem;border-radius:3px"><?= e($m['rule_code']) ?></code></td>
          <td style="font-size:.85rem"><?= e($m['rule_name_id']) ?></td>
          <td><div style="display:flex;align-items:center;gap:.4rem"><div style="width:16px;height:16px;border-radius:50%;background:<?= e($m['color_hex']) ?>"></div><code style="font-size:.72rem"><?= e($m['color_hex']) ?></code></div></td>
          <td style="white-space:nowrap">
            <a href="tajwid.php?action=edit&id=<?= $m['id'] ?><?= $ayahFilter ? '&ayah='.$ayahFilter : '' ?>" class="btn btn-secondary btn-sm">✏️</a>
            <button class="btn btn-danger btn-sm"
              onclick="if(confirm('Hapus penanda ini?')) location.href='tajwid.php?action=delete&id=<?= $m['id'] ?><?= $ayahFilter ? '&ayah='.$ayahFilter : '' ?>'">🗑️</button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($marks)): ?>
        <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--admin-muted)">Tidak ada data tajwid</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($mPages > 1): ?>
  <div style="padding:1rem 1.25rem;border-top:1px solid var(--admin-border)">
    <div class="pagination">
      <?php for ($p=1;$p<=min($mPages,15);$p++): ?>
      <a href="?tab=marks&page=<?= $p ?><?= $ayahFilter ? '&ayah='.$ayahFilter : '' ?>"
         class="page-btn <?= $p===$page?'active':'' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
