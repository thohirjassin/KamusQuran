<?php
// search.php — Pencarian (kata kunci, fonetik/transliterasi, akar kata)
require_once __DIR__ . '/includes/layout.php';
startSession();

$AYAH_CARD  = __DIR__ . '/includes/ayah_card.php';
$searchKw   = clean($_GET['q'] ?? '');
$searchLang = $_GET['sl'] ?? getCurrentLang();
if (!in_array($searchLang, ['id', 'en', 'ar', 'tr', 'root'], true)) $searchLang = 'id';
$searchPage = max(1, (int)($_GET['page'] ?? 1));
$searchResults = null;

if ($searchKw !== '') {
    if ($searchLang === 'root') pubRedirect('root.php?r=' . urlencode($searchKw));
    if (arContainsLetters($searchKw) && $searchLang !== 'ar') $searchLang = 'ar'; // otomatis
    // Langsung ke tujuan jika input jelas ("ayat kursi", "al-ikhlas", "2:255")
    if ($searchPage === 1 && empty($_GET['nodirect']) && ($direct = resolveDirect($searchKw))) {
        pubRedirect($direct);
    }
    $searchResults = searchAyahs($searchKw, $searchLang, $searchPage);
}
pubBegin(getCurrentLang() === 'id' ? 'Pencarian Ayat' : 'Search Verses', 'search');
$L = fn($id, $en) => $lang === 'id' ? $id : $en;
?>
<div class="search-section">
  <div class="search-title"><?= $L('🔍 Pencarian Ayat Al-Quran', '🔍 Quran Verse Search') ?></div>
  <?php searchBox($searchKw, $searchLang); ?>
  <p style="color:rgba(255,255,255,.6);font-size:.8rem;margin-top:.75rem">
    <?= $L('💡 Coba: “ayat kursi”, “al-ikhlas”, “2:255”, kata Indonesia/Inggris, teks Arab, transliterasi Latin, atau akar kata (ع ل م).',
           '💡 Try: “ayat kursi”, “al-ikhlas”, “2:255”, English/Indonesian words, Arabic text, Latin transliteration, or a root (ع ل م).') ?>
  </p>
</div>

<?php if ($searchResults !== null): ?>
  <div class="section-title"><span class="icon">📊</span>
    <?= $lang === 'id' ? "Hasil: {$searchResults['total']} ayat ditemukan" : "Results: {$searchResults['total']} verses found" ?>
    — <em style="font-weight:400">“<?= e($searchKw) ?>”</em>
  </div>
  <?php if (!$searchResults['results']): ?>
    <div class="no-results">
      <div class="no-results-icon">🔍</div>
      <h3><?= $L('Tidak ada hasil', 'No results found') ?></h3>
      <p><?= $L('Coba kata kunci lain, pilih bahasa lain, atau cari lewat transliterasi/akar kata.', 'Try other keywords, another language, transliteration or a root.') ?></p>
    </div>
  <?php else: ?>
    <?php readerToolbar(); ?>
    <?php foreach ($searchResults['results'] as $a) { $showSurahName = true; include $AYAH_CARD; } ?>
    <?= paginationLinks($searchPage, $searchResults['pages'], 'search.php?q=' . urlencode($searchKw) . '&sl=' . $searchLang) ?>
  <?php endif; ?>
<?php else: ?>
  <div class="section-title"><span class="icon">🌟</span><?= $L('Pencarian Populer', 'Popular Searches') ?></div>
  <div class="chip-row">
    <?php
    $popular = $lang === 'id'
      ? ['rahmat','iman','shalat','zakat','taqwa','sabar','syukur','jannah','neraka','rezeki']
      : ['mercy','faith','prayer','patience','gratitude','paradise','guidance','love','knowledge','truth'];
    foreach ($popular as $kw): ?>
      <a class="chip" href="search.php?q=<?= urlencode($kw) ?>&sl=<?= $lang ?>"><?= e($kw) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="section-title"><span class="icon">⭐</span><?= $L('Ayat Populer', 'Famous Verses') ?></div>
  <div class="chip-row">
    <?php foreach (array_slice(famousVerses(), 0, 10) as $f): ?>
      <a class="chip" href="surah.php?s=<?= $f['s'] ?>#ayah-<?= $f['a'] ?>"><?= e($lang === 'id' ? $f['id'] : $f['en']) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="section-title"><span class="icon">🎯</span><?= $L('Langsung ke Ayat', 'Go to Verse') ?></div>
  <div class="card-box">
    <form onsubmit="event.preventDefault();jumpToAyah(document.getElementById('gs').value,document.getElementById('ga').value)" class="goto-form">
      <div><label><?= $L('No. Surah', 'Surah No.') ?></label><input id="gs" type="number" min="1" max="114" placeholder="1-114"></div>
      <div><label><?= $L('No. Ayat', 'Verse No.') ?></label><input id="ga" type="number" min="1" placeholder="1…"></div>
      <button type="submit" class="search-btn"><?= $L('Pergi', 'Go') ?> →</button>
    </form>
  </div>
<?php endif; ?>
<?php pubEnd(); ?>
