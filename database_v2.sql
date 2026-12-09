-- ============================================================
-- database_v2.sql — Tambahan tabel untuk fitur lanjutan
-- (analisis per kata, akar kata/mu'jam, indeks tematik)
-- (Tanpa FOREIGN KEY ke tabel ayahs agar tidak error #1005 bila tipe kolom id berbeda.)
-- Jalankan sekali di phpMyAdmin pada database quran_dictionary
-- ============================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `words` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ayah_id`        BIGINT UNSIGNED NOT NULL,
  `surah_number`   SMALLINT UNSIGNED NOT NULL,
  `ayah_number`    SMALLINT UNSIGNED NOT NULL,
  `position`       SMALLINT UNSIGNED NOT NULL,          -- urutan kata dalam ayat (mulai 1)
  `arabic`         VARCHAR(100) NOT NULL,
  `transliteration` VARCHAR(100) DEFAULT NULL,
  `translation_id` VARCHAR(255) DEFAULT NULL,
  `translation_en` VARCHAR(255) DEFAULT NULL,
  `root`           VARCHAR(10)  DEFAULT NULL,           -- akar kata, mis. علم
  `root_norm`      VARCHAR(10)  DEFAULT NULL,           -- akar kata ternormalisasi (أإآٱ -> ا)
  `lemma`          VARCHAR(100) DEFAULT NULL,
  `pos`            VARCHAR(12)  DEFAULT NULL,           -- N / V / P
  `tense`          VARCHAR(8)   DEFAULT NULL,           -- PERF / IMPF / IMPV
  `deriv`          VARCHAR(12)  DEFAULT NULL,           -- ACT_PCPL / PASS_PCPL / VN
  `vform`          TINYINT UNSIGNED DEFAULT NULL,       -- wazan fi'il 1..10
  `features`       VARCHAR(255) DEFAULT NULL,           -- fitur morfologi mentah
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ayah_pos` (`ayah_id`,`position`),
  KEY `idx_root_norm` (`root_norm`),
  KEY `idx_lemma` (`lemma`),
  KEY `idx_sa` (`surah_number`,`ayah_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `themes` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug`      VARCHAR(50)  NOT NULL,
  `name_id`   VARCHAR(100) NOT NULL,
  `name_en`   VARCHAR(100) NOT NULL,
  `desc_id`   VARCHAR(255) DEFAULT NULL,
  `desc_en`   VARCHAR(255) DEFAULT NULL,
  `icon`      VARCHAR(10)  DEFAULT '📌',
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ayah_themes` (
  `theme_id` INT UNSIGNED NOT NULL,
  `ayah_id`  BIGINT UNSIGNED NOT NULL,
  `note`     VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`theme_id`,`ayah_id`),
  KEY `idx_ayah` (`ayah_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
