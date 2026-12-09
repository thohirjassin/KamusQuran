<?php
// ============================================================
// includes/helpers.php — Shared utility functions
// ============================================================
require_once __DIR__ . '/db.php';

// ── Session ─────────────────────────────────────────────────
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
}

function getCurrentLang(): string {
    startSession();
    return $_SESSION['lang'] ?? APP_LANG;
}

function setLang(string $lang): void {
    startSession();
    if (array_key_exists($lang, LANGS)) {
        $_SESSION['lang'] = $lang;
    }
}

// ── Admin Auth ───────────────────────────────────────────────
function isAdminLoggedIn(): bool {
    startSession();
    return !empty($_SESSION['admin_id']);
}

function getAdminBaseUrl(): string {
    // Hitung base URL secara dinamis dari DOCUMENT_ROOT
    // Bekerja di semua nama folder XAMPP tanpa perlu ubah config
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $docRoot  = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $appRoot  = rtrim(str_replace('\\', '/', APP_ROOT), '/');
    $basePath = str_replace($docRoot, '', $appRoot);
    return $protocol . '://' . $host . $basePath;
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: ' . getAdminBaseUrl() . '/admin/login.php');
        exit;
    }
}

function adminLogin(string $username, string $password): bool {
    $user = DB::fetchOne('SELECT * FROM admin_users WHERE username=? AND is_active=1', [$username]);
    if ($user && password_verify($password, $user['password'])) {
        startSession();
        $_SESSION['admin_id']   = $user['id'];
        $_SESSION['admin_name'] = $user['full_name'];
        $_SESSION['admin_role'] = $user['role'];
        DB::query('UPDATE admin_users SET last_login=NOW() WHERE id=?', [$user['id']]);
        return true;
    }
    return false;
}

function adminLogout(): void {
    startSession();
    session_destroy();
    header('Location: ' . getAdminBaseUrl() . '/admin/login.php');
    exit;
}

// ── Quran Data ───────────────────────────────────────────────
function getSurahList(): array {
    return DB::fetchAll('SELECT * FROM surahs ORDER BY number');
}

function getSurah(int $number): ?array {
    return DB::fetchOne('SELECT * FROM surahs WHERE number=?', [$number]);
}

function getJuzList(): array {
    return DB::fetchAll('SELECT * FROM juz ORDER BY number');
}

function getAyahsBySurah(int $surahNumber): array {
    return DB::fetchAll(
        'SELECT * FROM ayahs WHERE surah_number=? ORDER BY ayah_number',
        [$surahNumber]
    );
}

function getAyahsByJuz(int $juzNumber): array {
    return DB::fetchAll(
        'SELECT a.*, s.name_arabic, s.name_latin, s.name_id, s.name_en
         FROM ayahs a JOIN surahs s ON a.surah_id = s.id
         WHERE a.juz_number=? ORDER BY a.surah_number, a.ayah_number',
        [$juzNumber]
    );
}

function getAyah(int $surahNumber, int $ayahNumber): ?array {
    return DB::fetchOne(
        'SELECT a.*, s.name_arabic, s.name_latin, s.name_id, s.name_en, s.revelation
         FROM ayahs a JOIN surahs s ON a.surah_id = s.id
         WHERE a.surah_number=? AND a.ayah_number=?',
        [$surahNumber, $ayahNumber]
    );
}

function getTafsirForAyah(int $ayahId, string $lang = 'id'): array {
    return DB::fetchAll(
        'SELECT * FROM tafsir WHERE ayah_id=? AND language=? ORDER BY source_name',
        [$ayahId, $lang]
    );
}

function getTajwidForAyah(int $ayahId): array {
    return DB::fetchAll(
        'SELECT t.*, tr.desc_id, tr.desc_en, tr.category
         FROM tajwid t LEFT JOIN tajwid_rules tr ON t.rule_code = tr.code
         WHERE t.ayah_id=? ORDER BY t.position',
        [$ayahId]
    );
}

function getAsbabForAyah(int $ayahId): ?array {
    return DB::fetchOne('SELECT * FROM asbabun_nuzul WHERE ayah_id=?', [$ayahId]);
}

// ── Search ───────────────────────────────────────────────────
function searchAyahs(string $keyword, string $lang = 'id', int $page = 1): array {
    $offset = ($page - 1) * AYAH_PER_PAGE;
    $kw     = '%' . $keyword . '%';

    if ($lang === 'ar') {
        $sql = 'SELECT a.*, s.name_arabic, s.name_latin, s.name_id, s.name_en
                FROM ayahs a JOIN surahs s ON a.surah_id = s.id
                WHERE a.arabic_text LIKE ? OR a.arabic_clean LIKE ?
                ORDER BY a.surah_number, a.ayah_number
                LIMIT ? OFFSET ?';
        $rows  = DB::fetchAll($sql, [$kw, $kw, AYAH_PER_PAGE, $offset]);
        $total = (int) DB::fetchColumn(
            'SELECT COUNT(*) FROM ayahs WHERE arabic_text LIKE ? OR arabic_clean LIKE ?',
            [$kw, $kw]
        );
    } else {
        $field = ($lang === 'en') ? 'translation_en' : (($lang === 'tr') ? 'transliteration' : 'translation_id');
        $sql = "SELECT a.*, s.name_arabic, s.name_latin, s.name_id, s.name_en
                FROM ayahs a JOIN surahs s ON a.surah_id = s.id
                WHERE a.{$field} LIKE ?
                ORDER BY a.surah_number, a.ayah_number
                LIMIT ? OFFSET ?";
        $rows  = DB::fetchAll($sql, [$kw, AYAH_PER_PAGE, $offset]);
        $total = (int) DB::fetchColumn(
            "SELECT COUNT(*) FROM ayahs WHERE {$field} LIKE ?",
            [$kw]
        );
    }

    // Log search
    try {
        DB::query(
            'INSERT INTO search_logs (keyword, lang, results, ip) VALUES (?,?,?,?)',
            [$keyword, $lang, $total, $_SERVER['REMOTE_ADDR'] ?? '']
        );
    } catch (Exception $e) {}

    return ['results' => $rows, 'total' => $total, 'pages' => ceil($total / AYAH_PER_PAGE)];
}

