<?php
// juz.php — Telusur per Juz
require_once __DIR__ . '/includes/layout.php';
startSession();

$AYAH_CARD = __DIR__ . '/includes/ayah_card.php';
$juzList = getJuzList();
$juzNum  = (int)($_GET['j'] ?? 0);
$ayahs   = [];
$juzInfo = null;
if ($juzNum >= 1 && $juzNum <= 30) {
    $ayahs = getAyahsByJuz($juzNum);
    foreach ($juzList as $j) if ((int)$j['number'] === $juzNum) { $juzInfo = $j; break; }
}
pubBegin($juzNum ? "Juz $juzNum" : 'Juz', 'juz');
$L = fn($id, $en) => $lang === 'id' ? $id : $en;
?>
<?php if ($juzNum && $juzInfo): ?>
  <div class="surah-header" style="margin-bottom:1.5rem">
    <div style="font-size:1rem;color:rgba(255,255,255,.6);margin-bottom:.5rem"><?= $L('Juz ke-', 'Juz') ?></div>
    <div style="font-family:var(--font-display);font-size:3rem;font-weight:700;color:var(--gold-light)"><?= $juzNum ?></div>
    <div class="surah-badges" style="margin-top:.75rem">
      <span class="surah-badge"><?= $L('Mulai', 'Starts') ?>: Q.S. <?= $juzInfo['surah_start'] ?>:<?= $juzInfo['ayah_start'] ?></span>
      <span class="surah-badge"><?= $L('Akhir', 'Ends') ?>: Q.S. <?= $juzInfo['surah_end'] ?>:<?= $juzInfo['ayah_end'] ?></span>
      <span class="surah-badge"><?= count($ayahs) ?> <?= $L('Ayat', 'Verses') ?></span>
    </div>
  </div>

  <!-- Navigasi cepat antar juz -->
  <div class="juz-strip">
    <?php for ($j = 1; $j <= 30; $j++): ?>
      <a href="juz.php?j=<?= $j ?>" class="<?= $j === $juzNum ? 'active' : '' ?>"><?= $j ?></a>
    <?php endfor; ?>
  </div>

  <div class="surah-nav">
    <?php if ($juzNum > 1): ?><a href="juz.php?j=<?= $juzNum - 1 ?>" class="action-btn">← <?= $L('Juz Sebelumnya', 'Previous') ?></a><?php endif; ?>
    <?php if ($juzNum < 30): ?><a href="juz.php?j=<?= $juzNum + 1 ?>" class="action-btn" style="margin-left:auto"><?= $L('Juz Berikutnya', 'Next') ?> →</a><?php endif; ?>
  </div>

  <?php readerToolbar(); ?>
  <?php
  $currentSurah = null;
  foreach ($ayahs as $a):
      if ($currentSurah !== $a['surah_number']):
          $currentSurah = $a['surah_number']; ?>
  <div class="section-title" style="margin-top:<?= $currentSurah === ($ayahs[0]['surah_number'] ?? 0) ? '0' : '2rem' ?>">
    <span class="icon">📖</span>
    <a href="surah.php?s=<?= $a['surah_number'] ?>" style="color:var(--emerald)">
      <?= $lang === 'id' ? e($a['name_id']) : e($a['name_en']) ?> (<?= e($a['name_latin']) ?>)
    </a>
    <span style="font-family:var(--font-arabic);font-size:1.2rem;color:var(--gold);font-weight:400;margin-left:.5rem"><?= e($a['name_arabic']) ?></span>
  </div>
  <?php endif;
      $showSurahName = false; include $AYAH_CARD;
  endforeach; ?>
<?php else: ?>
  <div class="section-title"><span class="icon">📚</span><?= $L('Pilih Juz', 'Select a Juz') ?></div>
  <div class="juz-grid">
    <?php for ($j = 1; $j <= 30; $j++): ?>
    <a href="juz.php?j=<?= $j ?>" class="juz-btn"><span class="juz-num"><?= $j ?></span>Juz</a>
    <?php endfor; ?>
  </div>
<?php endif; ?>
<?php pubEnd(); ?>
