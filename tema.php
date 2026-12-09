<?php
// tema.php — Indeks tematik ayat
require_once __DIR__ . '/includes/layout.php';
startSession();

require_once __DIR__ . '/includes/themes_seed.php';

/** Hubungkan tema awal ke ayat yang sudah ada (otomatis; dibatasi sekali per 10 menit per sesi). */
function maybeSyncThemes(): void {
    if (!empty($_SESSION['theme_sync']) && time() - $_SESSION['theme_sync'] < 600 && empty($_GET['sync'])) return;
    try {
        $seedSlugs = array_keys(themeSeed());
        $have  = (int)DB::fetchColumn('SELECT COUNT(*) FROM themes');
        $empty = (int)DB::fetchColumn('SELECT COUNT(*) FROM themes t WHERE NOT EXISTS (SELECT 1 FROM ayah_themes x WHERE x.theme_id=t.id)');
        if ($have < count($seedSlugs) || $empty > 0) syncThemeSeed();
        $_SESSION['theme_sync'] = time();
    } catch (Throwable $e) { /* tabel belum dibuat */ }
}
maybeSyncThemes();

$AYAH_CARD = __DIR__ . '/includes/ayah_card.php';
$themes = getThemes();
$slug   = trim($_GET['t'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$theme  = null; $res = null;
foreach ($themes as $t) if ($t['slug'] === $slug) { $theme = $t; break; }
if ($theme) $res = getThemeAyahs((int)$theme['id'], $page);

pubBegin($theme ? ($lang === 'id' ? $theme['name_id'] : $theme['name_en']) : (getCurrentLang() === 'id' ? 'Indeks Tema' : 'Thematic Index'), 'tema');
$L = fn($id, $en) => $lang === 'id' ? $id : $en;
?>
<?php if (!$theme): ?>
  <div class="section-title"><span class="icon">🗂️</span><?= $L('Indeks Tematik Al-Quran', 'Thematic Index of the Quran') ?></div>
  <?php if (!$themes): ?>
    <div class="no-results"><p><?= $L('Tema belum diimpor. Jalankan database_v2.sql lalu import_themes.php.', 'Themes not imported. Run database_v2.sql then import_themes.php.') ?></p></div>
  <?php else: ?>
  <div class="theme-grid">
    <?php foreach ($themes as $t): ?>
      <a class="theme-card" href="tema.php?t=<?= e($t['slug']) ?>">
        <span class="theme-icon"><?= e($t['icon']) ?></span>
        <span class="theme-name"><?= e($lang === 'id' ? $t['name_id'] : $t['name_en']) ?></span>
        <span class="theme-desc"><?= e($lang === 'id' ? $t['desc_id'] : $t['desc_en']) ?></span>
        <span class="theme-count"><?= (int)$t['total'] ?> <?= $L('ayat', 'verses') ?></span>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
<?php else: ?>
  <div class="surah-header">
    <div style="font-size:2.4rem"><?= e($theme['icon']) ?></div>
    <div class="surah-name-latin"><?= e($lang === 'id' ? $theme['name_id'] : $theme['name_en']) ?></div>
    <p class="surah-desc"><?= e($lang === 'id' ? $theme['desc_id'] : $theme['desc_en']) ?></p>
    <div class="surah-badges"><span class="surah-badge"><?= $res['total'] ?> <?= $L('ayat', 'verses') ?></span></div>
  </div>
  <div class="chip-row">
    <?php foreach ($themes as $t): ?>
      <a class="chip <?= $t['slug'] === $slug ? 'chip-active' : '' ?>" href="tema.php?t=<?= e($t['slug']) ?>"><?= e($t['icon']) ?> <?= e($lang === 'id' ? $t['name_id'] : $t['name_en']) ?></a>
    <?php endforeach; ?>
  </div>
  <?php if (!$res['results']): ?>
    <div class="no-results">
      <div class="no-results-icon">🗂️</div>
      <h3><?= $L('Belum ada ayat pada tema ini', 'No verses in this theme yet') ?></h3>
      <p><?= $L('Surah yang dirujuk tema ini mungkin belum diimpor ke database. Jalankan import_missing.php, lalu buka <a href="tema.php?t=' . e($slug) . '&sync=1">sinkronkan tema</a>. Admin juga dapat menambah ayat di Admin → Tema.',
                'The surahs referenced by this theme may not be imported yet. Run import_missing.php, then <a href="tema.php?t=' . e($slug) . '&sync=1">sync themes</a>. Admins can also add verses under Admin → Themes.') ?></p>
    </div>
  <?php else: ?>
  <?php readerToolbar(); ?>
  <?php foreach ($res['results'] as $a) { $showSurahName = true; include $AYAH_CARD; } ?>
  <?php endif; ?>
  <?= paginationLinks($page, $res['pages'], 'tema.php?t=' . urlencode($slug)) ?>
<?php endif; ?>
<?php pubEnd(); ?>
