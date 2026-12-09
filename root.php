<?php
// root.php — Mu'jam: pencarian akar kata Arab beserta seluruh turunannya
require_once __DIR__ . '/includes/layout.php';
startSession();

$AYAH_CARD = __DIR__ . '/includes/ayah_card.php';
$rawRoot   = trim($_GET['r'] ?? '');
$rootNorm  = $rawRoot !== '' ? arNormalizeRoot($rawRoot) : '';
$page      = max(1, (int)($_GET['page'] ?? 1));
$hasWords  = true;
$info = null; $derivs = []; $res = null; $wordHits = [];

try {
    DB::fetchColumn('SELECT 1 FROM words LIMIT 1');
    if ($rootNorm !== '') {
        $info = getRootInfo($rootNorm);
        if ($info) {
            $derivs   = getRootDerivatives($rootNorm, getCurrentLang());
            $res      = getRootAyahs($rootNorm, $page);
            $wordHits = getRootHitPositions($rootNorm, array_map(fn($a) => (int)$a['id'], $res['results']));
        }
    }
} catch (Throwable $e) { $hasWords = false; }

pubBegin($info ? 'Akar ' . spacedRoot($info['root']) : "Mu'jam", 'root');
$L = fn($id, $en) => $lang === 'id' ? $id : $en;
?>
<div class="search-section">
  <div class="search-title"><?= $L("🌱 Mu'jam — Pencarian Akar Kata", "🌱 Mu'jam — Root Search") ?></div>
  <form method="GET" action="root.php" class="search-form" data-ajax-form>
    <div class="suggest-wrap">
      <input type="text" name="r" class="search-input" dir="auto" autocomplete="off" data-suggest="root"
        placeholder="<?= $L('Ketik akar kata Arab, mis. علم atau ع ل م', 'Type an Arabic root, e.g. علم or ع ل م') ?>" value="<?= e($rawRoot) ?>">
      <div class="suggest-box" hidden></div>
    </div>
    <button type="submit" class="search-btn"><?= $L('🔍 Cari Akar', '🔍 Find Root') ?></button>
  </form>
  <p style="color:rgba(255,255,255,.6);font-size:.8rem;margin-top:.75rem">
    <?= $L('💡 Akar kata (3 huruf dasar) menghimpun semua turunan: fi\'il, isim fa\'il, mashdar, dll. Contoh: ع-ل-م → علم، عالم، علماء، يعلمون…',
           '💡 A root (3 base letters) gathers all derivatives: verbs, participles, verbal nouns, etc. e.g. ع-ل-م → علم، عالم، علماء، يعلمون…') ?>
  </p>
</div>

<?php if (!$hasWords): ?>
  <div class="no-results"><div class="no-results-icon">🧩</div>
    <h3><?= $L('Data per kata belum diimpor', 'Word data not imported yet') ?></h3>
    <p><?= $L('Jalankan database_v2.sql lalu import_words.php (lihat petunjuk).', 'Run database_v2.sql then import_words.php.') ?></p></div>

<?php elseif ($rootNorm === ''): ?>
  <?php $top = getTopRoots(72); ?>
  <div class="section-title"><span class="icon">🔥</span><?= $L('Akar Kata Terbanyak', 'Most Frequent Roots') ?></div>
  <?php if (!$top): ?>
    <div class="no-results"><p><?= $L('Belum ada data akar kata. Jalankan import_words.php.', 'No root data yet. Run import_words.php.') ?></p></div>
  <?php else: ?>
  <div class="root-grid">
    <?php foreach ($top as $r): ?>
      <a class="root-chip" href="root.php?r=<?= urlencode($r['root_norm']) ?>">
        <span class="root-ar"><?= e(spacedRoot($r['root'])) ?></span><span class="root-n"><?= $r['c'] ?>×</span>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

<?php elseif (!$info): ?>
  <div class="no-results"><div class="no-results-icon">🌱</div>
    <h3><?= $L('Akar kata tidak ditemukan', 'Root not found') ?></h3>
    <p><?= $L('Periksa ejaan akar (3–4 huruf), mis. علم، رحم، كتب.', 'Check the spelling (3–4 letters), e.g. علم، رحم، كتب.') ?></p></div>

<?php else: ?>
  <div class="root-hero">
    <div class="root-big" dir="rtl"><?= e(spacedRoot($info['root'])) ?></div>
    <div class="root-stats">
      <span><b><?= number_format($info['total_words']) ?></b> <?= $L('kata', 'words') ?></span>
      <span><b><?= number_format($info['total_ayahs']) ?></b> <?= $L('ayat', 'verses') ?></span>
      <span><b><?= count($derivs) ?></b> <?= $L('bentuk turunan', 'derived forms') ?></span>
    </div>
  </div>

  <div class="section-title"><span class="icon">🧬</span><?= $L('Turunan Kata', 'Derivatives') ?></div>
  <div class="deriv-table-wrap">
    <table class="deriv-table">
      <thead><tr>
        <th><?= $L('Kata dasar (lemma)', 'Lemma') ?></th><th><?= $L('Contoh', 'Example') ?></th>
        <th><?= $L('Bentuk kata', 'Form') ?></th><th><?= $L('Arti', 'Meaning') ?></th><th>#</th>
      </tr></thead>
      <tbody>
      <?php foreach ($derivs as $d): ?>
        <tr>
          <td class="ar" dir="rtl"><?= e($d['lemma']) ?></td>
          <td class="ar" dir="rtl"><?= e($d['sample_arabic']) ?></td>
          <td><?= e($d['form']) ?><?= $d['wazan'] ? '<br><small>' . e($d['wazan']) . '</small>' : '' ?></td>
          <td><?= e($d['meaning']) ?></td>
          <td><?= (int)$d['c'] ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="section-title"><span class="icon">📖</span><?= $L('Ayat yang memuat akar ini', 'Verses containing this root') ?> (<?= number_format($res['total']) ?>)</div>
  <?php readerToolbar(); ?>
  <?php foreach ($res['results'] as $a) { $showSurahName = true; include $AYAH_CARD; } ?>
  <?= paginationLinks($page, $res['pages'], 'root.php?r=' . urlencode($rootNorm)) ?>
<?php endif; ?>
<?php pubEnd(); ?>
