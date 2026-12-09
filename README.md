Kamus Al-Quran — Deskripsi dan Petunjuk Praktis
Ringkasan
Kamus Al-Quran adalah aplikasi web dwibahasa (Indonesia dan Inggris) berbasis PHP, MySQL, HTML dan CSS yang berjalan di XAMPP. Aplikasi ini menggabungkan fungsi kamus dan ensiklopedia: pengguna dapat membaca 114 surah, mencari ayat berdasarkan kata, akar kata, atau tema, melihat terjemahan, tafsir, asbabun nuzul, dan hukum tajwid, serta mendengarkan murottal per ayat.
Cocok untuk pelajar, pengajar, dan siapa pun yang ingin menelusuri Al-Quran secara cepat di komputer sendiri maupun di server.
Fitur utama
Fitur	Kegunaan
Pencarian	Cari kata Arab, terjemahan, atau transliterasi; kata kunci disorot di hasil. Pencarian fonetik dan saran otomatis membantu saat ejaan tidak pasti.
Analisis per kata	Ketuk satu kata Arab untuk melihat arti, transliterasi, bentuk kata, dan akar katanya.
Pencarian akar kata (Mu'jam)	Telusuri semua ayat dan turunan kata dari satu akar.
Indeks tematik	Jelajahi ayat berdasarkan tema: akidah, hukum, kisah nabi, doa, akhlak, akhirat, ilmu, sabar dan syukur.
Panel tafsir, asbabun nuzul, tajwid	Tombol pada tiap ayat membuka panel samping tanpa pindah halaman.
Pewarnaan tajwid	Huruf diberi warna sesuai hukum; ketuk untuk melihat penjelasannya.
Murottal	Putar audio per ayat dengan pemutar di bagian bawah layar.
Pilih Juz	Grid 30 juz yang simetris untuk berpindah cepat.
Kenyamanan baca	Ukuran huruf Arab, mode gelap, sidebar yang menyesuaikan layar ponsel.
Terakhir dibaca dan bookmark	Posisi bacaan dan ayat favorit disimpan di peramban.
Navigasi tanpa reload	Perpindahan halaman memakai AJAX sehingga lebih cepat dan audio tidak terputus.
Pemasangan di XAMPP
1.	Jalankan Apache dan MySQL dari XAMPP Control Panel.
2.	Salin folder aplikasi ke C:\xampp\htdocs\KamusQuran.
3.	Buka http://localhost/phpmyadmin, buat database quran_dictionary dengan collation utf8mb4_unicode_ci.
4.	Impor database.sql, lalu data_surah_juz.sql, lalu database_v2.sql (urutan ini penting).
5.	Periksa pengaturan koneksi (host, pengguna, kata sandi) pada file konfigurasi di folder includes.
6.	Buka http://localhost/KamusQuran/ di peramban.
Mengisi data
Data ayat, kata, dan tema diisi lewat skrip impor yang dibuka di peramban. Komputer perlu terhubung ke internet. Jalankan sesuai urutan:
Urutan	Skrip	Kunci (?key=)	Fungsi
1	import_quran.php	quran_import_2024	Teks Arab dan terjemahan seluruh Al-Quran
2	import_missing.php	missing_import_2024	Melengkapi surah yang belum masuk; bisa dilanjutkan jika terputus
3	import_tafsir.php, import_tajwid.php, import_asbab.php	sesuai isi file	Tafsir, tajwid, asbabun nuzul
4	import_words.php	words_import_2024	Analisis per kata dan akar kata
5	import_themes.php	themes_import_2024	Indeks tematik (halaman Tema juga menyinkronkan otomatis)
Contoh: http://localhost/KamusQuran/import_missing.php?key=missing_import_2024. Jika proses berhenti di tengah, muat ulang halaman yang sama.
Setelah semua selesai, hapus atau pindahkan skrip impor dari folder web agar tidak dijalankan orang lain.
Cara memakai
•	Membaca: pilih surah dari beranda atau sidebar, atau pilih juz dari halaman Juz.
•	Mencari: ketik di kotak pencarian; pilih saran yang muncul atau tekan Enter. Ganti bahasa Indonesia/Inggris lewat tombol bahasa di header.
•	Per kata: ketuk kata Arab untuk melihat arti dan akarnya, lalu buka akar tersebut untuk melihat semua ayat yang memakainya.
•	Tema: buka menu Tema, pilih topik, dan daftar ayat akan tampil.
•	Tafsir, Asbab, Tajwid: tekan tombol yang sesuai pada kartu ayat; panel terbuka di samping.
•	Audio: tekan ikon putar pada ayat; pemutar bawah mengatur jeda, ayat berikutnya, dan qari.
•	Tampilan: gunakan toolbar untuk memperbesar huruf Arab atau beralih ke mode gelap.
•	Bookmark: tekan ikon penanda pada ayat. Posisi terakhir dibaca tersimpan otomatis.
Panel admin
Buka http://localhost/KamusQuran/admin/login.php lalu masuk dengan akun admin. Menu yang tersedia mengelola surah, ayat, tafsir, tajwid, dan asbabun nuzul, ditambah dua menu baru:
•	Analisis Per Kata: mengubah arti, transliterasi, dan akar kata tiap kata.
•	Tema: membuat, mengubah, dan menghapus tema, serta menambahkan ayat ke tema berdasarkan rentang (misalnya surah 2 ayat 255 sampai 257).
Ganti kata sandi admin bawaan sebelum aplikasi dipakai di luar komputer pribadi.
Pemecahan masalah
Gejala	Penyebab umum	Solusi
Audio tidak berbunyi	Tidak ada internet atau sumber audio sedang tidak bisa diakses	Cek koneksi; aplikasi otomatis mencoba sumber cadangan. Coba ayat lain.
Panel Tafsir/Asbab/Tajwid kosong atau tombol tidak bereaksi	Cache lama atau data belum diimpor	Tekan Ctrl+F5; pastikan semua file hasil pembaruan tersalin dan skrip tafsir/tajwid/asbab sudah dijalankan. Pesan galat tampil di panel.
Halaman Tema kosong	Surah belum diimpor	Jalankan import_quran.php dan import_missing.php, lalu buka lagi halaman Tema.
Galat #1005 saat impor database_v2.sql	Versi lama berisi foreign key	Pakai database_v2.sql terbaru yang tanpa foreign key.
Huruf Arab tampil acak di database	Impor tanpa utf8mb4	Buat ulang database dengan utf8mb4_unicode_ci dan impor ulang.
Tampilan tidak berubah setelah pembaruan	Cache peramban	Ctrl+F5, atau hapus cache situs.

