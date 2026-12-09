<?php
/**
 * ============================================================
 * IMPORT ASBABUN NUZUL — Kamus Al-Quran
 * ============================================================
 * Asbabun Nuzul hanya dimiliki oleh ~500-800 ayat tertentu.
 * Script ini menyimpan data yang sudah dikurasi untuk
 * ayat-ayat yang memiliki sebab turunnya wahyu.
 *
 * CARA PAKAI:
 *   http://localhost/KamusQuran/import_asbab.php?key=asbab_import_2024
 * ============================================================
 */
define('IMPORT_KEY', 'asbab_import_2024');
set_time_limit(0);
ini_set('memory_limit', '256M');

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

if (PHP_SAPI !== 'cli') {
    if (($_GET['key'] ?? '') !== IMPORT_KEY) {
        die('<h2>403</h2><p>Tambahkan <code>?key=asbab_import_2024</code></p>');
    }
}

function outA(string $msg, string $t = 'info'): void {
    $c = ['info'=>'#ccc','ok'=>'#6fcf97','warn'=>'#f2c94c','error'=>'#eb5757','head'=>'#56ccf2'];
    if (PHP_SAPI==='cli') { echo "[".strtoupper($t)."] $msg\n"; return; }
    echo "<span style='color:{$c[$t]};display:block;font-family:monospace;font-size:12px;line-height:1.7'>$msg</span>";
    ob_flush(); flush();
}

