<?php
// surah.php — Satu surah penuh
require_once __DIR__ . '/includes/layout.php';
startSession();

$AYAH_CARD = __DIR__ . '/includes/ayah_card.php';
$surahNum  = (int)($_GET['s'] ?? 1);
if ($surahNum < 1 || $surahNum > 114) { header('Location: index.php'); exit; }
$surah = getSurah($surahNum);
if (!$surah) { header('Location: index.php'); exit; }

$ayahs   = getAyahsBySurah($surahNum);
$prevNum = $surahNum > 1   ? $surahNum - 1 : null;
$nextNum = $surahNum < 114 ? $surahNum + 1 : null;

pubBegin($surah['name_latin'], 'surah');
$L = fn($id, $en) => $lang === 'id' ? $id : $en;
$nameField = $lang === 'id' ? 'name_id' : 'name_en';
?>
<div id="page-meta" data-surah="<?= $surahNum ?>" hidden></div>
<div class="surah-header">
  <div class="surah-name-arabic"><?= e($surah['name_arabic']) ?></div>
  <div class="surah-name-latin"><?= e($surah['name_latin']) ?></div>
  <div class="surah-name-trans"><?= e($surah[$nameField]) ?></div>
  <div class="surah-badges">
    <span class="surah-badge">📍 <?= e($surah['revelation']) ?></span>
    <span class="surah-badge">📖 <?= count($ayahs) ?> <?= $L('Ayat', 'Verses') ?></span>
    <span class="surah-badge">📚 <?= $L('Mulai Juz', 'Starts Juz') ?> <?= (int)$surah['juz_start'] ?></span>
    <span class="surah-badge">🔢 <?= $L('Surah ke-', 'Surah No.') ?><?= $surah['number'] ?></span>
  </div>
  <?php if (!empty($surah['description_id']) || !empty($surah['description_en'])): ?>
  <p class="surah-desc"><?= e($lang === 'id' ? $surah['description_id'] : $surah['description_en']) ?></p>
  <?php endif; ?>
</div>

<div class="surah-nav">
  <?php if ($prevNum): ?><a href="surah.php?s=<?= $prevNum ?>" class="action-btn">← <?= $L('Surah Sebelumnya', 'Previous Surah') ?></a><?php endif; ?>
  <a href="index.php" class="action-btn" style="margin:0 auto">🏠 <?= $L('Beranda', 'Home') ?></a>
  <?php if ($nextNum): ?><a href="surah.php?s=<?= $nextNum ?>" class="action-btn"><?= $L('Surah Berikutnya', 'Next Surah') ?> →</a><?php endif; ?>
</div>

<?php readerToolbar(); ?>

<?php if ($surahNum !== 9 && $surahNum !== 1): ?>
<div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
<?php endif; ?>

<?php foreach ($ayahs as $a) { $showSurahName = false; include $AYAH_CARD; } ?>

<div class="surah-nav" style="margin-top:2rem">
  <?php if ($prevNum): ?><a href="surah.php?s=<?= $prevNum ?>" class="btn-nav">← <?= $L('Surah Sebelumnya', 'Previous') ?></a><?php endif; ?>
  <?php if ($nextNum): ?><a href="surah.php?s=<?= $nextNum ?>" class="btn-nav" style="margin-left:auto"><?= $L('Surah Berikutnya', 'Next Surah') ?> →</a><?php endif; ?>
</div>
<?php pubEnd(); ?>
