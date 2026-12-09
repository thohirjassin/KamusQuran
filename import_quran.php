<?php
/**
 * ============================================================
 * KAMUS AL-QURAN — DATA IMPORTER
 * ============================================================
 * Script ini mengambil data Al-Quran lengkap dari API publik
 * (alquran.cloud) dan memasukkannya ke database.
 *
 * CARA PAKAI:
 *   Buka browser: http://localhost/KamusQuran/import_quran.php
 *   ATAU jalankan via CLI: php import_quran.php
 *
 * PENTING:
 *   - Pastikan koneksi internet aktif
 *   - Jalankan SEKALI saja
 *   - Proses bisa memakan waktu 5-15 menit (6.236 ayat)
 *   - Setelah selesai, HAPUS file ini dari server
 * ============================================================
 */

// ── Konfigurasi ───────────────────────────────────────────────
define('IMPORT_KEY', 'quran_import_2024'); // Kunci keamanan
set_time_limit(0);
ini_set('memory_limit', '512M');
ini_set('max_execution_time', 0);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

// ── Keamanan: hanya bisa diakses dengan kunci ─────────────────
if (PHP_SAPI !== 'cli') {
    $key = $_GET['key'] ?? '';
    if ($key !== IMPORT_KEY) {
        die('<h2>403 Forbidden</h2><p>Tambahkan <code>?key=quran_import_2024</code> di URL untuk menjalankan importer ini.</p>');
    }
}