// ── HTML Header ───────────────────────────────────────────────
if (PHP_SAPI !== 'cli') { ?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Import Asbabun Nuzul</title>
<style>
*{box-sizing:border-box}body{font-family:'Segoe UI',sans-serif;background:#0d1117;color:#e6edf3;margin:0;padding:20px}
.wrap{max-width:900px;margin:0 auto}.card{background:#161b22;border:1px solid #30363d;border-radius:12px;padding:1.5rem;margin-bottom:1.5rem}
h1{color:#58a6ff}.log{height:460px;overflow-y:auto;padding:.5rem}
.done{background:#0d2919;border:1px solid #238636;border-radius:8px;padding:1rem;color:#2ea043;font-weight:600;margin-top:1rem;text-align:center}
</style></head><body><div class="wrap">
<h1>📜 Import Asbabun Nuzul</h1>
<div class="card"><div class="log" id="log">
<?php }

// ── Data Asbabun Nuzul Lengkap (Dikurasi) ────────────────────
// Format: [surah, ayah, content_id, content_en, source]
// Hanya ayat yang memiliki asbabun nuzul yang valid secara riwayat
$ASBAB_DATA = [

// ═══════════════════ JUZ 1 ═══════════════════
[1,1,
'Surah Al-Fatihah turun secara lengkap di Makkah, menurut pendapat yang paling shahih. Ibnu Abbas dan Abu Hurairah meriwayatkan bahwa surah ini turun dua kali: sekali di Makkah dan sekali di Madinah. Ia disebut Ummul Quran (Induk Al-Quran) karena memuat pokok-pokok ajaran Islam. Diriwayatkan bahwa Rasulullah ﷺ tidak pernah meninggalkan surah ini dalam setiap rakaat shalatnya, berdasarkan sabda beliau: "Tidak sah shalat seseorang yang tidak membaca Ummul Quran (Al-Fatihah)." (HR. Bukhari & Muslim)',
'Surah Al-Fatihah was revealed in its entirety in Makkah, according to the most authentic opinion. Ibn Abbas and Abu Hurairah narrated that it was revealed twice: once in Makkah and once in Madinah. It is called Umm al-Quran (Mother of the Quran) because it contains the core principles of Islam. It was narrated that the Prophet ﷺ never abandoned this surah in any unit of prayer, based on his saying: "The prayer of one who does not recite Umm al-Quran (Al-Fatihah) is invalid." (HR. Bukhari & Muslim)',
'Tafsir Ibnu Katsir, Shahih Bukhari & Muslim'],

[2,1,
'Surah Al-Baqarah adalah surah Madaniyah yang pertama diturunkan setelah hijrah ke Madinah. Ayat pertamanya (Alif Lam Mim) adalah huruf-huruf muqathaah (huruf terputus) yang maknanya hanya diketahui Allah. Para ulama berbeda pendapat tentang maksudnya, namun yang masyhur adalah bahwa huruf-huruf ini untuk menunjukkan kemukjizatan Al-Quran, bahwa ia tersusun dari huruf-huruf yang sama dengan yang dikenal manusia, namun manusia tidak mampu menandinginya.',
'Surah Al-Baqarah is the first Madinan surah revealed after the Hijra. Its first verse (Alif Lam Mim) consists of disconnected letters whose meaning is known only to Allah. Scholars differ about their significance, but the most well-known view is that these letters demonstrate the miraculous nature of the Quran—it is composed of the same letters known to humans, yet humans are unable to produce anything comparable.',
'Tafsir Ibnu Katsir, Tafsir Al-Qurthubi'],

[2,6,
'Ayat ini (QS. 2:6-7) turun berkenaan dengan tokoh-tokoh kafir Quraisy yang keras kepala menolak kebenaran Islam, seperti Abu Jahal, Abu Lahab, dan para pemimpin Quraisy lainnya. Mereka telah mendengar ayat-ayat Al-Quran berkali-kali namun tetap menolak beriman karena kesombongan dan kepentingan duniawi. Allah menerangkan bahwa orang-orang seperti mereka, kekafiran telah meresap ke dalam hati mereka sehingga baik diberi peringatan maupun tidak, tetap tidak akan beriman.',
'This verse (QS. 2:6-7) was revealed concerning the stubborn leaders of the Quraish who adamantly rejected Islam, such as Abu Jahal, Abu Lahab, and other Quraish chieftains. They had heard the Quranic verses many times but continued to reject faith due to arrogance and worldly interests. Allah explains that for such people, disbelief has penetrated their hearts so deeply that whether warned or not, they will not believe.',
'Tafsir Ibnu Katsir, Tafsir Al-Baghawi'],

[2,8,
'Ayat ini turun berkenaan dengan orang-orang munafik Madinah, terutama kelompok Abdullah bin Ubay bin Salul dan para pengikutnya. Mereka secara lahiriah mengaku beriman kepada Allah dan hari akhir di hadapan Nabi ﷺ dan para sahabat, namun di dalam hati mereka menyembunyikan kekafiran dan kebencian terhadap Islam.',
'This verse was revealed concerning the hypocrites of Madinah, especially the group of Abdullah ibn Ubayy ibn Salul and his followers. They outwardly claimed to believe in Allah and the Last Day before the Prophet ﷺ and the companions, but in their hearts they concealed disbelief and hatred toward Islam.',
'Tafsir Ibnu Katsir, Shahih Bukhari'],

[2,26,
'Turun sebagai jawaban atas keberatan orang-orang kafir Quraisy yang mengejek Al-Quran karena menggunakan perumpamaan tentang nyamuk dan lalat. Mereka berkata: "Tidaklah layak Allah membuat perumpamaan tentang nyamuk dan lalat." Maka Allah menurunkan ayat ini menegaskan bahwa Dia tidak segan membuat perumpamaan sekecil apapun jika mengandung kebenaran dan hikmah.',
'Revealed as a response to the objections of the Quraish disbelievers who mocked the Quran for using examples of mosquitoes and flies. They said: "It is not befitting for Allah to use examples about mosquitoes and flies." So Allah revealed this verse affirming that He does not hesitate to use any example, no matter how small, if it contains truth and wisdom.',
'Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[2,30,
'Ayat ini turun berkaitan dengan kejadian penciptaan Nabi Adam AS sebagai khalifah (pemimpin) di bumi. Para malaikat bertanya kepada Allah tentang hikmah penciptaan manusia yang mereka khawatirkan akan berbuat kerusakan dan menumpahkan darah. Allah menjawab bahwa Dia mengetahui apa yang tidak diketahui malaikat tentang potensi kebaikan dan kemuliaan manusia.',
'This verse was revealed in connection with the creation of Prophet Adam AS as a khalifah (vicegerent) on earth. The angels questioned Allah about the wisdom of creating humans, fearing they would cause corruption and shed blood. Allah answered that He knows what the angels do not know about the potential goodness and nobility of humanity.',
'Tafsir Ibnu Katsir, Tafsir Al-Qurthubi'],

[2,62,
'Ayat ini turun menjawab pertanyaan Salman Al-Farisi kepada Nabi ﷺ tentang nasib teman-temannya dari kalangan Ahli Kitab yang beriman kepada Isa AS dan Musa AS sebelum datangnya Islam, namun meninggal sebelum sempat masuk Islam. Nabi ﷺ berdiam diri hingga turun ayat ini yang menerangkan bahwa iman yang tulus kepada Allah, hari akhir, dan amal shaleh adalah syarat utama keselamatan.',
'This verse was revealed in response to Salman Al-Farisi\'s question to the Prophet ﷺ about the fate of his friends from the People of the Book who believed in Jesus and Moses before Islam came, but died before they could embrace Islam. The Prophet ﷺ remained silent until this verse was revealed, explaining that sincere faith in Allah, the Last Day, and righteous deeds are the primary conditions for salvation.',
'Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[2,115,
'Ayat ini turun berkenaan dengan peristiwa ketika Nabi ﷺ mengizinkan beberapa sahabat melakukan shalat sunnah di atas tunggangan mereka dalam perjalanan jauh. Para sahabat khawatir shalat mereka tidak sah karena tidak menghadap kiblat. Maka turunlah ayat ini yang menegaskan bahwa timur dan barat kepunyaan Allah, dan ke mana pun kamu menghadap, di sanalah wajah Allah.',
'This verse was revealed when the Prophet ﷺ permitted some companions to perform voluntary prayers on their mounts during long journeys. The companions were worried their prayers would be invalid since they could not face the qiblah. This verse was then revealed affirming that to Allah belongs the East and the West, and wherever you turn, there is the Face of Allah.',
'Tafsir Ibnu Katsir, Shahih Muslim'],

[2,144,
'Ayat ini turun berkenaan dengan perintah pemindahan arah kiblat dari Masjid Al-Aqsha di Yerusalem ke Masjidil Haram di Makkah. Peristiwa ini terjadi pada bulan Rajab atau Syaban tahun kedua Hijriyah. Nabi ﷺ sangat ingin agar kiblat diarahkan ke Makkah. Beliau sering memandang langit menunggu wahyu, hingga akhirnya turunlah ayat ini saat beliau sedang shalat Zhuhur bersama para sahabat di Masjid Bani Salamah.',
'This verse was revealed concerning the command to change the prayer direction (qiblah) from Masjid Al-Aqsha in Jerusalem to Masjidil Haram in Makkah. This occurred in Rajab or Shaban of the second year of Hijra. The Prophet ﷺ strongly desired for the qiblah to face Makkah. He often looked toward the sky awaiting revelation, until this verse was revealed while he was leading Zuhr prayer with companions at Masjid Bani Salamah.',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

[2,177,
'Ayat ini turun mengoreksi anggapan sebagian orang yang menyangka bahwa kebaikan hanya terletak pada menghadap timur atau barat dalam shalat, setelah terjadinya pergantian kiblat. Allah menegaskan bahwa kebaikan yang hakiki adalah keimanan yang benar, amal perbuatan, dan akhlak mulia, bukan sekadar formalitas ritual semata.',
'This verse was revealed to correct the notion of some people who thought that righteousness lay only in facing east or west in prayer, following the change of qiblah. Allah affirmed that true righteousness is sound faith, righteous deeds, and noble character—not merely formal rituals.',
'Tafsir Ibnu Katsir, Tafsir Al-Qurthubi'],

[2,183,
'Ayat ini adalah perintah pertama kali diturunkannya kewajiban puasa Ramadan. Sebelumnya, umat Islam berpuasa Asyura (10 Muharram). Puasa Ramadan diwajibkan pada tahun kedua Hijriyah. Pada awalnya terdapat pilihan antara berpuasa atau membayar fidyah, namun kemudian ayat 185 menghapus pilihan tersebut dan mewajibkan puasa bagi yang mampu.',
'This verse is the first revelation commanding the obligatory fast of Ramadan. Previously, Muslims fasted on Ashura (10th of Muharram). The Ramadan fast was made obligatory in the second year of Hijra. Initially there was a choice between fasting or paying fidyah (compensation), but verse 185 later abrogated this option and made fasting mandatory for those able.',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

[2,187,
'Ayat ini turun berkenaan dengan sahabat Umar bin Khattab RA yang setelah berbuka puasa di malam Ramadan mendatangi istrinya, padahal waktu itu belum ada izin untuk itu. Beliau sangat menyesali perbuatannya dan mengadukan hal ini kepada Nabi ﷺ. Bersamaan dengan itu, ada pula sahabat lain yang mengalami masalah serupa. Maka Allah menurunkan ayat ini yang mengizinkan hubungan suami istri pada malam-malam Ramadan.',
'This verse was revealed concerning companion Umar ibn al-Khattab RA who, after breaking his fast one night in Ramadan, approached his wife even though no permission had yet been given for this. He deeply regretted his action and reported it to the Prophet ﷺ. At the same time, other companions had similar situations. So Allah revealed this verse permitting marital relations during the nights of Ramadan.',
'Shahih Bukhari, Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[2,219,
'Ayat ini turun menjawab pertanyaan para sahabat kepada Nabi ﷺ tentang hukum khamar (minuman keras) dan judi. Mereka bertanya karena khamar merupakan bagian dari kehidupan masyarakat Arab pra-Islam. Allah menurunkan ayat ini sebagai tahap pertama pengharaman khamar, menyebutkan bahwa di dalamnya terdapat dosa besar dan manfaat bagi manusia, namun dosanya lebih besar dari manfaatnya.',
'This verse was revealed answering the companions\' questions to the Prophet ﷺ about the ruling on khamr (intoxicants) and gambling. They asked because khamr was part of pre-Islamic Arab society. Allah revealed this verse as the first stage of prohibiting khamr, stating that in it there is great sin and some benefit for people, but its sin is greater than its benefit.',
'Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[2,255,
'Ayat Kursi (2:255) ini turun pada malam hari. Diriwayatkan oleh Abu Hurairah bahwa Rasulullah ﷺ menugaskannya menjaga zakat Ramadan. Datanglah setan mencuri zakat tersebut dan Abu Hurairah menangkapnya. Setan itu berkata: "Biarkan aku, akan aku ajarkan kepadamu beberapa kalimat yang bermanfaat." Setan lalu mengajarkan Ayat Kursi dan berkata bahwa barang siapa membacanya sebelum tidur, Allah akan menjaganya dan setan tidak akan mendekatinya hingga pagi.',
'Ayat al-Kursi (2:255) was revealed at night. Abu Hurairah narrated that the Messenger of Allah ﷺ assigned him to guard the Ramadan zakah. A devil came to steal it and Abu Hurairah caught him. The devil said: "Let me go, and I will teach you some words that will benefit you." The devil then taught Ayat al-Kursi and said that whoever recites it before sleeping, Allah will protect him and the devil will not approach him until morning.',
'Shahih Bukhari, Tafsir Ibnu Katsir'],

// ═══════════════════ JUZ 2-3 ═══════════════════
[2,284,
'Ayat ini mula-mula membuat para sahabat sangat khawatir karena mereka memahami bahwa setiap bisikan hati (was-was) juga akan dihisab. Mereka mengadukan kekhawatiran ini kepada Nabi ﷺ. Maka turunlah ayat selanjutnya (285-286) yang meringankan dengan menegaskan bahwa Allah tidak membebani seseorang melainkan sesuai kemampuannya.',
'This verse initially caused the companions great anxiety as they understood that every whisper of the heart (waswas) would also be accounted for. They reported this concern to the Prophet ﷺ. So the subsequent verses (285-286) were revealed to ease this burden, affirming that Allah does not burden a soul beyond its capacity.',
'Shahih Muslim, Tafsir Ibnu Katsir'],

[3,7,
'Ayat ini turun berkenaan dengan sekelompok orang yang mendatangi Nabi ﷺ dan mempertanyakan ayat-ayat mutasyabihat (ayat yang samar maknanya) dalam Al-Quran. Mereka cenderung mengikuti ayat-ayat mutasyabihat dan meninggalkan ayat-ayat muhkamat (yang jelas maknanya) untuk mencari-cari fitnah dan takwil yang menyimpang. Allah menegaskan bahwa ilmu tentang takwilnya hanya ada pada-Nya.',
'This verse was revealed concerning a group of people who came to the Prophet ﷺ and questioned the mutashabihat verses (verses with ambiguous meanings) in the Quran. They tended to follow the mutashabihat verses and abandon the muhkamat verses (those with clear meanings) to seek fitna and deviant interpretations. Allah affirmed that knowledge of their true interpretation belongs to Him alone.',
'Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[3,61,
'Ayat Mubahalah ini turun berkenaan dengan delegasi Nasrani Najran yang datang kepada Nabi ﷺ berdebat tentang Nabi Isa AS. Mereka bersikeras bahwa Isa adalah Allah atau anak Allah. Nabi ﷺ mengajak mereka bermubahalah (berdoa bersama agar laknat Allah turun kepada pihak yang berdusta). Delegasi Najran akhirnya menolak bermubahalah dan memilih berdamai dengan membayar jizyah.',
'The Mubahalah verse was revealed concerning the Christian delegation of Najran who came to the Prophet ﷺ to debate about Prophet Jesus AS. They insisted that Jesus was Allah or the son of Allah. The Prophet ﷺ invited them to mubahalah (praying together that Allah\'s curse falls upon the liar). The Najran delegation ultimately refused the mubahalah and chose to make peace by paying jizyah.',
'Shahih Muslim, Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

// ═══════════════════ JUZ 4-5 ═══════════════════
[4,3,
'Ayat ini turun pasca Perang Uhud yang mengakibatkan banyak sahabat syahid dan meninggalkan anak-anak yatim dengan para walinya. Beberapa wali mengawini anak yatim yang kaya untuk menguasai hartanya dan tidak berlaku adil. Aisyah RA meriwayatkan bahwa ayat ini turun tentang seorang wali yang mengawini anak yatim cantik karena tertarik hartanya, namun tidak memberinya mahar yang layak.',
'This verse was revealed after the Battle of Uhud which resulted in many companions being martyred, leaving orphans with their guardians. Some guardians married wealthy orphan girls to control their wealth without being fair to them. Aisha RA narrated that this verse was revealed about a guardian who married a beautiful orphan girl because he was attracted to her wealth, but did not give her a proper dowry.',
'Shahih Bukhari & Muslim, Asbab An-Nuzul Al-Wahidi'],

[4,11,
'Ayat tentang hukum waris ini turun berkenaan dengan kasus seorang sahabat Anshar yang wafat meninggalkan istri dan dua anak perempuan. Dua orang saudara kandungnya (paman dari anak-anak itu) mengambil seluruh harta peninggalannya tanpa memberikan bagian apapun kepada istri dan anak-anaknya. Istri almarhum mengadukan hal ini kepada Nabi ﷺ, maka turunlah ayat-ayat waris ini.',
'The inheritance verse was revealed concerning the case of an Ansari companion who died leaving a wife and two daughters. His two brothers (uncles of the children) took all the inheritance without giving any share to the wife and daughters. The widow complained to the Prophet ﷺ, so these inheritance verses were revealed.',
'Sunan Abu Dawud, Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[4,34,
'Ayat ini turun berkenaan dengan seorang wanita Anshar bernama Habibah binti Zaid yang datang mengadu kepada Nabi ﷺ bahwa suaminya menampar wajahnya. Nabi ﷺ hampir memutuskan agar wanita itu membalas. Namun kemudian turunlah ayat ini yang menegaskan kepemimpinan suami dalam rumah tangga dan prosedur penanganan nusyuz (kedurhakaan istri) secara bertahap.',
'This verse was revealed concerning an Ansari woman named Habibah bint Zayd who came to complain to the Prophet ﷺ that her husband had slapped her face. The Prophet ﷺ was about to rule that she could retaliate. But then this verse was revealed affirming the husband\'s leadership in the household and the graduated procedure for dealing with nushuz (wife\'s disobedience).',
'Sunan Abu Dawud, Asbab An-Nuzul Al-Wahidi'],

[4,43,
'Ayat ini turun berkenaan dengan peristiwa Abdurrahman bin Auf RA yang menjamu para sahabat dengan makanan dan minuman keras sebelum kewajiban shalat Isya. Ketika shalat, seorang di antara mereka yang mabuk membaca surah Al-Kafirun dengan terbalik. Maka Allah melarang mendekati shalat dalam keadaan mabuk.',
'This verse was revealed concerning Abdurrahman ibn Awf RA who hosted companions with food and alcohol before the Isha prayer obligation. During prayer, one of the intoxicated companions recited Surah Al-Kafirun incorrectly. So Allah prohibited approaching prayer while intoxicated.',
'Sunan Abu Dawud, Tafsir Ibnu Katsir'],

[4,59,
'Ayat ini turun berkenaan dengan perselisihan antara Abdullah bin Hudzafah As-Sahmi dengan sahabat lain dalam sebuah ekspedisi. Nabi ﷺ mengangkat Abdullah sebagai pemimpin rombongan. Dalam perjalanan, Abdullah memerintahkan agar menyalakan api dan masuk ke dalamnya untuk menguji ketaatan. Para sahabat berselisih tentang batas ketaatan kepada pemimpin.',
'This verse was revealed concerning a dispute between Abdullah ibn Hudhafah al-Sahmi and other companions during an expedition. The Prophet ﷺ appointed Abdullah as leader of the group. Along the way, Abdullah ordered them to light a fire and enter it to test their obedience. The companions disputed about the limits of obedience to leaders.',
'Shahih Bukhari, Tafsir Ibnu Katsir'],

// ═══════════════════ JUZ 6 ═══════════════════
[5,1,
'Surah Al-Maidah adalah surah Madaniyah yang terakhir turun secara keseluruhan, meskipun ada beberapa ayat yang turun sebelumnya. Sebagian ulama menyebutkan bahwa surah ini turun saat Haji Wada\' (perpisahan) Nabi ﷺ pada tahun 10 H. Turunnya pada masa akhir kehidupan Nabi ﷺ menjadikan hukum-hukum di dalamnya sebagai hukum final yang tidak dihapus.',
'Surah Al-Maidah is the last Madinan surah revealed as a whole, although some verses were revealed earlier. Some scholars mention that this surah was revealed during the Farewell Pilgrimage (Hajjatul Wada) of the Prophet ﷺ in the 10th year of Hijra. Its revelation near the end of the Prophet\'s life makes its rulings final and unabrogated.',
'Tafsir Ibnu Katsir, Al-Itqan fi Ulum Al-Quran'],

[5,3,
'Bagian pertama ayat ini turun pada hari Arafah saat Haji Wada\', dan bagian terakhir "Hari ini telah Aku sempurnakan agamamu..." turun di sore hari Arafah (9 Dzulhijjah 10 H). Umar bin Khattab menangis saat ayat ini turun karena memahami bahwa penyempurnaan agama berarti dekatnya ajal Nabi ﷺ. Seorang Yahudi berkata: "Seandainya ayat ini turun kepada kami, kami akan jadikan hari itu sebagai hari raya."',
'The first part of this verse was revealed on the day of Arafah during the Farewell Pilgrimage, and the final portion "Today I have perfected your religion..." was revealed on the afternoon of Arafah (9th Dhul Hijjah, 10 AH). Umar ibn al-Khattab wept when this verse was revealed, understanding that the perfection of religion meant the approaching death of the Prophet ﷺ. A Jewish man said: "If this verse had been revealed to us, we would have made that day a festival."',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

[5,38,
'Ayat tentang hukum potong tangan pencuri ini turun saat Nabi ﷺ menangani kasus pencurian yang melibatkan seorang wanita bangsawan dari Bani Makhzum. Usama bin Zaid memohon syafaat kepada Nabi ﷺ agar wanita itu tidak dihukum. Nabi ﷺ murka dan bersabda: "Demi Allah, seandainya Fatimah putri Muhammad mencuri, pasti aku potong tangannya." Maka ayat ini turun menegaskan hukum potong tangan tanpa pandang bulu.',
'The verse about the cutting of the thief\'s hand was revealed when the Prophet ﷺ handled a theft case involving a noblewoman from Bani Makhzum. Usamah ibn Zayd interceded with the Prophet ﷺ for the woman not to be punished. The Prophet ﷺ became angry and said: "By Allah, if Fatimah daughter of Muhammad were to steal, I would cut her hand." So this verse was revealed affirming the punishment without favoritism.',
'Shahih Bukhari & Muslim, Asbab An-Nuzul Al-Wahidi'],

// ═══════════════════ JUZ 7-8 ═══════════════════
[6,108,
'Ayat ini turun melarang kaum Muslim mencaci maki sembahan-sembahan orang musyrik. Sebab turunnya: kaum Muslim sering mencela berhala-berhala Quraisy, sehingga orang-orang musyrik membalas dengan mencela Allah. Maka Allah melarang pencacian terhadap berhala mereka agar tidak menjadi sebab pencacian terhadap Allah, karena dampak buruknya lebih besar.',
'This verse was revealed prohibiting Muslims from insulting the idols of polytheists. The occasion: Muslims often reviled the idols of Quraysh, causing the polytheists to retaliate by insulting Allah. So Allah prohibited insulting their idols to prevent it from causing insults against Allah, as the harm would be greater.',
'Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[7,172,
'Ayat ini (Alam Yasra / Perjanjian Azali) merujuk pada peristiwa penciptaan seluruh ruh manusia sebelum mereka diciptakan di dunia. Allah mengambil kesaksian dari semua keturunan Adam AS bahwa Dialah Tuhan mereka. Ini adalah perjanjian fitrah (naluri) yang tertanam dalam setiap manusia, sehingga tidak ada alasan bagi manusia untuk tidak mengenal Allah.',
'This verse (the Pre-Eternal Covenant) refers to the event of the creation of all human souls before their worldly existence. Allah took testimony from all descendants of Adam AS that He is their Lord. This is the covenant of fitrah (natural disposition) embedded in every human, leaving no excuse for humans not to recognize Allah.',
'Tafsir Ibnu Katsir, Tafsir Al-Qurthubi'],

// ═══════════════════ JUZ 9-10 ═══════════════════
[8,1,
'Surah Al-Anfal turun berkenaan dengan peristiwa Perang Badar (17 Ramadan 2 H). Setelah kemenangan, para sahabat berselisih tentang pembagian rampasan perang (ghanimah). Kaum muda yang berjuang di garis depan menginginkan bagian lebih besar, sementara yang mengawal Nabi ﷺ dan yang mengejar musuh juga mengklaim bagian mereka. Maka Allah menurunkan surah ini untuk menyelesaikan perselisihan tersebut.',
'Surah Al-Anfal was revealed concerning the Battle of Badr (17 Ramadan, 2 AH). After the victory, companions disputed about the distribution of war spoils (ghanimah). Young fighters on the front lines wanted larger shares, while those guarding the Prophet ﷺ and those who pursued the enemy also claimed their portions. So Allah revealed this surah to resolve the dispute.',
'Shahih Bukhari, Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[8,5,
'Ayat ini turun menjelang dan sesudah Perang Badar. Sebagian sahabat tidak menyukai keputusan Nabi ﷺ untuk menghadapi pasukan Quraisy yang berjumlah 1.000 orang lebih, sementara kaum Muslim hanya 313 orang. Mereka ingin menghindari pertempuran dan hanya mencegat kafilah dagang Abu Sufyan. Namun Allah menghendaki kemenangan Islam melalui pertempuran ini.',
'This verse was revealed before and after the Battle of Badr. Some companions were displeased with the Prophet\'s decision to confront the Quraysh army of over 1,000 men while the Muslims numbered only 313. They wanted to avoid battle and only intercept Abu Sufyan\'s trade caravan. But Allah willed the victory of Islam through this battle.',
'Tafsir Ibnu Katsir, Sirah Ibnu Hisyam'],

[9,40,
'Ayat ini turun berkenaan dengan peristiwa Hijrah Nabi ﷺ dari Makkah ke Madinah. Ketika Nabi ﷺ dan Abu Bakar bersembunyi di Gua Tsur dan para pengejarnya hampir menemukan mereka, Abu Bakar merasa sangat khawatir. Nabi ﷺ menghiburnya: "Jangan bersedih, sesungguhnya Allah beserta kita." Kejadian ini diabadikan dalam ayat ini sebagai bukti pertolongan Allah yang nyata.',
'This verse was revealed concerning the Hijra of the Prophet ﷺ from Makkah to Madinah. When the Prophet ﷺ and Abu Bakr were hiding in the Cave of Thawr and their pursuers almost found them, Abu Bakr felt extremely worried. The Prophet ﷺ comforted him: "Do not grieve, indeed Allah is with us." This incident is immortalized in this verse as evidence of Allah\'s manifest help.',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

[9,113,
'Ayat ini turun berkenaan dengan pertanyaan Ali bin Abi Thalib kepada Nabi ﷺ: "Apakah engkau memintakan ampunan untuk Abu Thalib yang telah melindungimu?" Juga berkenaan dengan permintaan Nabi ﷺ izin kepada Allah untuk memintakan ampunan bagi ibunya Aminah yang meninggal dalam keadaan musyrik. Maka Allah melarang memintakan ampunan bagi orang musyrik yang telah meninggal.',
'This verse was revealed concerning Ali ibn Abi Talib\'s question to the Prophet ﷺ: "Will you seek forgiveness for Abu Talib who protected you?" Also regarding the Prophet\'s request for Allah\'s permission to seek forgiveness for his mother Aminah who died as a polytheist. So Allah prohibited seeking forgiveness for deceased polytheists.',
'Shahih Muslim, Tafsir Ibnu Katsir'],

// ═══════════════════ JUZ 11-12 ═══════════════════
[11,5,
'Ayat ini turun berkenaan dengan sekelompok orang munafik yang ketika melihat Nabi ﷺ, mereka menutup dada mereka dengan baju mereka agar Nabi tidak melihat wajah mereka. Mereka berusaha menyembunyikan perasaan mereka dari Nabi ﷺ. Allah menegaskan bahwa Dia mengetahui apa yang mereka sembunyikan dalam dada mereka.',
'This verse was revealed concerning a group of hypocrites who, upon seeing the Prophet ﷺ, would cover their chests with their garments so the Prophet could not see their faces. They tried to hide their feelings from the Prophet ﷺ. Allah affirmed that He knows what they conceal in their hearts.',
'Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

// ═══════════════════ JUZ 13-14 ═══════════════════
[14,35,
'Ayat ini adalah doa Nabi Ibrahim AS ketika ia menempatkan istrinya Hajar dan bayinya Ismail di lembah yang tandus yang kemudian menjadi kota Makkah. Ibrahim berdoa agar kota ini menjadi tanah yang aman dan penduduknya mendapat rezeki buah-buahan. Ini adalah asbabun nuzul dalam pengertian historis yang dikisahkan Al-Quran tentang doa leluhur umat Islam.',
'This verse is the prayer of Prophet Ibrahim AS when he placed his wife Hajar and infant Ismail in a barren valley that would become Makkah. Ibrahim prayed for the city to become a land of safety and for its inhabitants to be provided with fruits. This is an asbabun nuzul in the historical sense narrated by the Quran about the prayer of the forebear of the Muslim nation.',
'Shahih Bukhari, Tafsir Ibnu Katsir'],

// ═══════════════════ JUZ 15-16 ═══════════════════
[17,1,
'Ayat ini berkenaan dengan peristiwa Isra Mi\'raj Nabi ﷺ pada malam 27 Rajab (setahun sebelum Hijrah, menurut pendapat yang masyhur). Nabi ﷺ dibawa dari Masjidil Haram ke Masjidil Aqsha, lalu naik ke langit bertemu para nabi dan menerima kewajiban shalat 5 waktu. Ketika Nabi ﷺ menceritakan kepada kaum Quraisy, sebagian mereka mendustakan dan murtad.',
'This verse concerns the Isra Mi\'raj of the Prophet ﷺ on the night of 27 Rajab (one year before Hijra, according to the most well-known opinion). The Prophet ﷺ was taken from Masjidil Haram to Masjidil Aqsha, then ascended to the heavens meeting the prophets and receiving the obligation of five daily prayers. When the Prophet ﷺ told the Quraysh, some denied it and apostatized.',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

[17,23,
'Ayat tentang berbakti kepada orang tua ini turun dalam konteks umum ajaran Islam, namun diriwayatkan bahwa Sa\'d bin Abi Waqqash RA terlibat dalam situasi di mana ibunya bersumpah tidak akan makan dan minum serta tidak berteduh hingga Sa\'d meninggalkan Islam. Ibunya melakukan mogok makan selama tiga hari. Sa\'d tetap pada keislamannya, dan ayat ini (beserta QS. 29:8) turun menegaskan bahwa ketaatan kepada orang tua tidak berlaku dalam kemaksiatan kepada Allah.',
'The verse about honoring parents was revealed in a general Islamic context, but it is narrated that Sa\'d ibn Abi Waqqash RA was involved in a situation where his mother swore she would not eat, drink, or seek shelter until Sa\'d left Islam. His mother went on a hunger strike for three days. Sa\'d remained firm in his Islam, and this verse (along with QS. 29:8) was revealed affirming that obedience to parents does not apply in disobeying Allah.',
'Shahih Muslim, Tafsir Ibnu Katsir'],

[18,1,
'Surah Al-Kahf turun berkenaan dengan pertanyaan orang-orang Quraisy (atas saran para rabi Yahudi Madinah) kepada Nabi ﷺ tentang Ashabul Kahfi (pemuda-pemuda penghuni gua) dan Dzulqarnain. Mereka bertanya untuk menguji kenabian Nabi ﷺ. Setelah beberapa hari Nabi ﷺ tidak mendapat wahyu (karena tidak mengucapkan insya Allah), barulah turun surah Al-Kahf ini.',
'Surah Al-Kahf was revealed concerning the Quraysh\'s questions (upon the advice of Jewish rabbis of Madinah) to the Prophet ﷺ about the Companions of the Cave and Dhul-Qarnayn. They asked to test the prophethood of the Prophet ﷺ. After several days without revelation (because the Prophet ﷺ did not say "insyaAllah"), Surah Al-Kahf was finally revealed.',
'Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

// ═══════════════════ JUZ 17-18 ═══════════════════
[22,39,
'Ini adalah ayat pertama yang mengizinkan kaum Muslim berperang. Turun saat Nabi ﷺ dan para sahabat baru tiba di Madinah setelah berhijrah. Selama di Makkah, kaum Muslim dilarang melawan meski diperlakukan dengan sangat zalim. Ayat ini memberikan izin untuk membela diri bagi mereka yang dizalimi dan diusir dari kampung halaman mereka karena berkata: "Tuhan kami adalah Allah."',
'This is the first verse permitting Muslims to fight. It was revealed when the Prophet ﷺ and companions had just arrived in Madinah after the Hijra. While in Makkah, Muslims were forbidden to retaliate even when treated unjustly. This verse gave permission to defend themselves to those who were wronged and expelled from their homes for saying: "Our Lord is Allah."',
'Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[24,2,
'Ayat tentang hukum zina ini turun menggantikan hukum awal (QS. 4:15-16) yang memerintahkan penahanan di rumah. Diriwayatkan bahwa Ubadah bin Shamit berkata: Nabi ﷺ bersabda: "Ambillah dariku, ambillah dariku! Allah telah membuat jalan bagi mereka (pezina). Pezina yang belum menikah dengan yang belum menikah: seratus kali dera dan pengasingan setahun. Pezina yang sudah menikah dengan yang sudah menikah: seratus kali dera dan rajam."',
'The verse about the punishment for adultery was revealed replacing the earlier ruling (QS. 4:15-16) which commanded house arrest. Ubadah ibn al-Samit narrated that the Prophet ﷺ said: "Take from me, take from me! Allah has made a way for them (fornicators). An unmarried man with an unmarried woman: one hundred lashes and exile for a year. A married man with a married woman: one hundred lashes and stoning."',
'Shahih Muslim, Tafsir Ibnu Katsir'],

[24,11,
'Ayat-ayat tentang tuduhan palsu (haditsul ifk) ini turun berkenaan dengan peristiwa fitnah terhadap Aisyah RA istri Nabi ﷺ pada tahun 6 H. Dalam perjalanan pulang dari Bani Al-Mushthaliq, Aisyah RA tertinggal dari rombongan dan diantarkan Shafwan bin Al-Muathal. Kaum munafik (dipimpin Abdullah bin Ubay) memanfaatkan kejadian ini untuk menyebarkan fitnah. Nabi ﷺ dan keluarga sangat tersiksa selama sebulan hingga turunnya ayat-ayat ini yang membebaskan Aisyah RA.',
'The verses about false accusation (hadith al-ifk) were revealed concerning the slander against Aisha RA, the wife of the Prophet ﷺ, in the 6th year of Hijra. During the return journey from Bani al-Mustaliq, Aisha RA was left behind the caravan and escorted by Safwan ibn al-Muattal. The hypocrites (led by Abdullah ibn Ubayy) exploited this to spread slander. The Prophet ﷺ and his family suffered greatly for a month until these verses were revealed, exonerating Aisha RA.',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

// ═══════════════════ JUZ 21-22 ═══════════════════
[33,37,
'Ayat ini turun berkenaan dengan pernikahan Nabi ﷺ dengan Zainab binti Jahsy, mantan istri putra angkatnya Zaid bin Haritsah. Orang Arab jahiliyah menganggap anak angkat seperti anak kandung dalam semua hukum termasuk pernikahan. Allah memerintahkan Nabi ﷺ agar menikahi Zainab setelah diceraikan Zaid untuk menghapus tradisi ini. Ini adalah salah satu ayat yang paling berat diterima Nabi ﷺ.',
'This verse was revealed concerning the Prophet\'s marriage to Zaynab bint Jahsh, the former wife of his adopted son Zayd ibn Harithah. Pre-Islamic Arabs considered adopted sons like biological sons in all rulings including marriage prohibition. Allah commanded the Prophet ﷺ to marry Zaynab after Zayd divorced her to abolish this tradition. This is one of the verses that was hardest for the Prophet ﷺ to accept.',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

[33,53,
'Ayat Hijab ini turun berkenaan dengan peristiwa setelah walimah pernikahan Nabi ﷺ dengan Zainab binti Jahsy. Beberapa tamu masih berlama-lama setelah makan, dan Nabi ﷺ merasa tidak nyaman untuk meminta mereka pergi. Maka turunlah ayat ini yang mengatur tata krama bertamu ke rumah Nabi ﷺ dan mewajibkan hijab dalam berbicara dengan istri-istri Nabi ﷺ.',
'The Hijab verse was revealed concerning events after the wedding banquet of the Prophet\'s marriage to Zaynab bint Jahsh. Some guests lingered after eating, and the Prophet ﷺ felt uncomfortable asking them to leave. So this verse was revealed regulating the etiquette of visiting the Prophet\'s home and requiring hijab when speaking with the wives of the Prophet ﷺ.',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

// ═══════════════════ JUZ 26 ═══════════════════
[49,6,
'Ayat ini turun berkenaan dengan Walid bin Uqbah yang diutus Nabi ﷺ untuk mengumpulkan zakat dari Bani Mushthaliq. Di tengah jalan, Walid kembali dan melaporkan (secara keliru atau bohong) bahwa Bani Mushthaliq menolak membayar zakat dan bersiap memerangi kaum Muslim. Nabi ﷺ hampir mengirim pasukan, namun pemimpin Bani Mushthaliq datang lebih dulu menjelaskan duduk perkaranya. Maka turunlah ayat ini memerintahkan klarifikasi berita dari orang fasik.',
'This verse was revealed concerning Walid ibn Uqbah who was sent by the Prophet ﷺ to collect zakat from Bani Mustaliq. Midway, Walid returned and reported (incorrectly or falsely) that Bani Mustaliq had refused to pay zakat and were preparing to fight the Muslims. The Prophet ﷺ was about to send troops, but the leader of Bani Mustaliq came first to explain the truth. So this verse was revealed commanding verification of news from a fasiq (corrupt person).',
'Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[49,11,
'Ayat ini turun berkenaan dengan peristiwa di mana beberapa sahabat saling mengejek. Diriwayatkan bahwa Tsabit bin Qais memiliki masalah pendengaran sehingga ia biasa duduk di dekat Nabi ﷺ. Suatu hari datanglah seseorang yang menyerobot tempat duduknya. Terjadi perselisihan hingga ada yang mengejek nama bapak orang lain dengan jahiliyah. Maka turunlah ayat ini melarang mengejek dan mencela sesama Muslim.',
'This verse was revealed concerning an incident where some companions mocked each other. It is narrated that Thabit ibn Qays had a hearing problem, so he used to sit close to the Prophet ﷺ. One day someone pushed into his seat. A dispute arose until someone mockingly called out another\'s father\'s name in a pre-Islamic way. So this verse was revealed prohibiting mocking and insulting fellow Muslims.',
'Asbab An-Nuzul Al-Wahidi, Tafsir Ibnu Katsir'],

[49,13,
'Ayat ini turun pada hari Penaklukan Makkah (Fathul Makkah), berkenaan dengan Bilal bin Rabah yang naik ke atas Ka\'bah untuk mengumandangkan azan. Beberapa orang Quraisy memprotes dan menganggap itu penghinaan. Abu Sufyan, Attab bin Usayd, dan Al-Harits bin Hisyam berkomentar merendahkan. Maka Allah menegaskan bahwa kemuliaan di sisi-Nya bukan berdasarkan nasab atau suku, melainkan ketakwaan.',
'This verse was revealed on the day of the Conquest of Makkah, concerning Bilal ibn Rabah who climbed atop the Ka\'bah to call the azan. Some Quraysh protested and considered it an insult. Abu Sufyan, Attab ibn Usayd, and Al-Harith ibn Hisham made belittling comments. So Allah affirmed that nobility in His sight is not based on lineage or tribe, but on taqwa (piety).',
'Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

// ═══════════════════ JUZ 28 ═══════════════════
[58,1,
'Ayat ini turun berkenaan dengan Khawlah binti Tsa\'labah yang suaminya, Aus bin Shamit, mengucapkan zihar kepadanya (berkata: "Punggungmu seperti punggung ibuku" yang berarti haram baginya). Khawlah mengadukan hal ini kepada Nabi ﷺ sambil menangis. Nabi ﷺ awalnya tidak memiliki ketentuan untuk hal ini. Maka Khawlah berdoa kepada Allah, dan turunlah ayat ini yang membatalkan zihar sebagai bentuk perceraian.',
'This verse was revealed concerning Khawlah bint Tha\'labah whose husband, Aws ibn al-Samit, had pronounced zihar against her (saying: "Your back is like my mother\'s back," meaning she was forbidden to him). Khawlah complained to the Prophet ﷺ while weeping. The Prophet ﷺ initially had no ruling for this matter. So Khawlah prayed to Allah, and this verse was revealed nullifying zihar as a form of divorce.',
'Shahih Bukhari, Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[66,1,
'Ayat ini turun berkenaan dengan dua peristiwa: Pertama, Nabi ﷺ pernah mengharamkan madu untuk dirinya karena salah seorang istrinya (Zainab atau Ummu Salamah) menyatakan tidak suka baunya. Kedua, Nabi ﷺ membuat perjanjian dengan Hafshah untuk tidak mendatangi Maria Al-Qibtiyah (budak beliau), dan Hafshah memberitahu Aisyah. Maka Allah menegur Nabi ﷺ karena mengharamkan apa yang dihalalkan-Nya.',
'This verse was revealed concerning two incidents: First, the Prophet ﷺ had forbidden honey for himself because one of his wives (Zaynab or Umm Salamah) said she disliked its smell. Second, the Prophet ﷺ made an agreement with Hafsa not to visit Maria al-Qibtiyya (his slave girl), and Hafsa told Aisha. So Allah admonished the Prophet ﷺ for prohibiting what Allah had made lawful.',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

// ═══════════════════ JUZ 29 ═══════════════════
[68,10,
'Ayat-ayat awal surah ini (QS. 68:1-16) turun berkenaan dengan Al-Walid bin Al-Mughirah Al-Makhzumi, tokoh utama Quraisy yang sangat kaya dan berpengaruh. Ia menuduh Nabi ﷺ sebagai orang gila karena mendakwahkan Islam. Allah membalas dengan menggambarkan Al-Walid sebagai orang yang hina, suka bersumpah, pencela, penebar fitnah, penghalang kebaikan, melampaui batas, dan berdosa besar.',
'The opening verses of this surah (QS. 68:1-16) were revealed concerning Al-Walid ibn al-Mughira al-Makhzumi, a chief of the Quraysh who was very wealthy and influential. He accused the Prophet ﷺ of being insane for preaching Islam. Allah responded by describing Al-Walid as someone who is base-born, habitually swearing oaths, a slanderer, a spreader of gossip, an obstacle to good, transgressing, and sinful.',
'Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[74,1,
'Surah Al-Muddassir adalah salah satu surah yang pertama turun. Turun setelah Nabi ﷺ pulang dengan gemetar dari Gua Hira setelah menerima wahyu pertama (QS. 96:1-5). Beliau meminta istrinya Khadijah menyelimutinya. Ketika dalam keadaan berselimut itulah datang wahyu: "Wahai orang yang berselimut!" memerintahkan Nabi ﷺ bangkit dan memperingatkan manusia.',
'Surah Al-Muddassir is one of the earliest revealed surahs. It was revealed after the Prophet ﷺ returned trembling from the Cave of Hira after receiving the first revelation (QS. 96:1-5). He asked his wife Khadijah to wrap him in a garment. While wrapped in the garment, the revelation came: "O you who is wrapped (in garments)!" commanding the Prophet ﷺ to rise and warn humanity.',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

[75,1,
'Surah Al-Qiyamah ini menjawab pertanyaan dan pengingkaran kaum musyrik Makkah tentang hari kebangkitan. Mereka berkata: "Bagaimana Allah akan membangkitkan tulang-tulang yang sudah hancur?" Ayat 3 dan seterusnya menegaskan bahwa Allah mampu mengumpulkan kembali bahkan ujung-ujung jari sekalipun, menunjukkan keluarbiasaan kekuasaan-Nya.',
'Surah Al-Qiyamah responds to the questions and denial of the Makkan polytheists about the Day of Resurrection. They said: "How will Allah resurrect bones that have decayed?" Verse 3 onwards affirms that Allah is able to reassemble even the tips of the fingers, demonstrating the extraordinary nature of His power.',
'Tafsir Ibnu Katsir, Tafsir Al-Qurthubi'],

[80,1,
'Surah Abasa ini turun berkenaan dengan peristiwa Nabi ﷺ yang sedang berdakwah kepada beberapa tokoh Quraisy (Abu Jahal, Utbah bin Rabi\'ah, dan lainnya) dengan harapan mereka masuk Islam. Tiba-tiba datanglah Abdullah bin Ummi Maktum, seorang sahabat yang buta, meminta diajarkan Al-Quran. Nabi ﷺ bermuka masam dan berpaling darinya karena sibuk dengan para tokoh Quraisy tersebut. Maka Allah menegur Nabi ﷺ melalui surah ini.',
'Surah Abasa was revealed concerning an incident where the Prophet ﷺ was preaching to some Quraysh leaders (Abu Jahl, Utbah ibn Rabi\'ah, and others) hoping they would embrace Islam. Suddenly Abdullah ibn Umm Maktum, a blind companion, came asking to be taught the Quran. The Prophet ﷺ frowned and turned away from him, being preoccupied with the Quraysh leaders. So Allah admonished the Prophet ﷺ through this surah.',
'Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

// ═══════════════════ JUZ 30 ═══════════════════
[87,6,
'Ayat ini turun sebagai janji Allah kepada Nabi ﷺ yang terkadang mengulang-ulang wahyu ketika diturunkan karena khawatir lupa. Allah menjamin bahwa Dia sendiri yang akan membuat Nabi ﷺ menghafal Al-Quran dan tidak melupakannya, kecuali apa yang Allah kehendaki untuk dihapus (mansukh).',
'This verse was revealed as Allah\'s promise to the Prophet ﷺ who sometimes would repeat the revelation as it was being revealed for fear of forgetting it. Allah guaranteed that He Himself would make the Prophet ﷺ memorize the Quran and not forget it, except what Allah wills to be abrogated (mansukh).',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

[93,1,
'Surah Ad-Duha turun setelah Nabi ﷺ tidak mendapat wahyu selama beberapa waktu (ada yang mengatakan 12 hari, ada yang mengatakan lebih). Orang-orang musyrik mengejek: "Muhammad telah ditinggalkan Tuhannya dan dibenci-Nya." Nabi ﷺ sangat sedih atas terputusnya wahyu ini. Maka Allah menurunkan surah ini sebagai hiburan dan penegasan bahwa Allah tidak pernah meninggalkan beliau.',
'Surah Ad-Duha was revealed after the Prophet ﷺ did not receive revelation for some time (some say 12 days, others say longer). The polytheists mocked: "Muhammad has been abandoned by his Lord and hated by Him." The Prophet ﷺ was very saddened by this cessation of revelation. So Allah revealed this surah as consolation and affirmation that Allah had never abandoned him.',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

[94,1,
'Surah Asy-Syarh turun sebagai kelanjutan dan penguat Surah Ad-Duha, keduanya turun dalam masa yang berdekatan. Ibnu Katsir menyebutkan bahwa surah ini turun untuk menghibur Nabi ﷺ dan mengingatkan nikmat-nikmat Allah atas beliau: dilapangkan dadanya, dihilangkan beban berat, dan ditinggikan namanya (dikaitkan dengan nama Allah dalam syahadat dan azan).',
'Surah Ash-Sharh was revealed as a continuation and reinforcement of Surah Ad-Duha, both revealed in close succession. Ibn Kathir mentions that this surah was revealed to comfort the Prophet ﷺ and remind him of Allah\'s blessings upon him: his chest was expanded, his burden was lightened, and his name was elevated (linked with Allah\'s name in the shahada and adhan).',
'Tafsir Ibnu Katsir, Al-Itqan fi Ulum Al-Quran'],

[96,1,
'Surah Al-Alaq adalah wahyu pertama yang diturunkan kepada Nabi ﷺ, tepatnya pada malam 17 Ramadan di Gua Hira ketika beliau berusia 40 tahun. Malaikat Jibril AS menekan Nabi ﷺ tiga kali dan memerintahkan: "Bacalah!" Nabi ﷺ menjawab: "Aku tidak bisa membaca." Pada perintah ketiga, Jibril membacakan lima ayat pertama ini. Ini menandai dimulainya kenabian Muhammad ﷺ.',
'Surah Al-Alaq is the first revelation to descend upon the Prophet ﷺ, specifically on the night of 17 Ramadan in the Cave of Hira when he was 40 years old. Angel Jibreel AS pressed the Prophet ﷺ three times commanding: "Read!" The Prophet ﷺ replied: "I cannot read." On the third command, Jibreel recited these first five verses. This marked the beginning of Muhammad\'s prophethood ﷺ.',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

[97,1,
'Surah Al-Qadr diturunkan untuk memberitahukan kepada Nabi ﷺ dan umat Islam tentang keistimewaan malam Lailatul Qadr. Diriwayatkan bahwa Nabi ﷺ pernah diberitahu tentang umur panjang seorang nabi dari kalangan Bani Israil yang berjihad di jalan Allah selama 1.000 bulan. Nabi ﷺ merasa sedih karena umur umatnya lebih pendek. Maka Allah memberikan malam Lailatul Qadr yang nilainya lebih baik dari 1.000 bulan.',
'Surah Al-Qadr was revealed to inform the Prophet ﷺ and Muslims about the special status of Laylat al-Qadr. It is narrated that the Prophet ﷺ was once told about the long life of a prophet from the Children of Israel who fought in Allah\'s path for 1,000 months. The Prophet ﷺ was saddened because his nation\'s lives were shorter. So Allah gave Laylat al-Qadr, which is better than 1,000 months.',
'Tafsir Ibnu Katsir, Al-Muwatta Imam Malik'],

[105,1,
'Surah Al-Fil merujuk pada Peristiwa Gajah (Tahun Gajah, 570 M) ketika Abrahah Al-Asyram, gubernur Yaman dari Ethiopia, memimpin pasukan bergajah untuk menghancurkan Ka\'bah. Allah mengirimkan burung ababil yang membawa batu-batu sijjil untuk menghancurkan pasukan Abrahah. Tahun ini sama dengan tahun kelahiran Nabi Muhammad ﷺ.',
'Surah Al-Fil refers to the Year of the Elephant (570 CE) when Abrahah al-Ashram, the Ethiopian governor of Yemen, led an elephant army to destroy the Ka\'bah. Allah sent birds (ababil) carrying stones of baked clay (sijjil) to destroy Abrahah\'s army. This year coincides with the birth year of the Prophet Muhammad ﷺ.',
'Tafsir Ibnu Katsir, Sirah Ibnu Hisyam'],

[108,1,
'Surah Al-Kausar turun sebagai penghibur Nabi ﷺ atas cemoohan As bin Wail dan Abu Jahal yang menyebut Nabi ﷺ sebagai "abtar" (orang yang terputus keturunannya) setelah wafatnya putra Nabi ﷺ, Abdullah. Mereka mengira nasab Nabi akan terputus. Allah menjawab bahwa justru merekalah yang abtar, sementara Nabi ﷺ dianugerahi Al-Kausar (sungai di surga dan kebaikan yang banyak).',
'Surah Al-Kauthar was revealed to console the Prophet ﷺ over the mockery of As ibn Wa\'il and Abu Jahl who called the Prophet ﷺ "abtar" (one whose lineage is cut off) after the death of the Prophet\'s son, Abdullah. They thought the Prophet\'s lineage would be severed. Allah responded that it is they who are abtar, while the Prophet ﷺ was blessed with Al-Kauthar (a river in paradise and abundant goodness).',
'Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[109,1,
'Surah Al-Kafirun turun berkenaan dengan tawaran para pemimpin Quraisy kepada Nabi ﷺ untuk saling bergantian menyembah: mereka akan menyembah Allah selama setahun jika Nabi ﷺ mau menyembah berhala mereka selama setahun. Ada yang mengatakan mereka menawarkan: "Kami akan mengikutmu jika engkau mau mengakui tuhan-tuhan kami." Maka Allah memerintahkan Nabi ﷺ untuk menyatakan secara tegas penolakan mutlak.',
'Surah Al-Kafirun was revealed concerning the Quraysh leaders\' offer to the Prophet ﷺ to worship each other\'s deities alternately: they would worship Allah for a year if the Prophet ﷺ would worship their idols for a year. Some say they offered: "We will follow you if you acknowledge our gods." So Allah commanded the Prophet ﷺ to make an absolute categorical rejection.',
'Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[110,1,
'Surah An-Nasr adalah salah satu surah terakhir yang turun, bahkan ada pendapat bahwa ini adalah surah terakhir yang turun secara utuh. Turun setelah Fathul Makkah (Penaklukan Makkah) pada tahun 8 H. Ibnu Abbas RA berkata bahwa ini adalah pengabaran kematian Nabi ﷺ. Umar bin Khattab menangis saat mendengarnya karena memahami bahwa ini pertanda dekatnya ajal Nabi ﷺ. Benar saja, Nabi ﷺ wafat dua tahun kemudian.',
'Surah An-Nasr is one of the last surahs revealed, and some hold it to be the last complete surah revealed. It was revealed after the Conquest of Makkah (Fath al-Makkah) in the 8th year of Hijra. Ibn Abbas RA said this was an announcement of the Prophet\'s death. Umar ibn al-Khattab wept upon hearing it, understanding it signaled the approaching death of the Prophet ﷺ. Indeed, the Prophet ﷺ passed away two years later.',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

[112,1,
'Surah Al-Ikhlas turun menjawab pertanyaan orang-orang musyrik atau Ahli Kitab yang bertanya kepada Nabi ﷺ: "Gambarkan kepada kami Tuhanmu! Dari apa Dia diciptakan? Apakah Dia terbuat dari emas atau perak?" Maka Allah menurunkan surah ini yang menegaskan keesaan mutlak Allah (tauhid) dan membantah semua bentuk syirik. Surah ini dinyatakan setara sepertiga Al-Quran dalam hal kandungan maknanya.',
'Surah Al-Ikhlas was revealed answering the questions of polytheists or People of the Book who asked the Prophet ﷺ: "Describe your Lord to us! What is He made of? Is He made of gold or silver?" So Allah revealed this surah affirming the absolute oneness of Allah (tawhid) and refuting all forms of shirk. This surah is declared equivalent to one-third of the Quran in terms of its meaning.',
'Shahih Bukhari, Tafsir Ibnu Katsir, Asbab An-Nuzul Al-Wahidi'],

[113,1,
'Surah Al-Falaq dan An-Nas (Al-Muawwidzatain) turun berkenaan dengan sihir yang dilakukan Lubaid bin Al-A\'sham (seorang Yahudi) terhadap Nabi ﷺ. Sihir itu menyebabkan Nabi ﷺ mengalami gangguan hingga membayangkan telah melakukan sesuatu padahal belum. Malaikat Jibril dan Mikail memberitahu Nabi ﷺ tentang sihir tersebut, dan ketika Nabi ﷺ membacakan kedua surah ini, simpul-simpul sihir terlepas satu per satu.',
'Surah Al-Falaq and An-Nas (Al-Muawwidhatayn) were revealed concerning the magic performed by Labid ibn al-A\'sam (a Jewish man) against the Prophet ﷺ. The magic caused the Prophet ﷺ to imagine he had done something when he had not. Angels Jibreel and Mikail informed the Prophet ﷺ about the magic, and when the Prophet ﷺ recited these two surahs, the knots of magic were released one by one.',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

[114,1,
'Surah An-Nas (bersama Al-Falaq) turun berkenaan dengan sihir Lubaid bin Al-A\'sam terhadap Nabi ﷺ. Ini adalah surah terakhir secara urutan mushaf dan merupakan penutup Al-Quran yang agung. Keduanya mengajarkan bahwa perlindungan sejati hanya datang dari Allah Yang Maha Kuasa, baik dari kejahatan makhluk lahiriah maupun dari gangguan setan dan jin yang bersifat tersembunyi.',
'Surah An-Nas (along with Al-Falaq) was revealed concerning the magic of Labid ibn al-A\'sam against the Prophet ﷺ. This is the final surah in the order of the mushaf and is the magnificent closing of the Quran. Both surahs teach that true protection comes only from Allah the Almighty, both from the evil of external creatures and from the hidden temptations of satans and jinn.',
'Shahih Bukhari & Muslim, Tafsir Ibnu Katsir'],

]; // end $ASBAB_DATA

// ── INSERT KE DATABASE ────────────────────────────────────────
$db  = DB::connect();
outA('🔄 Memuat daftar ayat dari database...', 'info');

$ayahMap = [];
$rows    = $db->query('SELECT id, surah_number, ayah_number FROM ayahs')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    $ayahMap[$r['surah_number'].':'.$r['ayah_number']] = (int)$r['id'];
}
outA('  ✅ '.count($ayahMap).' ayat dimuat.', 'ok');

if (count($ayahMap) === 0) {
    outA('❌ Tabel ayahs kosong! Jalankan import_quran.php terlebih dahulu.', 'error');
    goto end_asbab;
}

$stmt = $db->prepare('INSERT INTO asbabun_nuzul (ayah_id, content_id, content_en, source)
    VALUES (?,?,?,?)
    ON DUPLICATE KEY UPDATE content_id=VALUES(content_id), content_en=VALUES(content_en), source=VALUES(source)');

$total     = count($ASBAB_DATA);
$inserted  = 0;
$skipped   = 0;

outA('', 'info');
outA('═══════════════════════════════════════', 'head');
outA("Memasukkan {$total} data Asbabun Nuzul...", 'head');
outA('═══════════════════════════════════════', 'head');

foreach ($ASBAB_DATA as [$sNum, $aNum, $contentId, $contentEn, $source]) {
    $ayahId = $ayahMap[$sNum.':'.$aNum] ?? 0;
    if (!$ayahId) {
        outA("  ⚠️ Ayat {$sNum}:{$aNum} tidak ditemukan di DB, dilewati.", 'warn');
        $skipped++;
        continue;
    }
    try {
        $stmt->execute([$ayahId, $contentId, $contentEn, $source]);
        outA("  ✅ QS. {$sNum}:{$aNum} — berhasil", 'ok');
        $inserted++;
    } catch (Exception $e) {
        outA("  ❌ QS. {$sNum}:{$aNum} — ".$e->getMessage(), 'error');
    }
}

outA('', 'info');
outA('═══════════════════════════════════════', 'head');
$total_db = $db->query('SELECT COUNT(*) FROM asbabun_nuzul')->fetchColumn();
outA("✅ Selesai! Inserted: {$inserted} | Skipped: {$skipped}", 'ok');
outA("✅ Total Asbabun Nuzul di DB: {$total_db}", 'ok');
outA('🔒 SEGERA HAPUS file import_asbab.php dari server!', 'error');

end_asbab:
if (PHP_SAPI !== 'cli') {
    echo '</div></div>';
    echo "<div class='done'>✅ Import Asbabun Nuzul Selesai! {$inserted} data ditambahkan.<br>
    <small>⚠️ Hapus <strong>import_asbab.php</strong> dari server.</small></div>";
    echo '<script>var l=document.getElementById("log");if(l)l.scrollTop=l.scrollHeight;</script>';
    echo '</div></body></html>';
}