// ── Tajwid Highlight ─────────────────────────────────────────
function highlightTajwid(string $arabic, array $tajwidRules): string {
    if (empty($tajwidRules)) return htmlspecialchars($arabic, ENT_QUOTES, 'UTF-8');
    // Sort by position descending to replace from end
    usort($tajwidRules, fn($a, $b) => $b['position'] - $a['position']);
    $chars = mb_str_split($arabic);
    foreach ($tajwidRules as $rule) {
        $pos = (int)$rule['position'];
        $len = (int)$rule['length'];
        $color  = htmlspecialchars($rule['color_hex']);
        $nameId = htmlspecialchars($rule['rule_name_id']);
        $nameEn = htmlspecialchars($rule['rule_name_en']);
        $descId = htmlspecialchars($rule['desc_id'] ?? '');
        $descEn = htmlspecialchars($rule['desc_en'] ?? '');
        $segment = implode('', array_slice($chars, $pos, $len));
        $wrap = "<span class=\"tajwid-mark\" style=\"color:{$color}\" data-color=\"{$color}\" data-rule-id=\"{$nameId}\" data-rule-en=\"{$nameEn}\" data-rule-id-text=\"{$nameId}\" data-desc-id=\"{$descId}\" data-desc-en=\"{$descEn}\" title=\"{$nameId}\">{$segment}</span>";
        array_splice($chars, $pos, $len, [$wrap]);
    }
    return implode('', $chars);
}

// ── Keyword Highlight ────────────────────────────────────────
// Wrap keyword matches in <mark class="kw-hit"> inside TEXT nodes of $html only
// (existing tags such as tajwid spans are left untouched).
function highlightKeywordHtml(string $html, string $keyword, bool $arabic = false): string {
    $keyword = trim($keyword);
    if ($keyword === '' || $html === '') return $html;

    if ($arabic) {
        $diac = '\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}\x{0640}';
        $plain = preg_replace('/[' . $diac . ']/u', '', $keyword);
        $chars = preg_split('//u', $plain, -1, PREG_SPLIT_NO_EMPTY);
        if (!$chars) return $html;
        $parts = [];
        foreach ($chars as $ch) {
            if (preg_match('/^\s$/u', $ch)) { $parts[] = '\s+'; continue; }
            $q = in_array($ch, ['ا','أ','إ','آ','ٱ'], true) ? '[اأإآٱ]' : preg_quote($ch, '/');
            $parts[] = $q . '[' . $diac . ']*';
        }
        $pattern = '/(' . implode('', $parts) . ')/u';
    } else {
        $pattern = '/(' . preg_quote(htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8'), '/') . ')/iu';
    }

    $pieces = preg_split('/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($pieces as $i => $piece) {
        if ($piece === '' || $piece[0] === '<') continue;
        $r = @preg_replace($pattern, '<mark class="kw-hit">$1</mark>', $piece);
        if ($r !== null) $pieces[$i] = $r;
    }
    return implode('', $pieces);
}

// ── Sanitize ─────────────────────────────────────────────────
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function clean(string $str): string {
    return trim(strip_tags($str));
}

// ── Pagination ───────────────────────────────────────────────
function paginationLinks(int $currentPage, int $totalPages, string $baseUrl): string {
    if ($totalPages <= 1) return '';
    $html = '<div class="pagination">';
    if ($currentPage > 1)
        $html .= '<a href="' . $baseUrl . '&page=' . ($currentPage-1) . '" class="page-btn">&laquo;</a>';
    for ($i = max(1,$currentPage-2); $i <= min($totalPages,$currentPage+2); $i++) {
        $active = ($i === $currentPage) ? ' active' : '';
        $html .= '<a href="' . $baseUrl . '&page=' . $i . '" class="page-btn' . $active . '">' . $i . '</a>';
    }
    if ($currentPage < $totalPages)
        $html .= '<a href="' . $baseUrl . '&page=' . ($currentPage+1) . '" class="page-btn">&raquo;</a>';
    $html .= '</div>';
    return $html;
}

// ── Stats for Admin ──────────────────────────────────────────
function getStats(): array {
    return [
        'surahs'    => (int) DB::fetchColumn('SELECT COUNT(*) FROM surahs'),
        'ayahs'     => (int) DB::fetchColumn('SELECT COUNT(*) FROM ayahs'),
        'tafsir'    => (int) DB::fetchColumn('SELECT COUNT(*) FROM tafsir'),
        'tajwid'    => (int) DB::fetchColumn('SELECT COUNT(*) FROM tajwid'),
        'asbab'     => (int) DB::fetchColumn('SELECT COUNT(*) FROM asbabun_nuzul'),
        'searches'  => (int) DB::fetchColumn('SELECT COUNT(*) FROM search_logs'),
    ];
}

// Fitur lanjutan (per kata, akar kata, tema, saran pencarian)
require_once __DIR__ . '/features.php';
