<?php
// includes/layout.php — Kerangka halaman publik (header, sidebar, toolbar baca, pemutar audio)
// Pemakaian di tiap halaman:
//     require_once __DIR__ . '/includes/layout.php';
//     pubBegin('Judul', 'home');      // 'home' | 'search' | 'juz' | 'root' | 'tema' | 'tajwid' | 'surah'
//     ... isi <main> ...
//     pubEnd();
//
// Permintaan dari fetch() (header X-Requested-With: fetch) hanya menerima isi <main>
// sehingga navigasi tidak me-reload seluruh halaman.

require_once __DIR__ . '/helpers.php';

function isFetchRequest(): bool {
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

/** Tangani ?lang=xx secara generik: set bahasa lalu redirect ke URL yang sama tanpa param lang. */
function handleLangSwitch(): void {
    if (!isset($_GET['lang'])) return;
    setLang($_GET['lang']);
    $q = $_GET; unset($q['lang']);
    $path = strtok($_SERVER['REQUEST_URI'], '?');
    header('Location: ' . $path . ($q ? '?' . http_build_query($q) : ''));
    exit;
}

/** Redirect yang aman untuk navigasi AJAX (fragment #ayah-N tidak hilang). */
function pubRedirect(string $url): void {
    if (isFetchRequest()) {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo '<!--GOTO:' . htmlspecialchars($url, ENT_NOQUOTES) . '-->';
    } else {
        header('Location: ' . $url);
    }
    exit;
}

function langUrl(string $l): string {
    $q = $_GET; $q['lang'] = $l;
    return strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($q);
}

function pubBegin(string $title, string $active = '', array $opts = []): void {
    global $lang, $PUB_ACTIVE;
    startSession();
    handleLangSwitch();
    $lang = getCurrentLang();
    $PUB_ACTIVE = $active;

    if (isFetchRequest()) {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo '<!--NAV:' . json_encode(['title' => $title . ' — ' . APP_NAME, 'active' => $active, 'lang' => $lang], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '-->';
        return;
    }

    $surahs = getSurahList();
    $totals = array_map(fn($s) => (int)$s['total_ayahs'], $surahs);
    $L = fn($id, $en) => $lang === 'id' ? $id : $en;
    $nav = [
        'home'   => ['index.php',        $L('Beranda', 'Home')],
        'search' => ['search.php',       $L('Pencarian', 'Search')],
        'juz'    => ['juz.php',          $L('Per Juz', 'By Juz')],
        'root'   => ['root.php',         $L('Akar Kata', 'Roots')],
        'tema'   => ['tema.php',         $L('Tema', 'Themes')],
        'tajwid' => ['tajwid_guide.php', $L('Tajwid', 'Tajwid')],
    ];
    ?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — <?= APP_NAME ?></title>
<script>
  // Terapkan tema & preferensi baca sebelum render agar tidak berkedip
  (function(){try{var p=JSON.parse(localStorage.getItem('quran_prefs')||'{}');var c=document.documentElement.classList;
    if(p.dark)c.add('dark');if(p.hideTrans)c.add('hide-trans');if(p.hideTranslit)c.add('hide-translit');
    if(p.tajwid===false)c.add('no-tajwid');if(p.rasm==='indopak')c.add('rasm-indopak');
    if(p.size)document.documentElement.style.setProperty('--arabic-size',p.size+'rem');}catch(e){}})();
</script>
<link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?>">
<link rel="stylesheet" href="assets/css/features.css?v=<?= @filemtime(__DIR__ . '/../assets/css/features.css') ?>">
</head>
<body>
<input type="hidden" id="current-lang" value="<?= e($lang) ?>">

<header class="site-header">
  <div class="header-inner">
    <button class="hamburger" id="menu-toggle" type="button" aria-label="Menu" aria-expanded="false" onclick="toggleSidebar()">☰</button>
    <div class="logo-wrap">
      <a href="index.php" style="display:flex;align-items:center;gap:.75rem;text-decoration:none">
        <div class="logo-icon">☪</div>
        <div class="logo-text">
          <span class="logo-title"><?= APP_NAME ?></span>
          <span class="logo-sub">Al-Quran Digital Encyclopedia</span>
        </div>
      </a>
    </div>
    <nav class="header-nav" id="header-nav">
      <?php foreach ($nav as $key => [$href, $label]): ?>
        <a href="<?= $href ?>" data-nav="<?= $key ?>" class="<?= $active === $key ? 'active' : '' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <button class="icon-btn" id="dark-toggle" type="button" title="Dark mode" onclick="toggleDark()">🌙</button>
    <div class="lang-switch">
      <a class="lang-btn <?= $lang === 'id' ? 'active' : '' ?>" data-noajax href="<?= e(langUrl('id')) ?>">ID</a>
      <a class="lang-btn <?= $lang === 'en' ? 'active' : '' ?>" data-noajax href="<?= e(langUrl('en')) ?>">EN</a>
    </div>
  </div>
</header>
<div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar(false)"></div>

<div class="layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-section sidebar-mobile-nav">
      <?php foreach ($nav as $key => [$href, $label]): ?>
        <a href="<?= $href ?>" data-nav="<?= $key ?>" class="sidebar-link <?= $active === $key ? 'active' : '' ?>"><span><?= $label ?></span></a>
      <?php endforeach; ?>
    </div>
    <div class="sidebar-section sidebar-search">
      <input type="text" id="surah-filter" autocomplete="off"
        placeholder="<?= $L('Cari surah...', 'Search surah...') ?>" oninput="filterSurahs(this.value)">
    </div>
    <div class="sidebar-section">
      <div class="sidebar-label"><?= $L('Daftar Surah', 'Surah List') ?></div>
      <?php foreach ($surahs as $s): ?>
      <a href="surah.php?s=<?= $s['number'] ?>" class="sidebar-link" data-sn="<?= $s['number'] ?>"
         data-surah="<?= e(strtolower($s['name_latin'] . ' ' . $s['name_id'] . ' ' . $s['name_en'] . ' ' . $s['number'])) ?>">
        <span class="num"><?= $s['number'] ?></span>
        <span><?= e($s['name_latin']) ?></span>
        <span class="arabic-mini"><?= e($s['name_arabic']) ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </aside>

  <main class="main-content" id="main">
<?php
}

function pubEnd(): void {
    global $lang;
    if (isFetchRequest()) return;
    $L = fn($id, $en) => $lang === 'id' ? $id : $en;
    $surahs = DB::fetchAll('SELECT number,total_ayahs FROM surahs ORDER BY number');
    $totals = array_map(fn($s) => (int)$s['total_ayahs'], $surahs);
    ?>
  </main>
</div>

<!-- Popover analisis per kata -->
<div id="word-pop" class="word-pop" role="dialog" hidden></div>
<!-- Popover hukum tajwid -->
<div id="tajwid-pop" class="tajwid-pop" role="dialog" hidden></div>

<!-- Drawer Tafsir / Asbabun Nuzul / Tajwid -->
<div class="drawer-overlay" id="drawer-overlay" onclick="closeDrawer()"></div>
<aside class="drawer" id="drawer" aria-hidden="true">
  <div class="drawer-head">
    <div>
      <div class="drawer-title" id="drawer-title">—</div>
      <div class="drawer-sub" id="drawer-sub"></div>
    </div>
    <button class="icon-btn dark-ink" type="button" onclick="closeDrawer()" aria-label="Tutup">✕</button>
  </div>
  <div class="drawer-arabic" id="drawer-arabic"></div>
  <div class="drawer-tabs">
    <button class="drawer-tab" data-tab="tafsir" onclick="drawerTab('tafsir')">📖 Tafsir</button>
    <button class="drawer-tab" data-tab="asbab"  onclick="drawerTab('asbab')">📜 <?= $L('Asbabun Nuzul', 'Asbab al-Nuzul') ?></button>
    <button class="drawer-tab" data-tab="tajwid" onclick="drawerTab('tajwid')">🎨 Tajwid</button>
  </div>
  <div class="drawer-body" id="drawer-body"></div>
</aside>

<!-- Pemutar murottal (tetap ada saat navigasi AJAX) -->
<div class="audio-bar" id="audio-bar" hidden>
  <div class="audio-row">
    <div class="audio-now" id="audio-now">—</div>
    <div class="audio-ctrl">
      <button type="button" onclick="audioStep(-1)" title="<?= $L('Ayat sebelumnya', 'Previous') ?>">⏮</button>
      <button type="button" class="audio-play" id="audio-play" onclick="audioToggle()" title="Play/Pause">▶</button>
      <button type="button" onclick="audioStep(1)" title="<?= $L('Ayat berikutnya', 'Next') ?>">⏭</button>
    </div>
    <div class="audio-opts">
      <select id="audio-qari" onchange="audioSetQari(this.value)" title="Qari">
        <option value="Alafasy_128kbps">Mishary Alafasy</option>
        <option value="Abdul_Basit_Murattal_192kbps">Abdul Basit (Murattal)</option>
        <option value="Husary_128kbps">Mahmoud Khalil Al-Husary</option>
        <option value="Abdurrahmaan_As-Sudais_192kbps">Abdurrahman As-Sudais</option>
        <option value="Minshawy_Murattal_128kbps">Al-Minshawi (Murattal)</option>
        <option value="MaherAlMuaiqly128kbps">Maher Al-Muaiqly</option>
      </select>
      <select id="audio-repeat" onchange="audioSetRepeat(this.value)" title="<?= $L('Ulangi ayat (hafalan)', 'Repeat verse (memorisation)') ?>">
        <option value="1">🔁 <?= $L('Tanpa ulang', 'No repeat') ?></option>
        <option value="2">🔁 ×2</option>
        <option value="3">🔁 ×3</option>
        <option value="5">🔁 ×5</option>
        <option value="10">🔁 ×10</option>
        <option value="0">🔁 ∞</option>
      </select>
      <label class="audio-chk"><input type="checkbox" id="audio-auto" checked onchange="audioSetFlag('autoNext',this.checked)"> <?= $L('Lanjut', 'Continue') ?></label>
      <label class="audio-chk"><input type="checkbox" id="audio-scroll" checked onchange="audioSetFlag('autoScroll',this.checked)"> <?= $L('Auto-scroll', 'Auto-scroll') ?></label>
    </div>
    <button type="button" class="audio-close" onclick="audioStop(true)" aria-label="Tutup">✕</button>
  </div>
</div>

<div id="toast"></div>
<script>const SURAH_AYAHS = <?= json_encode($totals) ?>;</script>
<script src="assets/js/app.js?v=<?= @filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>
<?php
}

/** Bilah pengaturan cepat membaca — ditaruh di atas daftar ayat. */
function readerToolbar(): void {
    global $lang;
    $L = fn($id, $en) => $lang === 'id' ? $id : $en;
    ?>
<div class="reader-bar" id="reader-bar">
  <div class="rb-group" title="<?= $L('Ukuran huruf Arab', 'Arabic font size') ?>">
    <button type="button" onclick="adjustFont(-0.1)" aria-label="A-">A−</button>
    <input type="range" id="rb-size" min="1.3" max="3.6" step="0.1" oninput="setFontSize(this.value)">
    <button type="button" onclick="adjustFont(0.1)" aria-label="A+">A+</button>
  </div>
  <div class="rb-group">
    <select id="rb-rasm" onchange="setRasm(this.value)" title="<?= $L('Jenis rasm / gaya tulisan', 'Script style') ?>">
      <option value="utsmani"><?= $L('Rasm Utsmani', 'Uthmani script') ?></option>
      <option value="indopak"><?= $L('Rasm IndoPak', 'IndoPak script') ?></option>
    </select>
  </div>
  <label class="rb-toggle"><input type="checkbox" id="rb-trans" onchange="setPref('hideTrans',!this.checked)"> <span><?= $L('Terjemahan', 'Translation') ?></span></label>
  <label class="rb-toggle"><input type="checkbox" id="rb-translit" onchange="setPref('hideTranslit',!this.checked)"> <span><?= $L('Latin', 'Latin') ?></span></label>
  <label class="rb-toggle"><input type="checkbox" id="rb-tajwid" onchange="setPref('tajwid',this.checked)"> <span>🎨 <?= $L('Warna Tajwid', 'Tajwid colours') ?></span></label>
  <button type="button" class="rb-btn" onclick="toggleDark()">🌙 <?= $L('Mode Gelap', 'Dark mode') ?></button>
  <button type="button" class="rb-btn" onclick="audioPlayAll()">▶ <?= $L('Putar Semua', 'Play all') ?></button>
</div>
<div class="rb-hint"><?= $L('💡 Klik/arahkan kursor ke kata Arab untuk arti, akar kata &amp; bentuk kata. Klik huruf berwarna untuk hukum tajwid.',
                           '💡 Hover/click an Arabic word for meaning, root &amp; form. Click a coloured letter for its tajwid rule.') ?></div>
<?php
}

/** Kotak pencarian dengan saran otomatis. */
function searchBox(string $kw = '', string $sl = 'id', string $style = ''): void {
    global $lang;
    $L = fn($id, $en) => $lang === 'id' ? $id : $en;
    ?>
<form method="GET" action="search.php" class="search-form" data-ajax-form style="<?= e($style) ?>">
  <div class="suggest-wrap">
    <input type="text" name="q" class="search-input" autocomplete="off" data-suggest
      placeholder="<?= $L('Cari: kata kunci, "ayat kursi", "al-ikhlas", 2:255, atau akar kata…', 'Search: keyword, "ayat kursi", "al-ikhlas", 2:255, or root…') ?>"
      value="<?= e($kw) ?>">
    <div class="suggest-box" hidden></div>
  </div>
  <select name="sl" class="search-lang">
    <option value="id"   <?= $sl === 'id' ? 'selected' : '' ?>><?= $L('Terjemahan ID', 'Indonesian') ?></option>
    <option value="en"   <?= $sl === 'en' ? 'selected' : '' ?>>English</option>
    <option value="ar"   <?= $sl === 'ar' ? 'selected' : '' ?>><?= $L('Teks Arab', 'Arabic') ?></option>
    <option value="tr"   <?= $sl === 'tr' ? 'selected' : '' ?>><?= $L('Transliterasi', 'Transliteration') ?></option>
    <option value="root" <?= $sl === 'root' ? 'selected' : '' ?>><?= $L('Akar kata', 'Root') ?></option>
  </select>
  <button type="submit" class="search-btn"><?= $L('🔍 Cari', '🔍 Search') ?></button>
</form>
<?php
}
