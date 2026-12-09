-- ============================================================
-- KAMUS AL-QURAN DATABASE SCHEMA
-- ============================================================

CREATE DATABASE IF NOT EXISTS `quran_dictionary`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `quran_dictionary`;

-- ============================================================
-- TABLE: surahs
-- ============================================================
CREATE TABLE `surahs` (
  `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `number`        SMALLINT UNSIGNED NOT NULL,
  `name_arabic`   VARCHAR(100)    NOT NULL,
  `name_latin`    VARCHAR(100)    NOT NULL,
  `name_id`       VARCHAR(150)    NOT NULL COMMENT 'Indonesian translation of surah name',
  `name_en`       VARCHAR(150)    NOT NULL COMMENT 'English translation of surah name',
  `revelation`    ENUM('Makkiyah','Madaniyah') NOT NULL,
  `juz_start`     TINYINT UNSIGNED NOT NULL,
  `total_ayahs`   SMALLINT UNSIGNED NOT NULL,
  `description_id` TEXT           DEFAULT NULL,
  `description_en` TEXT           DEFAULT NULL,
  `audio_url`     VARCHAR(255)    DEFAULT NULL,
  `created_at`    TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_number` (`number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: juz
-- ============================================================
CREATE TABLE `juz` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `number`         TINYINT UNSIGNED NOT NULL,
  `surah_start`    SMALLINT UNSIGNED NOT NULL,
  `ayah_start`     SMALLINT UNSIGNED NOT NULL,
  `surah_end`      SMALLINT UNSIGNED NOT NULL,
  `ayah_end`       SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_juz` (`number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: ayahs
-- ============================================================
CREATE TABLE `ayahs` (
  `id`             BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `surah_id`       INT UNSIGNED     NOT NULL,
  `surah_number`   SMALLINT UNSIGNED NOT NULL,
  `ayah_number`    SMALLINT UNSIGNED NOT NULL,
  `juz_number`     TINYINT UNSIGNED  NOT NULL,
  `hizb`           TINYINT UNSIGNED  DEFAULT NULL,
  `page`           SMALLINT UNSIGNED DEFAULT NULL,
  `arabic_text`    TEXT             NOT NULL,
  `arabic_clean`   TEXT             NOT NULL COMMENT 'Arabic without tashkeel for search',
  `transliteration` TEXT            DEFAULT NULL,
  `translation_id` TEXT             NOT NULL,
  `translation_en` TEXT             NOT NULL,
  `audio_url`      VARCHAR(255)     DEFAULT NULL,
  `created_at`     TIMESTAMP        DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP        DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_surah_ayah` (`surah_number`, `ayah_number`),
  KEY `idx_juz` (`juz_number`),
  KEY `idx_surah` (`surah_id`),
  FULLTEXT KEY `ft_translation_id` (`translation_id`),
  FULLTEXT KEY `ft_translation_en` (`translation_en`),
  FULLTEXT KEY `ft_arabic` (`arabic_text`),
  CONSTRAINT `fk_ayahs_surah` FOREIGN KEY (`surah_id`) REFERENCES `surahs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: tafsir
-- ============================================================
CREATE TABLE `tafsir` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ayah_id`      BIGINT UNSIGNED NOT NULL,
  `source_name`  VARCHAR(100) NOT NULL COMMENT 'e.g. Ibnu Katsir, Al-Jalalayn',
  `language`     ENUM('id','en') NOT NULL,
  `content`      LONGTEXT NOT NULL,
  `author`       VARCHAR(150) DEFAULT NULL,
  `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ayah_source` (`ayah_id`, `source_name`, `language`),
  CONSTRAINT `fk_tafsir_ayah` FOREIGN KEY (`ayah_id`) REFERENCES `ayahs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: tajwid
-- ============================================================
CREATE TABLE `tajwid` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ayah_id`       BIGINT UNSIGNED NOT NULL,
  `position`      INT UNSIGNED NOT NULL COMMENT 'character offset in arabic text',
  `length`        INT UNSIGNED NOT NULL DEFAULT 1,
  `rule_code`     VARCHAR(50)  NOT NULL COMMENT 'e.g. GHUNNAH, IDGHAM, IKHFA, QALQALAH',
  `rule_name_id`  VARCHAR(100) NOT NULL,
  `rule_name_en`  VARCHAR(100) NOT NULL,
  `desc_id`       TEXT DEFAULT NULL,
  `desc_en`       TEXT DEFAULT NULL,
  `color_hex`     VARCHAR(7)   NOT NULL DEFAULT '#FF0000',
  PRIMARY KEY (`id`),
  KEY `idx_tajwid_ayah` (`ayah_id`),
  CONSTRAINT `fk_tajwid_ayah` FOREIGN KEY (`ayah_id`) REFERENCES `ayahs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: asbabun_nuzul
-- ============================================================
CREATE TABLE `asbabun_nuzul` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ayah_id`      BIGINT UNSIGNED NOT NULL,
  `content_id`   LONGTEXT NOT NULL,
  `content_en`   LONGTEXT NOT NULL,
  `source`       VARCHAR(255) DEFAULT NULL,
  `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_asbab_ayah` (`ayah_id`),
  CONSTRAINT `fk_asbab_ayah` FOREIGN KEY (`ayah_id`) REFERENCES `ayahs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: tajwid_rules (master)
-- ============================================================
CREATE TABLE `tajwid_rules` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`        VARCHAR(50)  NOT NULL,
  `name_ar`     VARCHAR(100) DEFAULT NULL,
  `name_id`     VARCHAR(100) NOT NULL,
  `name_en`     VARCHAR(100) NOT NULL,
  `desc_id`     TEXT DEFAULT NULL,
  `desc_en`     TEXT DEFAULT NULL,
  `color_hex`   VARCHAR(7)   NOT NULL DEFAULT '#FF0000',
  `category`    VARCHAR(50)  DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: admin_users
-- ============================================================
CREATE TABLE `admin_users` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`     VARCHAR(50)  NOT NULL,
  `email`        VARCHAR(150) NOT NULL,
  `password`     VARCHAR(255) NOT NULL,
  `full_name`    VARCHAR(150) DEFAULT NULL,
  `role`         ENUM('superadmin','admin','editor') NOT NULL DEFAULT 'editor',
  `is_active`    TINYINT(1)   NOT NULL DEFAULT 1,
  `last_login`   TIMESTAMP    NULL DEFAULT NULL,
  `created_at`   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`),
  UNIQUE KEY `uk_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: bookmarks (user feature, session-based)
-- ============================================================
CREATE TABLE `bookmarks` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_key`  VARCHAR(64)  NOT NULL,
  `ayah_id`      BIGINT UNSIGNED NOT NULL,
  `note`         TEXT DEFAULT NULL,
  `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bm_session` (`session_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: search_logs
-- ============================================================
CREATE TABLE `search_logs` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `keyword`    VARCHAR(255) NOT NULL,
  `lang`       ENUM('id','en','ar') DEFAULT 'id',
  `results`    INT UNSIGNED DEFAULT 0,
  `ip`         VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_keyword` (`keyword`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SEED: Tajwid Rules
-- ============================================================
INSERT INTO `tajwid_rules` (`code`,`name_ar`,`name_id`,`name_en`,`desc_id`,`desc_en`,`color_hex`,`category`) VALUES
('GHUNNAH',       'غُنَّة',         'Ghunnah',          'Ghunnah',           'Bunyi dengung yang keluar dari pangkal hidung.',                          'Nasal sound emanating from the nasal passage.',                '#E91E63','nun_mim'),
('IDGHAM_BIGHUNNAH','إِدْغَامٌ بِغُنَّة','Idgham Bighunnah','Idgham with Ghunnah','Memasukkan huruf nun sukun/tanwin ke huruf berikutnya dengan ghunnah.',  'Merging nun sakinah/tanwin into the following letter with nasalization.','#9C27B0','nun_tanwin'),
('IDGHAM_BILA',   'إِدْغَامٌ بِلَا غُنَّة','Idgham Bilaghunnah','Idgham without Ghunnah','Memasukkan nun sukun ke huruf berikutnya tanpa ghunnah.',         'Merging without nasal sound.',                                 '#673AB7','nun_tanwin'),
('IQLAB',         'إِقْلَاب',        'Iqlab',            'Iqlab',             'Menukar nun sukun/tanwin menjadi mim di depan huruf ba.',                'Changing nun sakinah to mim before the letter ba.',            '#2196F3','nun_tanwin'),
('IKHFA_HAQIQI',  'إِخْفَاءٌ حَقِيقِي','Ikhfa Haqiqi',   'Ikhfa Haqiqi',     'Menyamarkan nun sukun di depan 15 huruf ikhfa.',                         'Concealing nun sakinah before 15 ikhfa letters.',              '#00BCD4','nun_tanwin'),
('IZHAR_HALQI',   'إِظْهَارٌ حَلْقِي','Izhar Halqi',     'Izhar Halqi',       'Membaca nun sukun/tanwin secara jelas di depan huruf halaq.',            'Clear pronunciation of nun sakinah before throat letters.',    '#4CAF50','nun_tanwin'),
('QALQALAH_SUGHRA','قَلْقَلَة صُغْرَى','Qalqalah Sughra','Qalqalah Sughra',  'Pantulan kecil pada huruf qalqalah di tengah kalimat.',                  'Minor echoing on qalqalah letters in the middle of a word.',   '#FF9800','qalqalah'),
('QALQALAH_KUBRA','قَلْقَلَة كُبْرَى','Qalqalah Kubra','Qalqalah Kubra',    'Pantulan besar pada huruf qalqalah di akhir kalimat.',                   'Major echoing on qalqalah letters at end of speech.',          '#FF5722','qalqalah'),
('MAD_THABII',    'مَدٌّ طَبِيعِي',  'Mad Thabii',       'Mad Thabii',        'Mad asli, dipanjangkan 2 harakat.',                                      'Natural elongation, 2 counts.',                               '#795548','mad'),
('MAD_WAJIB',     'مَدٌّ وَاجِب',    'Mad Wajib Muttasil','Mad Wajib Muttasil','Mad bertemu hamzah dalam satu kata, 4-5 harakat.',                     'Elongation meeting hamzah in one word, 4-5 counts.',           '#607D8B','mad'),
('MAD_JAIZ',      'مَدٌّ جَائِز',    'Mad Jaiz Munfasil','Mad Jaiz Munfasil','Mad bertemu hamzah di kata berbeda, 2-5 harakat.',                       'Elongation meeting hamzah in different word, 2-5 counts.',     '#009688','mad'),
('LAHN_TARTIL',   'تَرْتِيل',        'Tartil',           'Tartil',            'Membaca dengan tenang dan teratur.',                                     'Reading calmly and evenly.',                                  '#8BC34A','general'),
('WAQAF',         'وَقْف',           'Waqaf',            'Waqaf',             'Berhenti pada tanda waqaf yang ditentukan.',                             'Stopping at designated waqaf signs.',                          '#FFEB3B','general'),
('TAFKHIM',       'تَفْخِيم',        'Tafkhim',          'Tafkhim',           'Membaca huruf dengan suara tebal/berat.',                               'Reading letters with a heavy/full sound.',                     '#FF6F00','makhraj'),
('TARQIQ',        'تَرْقِيق',        'Tarqiq',           'Tarqiq',            'Membaca huruf dengan suara tipis/ringan.',                              'Reading letters with a thin/light sound.',                     '#0D47A1','makhraj');

-- ============================================================
-- SEED: Juz data (30 juz)
-- ============================================================
INSERT INTO `juz` (`number`,`surah_start`,`ayah_start`,`surah_end`,`ayah_end`) VALUES
(1,1,1,2,141),(2,2,142,2,252),(3,2,253,3,92),(4,3,93,4,23),(5,4,24,4,147),
(6,4,148,5,81),(7,5,82,6,110),(8,6,111,7,87),(9,7,88,8,40),(10,8,41,9,92),
(11,9,93,11,5),(12,11,6,12,52),(13,12,53,14,52),(14,15,1,16,128),(15,17,1,18,74),
(16,18,75,20,135),(17,21,1,22,78),(18,23,1,25,20),(19,25,21,27,55),(20,27,56,29,45),
(21,29,46,33,30),(22,33,31,36,27),(23,36,28,39,31),(24,39,32,41,46),(25,41,47,45,37),
(26,46,1,51,30),(27,51,31,57,29),(28,58,1,66,12),(29,67,1,77,50),(30,78,1,114,6);

-- ============================================================
-- SEED: First 4 Surahs for demo
-- ============================================================
INSERT INTO `surahs` (`number`,`name_arabic`,`name_latin`,`name_id`,`name_en`,`revelation`,`juz_start`,`total_ayahs`,`description_id`,`description_en`) VALUES
(1,'الْفَاتِحَة','Al-Fatihah','Pembuka','The Opening','Makkiyah',1,7,
 'Surah Al-Fatihah adalah surah pertama dalam Al-Quran. Ia disebut juga Ummul Quran (Induk Al-Quran). Dibaca dalam setiap rakaat shalat.',
 'Al-Fatihah is the first chapter of the Quran, known as the Opening. It is recited in every unit of Islamic prayer.'),
(2,'الْبَقَرَة','Al-Baqarah','Sapi Betina','The Cow','Madaniyah',1,286,
 'Surah terpanjang dalam Al-Quran dengan 286 ayat. Mengandung berbagai hukum Islam, kisah nabi, dan ayat Kursi yang agung.',
 'The longest surah in the Quran with 286 verses. It contains Islamic laws, prophetic stories, and the magnificent Throne Verse.'),
(3,'آلِ عِمْرَان','Ali Imran','Keluarga Imran','Family of Imran','Madaniyah',3,200,
 'Surah ke-3 yang membahas tentang keluarga Imran, kisah Nabi Isa, dan pelajaran dari Perang Uhud.',
 'The 3rd surah discussing the family of Imran, the story of Jesus, and lessons from the Battle of Uhud.'),
(4,'النِّسَاء','An-Nisa','Wanita','The Women','Madaniyah',4,176,
 'Surah yang membahas hukum-hukum tentang wanita, warisan, pernikahan, dan keadilan sosial.',
 'A surah discussing laws concerning women, inheritance, marriage, and social justice.');

-- ============================================================
-- SEED: Al-Fatihah ayahs
-- ============================================================
INSERT INTO `ayahs` (`surah_id`,`surah_number`,`ayah_number`,`juz_number`,`page`,`arabic_text`,`arabic_clean`,`transliteration`,`translation_id`,`translation_en`) VALUES
(1,1,1,1,1,'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ','بسم الله الرحمن الرحيم',
 'Bismillāhir-raḥmānir-raḥīm',
 'Dengan menyebut nama Allah Yang Maha Pengasih lagi Maha Penyayang.',
 'In the name of Allah, the Entirely Merciful, the Especially Merciful.'),
(1,1,2,1,1,'الْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ','الحمد لله رب العالمين',
 'Al-ḥamdu lillāhi rabbil-ʿālamīn',
 'Segala puji bagi Allah, Tuhan seluruh alam.',
 'All praise is due to Allah, Lord of the worlds.'),
(1,1,3,1,1,'الرَّحْمَٰنِ الرَّحِيمِ','الرحمن الرحيم',
 'Ar-raḥmānir-raḥīm',
 'Yang Maha Pengasih, Maha Penyayang,',
 'The Entirely Merciful, the Especially Merciful.'),
(1,1,4,1,1,'مَالِكِ يَوْمِ الدِّينِ','مالك يوم الدين',
 'Māliki yawmid-dīn',
 'Pemilik Hari Pembalasan.',
 'Sovereign of the Day of Recompense.'),
(1,1,5,1,1,'إِيَّاكَ نَعْبُدُ وَإِيَّاكَ نَسْتَعِينُ','إياك نعبد وإياك نستعين',
 'Iyyāka naʿbudu wa iyyāka nastaʿīn',
 'Hanya kepada Engkaulah kami menyembah dan hanya kepada Engkaulah kami mohon pertolongan.',
 'It is You we worship and You we ask for help.'),
(1,1,6,1,1,'اهْدِنَا الصِّرَاطَ الْمُسْتَقِيمَ','اهدنا الصراط المستقيم',
 'Ihdinaṣ-ṣirāṭal-mustaqīm',
 'Tunjukilah kami jalan yang lurus,',
 'Guide us to the straight path.'),
(1,1,7,1,1,'صِرَاطَ الَّذِينَ أَنْعَمْتَ عَلَيْهِمْ غَيْرِ الْمَغْضُوبِ عَلَيْهِمْ وَلَا الضَّالِّينَ','صراط الذين أنعمت عليهم غير المغضوب عليهم ولا الضالين',
 'Ṣirāṭal-lażīna anʿamta ʿalayhim ghayril-maghḍūbi ʿalayhim wa laḍ-ḍāllīn',
 '(yaitu) jalan orang-orang yang telah Engkau beri nikmat kepadanya; bukan (jalan) mereka yang dimurkai, dan bukan (pula jalan) mereka yang sesat.',
 'The path of those upon whom You have bestowed favor, not of those who have evoked Your anger or of those who are astray.');

-- ============================================================
-- SEED: Al-Baqarah ayah 1-5
-- ============================================================
INSERT INTO `ayahs` (`surah_id`,`surah_number`,`ayah_number`,`juz_number`,`page`,`arabic_text`,`arabic_clean`,`transliteration`,`translation_id`,`translation_en`) VALUES
(2,2,1,1,2,'الم','الم','Alif-Lām-Mīm','Alif Lam Mim.','Alif, Lam, Meem.'),
(2,2,2,1,2,'ذَٰلِكَ الْكِتَابُ لَا رَيْبَ ۛ فِيهِ ۛ هُدًى لِّلْمُتَّقِينَ','ذلك الكتاب لا ريب فيه هدى للمتقين',
 'Żālikal-kitābu lā rayba fīh, hudal-lil-muttaqīn',
 'Kitab (Al-Quran) ini tidak ada keraguan padanya; petunjuk bagi mereka yang bertakwa.',
 'This is the Book about which there is no doubt, a guidance for those conscious of Allah.'),
(2,2,3,1,2,'الَّذِينَ يُؤْمِنُونَ بِالْغَيْبِ وَيُقِيمُونَ الصَّلَاةَ وَمِمَّا رَزَقْنَاهُمْ يُنفِقُونَ','الذين يؤمنون بالغيب ويقيمون الصلاة ومما رزقناهم ينفقون',
 'Allażīna yu\'minūna bil-ghaybi wa yuqīmūnaṣ-ṣalāta wa mimmā razaqnāhum yunfiqūn',
 '(yaitu) mereka yang beriman kepada yang gaib, melaksanakan shalat, dan menginfakkan sebagian rezeki yang Kami berikan kepada mereka.',
 'Who believe in the unseen, establish prayer, and spend out of what We have provided for them.'),
(2,2,4,1,2,'وَالَّذِينَ يُؤْمِنُونَ بِمَا أُنزِلَ إِلَيْكَ وَمَا أُنزِلَ مِن قَبْلِكَ وَبِالْآخِرَةِ هُمْ يُوقِنُونَ','والذين يؤمنون بما أنزل إليك وما أنزل من قبلك وبالآخرة هم يوقنون',
 'Wallażīna yu\'minūna bimā unzila ilayka wa mā unzila min qablik, wa bil-ākhirati hum yūqinūn',
 'dan mereka yang beriman kepada (Al-Quran) yang diturunkan kepadamu (Muhammad) dan (kitab-kitab) yang telah diturunkan sebelum engkau, serta mereka yakin adanya akhirat.',
 'And who believe in what has been revealed to you and what was revealed before you, and of the Hereafter they are certain.'),
(2,2,5,1,2,'أُولَٰئِكَ عَلَىٰ هُدًى مِّن رَّبِّهِمْ ۖ وَأُولَٰئِكَ هُمُ الْمُفْلِحُونَ','أولئك على هدى من ربهم وأولئك هم المفلحون',
 'Ulāika \'alā hudam mir-rabbihim wa ulāika humul-mufliḥūn',
 'Mereka itulah yang mendapat petunjuk dari Tuhannya, dan mereka itulah orang-orang yang beruntung.',
 'Those are upon guidance from their Lord, and it is those who are the successful.');

-- ============================================================
-- SEED: Tafsir Ibnu Katsir - Al-Fatihah ayah 1
-- ============================================================
INSERT INTO `tafsir` (`ayah_id`,`source_name`,`language`,`content`,`author`) VALUES
(1,'Ibnu Katsir','id',
'Ayat Basmalah (بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ) merupakan pembuka yang agung bagi Al-Quran Al-Karim. Imam Ibnu Katsir rahimahullah menyatakan bahwa para ulama berbeda pendapat apakah Basmalah merupakan ayat tersendiri dari Al-Fatihah atau merupakan ayat yang diturunkan untuk memisahkan antar surah.

Lafaz "Bismillah" berarti: dengan pertolongan, taufik, dan keberkahan nama Allah, aku memulai bacaanku atau perbuatanku. Allah adalah nama khusus bagi Dzat Yang Maha Suci yang tidak ada sekutu bagi-Nya. Nama ini tidak pernah digunakan untuk selain Allah.

"Ar-Rahman" (Yang Maha Pengasih) adalah nama Allah yang menunjukkan sifat kasih sayang yang sangat luas, meliputi seluruh makhluk di dunia, baik mukmin maupun kafir. "Ar-Rahim" (Yang Maha Penyayang) menunjukkan kasih sayang khusus di akhirat hanya untuk orang-orang yang beriman.',
'Imam Ibnu Katsir'),
(1,'Ibnu Katsir','en',
'The Basmala (In the name of Allah, the Entirely Merciful, the Especially Merciful) is the magnificent opening of the Holy Quran. Imam Ibn Kathir states that scholars differed on whether the Basmala is an independent verse of Al-Fatihah or was revealed to separate between surahs.

"Bismillah" means: with the help, success, and blessings of Allah\'s name, I begin my recitation or action. Allah is the proper name exclusively for the Most Holy Being who has no partner. This name has never been used for anything other than Allah.

"Ar-Rahman" (The Entirely Merciful) is a name of Allah indicating very vast mercy encompassing all creatures in this world, both believers and disbelievers. "Ar-Rahim" (The Especially Merciful) indicates special mercy in the Hereafter only for the believers.',
'Imam Ibn Kathir'),
(1,'Al-Jalalayn','id',
'Basmalah diturunkan sebagai ayat pembuka dan pemisah antar surah. Memulai segala sesuatu dengan Basmalah adalah sunnah yang dianjurkan dalam Islam. Nama "Allah" adalah nama yang paling agung (isim al-a\'zham) yang mencakup semua sifat kesempurnaan Ilahi.',
'Jalaluddin Al-Mahalli & Jalaluddin As-Suyuthi'),
(2,'Ibnu Katsir','id',
'Ayat ini mengandung pujian yang sempurna kepada Allah Ta\'ala. "Al-Hamd" mencakup pujian atas semua sifat Allah yang sempurna dan nikmat-nikmat-Nya kepada makhluk. Ia mengandung makna syukur yang lebih khusus dari sekedar pujian biasa.

"Rabbul \'Alamin" (Tuhan semesta alam) — Allah adalah Pencipta, Penguasa, dan Pemelihara seluruh alam semesta. Kata "Rabb" mencakup makna penciptaan, pemilikan, dan pengaturan. "Al-\'Alamin" adalah bentuk jamak dari "\'alam" yang mencakup semua makhluk: manusia, jin, malaikat, hewan, tumbuhan, dan segala yang ada di langit dan bumi.',
'Imam Ibnu Katsir'),
(2,'Ibnu Katsir','en',
'This verse contains perfect praise for Allah the Almighty. "Al-Hamd" encompasses praise for all of Allah\'s perfect attributes and His blessings upon His creation. It contains a meaning of gratitude more specific than ordinary praise.

"Rabbul Alamin" (Lord of the worlds) — Allah is the Creator, Sovereign, and Sustainer of the entire universe. The word "Rabb" encompasses the meaning of creation, ownership, and management. "Al-Alamin" is the plural of "alam" encompassing all creatures: humans, jinn, angels, animals, plants, and everything in the heavens and earth.',
'Imam Ibn Kathir');

-- ============================================================
-- SEED: Tajwid for Al-Fatihah ayah 1
-- ============================================================
INSERT INTO `tajwid` (`ayah_id`,`position`,`length`,`rule_code`,`rule_name_id`,`rule_name_en`,`desc_id`,`desc_en`,`color_hex`) VALUES
(1,0,4,'MAD_THABII','Mad Thabii pada Basmalah','Mad Thabii in Basmala','Mad asli pada huruf ba - panjang 2 harakat','Natural elongation on letter ba - 2 counts','#795548'),
(1,14,9,'TAFKHIM','Tafkhim pada lafaz Allah','Tafkhim on the name Allah','Lafaz Allah dibaca tebal/tafkhim karena harakat sebelumnya fathah atau dhammah','The name Allah is read with heaviness due to preceding fathah or dhammah','#FF6F00'),
(1,24,7,'GHUNNAH','Ghunnah pada Ar-Rahman','Ghunnah in Ar-Rahman','Terdapat ghunnah/dengung pada huruf nun','There is ghunnah/nasalization on the nun letter','#E91E63'),
(1,33,7,'GHUNNAH','Ghunnah pada Ar-Rahim','Ghunnah in Ar-Rahim','Terdapat ghunnah/dengung pada huruf mim','There is ghunnah/nasalization on the mim letter','#E91E63');

-- ============================================================
-- SEED: Tajwid for Al-Fatihah ayah 2
-- ============================================================
INSERT INTO `tajwid` (`ayah_id`,`position`,`length`,`rule_code`,`rule_name_id`,`rule_name_en`,`desc_id`,`desc_en`,`color_hex`) VALUES
(2,0,7,'MAD_THABII','Mad Thabii pada Al-Hamdu','Mad Thabii in Al-Hamdu','Mad asli pada alif - 2 harakat','Natural elongation on alif - 2 counts','#795548'),
(2,10,5,'TAFKHIM','Tafkhim lafaz Allah','Tafkhim on Allah','Lafaz Allah dibaca tebal','Name of Allah read with heaviness','#FF6F00'),
(2,16,4,'MAD_THABII','Mad pada Rabb','Mad in Rabb','Mad thabii pada huruf raa','Natural elongation on the letter raa','#795548'),
(2,21,9,'MAD_THABII','Mad pada Al-Alamin','Mad in Al-Alamin','Mad thabii pada alif','Natural elongation on alif','#795548');

-- ============================================================
-- SEED: Asbabun Nuzul
-- ============================================================
INSERT INTO `asbabun_nuzul` (`ayah_id`,`content_id`,`content_en`,`source`) VALUES
(1,
'Al-Fatihah secara keseluruhan tidak memiliki asbabun nuzul yang spesifik sebagaimana yang diriwayatkan untuk ayat-ayat lainnya. Ia turun sebagai surah utuh di awal pewahyuan kepada Nabi Muhammad ﷺ di Makkah. Surah ini diturunkan dua kali: sekali di Makkah dan sekali di Madinah sesuai pendapat sebagian ulama. Al-Fatihah diturunkan agar menjadi asas dalam shalat dan pembuka Al-Quran.',
'Al-Fatihah as a whole does not have a specific occasion of revelation like other verses. It was revealed as a complete surah at the beginning of revelation to Prophet Muhammad ﷺ in Mecca. Some scholars hold it was revealed twice: once in Mecca and once in Medina. Al-Fatihah was revealed to serve as the foundation of prayer and the opening of the Quran.',
'Tafsir Ibnu Katsir, Tafsir Al-Qurthubi'),
(2,
'Al-Baqarah ayat 1-5 diturunkan di Madinah. Tidak ada riwayat khusus mengenai sebab turunnya ayat-ayat ini, namun para ulama menyebutkan bahwa ayat-ayat ini turun sebagai penjelasan kepada orang-orang yang beriman tentang sifat-sifat orang yang bertakwa yang akan mendapatkan hidayah dari Al-Quran.',
'Al-Baqarah verses 1-5 were revealed in Medina. There is no specific narration about the occasion of revelation for these verses, but scholars mention that these verses were revealed as an explanation to believers about the characteristics of the God-conscious who will receive guidance from the Quran.',
'Tafsir Ibnu Katsir'),
(5,
'Ayat ke-5 Al-Fatihah merupakan inti dari surah ini. Ayat ini mengandung pengakuan penghambaan (ubudiyyah) dan permohonan pertolongan (isti\'anah) hanya kepada Allah. Dalam hadits Qudsi, Allah berfirman: "Aku membagi shalat antara Aku dan hamba-Ku menjadi dua bagian." Ayat ini merupakan pemisah antara hak Allah dan hak hamba.',
'Verse 5 of Al-Fatihah is the core of the surah. It contains the declaration of servitude (ubudiyyah) and request for help (isti\'anah) to Allah alone. In a Qudsi hadith, Allah says: "I have divided the prayer between Myself and My servant into two halves." This verse is the divider between Allah\'s right and the servant\'s right.',
'Shahih Muslim, Tafsir Ibnu Katsir');

-- ============================================================
-- SEED: Admin user (password: Admin@123)
-- ============================================================
INSERT INTO `admin_users` (`username`,`email`,`password`,`full_name`,`role`) VALUES
('admin','admin@qurandictionary.com','$2y$12$YourHashedPasswordHere','Super Administrator','superadmin');

-- Update admin password hash (Admin@123)
UPDATE `admin_users` SET `password` = '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TiNSQuvxKiw.9i9L2u8qFoXJ9lRe' WHERE `username` = 'admin';
