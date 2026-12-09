<?php
// includes/features.php — Fitur lanjutan: analisis per kata, akar kata (mu'jam),
// tema, pencarian fonetik & saran otomatis.
// Di-include oleh includes/helpers.php (paling bawah) agar tersedia di semua halaman.

// ═════════════════════════════════════════════════════════════
//  ARAB — normalisasi
// ═════════════════════════════════════════════════════════════
const AR_LETTER_RE = '/[\x{0621}-\x{063F}\x{0641}-\x{064A}\x{0671}-\x{06D5}]/u';

function arContainsLetters(string $s): bool {
    return (bool) preg_match(AR_LETTER_RE, $s);
}

/** Ambil hanya huruf Arab dasar (tanpa harakat/spasi/tanda), samakan variasi alif. */
function arNormalizeRoot(string $s): string {
    $s = preg_replace('/[^\x{0621}-\x{063F}\x{0641}-\x{064A}\x{0671}]/u', '', $s) ?? '';
    return strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا']);
}

// ═════════════════════════════════════════════════════════════
//  PER KATA (word-by-word)
// ═════════════════════════════════════════════════════════════
function getWordCounts(): array {
    static $counts = null;
    if ($counts === null) {
        $counts = [];
        try {
            foreach (DB::fetchAll('SELECT ayah_id, COUNT(*) c FROM words GROUP BY ayah_id') as $r) {
                $counts[(int)$r['ayah_id']] = (int)$r['c'];
            }
        } catch (Throwable $e) { /* tabel words belum dibuat */ }
    }
    return $counts;
}

/**
 * Bungkus tiap kata Arab dengan <span class="w" data-p="N"> tanpa merusak tag tajwid.
 * Token yang hanya berisi tanda waqaf/penomoran tidak dihitung sebagai kata.
 * $skipBasmalah: bila token lebih banyak daripada jumlah kata di DB (ayat 1 yang
 * terprefiks basmalah), token awal dilewati.
 */
