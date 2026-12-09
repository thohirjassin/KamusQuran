# Pembaruan v2 — Kamus Al-Quran

## Langkah pemasangan (urut)
1. Salin/timpa semua file ke `C:\xampp\htdocs\KamusQuran` (folder `includes`, `api`, `assets`, `admin`, dan file `.php` di root).
2. phpMyAdmin → pilih database `quran_dictionary` → Import `database_v2.sql` (membuat tabel `words`, `themes`, `ayah_themes`).
3. Buka `http://localhost/KamusQuran/import_words.php?key=words_import_2024` → klik **Mulai Import**
   (langkah 1: akar kata/bentuk kata dari Quranic Arabic Corpus; langkah 2: arti & transliterasi per kata dari api.quran.com; ±5–10 menit, perlu internet).
4. Buka `http://localhost/KamusQuran/import_themes.php?key=themes_import_2024` (indeks tema awal; bisa diedit di Admin → Tema).
5. Hapus/ubah kunci file import setelah selesai.

## Fitur baru
- Per kata: arahkan kursor / klik kata Arab → arti, transliterasi, akar kata, lemma, bentuk (fi'il/isim/huruf, wazan), keterangan.
- Mu'jam: `root.php` (cari akar mis. علم → semua turunan + semua ayat); Tema: `tema.php`.
- Drawer Tafsir/Asbabun Nuzul/Tajwid per ayat; pilihan sumber tafsir & bahasa.
- Juz grid 15×2 (desktop), 10×3, 6×5, 5×6 (layar kecil).
- Toolbar baca: ukuran font, gaya tulisan (Utsmani/IndoPak), sembunyikan terjemahan/latin, warna tajwid, mode gelap (tersimpan di browser).
- Sidebar hamburger di ponsel/tablet.
- Murottal per ayat (qari, ulang ×2/3/5/10/∞, lanjut otomatis, auto-scroll). Audio dari everyayah.com.
- Klik huruf berwarna → nama hukum tajwid & cara baca.
- "Terakhir dibaca" + penanda di beranda (localStorage).
- Navigasi tanpa reload (fetch) untuk surah/juz/pencarian/tema/akar kata; pemutar audio tetap jalan saat pindah halaman.
- Pencarian: saran otomatis, fonetik ("ayat kursi", "al ikhlas", "2:255"), transliterasi, akar kata.
- Admin: menu baru **Analisis Per Kata** dan **Tema / Indeks**.