// ── Helper functions ──────────────────────────────────────────
function fetchApi(string $url, int $retries = 3): ?array {
    for ($i = 0; $i < $retries; $i++) {
        $ctx = stream_context_create([
            'http' => [
                'timeout'       => 30,
                'method'        => 'GET',
                'ignore_errors' => true,
                'header'        => "Accept: application/json\r\n",
            ],
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw !== false) {
            $data = json_decode($raw, true);
            if (json_last_error() === JSON_ERROR_NONE) return $data;
        }
        if ($i < $retries - 1) sleep(2);
    }
    return null;
}

function removeHarakat(string $text): string {
    // Hapus tanda baca Arab (harakat): fathah, kasrah, dhammah, sukun, shadda, dll.
    return preg_replace('/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06DC}\x{06DF}-\x{06E4}\x{06E7}\x{06E8}\x{06EA}-\x{06ED}]/u', '', $text);
}

function log_msg(string $msg, string $type = 'info'): void {
    $colors = ['info'=>'#333','ok'=>'#155724','warn'=>'#856404','error'=>'#721c24','head'=>'#004085'];
    $bg     = ['info'=>'','ok'=>'#d4edda','warn'=>'#fff3cd','error'=>'#f8d7da','head'=>'#cce5ff'];
    if (PHP_SAPI === 'cli') {
        echo "[" . strtoupper($type) . "] $msg\n";
    } else {
        $style = "color:{$colors[$type]};background:{$bg[$type]};padding:2px 6px;margin:1px 0;display:block;font-family:monospace;font-size:13px;border-radius:3px";
        echo "<span style='$style'>$msg</span>";
        ob_flush(); flush();
    }
}

function progressBar(int $current, int $total, string $label = ''): void {
    if (PHP_SAPI === 'cli') {
        $pct = $total > 0 ? round($current / $total * 100) : 0;
        echo "\r[$label] $current/$total ($pct%)    ";
        return;
    }
    $pct = $total > 0 ? round($current / $total * 100) : 0;
    echo "<script>
        var p=document.getElementById('pb');
        var t=document.getElementById('pbt');
        if(p){p.style.width='{$pct}%';}
        if(t){t.textContent='{$label}: {$current}/{$total} ({$pct}%)';}
    </script>";
    ob_flush(); flush();
}

// ── Data Statis ───────────────────────────────────────────────

// 114 Surah: [nomor => [nama_arab, latin, indonesia, inggris, wahyu, juz_awal, total_ayat]]
$SURAH_DATA = [
  1  => ['الْفَاتِحَة','Al-Fatihah','Pembuka','The Opening','Makkiyah',1,7],
  2  => ['الْبَقَرَة','Al-Baqarah','Sapi Betina','The Cow','Madaniyah',1,286],
  3  => ['آلِ عِمْرَان','Ali Imran','Keluarga Imran','Family of Imran','Madaniyah',3,200],
  4  => ['النِّسَاء','An-Nisa','Wanita','The Women','Madaniyah',4,176],
  5  => ['الْمَائِدَة','Al-Maidah','Hidangan','The Table Spread','Madaniyah',6,120],
  6  => ['الْأَنْعَام','Al-Anam','Binatang Ternak','The Cattle','Makkiyah',7,165],
  7  => ['الْأَعْرَاف','Al-Araf','Tempat Tertinggi','The Heights','Makkiyah',8,206],
  8  => ['الْأَنْفَال','Al-Anfal','Rampasan Perang','The Spoils of War','Madaniyah',9,75],
  9  => ['التَّوْبَة','At-Tawbah','Pengampunan','The Repentance','Madaniyah',10,129],
  10 => ['يُونُس','Yunus','Nabi Yunus','Jonah','Makkiyah',11,109],
  11 => ['هُود','Hud','Nabi Hud','Hud','Makkiyah',11,123],
  12 => ['يُوسُف','Yusuf','Nabi Yusuf','Joseph','Makkiyah',12,111],
  13 => ['الرَّعْد','Ar-Rad','Guruh','The Thunder','Madaniyah',13,43],
  14 => ['إِبْرَاهِيم','Ibrahim','Nabi Ibrahim','Abraham','Makkiyah',13,52],
  15 => ['الْحِجْر','Al-Hijr','Daerah Pegunungan','The Rocky Tract','Makkiyah',14,99],
  16 => ['النَّحْل','An-Nahl','Lebah','The Bee','Makkiyah',14,128],
  17 => ['الْإِسْرَاء','Al-Isra','Perjalanan Malam','The Night Journey','Makkiyah',15,111],
  18 => ['الْكَهْف','Al-Kahf','Gua','The Cave','Makkiyah',15,110],
  19 => ['مَرْيَم','Maryam','Maryam','Mary','Makkiyah',16,98],
  20 => ['طه','Taha','Taha','Ta-Ha','Makkiyah',16,135],
  21 => ['الْأَنْبِيَاء','Al-Anbiya','Para Nabi','The Prophets','Makkiyah',17,112],
  22 => ['الْحَجّ','Al-Hajj','Haji','The Pilgrimage','Madaniyah',17,78],
  23 => ['الْمُؤْمِنُون','Al-Muminun','Orang-orang Beriman','The Believers','Makkiyah',18,118],
  24 => ['النُّور','An-Nur','Cahaya','The Light','Madaniyah',18,64],
  25 => ['الْفُرْقَان','Al-Furqan','Pembeda','The Criterion','Makkiyah',18,77],
  26 => ['الشُّعَرَاء','Asy-Syuara','Para Penyair','The Poets','Makkiyah',19,227],
  27 => ['النَّمْل','An-Naml','Semut','The Ant','Makkiyah',19,93],
  28 => ['الْقَصَص','Al-Qasas','Cerita','The Stories','Makkiyah',20,88],
  29 => ['الْعَنْكَبُوت','Al-Ankabut','Laba-laba','The Spider','Makkiyah',20,69],
  30 => ['الرُّوم','Ar-Rum','Bangsa Romawi','The Romans','Makkiyah',21,60],
  31 => ['لُقْمَان','Luqman','Luqman','Luqman','Makkiyah',21,34],
  32 => ['السَّجْدَة','As-Sajdah','Sujud','The Prostration','Makkiyah',21,30],
  33 => ['الْأَحْزَاب','Al-Ahzab','Golongan yang Bersekutu','The Combined Forces','Madaniyah',21,73],
  34 => ['سَبَأ','Saba','Kaum Saba','Sheba','Makkiyah',22,54],
  35 => ['فَاطِر','Fatir','Pencipta','Originator','Makkiyah',22,45],
  36 => ['يس','Yasin','Yasin','Ya-Sin','Makkiyah',22,83],
  37 => ['الصَّافَّات','As-Saffat','Yang Bershaf-shaf','Those Ranged in Ranks','Makkiyah',23,182],
  38 => ['ص','Sad','Sad','Sad','Makkiyah',23,88],
  39 => ['الزُّمَر','Az-Zumar','Rombongan','The Groups','Makkiyah',23,75],
  40 => ['غَافِر','Ghafir','Yang Maha Pengampun','The Forgiver','Makkiyah',24,85],
  41 => ['فُصِّلَت','Fussilat','Dijelaskan','Explained in Detail','Makkiyah',24,54],
  42 => ['الشُّورَى','Asy-Syura','Musyawarah','The Consultation','Makkiyah',25,53],
  43 => ['الزُّخْرُف','Az-Zukhruf','Perhiasan','The Gold Adornments','Makkiyah',25,89],
  44 => ['الدُّخَان','Ad-Dukhan','Kabut','The Smoke','Makkiyah',25,59],
  45 => ['الْجَاثِيَة','Al-Jasiyah','Yang Berlutut','The Crouching','Makkiyah',25,37],
  46 => ['الْأَحْقَاف','Al-Ahqaf','Bukit-bukit Pasir','The Wind-curved Sandhills','Makkiyah',26,35],
  47 => ['مُحَمَّد','Muhammad','Nabi Muhammad','Muhammad','Madaniyah',26,38],
  48 => ['الْفَتْح','Al-Fath','Kemenangan','The Victory','Madaniyah',26,29],
  49 => ['الْحُجُرَات','Al-Hujurat','Kamar-kamar','The Rooms','Madaniyah',26,18],
  50 => ['ق','Qaf','Qaf','Qaf','Makkiyah',26,45],
  51 => ['الذَّارِيَات','Az-Zariyat','Angin yang Menerbangkan','The Winnowing Winds','Makkiyah',26,60],
  52 => ['الطُّور','At-Tur','Bukit','The Mount','Makkiyah',27,49],
  53 => ['النَّجْم','An-Najm','Bintang','The Star','Makkiyah',27,62],
  54 => ['الْقَمَر','Al-Qamar','Bulan','The Moon','Makkiyah',27,55],
  55 => ['الرَّحْمَن','Ar-Rahman','Yang Maha Pemurah','The Beneficent','Madaniyah',27,78],
  56 => ['الْوَاقِعَة','Al-Waqiah','Hari Kiamat','The Inevitable','Makkiyah',27,96],
  57 => ['الْحَدِيد','Al-Hadid','Besi','The Iron','Madaniyah',27,29],
  58 => ['الْمُجَادَلَة','Al-Mujadila','Wanita yang Mengajukan Gugatan','The Pleading Woman','Madaniyah',28,22],
  59 => ['الْحَشْر','Al-Hasyr','Pengusiran','The Exile','Madaniyah',28,24],
  60 => ['الْمُمْتَحَنَة','Al-Mumtahanah','Wanita yang Diuji','She That is to be Examined','Madaniyah',28,13],
  61 => ['الصَّفّ','As-Saf','Barisan','The Ranks','Madaniyah',28,14],
  62 => ['الْجُمُعَة','Al-Jumuah','Hari Jumat','Friday','Madaniyah',28,11],
  63 => ['الْمُنَافِقُون','Al-Munafiqun','Orang-orang Munafik','The Hypocrites','Madaniyah',28,11],
  64 => ['التَّغَابُن','At-Tagabun','Hari Ditampakkan Kesalahan','Mutual Disillusion','Madaniyah',28,18],
  65 => ['الطَّلَاق','At-Talaq','Talak','Divorce','Madaniyah',28,12],
  66 => ['التَّحْرِيم','At-Tahrim','Mengharamkan','The Prohibition','Madaniyah',28,12],
  67 => ['الْمُلْك','Al-Mulk','Kerajaan','The Sovereignty','Makkiyah',29,30],
  68 => ['الْقَلَم','Al-Qalam','Pena','The Pen','Makkiyah',29,52],
  69 => ['الْحَاقَّة','Al-Haqqah','Hari Kiamat','The Reality','Makkiyah',29,52],
  70 => ['الْمَعَارِج','Al-Maarij','Tempat-tempat Naik','The Ascending Stairways','Makkiyah',29,44],
  71 => ['نُوح','Nuh','Nabi Nuh','Noah','Makkiyah',29,28],
  72 => ['الْجِنّ','Al-Jinn','Jin','The Jinn','Makkiyah',29,28],
  73 => ['الْمُزَّمِّل','Al-Muzzammil','Orang yang Berselimut','The Enshrouded One','Makkiyah',29,20],
  74 => ['الْمُدَّثِّر','Al-Muddassir','Orang yang Berkemul','The Cloaked One','Makkiyah',29,56],
  75 => ['الْقِيَامَة','Al-Qiyamah','Hari Kiamat','The Resurrection','Makkiyah',29,40],
  76 => ['الْإِنْسَان','Al-Insan','Manusia','The Man','Madaniyah',29,31],
  77 => ['الْمُرْسَلَات','Al-Mursalat','Malaikat yang Diutus','The Emissaries','Makkiyah',29,50],
  78 => ['النَّبَأ','An-Naba','Berita Besar','The Tidings','Makkiyah',30,40],
  79 => ['النَّازِعَات','An-Naziat','Malaikat yang Mencabut','Those who Drag Forth','Makkiyah',30,46],
  80 => ['عَبَسَ','Abasa','Ia Bermuka Masam','He Frowned','Makkiyah',30,42],
  81 => ['التَّكْوِير','At-Takwir','Penggulungan','The Overthrowing','Makkiyah',30,29],
  82 => ['الْإِنْفِطَار','Al-Infitar','Terbelah','The Cleaving','Makkiyah',30,19],
  83 => ['الْمُطَفِّفِين','Al-Mutaffifin','Orang yang Curang','The Defrauding','Makkiyah',30,36],
  84 => ['الْإِنْشِقَاق','Al-Insyiqaq','Terbelah','The Sundering','Makkiyah',30,25],
  85 => ['الْبُرُوج','Al-Buruj','Gugusan Bintang','The Mansions of the Stars','Makkiyah',30,22],
  86 => ['الطَّارِق','At-Tariq','Yang Datang di Malam Hari','The Morning Star','Makkiyah',30,17],
  87 => ['الْأَعْلَى','Al-Ala','Yang Paling Tinggi','The Most High','Makkiyah',30,19],
  88 => ['الْغَاشِيَة','Al-Ghasyiyah','Hari Pembalasan','The Overwhelming','Makkiyah',30,26],
  89 => ['الْفَجْر','Al-Fajr','Fajar','The Dawn','Makkiyah',30,30],
  90 => ['الْبَلَد','Al-Balad','Negeri','The City','Makkiyah',30,20],
  91 => ['الشَّمْس','Asy-Syams','Matahari','The Sun','Makkiyah',30,15],
  92 => ['اللَّيْل','Al-Lail','Malam','The Night','Makkiyah',30,21],
  93 => ['الضُّحَى','Ad-Duha','Waktu Duha','The Morning Hours','Makkiyah',30,11],
  94 => ['الشَّرْح','Asy-Syarh','Kelapangan','The Relief','Makkiyah',30,8],
  95 => ['التِّين','At-Tin','Buah Tin','The Fig','Makkiyah',30,8],
  96 => ['الْعَلَق','Al-Alaq','Segumpal Darah','The Clot','Makkiyah',30,19],
  97 => ['الْقَدْر','Al-Qadr','Kemuliaan','The Power','Makkiyah',30,5],
  98 => ['الْبَيِّنَة','Al-Bayyinah','Pembuktian','The Clear Proof','Madaniyah',30,8],
  99 => ['الزَّلْزَلَة','Az-Zalzalah','Kegoncangan','The Earthquake','Madaniyah',30,8],
  100 => ['الْعَادِيَات','Al-Adiyat','Kuda Perang','The Courser','Makkiyah',30,11],
  101 => ['الْقَارِعَة','Al-Qariah','Hari Kiamat','The Calamity','Makkiyah',30,11],
  102 => ['التَّكَاثُر','At-Takasur','Bermegah-megahan','The Rivalry in World Increase','Makkiyah',30,8],
  103 => ['الْعَصْر','Al-Asr','Masa','The Declining Day','Makkiyah',30,3],
  104 => ['الْهُمَزَة','Al-Humazah','Pengumpat','The Traducer','Makkiyah',30,9],
  105 => ['الْفِيل','Al-Fil','Gajah','The Elephant','Makkiyah',30,5],
  106 => ['قُرَيْش','Quraisy','Suku Quraisy','Quraysh','Makkiyah',30,4],
  107 => ['الْمَاعُون','Al-Maun','Barang yang Berguna','The Small Kindnesses','Makkiyah',30,7],
  108 => ['الْكَوْثَر','Al-Kausar','Nikmat yang Berlimpah','The Abundance','Makkiyah',30,3],
  109 => ['الْكَافِرُون','Al-Kafirun','Orang-orang Kafir','The Disbelievers','Makkiyah',30,6],
  110 => ['النَّصْر','An-Nasr','Pertolongan','The Divine Support','Madaniyah',30,3],
  111 => ['الْمَسَد','Al-Masad','Sabut','The Palm Fibre','Makkiyah',30,5],
  112 => ['الْإِخْلَاص','Al-Ikhlas','Ikhlas','The Sincerity','Makkiyah',30,4],
  113 => ['الْفَلَق','Al-Falaq','Waktu Subuh','The Daybreak','Makkiyah',30,5],
  114 => ['النَّاس','An-Nas','Manusia','The Mankind','Makkiyah',30,6],
];

// 30 Juz: [nomor => [surah_start, ayah_start, surah_end, ayah_end]]
$JUZ_DATA = [
   1 => [1,1,2,141],    2 => [2,142,2,252],   3 => [2,253,3,92],
   4 => [3,93,4,23],    5 => [4,24,4,147],     6 => [4,148,5,81],
   7 => [5,82,6,110],   8 => [6,111,7,87],     9 => [7,88,8,40],
  10 => [8,41,9,92],   11 => [9,93,11,5],     12 => [11,6,12,52],
  13 => [12,53,14,52], 14 => [15,1,16,128],   15 => [17,1,18,74],
  16 => [18,75,20,135],17 => [21,1,22,78],    18 => [23,1,25,20],
  19 => [25,21,27,55], 20 => [27,56,29,45],   21 => [29,46,33,30],
  22 => [33,31,36,27], 23 => [36,28,39,31],   24 => [39,32,41,46],
  25 => [41,47,45,37], 26 => [46,1,51,30],    27 => [51,31,57,29],
  28 => [58,1,66,12],  29 => [67,1,77,50],    30 => [78,1,114,6],
];

// Peta juz per ayat (surah:ayat => juz)
function getJuzForAyah(int $s, int $a, array $juzData): int {
    // Scan dari juz terakhir ke pertama untuk efisiensi
    for ($j = 30; $j >= 1; $j--) {
        [$ss, $as, $se, $ae] = $juzData[$j];
        $startVal = $ss * 1000 + $as;
        $endVal   = $se * 1000 + $ae;
        $curVal   = $s  * 1000 + $a;
        if ($curVal >= $startVal && $curVal <= $endVal) return $j;
    }
    return 1;
}

// ── HTML Output Header ────────────────────────────────────────
if (PHP_SAPI !== 'cli') {
    echo '<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Import Al-Quran — Kamus Al-Quran</title>
<style>
  * { box-sizing: border-box; }
  body { font-family: "Segoe UI", sans-serif; background: #f0f2f5; margin: 0; padding: 20px; }
  .wrap { max-width: 860px; margin: 0 auto; }
  h1 { color: #0d4a3a; font-size: 1.6rem; margin-bottom: .5rem; }
  .card { background: white; border-radius: 12px; padding: 1.5rem; margin-bottom: 1.5rem;
          box-shadow: 0 2px 12px rgba(0,0,0,.08); border: 1px solid #e0e7ef; }
  .progress-wrap { background: #e9ecef; border-radius: 8px; height: 22px; margin: 12px 0; overflow: hidden; }
  .progress-bar  { background: linear-gradient(90deg,#0d4a3a,#1e7a5f); height: 100%;
                   width: 0%; transition: width .3s; border-radius: 8px; }
  #pbt { font-size: .82rem; color: #555; margin-bottom: .3rem; font-weight: 600; }
  .log { background: #1a1a2e; color: #e0e0e0; border-radius: 8px; padding: 1rem;
         height: 340px; overflow-y: auto; font-family: monospace; font-size: .8rem; line-height: 1.6; }
  .done { background: #d4edda; border: 1px solid #c3e6cb; border-radius: 8px; padding: 1.2rem;
          color: #155724; font-weight: 600; font-size: 1.05rem; margin-top: 1rem; text-align: center; }
  .warn { background: #fff3cd; border: 1px solid #ffc107; border-radius: 8px; padding: 1rem;
          color: #856404; margin-bottom: 1rem; font-size: .9rem; }
</style>
</head><body><div class="wrap">
<h1>☪ Kamus Al-Quran — Importer Data Lengkap</h1>
<div class="card">
  <div class="warn">⚠️ <strong>Perhatian:</strong> Proses ini memakan waktu 5–15 menit tergantung kecepatan internet & server.
  Jangan tutup tab ini sampai selesai. Setelah selesai, hapus file <code>import_quran.php</code> dari server.</div>
  <div id="pbt">Memulai proses impor...</div>
  <div class="progress-wrap"><div class="progress-bar" id="pb"></div></div>
  <div class="log" id="log">';
    ob_start();
    ob_implicit_flush(true);
}

// ── MULAI PROSES ──────────────────────────────────────────────
$db = DB::connect();
$db->beginTransaction();

try {

// ── STEP 1: Insert/Update Juz ─────────────────────────────────
log_msg('═══════════════════════════════════════', 'head');
log_msg('STEP 1/4 — Menyiapkan data 30 Juz...', 'head');
log_msg('═══════════════════════════════════════', 'head');

$db->exec('DELETE FROM juz');
$stmtJuz = $db->prepare('INSERT INTO juz (number,surah_start,ayah_start,surah_end,ayah_end)
    VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE
    surah_start=VALUES(surah_start),ayah_start=VALUES(ayah_start),
    surah_end=VALUES(surah_end),ayah_end=VALUES(ayah_end)');

foreach ($JUZ_DATA as $num => $d) {
    $stmtJuz->execute([$num, $d[0], $d[1], $d[2], $d[3]]);
}
log_msg('✅ 30 Juz berhasil dimasukkan.', 'ok');

// ── STEP 2: Insert/Update 114 Surah ──────────────────────────
log_msg('', 'info');
log_msg('═══════════════════════════════════════', 'head');
log_msg('STEP 2/4 — Menyiapkan data 114 Surah...', 'head');
log_msg('═══════════════════════════════════════', 'head');

$stmtSurah = $db->prepare('INSERT INTO surahs
    (number,name_arabic,name_latin,name_id,name_en,revelation,juz_start,total_ayahs)
    VALUES (?,?,?,?,?,?,?,?)
    ON DUPLICATE KEY UPDATE
    name_arabic=VALUES(name_arabic), name_latin=VALUES(name_latin),
    name_id=VALUES(name_id), name_en=VALUES(name_en),
    revelation=VALUES(revelation), juz_start=VALUES(juz_start),
    total_ayahs=VALUES(total_ayahs)');

foreach ($SURAH_DATA as $num => $d) {
    $stmtSurah->execute([$num, $d[0], $d[1], $d[2], $d[3], $d[4], $d[5], $d[6]]);
}
log_msg('✅ 114 Surah berhasil dimasukkan.', 'ok');

// ── STEP 3: Ambil & Insert Ayat dari API ─────────────────────
$db->commit(); // Commit surah & juz dulu sebelum ayat

log_msg('', 'info');
log_msg('═══════════════════════════════════════════════', 'head');
log_msg('STEP 3/4 — Mengambil 6.236 Ayat dari API...', 'head');
log_msg('Sumber: api.alquran.cloud', 'info');
log_msg('═══════════════════════════════════════════════', 'head');

// Ambil surah IDs dari DB
$surahIds = [];
$rows = $db->query('SELECT id, number FROM surahs ORDER BY number')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) $surahIds[$r['number']] = $r['id'];

$stmtAyah = $db->prepare('INSERT INTO ayahs
    (surah_id, surah_number, ayah_number, juz_number, page, arabic_text,
     arabic_clean, transliteration, translation_id, translation_en)
    VALUES (?,?,?,?,?,?,?,?,?,?)
    ON DUPLICATE KEY UPDATE
    arabic_text=VALUES(arabic_text), arabic_clean=VALUES(arabic_clean),
    transliteration=VALUES(transliteration),
    translation_id=VALUES(translation_id), translation_en=VALUES(translation_en),
    juz_number=VALUES(juz_number), page=VALUES(page)');

$totalAyahs   = 6236;
$insertedAyahs = 0;
$errors       = [];

// API endpoints
$API_AR    = 'https://api.alquran.cloud/v1/quran/quran-uthmani';
$API_ID    = 'https://api.alquran.cloud/v1/quran/id.indonesian';
$API_EN    = 'https://api.alquran.cloud/v1/quran/en.asad';
$API_TRANS = 'https://api.alquran.cloud/v1/quran/en.transliteration';

log_msg('📡 Mengambil teks Arab (quran-uthmani)...', 'info');
$dataAr = fetchApi($API_AR);
if (!$dataAr || ($dataAr['status'] ?? '') !== 'OK') {
    // Fallback: quran-simple
    log_msg('  ⚠️ Fallback ke quran-simple...', 'warn');
    $dataAr = fetchApi('https://api.alquran.cloud/v1/quran/quran-simple');
}
if (!$dataAr || ($dataAr['status'] ?? '') !== 'OK') {
    throw new Exception('❌ Gagal mengambil teks Arab. Periksa koneksi internet.');
}
log_msg('  ✅ Teks Arab berhasil diambil.', 'ok');

log_msg('📡 Mengambil terjemahan Indonesia...', 'info');
$dataId = fetchApi($API_ID);
if (!$dataId || ($dataId['status'] ?? '') !== 'OK') {
    log_msg('  ⚠️ Fallback ke id.muntakhab...', 'warn');
    $dataId = fetchApi('https://api.alquran.cloud/v1/quran/id.muntakhab');
}
if (!$dataId || ($dataId['status'] ?? '') !== 'OK') {
    throw new Exception('❌ Gagal mengambil terjemahan Indonesia.');
}
log_msg('  ✅ Terjemahan Indonesia berhasil diambil.', 'ok');

log_msg('📡 Mengambil terjemahan Inggris...', 'info');
$dataEn = fetchApi($API_EN);
if (!$dataEn || ($dataEn['status'] ?? '') !== 'OK') {
    log_msg('  ⚠️ Fallback ke en.sahih...', 'warn');
    $dataEn = fetchApi('https://api.alquran.cloud/v1/quran/en.sahih');
}
if (!$dataEn || ($dataEn['status'] ?? '') !== 'OK') {
    throw new Exception('❌ Gagal mengambil terjemahan Inggris.');
}
log_msg('  ✅ Terjemahan Inggris berhasil diambil.', 'ok');

log_msg('📡 Mengambil transliterasi Latin...', 'info');
$dataTrans = fetchApi($API_TRANS);
if (!$dataTrans || ($dataTrans['status'] ?? '') !== 'OK') {
    log_msg('  ⚠️ Transliterasi tidak tersedia, dilewati.', 'warn');
    $dataTrans = null;
}
if ($dataTrans) log_msg('  ✅ Transliterasi berhasil diambil.', 'ok');

// Index data per surah:ayat untuk lookup cepat
log_msg('🔄 Memproses & mengindeks data...', 'info');
$idxId    = [];
$idxEn    = [];
$idxTrans = [];

foreach (($dataId['data']['surahs'] ?? []) as $s) {
    foreach ($s['ayahs'] as $a) {
        $idxId[$s['number'].':'.$a['numberInSurah']] = $a['text'];
    }
}
foreach (($dataEn['data']['surahs'] ?? []) as $s) {
    foreach ($s['ayahs'] as $a) {
        $idxEn[$s['number'].':'.$a['numberInSurah']] = $a['text'];
    }
}
if ($dataTrans) {
    foreach (($dataTrans['data']['surahs'] ?? []) as $s) {
        foreach ($s['ayahs'] as $a) {
            $idxTrans[$s['number'].':'.$a['numberInSurah']] = $a['text'];
        }
    }
}
log_msg('  ✅ Indeks selesai.', 'ok');

// Insert semua ayat per surah
log_msg('💾 Memasukkan ayat ke database...', 'info');
$db->beginTransaction();
$batchSize   = 50;
$batchCount  = 0;

foreach (($dataAr['data']['surahs'] ?? []) as $surah) {
    $sNum    = (int)$surah['number'];
    $surahId = $surahIds[$sNum] ?? 0;
    if (!$surahId) {
        log_msg("  ⚠️ Surah $sNum tidak ditemukan di DB, dilewati.", 'warn');
        continue;
    }

    foreach ($surah['ayahs'] as $ayah) {
        $aNum   = (int)$ayah['numberInSurah'];
        $key    = $sNum . ':' . $aNum;
        $juzNum = getJuzForAyah($sNum, $aNum, $JUZ_DATA);
        $page   = (int)($ayah['page'] ?? 0) ?: null;

        $arabicText = $ayah['text'] ?? '';
        $arabicClean = removeHarakat($arabicText);
        $transId    = $idxId[$key]    ?? '';
        $transEn    = $idxEn[$key]    ?? '';
        $transLatin = $idxTrans[$key] ?? null;

        $stmtAyah->execute([
            $surahId, $sNum, $aNum, $juzNum, $page,
            $arabicText, $arabicClean, $transLatin, $transId, $transEn
        ]);

        $insertedAyahs++;
        $batchCount++;

        if ($batchCount >= $batchSize) {
            $db->commit();
            $db->beginTransaction();
            $batchCount = 0;
            progressBar($insertedAyahs, $totalAyahs, "Ayat");
        }
    }
    log_msg("  ✅ Surah $sNum ({$surah['englishName']}): {$surah['numberOfAyahs']} ayat", 'ok');
    progressBar($insertedAyahs, $totalAyahs, "Ayat");
}

if ($batchCount > 0) $db->commit();

log_msg('', 'info');
log_msg("✅ Total $insertedAyahs ayat berhasil dimasukkan.", 'ok');

// ── STEP 4: Verifikasi ────────────────────────────────────────
log_msg('', 'info');
log_msg('═══════════════════════════════════════', 'head');
log_msg('STEP 4/4 — Verifikasi data...', 'head');
log_msg('═══════════════════════════════════════', 'head');

$countSurahs = $db->query('SELECT COUNT(*) FROM surahs')->fetchColumn();
$countAyahs  = $db->query('SELECT COUNT(*) FROM ayahs')->fetchColumn();
$countJuz    = $db->query('SELECT COUNT(*) FROM juz')->fetchColumn();

log_msg("📊 Surah  : $countSurahs / 114", $countSurahs  >= 114 ? 'ok' : 'warn');
log_msg("📊 Ayat   : $countAyahs / 6236", $countAyahs   >= 6000 ? 'ok' : 'warn');
log_msg("📊 Juz    : $countJuz / 30",     $countJuz     >= 30   ? 'ok' : 'warn');

if (!empty($errors)) {
    log_msg('', 'info');
    log_msg('⚠️ Peringatan:', 'warn');
    foreach (array_slice($errors, 0, 10) as $err) log_msg("  - $err", 'warn');
}

log_msg('', 'info');
log_msg('🎉 IMPOR SELESAI! Al-Quran lengkap telah berhasil dimasukkan.', 'ok');
log_msg('🔒 SEGERA HAPUS FILE ini (import_quran.php) dari server!', 'error');

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    log_msg('❌ FATAL ERROR: ' . $e->getMessage(), 'error');
    log_msg('Proses dihentikan. Periksa koneksi internet dan konfigurasi database.', 'error');
}

// ── HTML Output Footer ────────────────────────────────────────
if (PHP_SAPI !== 'cli') {
    echo '</div></div>';
    echo '<div class="done">
    🎉 Proses Selesai! Database Al-Quran telah terisi lengkap.<br>
    <small>⚠️ Segera hapus file <strong>import_quran.php</strong> dari folder KamusQuran Anda.</small>
    </div>';
    echo '<script>
    var log=document.getElementById("log");
    if(log) log.scrollTop=log.scrollHeight;
    document.getElementById("pb").style.width="100%";
    document.getElementById("pbt").textContent="Selesai!";
    </script>';
    echo '</div></body></html>';
}