function wrapWords(string $html, int $wordCount, array $hit = [], bool $firstAyah = false): string {
    if ($wordCount <= 0 || $html === '') return $html;
    // Tanda tajwid yang melintasi spasi (mis. idgham antar-kata) dipecah per kata
    // agar batas kata tetap benar.
    $html = preg_replace_callback('/<span class="tajwid-mark"([^>]*)>(.*?)<\/span>/us', function ($m) {
        if (!preg_match('/\s/u', $m[2])) return $m[0];
        $out = '';
        foreach (preg_split('/(\s+)/u', $m[2], -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $part) {
            $out .= preg_match('/^\s+$/u', $part) ? $part : '<span class="tajwid-mark"' . $m[1] . '>' . $part . '</span>';
        }
        return $out;
    }, $html);
    $pieces = preg_split('/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);

    // Pass 1: hitung token kata
    $plain = preg_split('/\s+/u', trim(strip_tags($html)), -1, PREG_SPLIT_NO_EMPTY);
    $total = 0;
    foreach ($plain as $t) if (arContainsLetters($t)) $total++;
    $skip = ($firstAyah && $total > $wordCount) ? $total - $wordCount : 0;

    $out = ''; $buf = ''; $depth = 0; $n = 0;
    $flush = function () use (&$buf, &$out, &$n, $skip, $hit) {
        if ($buf === '') return;
        if (arContainsLetters(strip_tags($buf))) {
            $n++;
            if ($n > $skip) {
                $p   = $n - $skip;
                $cls = 'w' . (in_array($p, $hit, true) ? ' w-hit' : '');
                $out .= '<span class="' . $cls . '" data-p="' . $p . '">' . $buf . '</span>';
            } else {
                $out .= $buf;
            }
        } else {
            $out .= $buf;
        }
        $buf = '';
    };

    foreach ($pieces as $piece) {
        if ($piece === '') continue;
        if ($piece[0] === '<') {
            if (isset($piece[1]) && $piece[1] === '/') $depth--;
            elseif (substr($piece, -2) !== '/>') $depth++;
            $buf .= $piece;
            continue;
        }
        foreach (preg_split('/(\s+)/u', $piece, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $part) {
            if (preg_match('/^\s+$/u', $part)) {
                if ($depth <= 0) { $flush(); $out .= $part; }
                else $buf .= $part;
            } else {
                $buf .= $part;
            }
        }
    }
    $flush();
    return $out;
}

const SHOROF_VFORM = [
    1 => 'فَعَلَ', 2 => 'فَعَّلَ', 3 => 'فَاعَلَ', 4 => 'أَفْعَلَ', 5 => 'تَفَعَّلَ',
    6 => 'تَفَاعَلَ', 7 => 'اِنْفَعَلَ', 8 => 'اِفْتَعَلَ', 9 => 'اِفْعَلَّ', 10 => 'اِسْتَفْعَلَ',
];

/** Label bentuk kata (shorof/nahwu) dari data morfologi. */
function wordFormInfo(array $w, string $lang = 'id'): array {
    $id   = ($lang === 'id');
    $feat = array_filter(explode('|', (string)($w['features'] ?? '')));
    $has  = fn(string $f) => in_array($f, $feat, true);
    $pos  = $w['pos'] ?? '';
    $label = ''; $wazan = '';

    if ($pos === 'V') {
        $t = $w['tense'] ?? '';
        $label = $t === 'PERF' ? ($id ? "Fi'il Madhi (kata kerja lampau)" : "Fi'l Madhi (perfect verb)")
               : ($t === 'IMPF' ? ($id ? "Fi'il Mudhari' (kata kerja kini/akan)" : "Fi'l Mudhari' (imperfect verb)")
               : ($t === 'IMPV' ? ($id ? "Fi'il Amr (kata kerja perintah)" : "Fi'l Amr (imperative verb)")
               : ($id ? "Fi'il (kata kerja)" : "Fi'l (verb)")));
        if ($has('PASS')) $label .= $id ? ' — Majhul (pasif)' : ' — Majhul (passive)';
        $vf = (int)($w['vform'] ?? 0);
        if ($vf >= 1 && $vf <= 10) $wazan = SHOROF_VFORM[$vf] . ($id ? " (Wazan ke-$vf)" : " (Form $vf)");
    } elseif ($pos === 'N') {
        $d = $w['deriv'] ?? '';
        if ($d === 'ACT_PCPL')      $label = $id ? "Isim Fa'il (pelaku) — فَاعِل" : "Isim Fa'il (active participle) — فَاعِل";
        elseif ($d === 'PASS_PCPL') $label = $id ? "Isim Maf'ul (objek) — مَفْعُول" : "Isim Maf'ul (passive participle) — مَفْعُول";
        elseif ($d === 'VN')        $label = $id ? 'Mashdar (kata benda verbal)' : 'Mashdar (verbal noun)';
        elseif ($has('PN'))         $label = $id ? "Isim 'Alam (nama diri)" : "Isim 'Alam (proper noun)";
        elseif ($has('PRON'))       $label = $id ? 'Dhamir (kata ganti)' : 'Dhamir (pronoun)';
        elseif ($has('DEM'))        $label = $id ? 'Isim Isyarah (kata tunjuk)' : 'Isim Isharah (demonstrative)';
        elseif ($has('REL'))        $label = $id ? 'Isim Maushul (kata sambung)' : 'Isim Mawsul (relative pronoun)';
        elseif ($has('ADJ'))        $label = $id ? "Isim Sifat (kata sifat)" : 'Isim Sifah (adjective)';
        elseif ($has('LOC') || $has('T')) $label = $id ? 'Zharaf (keterangan tempat/waktu)' : 'Zharf (adverb of place/time)';
        else                        $label = $id ? 'Isim (kata benda)' : 'Isim (noun)';
    } else {
        $label = $id ? 'Huruf (partikel)' : 'Harf (particle)';
        if ($has('NEG'))        $label .= $id ? ' — nafi (negasi)' : ' — negation';
        elseif ($has('COND'))   $label .= $id ? ' — syarat' : ' — conditional';
        elseif ($has('INTG'))   $label .= $id ? ' — istifham (tanya)' : ' — interrogative';
        elseif ($has('CONJ'))   $label .= $id ? " — 'athaf (sambung)" : ' — conjunction';
        elseif ($has('SUB'))    $label .= $id ? ' — mashdariyah' : ' — subordinating';
        elseif ($has('VOC'))    $label .= $id ? ' — nida (panggilan)' : ' — vocative';
        elseif ($has('EMPH'))   $label .= $id ? ' — taukid (penegas)' : ' — emphasis';
        elseif ($has('PRP'))    $label .= $id ? ' — jar (depan)' : ' — preposition';
    }

    // Keterangan tata bahasa tambahan
    $extra = [];
    $caseMap = ['NOM' => $id ? "Marfu'" : "Marfu' (nominative)", 'ACC' => $id ? 'Manshub' : 'Manshub (accusative)', 'GEN' => $id ? 'Majrur' : 'Majrur (genitive)'];
    foreach ($caseMap as $k => $v) if ($has($k)) $extra[] = $v;
    $gnMap = [
        'MS' => $id ? 'mudzakkar mufrad' : 'masculine singular', 'MD' => $id ? 'mudzakkar mutsanna' : 'masculine dual',
        'MP' => $id ? 'mudzakkar jamak' : 'masculine plural',    'FS' => $id ? "muannats mufrad" : 'feminine singular',
        'FD' => $id ? "muannats mutsanna" : 'feminine dual',      'FP' => $id ? "muannats jamak" : 'feminine plural',
        'M'  => $id ? 'mudzakkar' : 'masculine',                  'F'  => $id ? 'muannats' : 'feminine',
    ];
    foreach ($feat as $f) {
        if (preg_match('/^([123])([MF]?)([SDP]?)$/', $f, $m)) {
            $person = ['1' => $id ? 'mutakallim' : '1st person', '2' => $id ? 'mukhathab' : '2nd person', '3' => $id ? 'ghaib' : '3rd person'][$m[1]];
            $gn = $gnMap[$m[2] . $m[3]] ?? '';
            $extra[] = trim($person . ' ' . $gn);
        } elseif (isset($gnMap[$f]) && $pos === 'N') {
            $extra[] = $gnMap[$f];
        }
    }
    if ($has('INDEF')) $extra[] = $id ? 'nakirah' : 'indefinite';
    if ($has('MOOD:JUS'))  $extra[] = $id ? 'majzum' : 'jussive';
    if ($has('MOOD:SUBJ')) $extra[] = $id ? 'manshub' : 'subjunctive';
    if ($has('MOOD:IND'))  $extra[] = $id ? 'marfu\'' : 'indicative';

    return ['label' => $label, 'wazan' => $wazan, 'extra' => implode(' • ', array_unique($extra))];
}

function getWordsForAyah(int $ayahId, string $lang = 'id'): array {
    $rows = DB::fetchAll('SELECT * FROM words WHERE ayah_id=? ORDER BY position', [$ayahId]);
    $out = [];
    foreach ($rows as $r) {
        $info = wordFormInfo($r, $lang);
        $out[] = [
            'p'        => (int)$r['position'],
            'arabic'   => $r['arabic'],
            'translit' => $r['transliteration'],
            'meaning'  => ($lang === 'id' ? ($r['translation_id'] ?: $r['translation_en']) : ($r['translation_en'] ?: $r['translation_id'])),
            'root'     => $r['root'],
            'root_spaced' => $r['root'] ? implode(' - ', preg_split('//u', $r['root'], -1, PREG_SPLIT_NO_EMPTY)) : '',
            'lemma'    => $r['lemma'],
            'form'     => $info['label'],
            'wazan'    => $info['wazan'],
            'extra'    => $info['extra'],
        ];
    }
    return $out;
}

// ═════════════════════════════════════════════════════════════
//  AKAR KATA (Mu'jam)
// ═════════════════════════════════════════════════════════════
function getRootInfo(string $rootNorm): ?array {
    $row = DB::fetchOne(
        'SELECT root, COUNT(*) AS total_words, COUNT(DISTINCT ayah_id) AS total_ayahs
         FROM words WHERE root_norm=? GROUP BY root ORDER BY total_words DESC LIMIT 1',
        [$rootNorm]
    );
    return $row && $row['root'] ? $row : null;
}

function getRootDerivatives(string $rootNorm, string $lang = 'id'): array {
    $field = $lang === 'id' ? 'translation_id' : 'translation_en';
    $rows = DB::fetchAll(
        "SELECT lemma, pos, tense, deriv, vform, features, COUNT(*) AS c,
                MIN(arabic) AS sample_arabic,
                SUBSTRING_INDEX(GROUP_CONCAT($field ORDER BY id SEPARATOR '|'), '|', 1) AS meaning
         FROM words WHERE root_norm=?
         GROUP BY lemma, pos, tense, deriv, vform
         ORDER BY c DESC LIMIT 80",
        [$rootNorm]
    );
    foreach ($rows as &$r) {
        $info = wordFormInfo($r, $lang);
        $r['form'] = $info['label'];
        $r['wazan'] = $info['wazan'];
    }
    return $rows;
}

function getRootAyahs(string $rootNorm, int $page = 1): array {
    $per = AYAH_PER_PAGE; $off = ($page - 1) * $per;
    $total = (int) DB::fetchColumn('SELECT COUNT(DISTINCT ayah_id) FROM words WHERE root_norm=?', [$rootNorm]);
    $ids = DB::fetchAll(
        'SELECT DISTINCT w.ayah_id FROM words w WHERE w.root_norm=?
         ORDER BY w.surah_number, w.ayah_number LIMIT ? OFFSET ?', [$rootNorm, $per, $off]);
    $ayahs = [];
    foreach ($ids as $r) {
        $a = DB::fetchOne(
            'SELECT a.*, s.name_arabic, s.name_latin, s.name_id, s.name_en
             FROM ayahs a JOIN surahs s ON a.surah_id=s.id WHERE a.id=?', [$r['ayah_id']]);
        if ($a) $ayahs[] = $a;
    }
    return ['results' => $ayahs, 'total' => $total, 'pages' => (int)ceil($total / $per)];
}

function getRootHitPositions(string $rootNorm, array $ayahIds): array {
    if (!$ayahIds) return [];
    $in = implode(',', array_fill(0, count($ayahIds), '?'));
    $rows = DB::fetchAll("SELECT ayah_id, position FROM words WHERE root_norm=? AND ayah_id IN ($in)", array_merge([$rootNorm], $ayahIds));
    $map = [];
    foreach ($rows as $r) $map[(int)$r['ayah_id']][] = (int)$r['position'];
    return $map;
}

function getTopRoots(int $limit = 60): array {
    return DB::fetchAll(
        "SELECT root, root_norm, COUNT(*) c FROM words WHERE root_norm<>'' AND root_norm IS NOT NULL
         GROUP BY root, root_norm ORDER BY c DESC LIMIT " . (int)$limit
    );
}

function spacedRoot(string $root): string {
    return implode(' - ', preg_split('//u', $root, -1, PREG_SPLIT_NO_EMPTY));
}

// ═════════════════════════════════════════════════════════════
//  TEMA
// ═════════════════════════════════════════════════════════════
function getThemes(): array {
    try {
        return DB::fetchAll(
            'SELECT t.*, (SELECT COUNT(*) FROM ayah_themes x WHERE x.theme_id=t.id) AS total
             FROM themes t ORDER BY t.sort_order, t.id');
    } catch (Throwable $e) { return []; }
}

function getThemeAyahs(int $themeId, int $page = 1): array {
    $per = AYAH_PER_PAGE; $off = ($page - 1) * $per;
    $total = (int) DB::fetchColumn('SELECT COUNT(*) FROM ayah_themes WHERE theme_id=?', [$themeId]);
    $rows = DB::fetchAll(
        'SELECT a.*, s.name_arabic, s.name_latin, s.name_id, s.name_en, x.note AS theme_note
         FROM ayah_themes x JOIN ayahs a ON a.id=x.ayah_id JOIN surahs s ON s.id=a.surah_id
         WHERE x.theme_id=? ORDER BY a.surah_number, a.ayah_number LIMIT ? OFFSET ?',
        [$themeId, $per, $off]);
    return ['results' => $rows, 'total' => $total, 'pages' => (int)ceil($total / $per)];
}

// ═════════════════════════════════════════════════════════════
//  PENCARIAN FONETIK & SARAN
// ═════════════════════════════════════════════════════════════
function phonNorm(string $s): string {
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = preg_replace('/\b(surah|surat|sura|qs|q\.s\.?|ayat|ayah)\b/u', ' ', $s);
    $s = preg_replace("/[`´’‘ʿʾ']/u", '', $s);
    $s = str_replace(['-', '_', '.'], ' ', $s);
    $s = preg_replace('/\s+/u', ' ', trim($s));
    return $s;
}

function phonSound(string $s): string {
    $s = strtr($s, ['kh' => 'h', 'sh' => 's', 'th' => 's', 'dh' => 'd', 'gh' => 'g', 'ts' => 's',
                    'ee' => 'i', 'ii' => 'i', 'oo' => 'u', 'uu' => 'u', 'aa' => 'a', 'ou' => 'u',
                    'q' => 'k', 'z' => 's', 'w' => 'u', 'y' => 'i', 'o' => 'u', 'e' => 'i']);
    $s = preg_replace('/(.)\1+/u', '$1', $s);
    return str_replace(' ', '', $s);
}

function phonStripArticle(string $s): string {
    return preg_replace('/^(al|an|as|ar|ash|at|ad|adh|az|ath)\s+/u', '', $s);
}

/** Varian fonetik sebuah nama: penuh & tanpa artikel. */
function phonVariants(string $name): array {
    $n  = phonNorm($name);
    $v  = [phonSound($n), phonSound(phonStripArticle($n))];
    // "alikhlas" tanpa pemisah
    if (preg_match('/^(al|an|as|ar|ash|at|ad|adh|az|ath)(.{3,})$/u', str_replace(' ', '', $n), $m)) $v[] = phonSound($m[2]);
    return array_values(array_unique(array_filter($v)));
}

function famousVerses(): array {
    return [
        ['names' => ['ayat kursi', 'ayatul kursi', 'ayat al kursi', 'kursi', 'ayat kursy'], 's' => 2, 'a' => 255, 'id' => 'Ayat Kursi', 'en' => 'Ayat al-Kursi (Throne Verse)'],
        ['names' => ['amanar rasul', 'amanar rasulu', 'dua ayat terakhir al baqarah', 'akhir al baqarah'], 's' => 2, 'a' => 285, 'id' => 'Amanar Rasul (akhir Al-Baqarah)', 'en' => 'Amana r-Rasul (end of Al-Baqarah)'],
        ['names' => ['ayat seribu dinar', 'seribu dinar'], 's' => 65, 'a' => 2, 'id' => 'Ayat Seribu Dinar', 'en' => 'Verse of a Thousand Dinars'],
        ['names' => ['ayat cahaya', 'ayat nur', 'ayatun nur', 'ayat an nur', 'light verse'], 's' => 24, 'a' => 35, 'id' => 'Ayat Cahaya (An-Nur 35)', 'en' => 'Light Verse'],
        ['names' => ['ayat riba', 'ayat tentang riba'], 's' => 2, 'a' => 275, 'id' => 'Ayat Riba', 'en' => 'Verse on Riba (usury)'],
        ['names' => ['ayat dain', 'ayat hutang', 'ayat utang', 'ayat mudayanah'], 's' => 2, 'a' => 282, 'id' => 'Ayat Hutang-Piutang (Al-Baqarah 282)', 'en' => 'Verse of Debt (2:282)'],
        ['names' => ['ayat wudhu', 'ayat wudu', 'ayat wudlu'], 's' => 5, 'a' => 6, 'id' => 'Ayat Wudhu', 'en' => 'Verse of Wudu'],
        ['names' => ['ayat puasa', 'ayat shiyam', 'ayat siyam'], 's' => 2, 'a' => 183, 'id' => 'Ayat Puasa', 'en' => 'Verse of Fasting'],
        ['names' => ['ayat hijab', 'ayat jilbab'], 's' => 33, 'a' => 59, 'id' => 'Ayat Hijab/Jilbab (Al-Ahzab 59)', 'en' => 'Verse of Hijab/Jilbab'],
        ['names' => ['ayat tayammum', 'ayat tayamum'], 's' => 4, 'a' => 43, 'id' => 'Ayat Tayammum', 'en' => 'Verse of Tayammum'],
        ['names' => ['ayat waris', 'ayat mawaris', 'ayat warisan'], 's' => 4, 'a' => 11, 'id' => 'Ayat Waris', 'en' => 'Inheritance Verse'],
        ['names' => ['ayat shalawat', 'ayat salawat', 'ayat sholawat'], 's' => 33, 'a' => 56, 'id' => 'Ayat Shalawat', 'en' => 'Verse of Salawat'],
        ['names' => ['ayat ketenangan hati', 'alaa bidzikrillah', 'ala bidzikrillah', 'bi dzikrillah'], 's' => 13, 'a' => 28, 'id' => 'Ayat Ketenangan Hati (Ar-Ra\'d 28)', 'en' => 'Verse of Tranquility of the Heart'],
        ['names' => ['basmalah', 'bismillah', 'bismillahirrahmanirrahim'], 's' => 1, 'a' => 1, 'id' => 'Basmalah', 'en' => 'Basmalah'],
        ['names' => ['khawatim al hasyr', 'tiga ayat akhir al hasyr', 'akhir al hasyr'], 's' => 59, 'a' => 22, 'id' => 'Tiga Ayat Akhir Al-Hasyr', 'en' => 'Last three verses of Al-Hashr'],
        ['names' => ['ayat mubahalah', 'mubahalah'], 's' => 3, 'a' => 61, 'id' => 'Ayat Mubahalah', 'en' => 'Verse of Mubahala'],
    ];
}

/** Cari surah yang cocok dengan input; hasil terurut berdasar kemiripan. */
function matchSurahs(string $q, int $limit = 6): array {
    $qn = phonNorm($q);
    if (mb_strlen($qn) < 2) return [];
    $qv = phonVariants($q);
    $scored = [];
    static $surahs = null;
    if ($surahs === null) $surahs = DB::fetchAll('SELECT number,name_arabic,name_latin,name_id,name_en,total_ayahs FROM surahs ORDER BY number');
    foreach ($surahs as $s) {
        $best = 0;
        foreach ([$s['name_latin'], $s['name_id'], $s['name_en']] as $nm) {
            foreach (phonVariants($nm) as $nv) {
                foreach ($qv as $x) {
                    if ($x === $nv) $best = max($best, 100);
                    elseif (strlen($x) >= 2 && strncmp($nv, $x, strlen($x)) === 0) $best = max($best, 80);
                    elseif (strlen($x) >= 3 && strpos($nv, $x) !== false) $best = max($best, 60);
                    elseif (strlen($x) >= 5 && levenshtein($x, $nv) <= 1) $best = max($best, 55);
                    elseif (strlen($x) >= 6 && strlen($nv) >= 6 && levenshtein($x, $nv) <= 2) $best = max($best, 40);
                }
            }
        }
        if ($best > 0) $scored[] = [$best, $s];
    }
    usort($scored, fn($a, $b) => $b[0] <=> $a[0] ?: $a[1]['number'] <=> $b[1]['number']);
    return array_map(fn($x) => $x[1] + ['score' => $x[0]], array_slice($scored, 0, $limit));
}

function matchFamous(string $q): array {
    $qn = phonNorm($q);
    if (mb_strlen($qn) < 3) return [];
    $qs = phonSound($qn);
    $res = [];
    foreach (famousVerses() as $f) {
        foreach ($f['names'] as $nm) {
            $ns = phonSound(phonNorm($nm));
            if ($ns === $qs || (strlen($qs) >= 4 && strpos($ns, $qs) !== false)) { $res[] = $f + ['exact' => $ns === $qs]; break; }
        }
    }
    return $res;
}

/** Jika input jelas menunjuk satu tujuan (surah/ayat), kembalikan URL langsung. */
function resolveDirect(string $q): ?string {
    $q = trim($q);
    if ($q === '' || arContainsLetters($q)) return null;
    if (preg_match('/^(?:surah|surat|qs|q\.s\.?)?\s*(\d{1,3})\s*[:\s.]\s*(\d{1,3})$/iu', $q, $m)) {
        $s = (int)$m[1]; $a = (int)$m[2];
        if ($s >= 1 && $s <= 114 && $a >= 1) return "surah.php?s=$s#ayah-$a";
    }
    foreach (matchFamous($q) as $f) if ($f['exact']) return "surah.php?s={$f['s']}#ayah-{$f['a']}";
    $m = matchSurahs($q, 2);
    if ($m && $m[0]['score'] >= 100 && (count($m) < 2 || $m[1]['score'] < 100)) return 'surah.php?s=' . $m[0]['number'];
    return null;
}

function buildSuggestions(string $q, string $lang = 'id'): array {
    $q = trim($q);
    $id = ($lang === 'id');
    $out = [];
    if (mb_strlen($q) < 2) return $out;

    if (preg_match('/^(\d{1,3})\s*[:\s.]\s*(\d{1,3})$/', $q, $m) && $m[1] >= 1 && $m[1] <= 114) {
        $sr = getSurah((int)$m[1]);
        if ($sr) $out[] = ['type' => 'ayah', 'icon' => '🎯', 'label' => "Q.S. {$sr['name_latin']} : {$m[2]}", 'sub' => $id ? 'Buka ayat' : 'Open verse', 'url' => "surah.php?s={$m[1]}#ayah-{$m[2]}"];
    } elseif (preg_match('/^\d{1,3}$/', $q) && (int)$q >= 1 && (int)$q <= 114) {
        $sr = getSurah((int)$q);
        if ($sr) $out[] = ['type' => 'surah', 'icon' => '📖', 'label' => "{$q}. {$sr['name_latin']}  {$sr['name_arabic']}", 'sub' => $sr['total_ayahs'] . ($id ? ' ayat' : ' verses'), 'url' => "surah.php?s=$q"];
    }

    if (arContainsLetters($q)) {
        // Akar kata
        $rn = arNormalizeRoot($q);
        if (mb_strlen($rn) >= 2 && mb_strlen($rn) <= 5) {
            try {
                $roots = DB::fetchAll(
                    'SELECT root, root_norm, COUNT(*) c FROM words WHERE root_norm LIKE ? GROUP BY root, root_norm ORDER BY c DESC LIMIT 5',
                    [$rn . '%']);
                foreach ($roots as $r) {
                    $out[] = ['type' => 'root', 'icon' => '🌱', 'label' => spacedRoot($r['root']),
                              'sub' => ($id ? 'Akar kata • ' : 'Root • ') . $r['c'] . '×', 'url' => 'root.php?r=' . urlencode($r['root_norm'])];
                }
            } catch (Throwable $e) {}
        }
        // Nama surah dalam Arab
        $plain = $rn;
        foreach (DB::fetchAll('SELECT number,name_arabic,name_latin,total_ayahs FROM surahs') as $s) {
            if ($plain !== '' && mb_strpos(arNormalizeRoot($s['name_arabic']), $plain) !== false) {
                $out[] = ['type' => 'surah', 'icon' => '📖', 'label' => "{$s['number']}. {$s['name_latin']}  {$s['name_arabic']}", 'sub' => $id ? 'Surah' : 'Surah', 'url' => 'surah.php?s=' . $s['number']];
                if (count($out) >= 8) break;
            }
        }
        $out[] = ['type' => 'search', 'icon' => '🔍', 'label' => $q, 'sub' => $id ? 'Cari di teks Arab' : 'Search Arabic text', 'url' => 'search.php?q=' . urlencode($q) . '&sl=ar'];
        return array_slice($out, 0, 10);
    }

    foreach (matchFamous($q) as $f) {
        $out[] = ['type' => 'ayah', 'icon' => '⭐', 'label' => $id ? $f['id'] : $f['en'], 'sub' => "Q.S. {$f['s']}:{$f['a']}", 'url' => "surah.php?s={$f['s']}#ayah-{$f['a']}"];
    }
    foreach (matchSurahs($q, 5) as $s) {
        $out[] = ['type' => 'surah', 'icon' => '📖', 'label' => "{$s['number']}. {$s['name_latin']}  {$s['name_arabic']}",
                  'sub' => ($id ? $s['name_id'] : $s['name_en']) . ' • ' . $s['total_ayahs'] . ($id ? ' ayat' : ' verses'), 'url' => 'surah.php?s=' . $s['number']];
    }
    // Transliterasi ayat
    if (mb_strlen($q) >= 4) {
        try {
            $rows = DB::fetchAll(
                'SELECT surah_number, ayah_number, transliteration FROM ayahs
                 WHERE transliteration LIKE ? ORDER BY surah_number, ayah_number LIMIT 3', ['%' . $q . '%']);
            foreach ($rows as $r) {
                $t = (string)$r['transliteration'];
                $p = mb_stripos($t, $q);
                $snippet = ($p > 20 ? '…' : '') . mb_substr($t, max(0, $p - 20), 60) . '…';
                $out[] = ['type' => 'ayah', 'icon' => '🔤', 'label' => $snippet, 'sub' => "Q.S. {$r['surah_number']}:{$r['ayah_number']} • " . ($id ? 'transliterasi' : 'transliteration'),
                          'url' => "surah.php?s={$r['surah_number']}#ayah-{$r['ayah_number']}"];
            }
        } catch (Throwable $e) {}
    }
    // Kata kunci terjemahan
    $lg = $id ? 'id' : 'en';
    $out[] = ['type' => 'search', 'icon' => '🔍', 'label' => $q, 'sub' => $id ? 'Cari di terjemahan Indonesia' : 'Search English translation', 'url' => 'search.php?q=' . urlencode($q) . '&sl=' . $lg];
    $out[] = ['type' => 'search', 'icon' => '🔤', 'label' => $q, 'sub' => $id ? 'Cari di transliterasi Latin' : 'Search Latin transliteration', 'url' => 'search.php?q=' . urlencode($q) . '&sl=tr'];
    return array_slice($out, 0, 10);
}

function surahLatinName(int $n): string {
    static $names = null;
    if ($names === null) {
        $names = [];
        try { foreach (DB::fetchAll('SELECT number,name_latin FROM surahs') as $r) $names[(int)$r['number']] = $r['name_latin']; } catch (Throwable $e) {}
    }
    return $names[$n] ?? ('Surah ' . $n);
}
