<?php
// admin/includes/header.php — Admin Layout Header

// Load helpers via __DIR__ — paling aman di semua platform
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireAdmin();

$adminName = $_SESSION['admin_name'] ?? 'Admin';
$adminRole = $_SESSION['admin_role'] ?? 'admin';

// Hitung URL CSS dari path server — tidak bergantung APP_ROOT
// __DIR__ = .../admin/includes → naik 2 level = root app
$_adminDir = str_replace('\\', '/', __DIR__);                     // .../KamusQuran/admin/includes
$_docRoot  = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');

// Ambil folder admin (naik 1 level dari includes)
$_adminFolder = dirname($_adminDir);                              // .../KamusQuran/admin
$_adminUrl    = str_replace($_docRoot, '', $_adminFolder);        // /KamusQuran/admin
$_baseUrl     = dirname($_adminUrl);                              // /KamusQuran

$navItems = [
    ['url'=>'dashboard.php',  'icon'=>'📊', 'label'=>'Dashboard'],
    ['url'=>'surahs.php',     'icon'=>'📚', 'label'=>'Kelola Surah'],
    ['url'=>'ayahs.php',      'icon'=>'📖', 'label'=>'Kelola Ayat'],
    ['url'=>'tafsir.php',     'icon'=>'🔍', 'label'=>'Kelola Tafsir'],
    ['url'=>'tajwid.php',     'icon'=>'🎨', 'label'=>'Kelola Tajwid'],
    ['url'=>'asbab.php',      'icon'=>'📜', 'label'=>'Asbabun Nuzul'],
    ['url'=>'words.php',      'icon'=>'🔤', 'label'=>'Analisis Per Kata'],
    ['url'=>'themes.php',     'icon'=>'🗂️', 'label'=>'Tema / Indeks'],
    ['url'=>'juz.php',        'icon'=>'🗂️', 'label'=>'Kelola Juz'],
    ['url'=>'users.php',      'icon'=>'👤', 'label'=>'Pengguna Admin'],
    ['url'=>'search_logs.php','icon'=>'📈', 'label'=>'Log Pencarian'],
    ['url'=>'settings.php',   'icon'=>'⚙️', 'label'=>'Pengaturan'],
];

$currentFile = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= isset($pageTitle) ? e($pageTitle).' — ' : '' ?>Admin <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= htmlspecialchars($_adminUrl) ?>/admin.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Amiri:wght@400;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="admin-layout">
  <aside class="admin-sidebar">
    <div class="admin-logo">
      <div class="admin-logo-icon">☪</div>
      <div>
        <div class="admin-logo-text"><?= APP_NAME ?></div>
        <div class="admin-logo-sub">Admin Dashboard</div>
      </div>
    </div>
    <nav class="admin-nav">
      <div class="admin-nav-label">Menu Utama</div>
      <?php foreach ($navItems as $item): ?>
      <a href="<?= e($item['url']) ?>" class="admin-nav-link <?= $currentFile===$item['url'] ? 'active' : '' ?>">
        <span class="icon"><?= $item['icon'] ?></span>
        <?= e($item['label']) ?>
      </a>
      <?php endforeach; ?>
      <div class="admin-nav-label" style="margin-top:.75rem">Akun</div>
      <a href="<?= htmlspecialchars($_baseUrl) ?>/index.php" class="admin-nav-link" target="_blank">
        <span class="icon">🌐</span> Lihat Website
      </a>
      <a href="logout.php" class="admin-nav-link" style="color:#EF9A9A">
        <span class="icon">🚪</span> Keluar
      </a>
    </nav>
  </aside>
  <main class="admin-main">
    <div class="admin-topbar">
      <h1 class="admin-page-title"><?= isset($pageTitle) ? e($pageTitle) : 'Dashboard' ?></h1>
      <div class="admin-topbar-right">
        <span class="admin-user">👤 <?= e($adminName) ?></span>
        <span class="badge badge-info"><?= e($adminRole) ?></span>
      </div>
    </div>
