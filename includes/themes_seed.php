<?php
// includes/themes_seed.php — daftar tema awal (kurasi) + sinkronisasi otomatis ke database
// slug => [icon, nama_id, nama_en, desc_id, desc_en, [rentang "S:A" atau "S:A-B"]]
function themeSeed(): array {
    $THEMES = [
     'akidah' => ['🕋', 'Akidah & Tauhid', 'Faith & Tawhid', 'Keimanan kepada Allah, malaikat, kitab, rasul dan hari akhir.', 'Belief in Allah, angels, books, messengers and the Last Day.',
       ['112:1-4','2:255','2:163','2:21-22','3:2','3:18','4:48','4:116','4:136','6:102-103','7:172','16:36','42:11','51:56','57:1-6','59:22-24','2:177','2:285']],
     'hukum' => ['⚖️', 'Hukum & Syariat', 'Laws & Rulings', 'Ayat-ayat hukum: ibadah, muamalah, keluarga, pidana.', 'Verses of rulings: worship, transactions, family, criminal law.',
       ['2:178-179','2:183-187','2:195-196','2:219','2:221','2:228-233','2:275-283','4:2-4','4:11-12','4:19','4:29-30','4:43','4:103','4:176','5:3','5:6','5:38-39','5:90-91','9:60','17:32-33','24:2-4','24:30-31','33:59','62:9-10','65:1-7']],
     'kisah-nabi' => ['📜', 'Kisah Para Nabi', 'Stories of the Prophets', 'Kisah Adam, Nuh, Ibrahim, Musa, Isa, Yusuf dan nabi lainnya.', 'Stories of Adam, Noah, Abraham, Moses, Jesus, Joseph and other prophets.',
       ['2:30-39','7:11-25','11:25-48','71:1-28','2:258-260','6:74-83','21:51-70','37:83-113','20:9-48','28:3-43','3:45-59','19:16-36','12:4-101','37:139-148','38:41-44','21:83-84','27:15-44','38:17-26','19:2-11','18:9-26','18:60-82','18:83-98']],
     'doa' => ['🤲', 'Doa & Permohonan', 'Supplications', 'Doa-doa yang diabadikan dalam Al-Quran.', 'Supplications recorded in the Quran.',
       ['2:127-129','2:201','2:250','2:286','3:8','3:147','3:191-194','7:23','7:126','14:40-41','17:24','17:80','18:10','20:25-28','20:114','21:83','21:87','23:97-98','23:118','25:74','40:7-9','59:10','66:8','71:28']],
     'akhlak' => ['🌿', 'Akhlak & Adab', 'Character & Manners', 'Etika, akhlak mulia, dan adab bermasyarakat.', 'Ethics, noble character and social manners.',
       ['2:83','3:134','16:90','17:23-39','23:1-11','25:63-76','31:13-19','41:34','49:6-13']],
     'akhirat' => ['⏳', 'Hari Akhir', 'The Hereafter', 'Kiamat, hisab, surga dan neraka.', 'Resurrection, reckoning, Paradise and Hellfire.',
       ['2:281','3:185','22:1-2','39:68-75','56:1-12','69:13-37','81:1-14','82:1-19','99:1-8','101:1-11']],
     'ilmu' => ['📚', 'Ilmu & Akal', 'Knowledge & Reason', 'Keutamaan ilmu, berpikir, dan merenungi ciptaan Allah.', 'Virtue of knowledge, reflection and contemplation of creation.',
       ['2:269','3:190-191','16:78','17:36','20:114','35:28','39:9','58:11','96:1-5']],
     'sabar-syukur' => ['💎', 'Sabar & Syukur', 'Patience & Gratitude', 'Ketabahan menghadapi ujian dan rasa syukur atas nikmat.', 'Steadfastness in trials and gratitude for blessings.',
       ['2:152-157','3:200','8:46','14:7','16:127','31:12','39:10','94:5-8','103:1-3']],
    ];
    return $THEMES;
}

/**
 * Memasukkan tema awal & memetakan rentang ayat ke ayat yang SUDAH ada di database.
 * Aman dijalankan berulang (INSERT IGNORE); tidak menghapus data tambahan dari admin.
 * Mengembalikan jumlah baris ayah_themes baru.
 */
function syncThemeSeed(): int {
    $pdo = DB::connect();
    $ayahMap = [];
    foreach (DB::fetchAll('SELECT id, surah_number, ayah_number FROM ayahs') as $r) $ayahMap[$r['surah_number'] . ':' . $r['ayah_number']] = (int)$r['id'];
    $added = 0; $order = 0;
    $up  = $pdo->prepare('INSERT INTO themes (slug,name_id,name_en,desc_id,desc_en,icon,sort_order) VALUES (?,?,?,?,?,?,?)
                          ON DUPLICATE KEY UPDATE name_id=VALUES(name_id),name_en=VALUES(name_en),desc_id=VALUES(desc_id),desc_en=VALUES(desc_en),icon=VALUES(icon)');
    $ins = $pdo->prepare('INSERT IGNORE INTO ayah_themes (theme_id, ayah_id) VALUES (?,?)');
    foreach (themeSeed() as $slug => [$icon, $nid, $nen, $did, $den, $ranges]) {
        $order++;
        $up->execute([$slug, $nid, $nen, $did, $den, $icon, $order]);
        $tid = (int)DB::fetchColumn('SELECT id FROM themes WHERE slug=?', [$slug]);
        foreach ($ranges as $rg) {
            if (!preg_match('/^(\d+):(\d+)(?:-(\d+))?$/', $rg, $m)) continue;
            $to = isset($m[3]) ? (int)$m[3] : (int)$m[2];
            for ($a = (int)$m[2]; $a <= $to; $a++) {
                $id = $ayahMap[$m[1] . ':' . $a] ?? null;
                if ($id) { $ins->execute([$tid, $id]); $added += $ins->rowCount(); }
            }
        }
    }
    return $added;
}
