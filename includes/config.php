<?php
// ============================================================
// includes/config.php — Global Configuration
// ============================================================

// Root path using native OS separators — works on both Windows (XAMPP) and Linux
define('APP_ROOT', dirname(__DIR__));

define('APP_NAME',    'Kamus Al-Quran');
define('APP_VERSION', '1.0.0');
define('APP_URL',     'http://localhost/KamusQuran');  // Ganti sesuai nama folder XAMPP Anda
define('APP_LANG',    'id'); // default language

// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'quran_dictionary');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHAR', 'utf8mb4');

// Session
define('SESSION_NAME',    'quran_sess');
define('SESSION_TIMEOUT', 7200);

// Pagination
define('AYAH_PER_PAGE', 10);

// Supported languages
define('LANGS', ['id' => 'Indonesia', 'en' => 'English']);

// Tafsir sources
define('TAFSIR_SOURCES', [
    'Ibnu Katsir'  => 'Tafsir Ibnu Katsir',
    'Al-Jalalayn'  => 'Tafsir Al-Jalalayn',
    'Al-Qurthubi'  => 'Tafsir Al-Qurthubi',
    'As-Sa\'di'    => 'Tafsir As-Sa\'di',
    'Al-Muyassar'  => 'Tafsir Al-Muyassar',
]);

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
