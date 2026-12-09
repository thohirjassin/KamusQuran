<?php
// index.php — Beranda
require_once __DIR__ . '/includes/layout.php';

// Kompatibilitas tautan lama: index.php?q=...
if (isset($_GET['q']) && trim($_GET['q']) !== '') {
    header('Location: search.php?q=' . urlencode($_GET['q']) . '&sl=' . urlencode($_GET['sl'] ?? 'id'));
    exit;
}

$AYAH_CARD = __DIR__ . '/includes/ayah_card.php';
startSession(); pubBegin(getCurrentLang() === 'id' ? 'Beranda' : 'Home', 'home');
$L = fn($id, $en) => $lang === 'id' ? $id : $en;
?>
<div class="hero">
  <div class="hero-ayah-arabic">إِنَّا نَحْنُ نَزَّلْنَا الذِّكْرَ وَإِنَّا لَهُ لَحَافِظُونَ</div>
  <div class="hero-ayah-trans">
    <?= $L('"Sesungguhnya Kamilah yang menurunkan Al-Quran, dan pasti Kami (pula) yang memeliharanya." (Al-Hijr: 9)',
           '"Indeed, it is We who sent down the Quran and indeed, We will be its guardian." (Al-Hijr: 9)') ?>
  </div>
  <h1 class="hero-title"><?= APP_NAME ?></h1>
  <p class="hero-sub">
    <?= $L('Ensiklopedia digital Al-Quran dengan terjemahan, tafsir, tajwid, asbabun nuzul &amp; analisis per kata',
           'Digital Quran encyclopedia with translation, tafsir, tajwid, asbab al-nuzul &amp; word-by-word analysis') ?>
  </p>
  <?php searchBox('', $lang, 'max-width:680px;margin:0 auto'); ?>
  <div class="hero-links">
    <a href="root.php"><?= $L('🌱 Cari akar kata (Mu\'jam)', '🌱 Root search (Mu\'jam)') ?></a>
    <a href="tema.php"><?= $L('🗂️ Indeks tema', '🗂️ Thematic index') ?></a>
    <a href="surah.php?s=2#ayah-255"><?= $L('⭐ Ayat Kursi', '⭐ Ayat al-Kursi') ?></a>
  </div>
</div>

<!-- Terakhir dibaca & penanda (diisi JavaScript dari localStorage) -->
<div id="resume-box" class="resume-box" hidden></div>
<div id="bookmark-box" class="bookmark-box" hidden></div>

<div class="section-title"><span class="icon">📚</span><?= $L('Pilih Juz', 'Select Juz') ?></div>
<div class="juz-grid">
  <?php for ($j = 1; $j <= 30; $j++): ?>
  <a href="juz.php?j=<?= $j ?>" class="juz-btn"><span class="juz-num"><?= $j ?></span>Juz</a>
  <?php endfor; ?>
</div>

<div class="section-title">
  <span class="icon">📖</span><?= $L('Surah Al-Fatihah — Pembuka', 'Surah Al-Fatihah — The Opening') ?>
</div>
<?php readerToolbar(); ?>
<div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
<?php
foreach (getAyahsBySurah(1) as $a) { $showSurahName = false; include $AYAH_CARD; }
?>
<p style="text-align:center;margin-top:1rem">
  <a href="surah.php?s=1" style="color:var(--emerald);font-weight:600">
    <?= $L('Buka Surah Al-Fatihah lengkap →', 'Open full Surah Al-Fatihah →') ?>
  </a>
</p>
<?php pubEnd(); ?>
