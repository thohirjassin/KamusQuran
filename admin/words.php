<?php
$pageTitle = 'Analisis Per Kata';
require_once __DIR__ . '/includes/header.php';

$message = ''; $msgType = 'success';
$s = (int)($_GET['s'] ?? 1); $a = (int)($_GET['a'] ?? 1);
$ok = true;
try { DB::fetchColumn('SELECT 1 FROM words LIMIT 1'); } catch (Throwable $e) { $ok = false; }

if ($ok && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $root = trim($_POST['root']);
        DB::query('UPDATE words SET arabic=?, transliteration=?, translation_id=?, translation_en=?, root=?, root_norm=?, lemma=? WHERE id=?', [
            trim($_POST['arabic']), trim($_POST['transliteration']) ?: null, trim($_POST['translation_id']) ?: null, trim($_POST['translation_en']) ?: null,
            $root ?: null, $root ? arNormalizeRoot($root) : null, trim($_POST['lemma']) ?: null, (int)$_POST['id']]);
        $message = '✅ Kata diperbarui.';
    } catch (Throwable $e) { $message = '❌ ' . $e->getMessage(); $msgType = 'danger'; }
}
$total = $ok ? (int)DB::fetchColumn('SELECT COUNT(*) FROM words') : 0;
$rows = $ok ? DB::fetchAll('SELECT w.* FROM words w WHERE w.surah_number=? AND w.ayah_number=? ORDER BY w.position', [$s, $a]) : [];
?>
<?php if ($message): ?><div class="alert alert-<?= $msgType ?>"><?= e($message) ?></div><?php endif; ?>
<?php if (!$ok): ?>
  <div class="alert alert-warning">Tabel <code>words</code> belum ada. Jalankan <code>database_v2.sql</code> lalu <code>import_words.php?key=words_import_2024</code>.</div>
<?php else: ?>
<div class="card" style="margin-bottom:1.5rem"><div class="card-body" style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap">
  <form method="get" style="display:flex;gap:.7rem;align-items:flex-end;flex-wrap:wrap">
    <div><label class="form-label">Surah</label><input class="form-control" type="number" name="s" min="1" max="114" value="<?= $s ?>" style="width:100px"></div>
    <div><label class="form-label">Ayat</label><input class="form-control" type="number" name="a" min="1" value="<?= $a ?>" style="width:100px"></div>
    <button class="btn btn-primary">Tampilkan</button>
  </form>
  <span class="badge badge-info">Total kata terimpor: <?= number_format($total) ?></span>
  <a class="btn btn-secondary btn-sm" target="_blank" href="../import_words.php?key=words_import_2024">⬇ Import / ulangi</a>
</div></div>
<?php foreach ($rows as $w): ?>
<form method="post" class="card" style="margin-bottom:.8rem"><div class="card-body" style="display:grid;grid-template-columns:50px 1.1fr 1fr 1fr 1fr .8fr .9fr auto;gap:.5rem;align-items:end">
  <input type="hidden" name="id" value="<?= $w['id'] ?>">
  <div><b>#<?= $w['position'] ?></b></div>
  <div><label class="form-label">Arab</label><input class="form-control" dir="rtl" name="arabic" value="<?= e($w['arabic']) ?>"></div>
  <div><label class="form-label">Translit</label><input class="form-control" name="transliteration" value="<?= e($w['transliteration']) ?>"></div>
  <div><label class="form-label">Arti (ID)</label><input class="form-control" name="translation_id" value="<?= e($w['translation_id']) ?>"></div>
  <div><label class="form-label">Arti (EN)</label><input class="form-control" name="translation_en" value="<?= e($w['translation_en']) ?>"></div>
  <div><label class="form-label">Akar</label><input class="form-control" dir="rtl" name="root" value="<?= e($w['root']) ?>"></div>
  <div><label class="form-label">Lemma</label><input class="form-control" dir="rtl" name="lemma" value="<?= e($w['lemma']) ?>"></div>
  <button class="btn btn-primary btn-sm">💾</button>
</div></form>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="alert alert-warning">Belum ada data kata untuk ayat ini.</div><?php endif; ?>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
