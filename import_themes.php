<?php
/**
 * IMPORT INDEKS TEMATIK — Kamus Al-Quran
 * Buka: http://localhost/KamusQuran/import_themes.php?key=themes_import_2024
 * (Jalankan database_v2.sql lebih dulu.) Aman dijalankan berulang kali.
 * Daftar ayat per tema adalah kurasi awal; lengkapi/ubah lewat Admin → Tema.
 */
define('IMPORT_KEY', 'themes_import_2024');
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
if (($_GET['key'] ?? '') !== IMPORT_KEY) { http_response_code(403); die('403 — tambahkan ?key=' . IMPORT_KEY); }
header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/includes/themes_seed.php';
echo '<pre style="font:14px/1.6 monospace">';
$n = syncThemeSeed();
echo "✓ Tema dimuat. $n relasi ayat-tema baru ditambahkan.\n";
foreach (DB::fetchAll('SELECT t.icon,t.name_id,(SELECT COUNT(*) FROM ayah_themes x WHERE x.theme_id=t.id) c FROM themes t ORDER BY sort_order') as $r)
    echo "  {$r['icon']} {$r['name_id']} — {$r['c']} ayat\n";
echo "\nCatatan: ayat yang surahnya belum diimpor (import_quran.php / import_missing.php) baru akan terhubung setelah surah itu ada — jalankan ulang file ini.\n</pre>";
