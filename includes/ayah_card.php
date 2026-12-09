<?php
// includes/ayah_card.php — Kartu ayat (dipakai semua halaman)
// Wajib   : $a (array ayat)
// Opsional: $lang, $showSurahName, $searchKw/$searchLang (highlight kata kunci),
//           $wordHits (ayah_id => [posisi kata]) untuk menyorot kata dari akar tertentu
$lang    = $lang ?? getCurrentLang();
$ayahId  = (int)$a['id'];
$sNum    = (int)$a['surah_number'];
$aNum    = (int)$a['ayah_number'];
$sName   = !empty($a['name_latin']) ? $a['name_latin'] : surahLatinName($sNum);
$tajwidData = getTajwidForAyah($ayahId);

// 1) tajwid -> 2) bungkus per kata -> 3) highlight kata kunci
$arabicHtml = highlightTajwid($a['arabic_text'], $tajwidData);
$wc = getWordCounts()[$ayahId] ?? 0;
$arabicHtml = wrapWords($arabicHtml, $wc, $wordHits[$ayahId] ?? [], $aNum === 1 && $sNum !== 1 && $sNum !== 9);

$kwActive = (isset($searchKw) && $searchKw !== '');
$kwLang   = $searchLang ?? '';
if ($kwActive && $kwLang === 'ar') $arabicHtml = highlightKeywordHtml($arabicHtml, $searchKw, true);
$transId = e($a['translation_id']);
$transEn = e($a['translation_en']);
$translit = e((string)($a['transliteration'] ?? ''));
if ($kwActive && $kwLang === 'id') $transId  = highlightKeywordHtml($transId, $searchKw);
if ($kwActive && $kwLang === 'en') $transEn  = highlightKeywordHtml($transEn, $searchKw);
if ($kwActive && $kwLang === 'tr') $translit = highlightKeywordHtml($translit, $searchKw);
$L = fn($id, $en) => $lang === 'id' ? $id : $en;
?>
<div class="ayah-card" id="ayah-<?= $aNum ?>" data-ayah="<?= $ayahId ?>" data-s="<?= $sNum ?>" data-a="<?= $aNum ?>" data-name="<?= e($sName) ?>">
  <div class="ayah-header">
    <div class="ayah-number"><?= $aNum ?></div>
    <div class="ayah-ref">
      <?php if (!empty($showSurahName)): ?>
        <a href="surah.php?s=<?= $sNum ?>#ayah-<?= $aNum ?>"><?= e($sName) ?></a> •
      <?php endif; ?>
      <?= $L('Ayat', 'Verse') ?> <?= $aNum ?>
    </div>
    <div class="ayah-meta">
      <button type="button" class="play-btn" data-play="<?= $sNum ?>:<?= $aNum ?>" title="<?= $L('Putar murottal', 'Play recitation') ?>"
        onclick="audioPlay(<?= $sNum ?>,<?= $aNum ?>)">▶</button>
      <span class="badge badge-juz">Juz <?= (int)$a['juz_number'] ?></span>
      <?php if (!empty($a['page'])): ?>
        <span class="badge badge-page"><?= $L('Hal.', 'Pg.') ?> <?= (int)$a['page'] ?></span>
      <?php endif; ?>
    </div>
  </div>

  <div class="ayah-arabic" dir="rtl"><?= $arabicHtml ?></div>

  <?php if ($translit !== ''): ?>
  <div class="ayah-transliteration"><?= $translit ?></div>
  <?php endif; ?>

  <div class="ayah-translations">
    <div class="translation-block">
      <div class="translation-lang">🇮🇩 Indonesia</div>
      <div class="trans-id"><?= $transId ?></div>
    </div>
    <div class="translation-block">
      <div class="translation-lang">🇬🇧 English</div>
      <div class="trans-en"><?= $transEn ?></div>
    </div>
  </div>

  <div class="ayah-actions">
    <button type="button" class="action-btn" onclick="openDrawer(<?= $ayahId ?>,'tafsir')">📖 Tafsir</button>
    <button type="button" class="action-btn" onclick="openDrawer(<?= $ayahId ?>,'asbab')">📜 <?= $L('Asbabun Nuzul', 'Asbab al-Nuzul') ?></button>
    <button type="button" class="action-btn" onclick="openDrawer(<?= $ayahId ?>,'tajwid')">🎨 Tajwid</button>
    <button type="button" class="action-btn" id="bm-<?= $ayahId ?>" onclick="toggleBookmark(<?= $ayahId ?>)">🔖 <?= $L('Tandai', 'Bookmark') ?></button>
    <button type="button" class="action-btn" onclick="copyAyah(<?= $ayahId ?>)">📋 <?= $L('Salin', 'Copy') ?></button>
  </div>
</div>
