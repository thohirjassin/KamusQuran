<?php
$pageTitle = 'Tema / Indeks Tematik';
require_once __DIR__ . '/includes/header.php';

$message = ''; $msgType = 'success';
$themeId = (int)($_GET['theme'] ?? 0);
$tablesOk = true;
try { DB::fetchColumn('SELECT 1 FROM themes LIMIT 1'); } catch (Throwable $e) { $tablesOk = false; }

if ($tablesOk && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $do = $_POST['do'] ?? '';
        if ($do === 'save_theme') {
            $f = [trim($_POST['slug']), trim($_POST['name_id']), trim($_POST['name_en']), trim($_POST['desc_id']), trim($_POST['desc_en']),
                  trim($_POST['icon']) ?: '📌', (int)$_POST['sort_order']];
            $f[0] = strtolower(preg_replace('/[^a-z0-9-]+/i', '-', $f[0]));
            if (!empty($_POST['id'])) {
                DB::query('UPDATE themes SET slug=?,name_id=?,name_en=?,desc_id=?,desc_en=?,icon=?,sort_order=? WHERE id=?', [...$f, (int)$_POST['id']]);
                $message = '✅ Tema diperbarui.';
            } else {
                DB::query('INSERT INTO themes (slug,name_id,name_en,desc_id,desc_en,icon,sort_order) VALUES (?,?,?,?,?,?,?)', $f);
                $message = '✅ Tema ditambahkan.';
            }
        } elseif ($do === 'delete_theme') {
            DB::query('DELETE FROM themes WHERE id=?', [(int)$_POST['id']]);
            $message = '✅ Tema dihapus.'; $themeId = 0;
        } elseif ($do === 'add_range' && $themeId) {
            // format: 2:255, 2:285-286, 112:1-4
            $added = 0;
            $map = [];
            foreach (preg_split('/[\s,;]+/', trim($_POST['ranges'])) as $rg) {
                if (!preg_match('/^(\d+):(\d+)(?:-(\d+))?$/', $rg, $m)) continue;
                $to = isset($m[3]) ? (int)$m[3] : (int)$m[2];
                for ($a = (int)$m[2]; $a <= min($to, (int)$m[2] + 300); $a++) {
                    $aid = DB::fetchColumn('SELECT id FROM ayahs WHERE surah_number=? AND ayah_number=?', [(int)$m[1], $a]);
                    if ($aid) { DB::query('INSERT IGNORE INTO ayah_themes (theme_id,ayah_id,note) VALUES (?,?,?)', [$themeId, $aid, trim($_POST['note'] ?? '') ?: null]); $added++; }
                }
            }
            $message = "✅ $added ayat diproses.";
        } elseif ($do === 'remove_ayah' && $themeId) {
            DB::query('DELETE FROM ayah_themes WHERE theme_id=? AND ayah_id=?', [$themeId, (int)$_POST['ayah_id']]);
            $message = '✅ Ayat dilepas dari tema.';
        }
    } catch (Throwable $e) { $message = '❌ ' . $e->getMessage(); $msgType = 'danger'; }
}

$themes = $tablesOk ? getThemes() : [];
$cur = null; foreach ($themes as $t) if ((int)$t['id'] === $themeId) $cur = $t;
$edit = null;
if (isset($_GET['edit'])) foreach ($themes as $t) if ((int)$t['id'] === (int)$_GET['edit']) $edit = $t;
?>
<?php if ($message): ?><div class="alert alert-<?= $msgType ?>"><?= e($message) ?></div><?php endif; ?>
<?php if (!$tablesOk): ?>
  <div class="alert alert-warning">Tabel tema belum ada. Jalankan <code>database_v2.sql</code> di phpMyAdmin, lalu <code>import_themes.php?key=themes_import_2024</code>.</div>
<?php else: ?>
<div style="display:grid;grid-template-columns:1fr 1.3fr;gap:1.5rem;align-items:start">
  <div class="card">
    <div class="card-head"><span class="card-title">🗂️ Daftar Tema</span><a href="themes.php" class="btn btn-secondary btn-sm">➕ Baru</a></div>
    <table class="data-table">
      <thead><tr><th></th><th>Tema</th><th>Ayat</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($themes as $t): ?>
        <tr>
          <td><?= e($t['icon']) ?></td>
          <td><a href="themes.php?theme=<?= $t['id'] ?>"><b><?= e($t['name_id']) ?></b></a><br><small style="color:var(--admin-muted)"><?= e($t['slug']) ?></small></td>
          <td><?= (int)$t['total'] ?></td>
          <td style="white-space:nowrap">
            <a class="btn btn-secondary btn-sm" href="themes.php?theme=<?= $t['id'] ?>&edit=<?= $t['id'] ?>">✏️</a>
            <form method="post" style="display:inline" onsubmit="return confirm('Hapus tema ini beserta daftar ayatnya?')">
              <input type="hidden" name="do" value="delete_theme"><input type="hidden" name="id" value="<?= $t['id'] ?>">
              <button class="btn btn-danger btn-sm">🗑</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div>
    <div class="card" style="margin-bottom:1.5rem">
      <div class="card-head"><span class="card-title"><?= $edit ? 'Edit Tema' : 'Tema Baru' ?></span></div>
      <form method="post" class="card-body">
        <input type="hidden" name="do" value="save_theme"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="form-row">
          <div class="form-group"><label class="form-label">Slug (URL)</label><input class="form-control" name="slug" required value="<?= e($edit['slug'] ?? '') ?>"></div>
          <div class="form-group"><label class="form-label">Ikon (emoji)</label><input class="form-control" name="icon" value="<?= e($edit['icon'] ?? '📌') ?>"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Nama (ID)</label><input class="form-control" name="name_id" required value="<?= e($edit['name_id'] ?? '') ?>"></div>
          <div class="form-group"><label class="form-label">Nama (EN)</label><input class="form-control" name="name_en" required value="<?= e($edit['name_en'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Deskripsi (ID)</label><input class="form-control" name="desc_id" value="<?= e($edit['desc_id'] ?? '') ?>"></div>
          <div class="form-group"><label class="form-label">Deskripsi (EN)</label><input class="form-control" name="desc_en" value="<?= e($edit['desc_en'] ?? '') ?>"></div>
        </div>
        <div class="form-group"><label class="form-label">Urutan</label><input class="form-control" type="number" name="sort_order" value="<?= (int)($edit['sort_order'] ?? count($themes) + 1) ?>"></div>
        <button class="btn btn-primary">💾 Simpan Tema</button>
      </form>
    </div>

    <?php if ($cur): ?>
    <div class="card">
      <div class="card-head"><span class="card-title"><?= e($cur['icon']) ?> Ayat dalam “<?= e($cur['name_id']) ?>”</span></div>
      <form method="post" class="card-body">
        <input type="hidden" name="do" value="add_range">
        <div class="form-group"><label class="form-label">Tambah ayat (pisahkan dengan koma/spasi)</label>
          <input class="form-control" name="ranges" placeholder="2:255, 2:285-286, 112:1-4" required>
          <div class="form-hint">Format <code>surah:ayat</code> atau rentang <code>surah:awal-akhir</code>.</div></div>
        <div class="form-group"><label class="form-label">Catatan (opsional)</label><input class="form-control" name="note"></div>
        <button class="btn btn-primary">➕ Tambahkan</button>
      </form>
      <?php $list = DB::fetchAll('SELECT x.ayah_id, a.surah_number, a.ayah_number, s.name_latin, LEFT(a.translation_id,70) tr FROM ayah_themes x JOIN ayahs a ON a.id=x.ayah_id JOIN surahs s ON s.id=a.surah_id WHERE x.theme_id=? ORDER BY a.surah_number,a.ayah_number LIMIT 300', [$themeId]); ?>
      <div style="max-height:360px;overflow:auto"><table class="data-table"><tbody>
        <?php foreach ($list as $r): ?>
          <tr><td style="white-space:nowrap"><?= e($r['name_latin']) ?> <?= $r['surah_number'] ?>:<?= $r['ayah_number'] ?></td><td><small><?= e($r['tr']) ?>…</small></td>
            <td><form method="post"><input type="hidden" name="do" value="remove_ayah"><input type="hidden" name="ayah_id" value="<?= $r['ayah_id'] ?>"><button class="btn btn-secondary btn-sm">✕</button></form></td></tr>
        <?php endforeach; ?>
      </tbody></table></div>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
