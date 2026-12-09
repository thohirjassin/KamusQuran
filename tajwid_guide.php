<?php
// tajwid_guide.php — Tajwid Rules Reference
require_once __DIR__ . '/includes/layout.php';
startSession();
$lang = getCurrentLang();

$rules = DB::fetchAll('SELECT * FROM tajwid_rules ORDER BY category, id');
$categories = [];
foreach ($rules as $r) {
    $categories[$r['category']][] = $r;
}
$catLabels = [
    'nun_mim'    => ['id' => 'Ghunnah & Nun/Mim', 'en' => 'Ghunnah & Nun/Mim'],
    'nun_tanwin' => ['id' => 'Hukum Nun Sukun & Tanwin', 'en' => 'Nun Sakinah & Tanwin Rules'],
    'qalqalah'   => ['id' => 'Qalqalah', 'en' => 'Qalqalah'],
    'mad'        => ['id' => 'Hukum Mad (Panjang Bacaan)', 'en' => 'Mad (Elongation) Rules'],
    'makhraj'    => ['id' => 'Sifat Huruf (Makhraj)', 'en' => 'Letter Characteristics (Makhraj)'],
    'general'    => ['id' => 'Kaidah Umum', 'en' => 'General Rules'],
];
?>
<?php pubBegin($lang==='id'?'Panduan Tajwid':'Tajwid Guide','tajwid'); ?>


<div style="max-width:900px;margin:0 auto;padding:2rem 1.5rem">
  <div class="surah-header" style="text-align:left">
    <div style="font-family:var(--font-arabic);font-size:2rem;color:var(--gold-light);margin-bottom:.5rem">
      عِلْمُ التَّجْوِيدِ
    </div>
    <div style="font-family:var(--font-display);font-size:1.8rem;color:white;margin-bottom:.25rem">
      <?= $lang==='id'?'Panduan Ilmu Tajwid':'Tajwid Rules Guide' ?>
    </div>
    <p style="color:rgba(255,255,255,.7);font-size:.9rem;max-width:500px">
      <?= $lang==='id'
        ? 'Ilmu Tajwid adalah ilmu yang mempelajari cara membaca Al-Quran dengan benar sesuai kaidah yang ditetapkan.'
        : 'Tajwid is the science of reciting the Quran correctly according to established rules.' ?>
    </p>
  </div>

  <!-- Color Legend -->
  <div style="background:white;border:1px solid var(--border);border-radius:var(--radius-lg);padding:1.5rem;margin-bottom:2rem;box-shadow:0 2px 12px var(--shadow)">
    <div class="section-title" style="margin-bottom:1rem">
      <span class="icon">🎨</span><?= $lang==='id'?'Legenda Warna Tajwid':'Tajwid Color Legend' ?>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:.75rem">
      <?php foreach ($rules as $r): ?>
      <div style="display:flex;align-items:center;gap:.5rem;background:var(--cream);padding:.4rem .75rem;border-radius:20px;border:1px solid var(--border)">
        <div style="width:14px;height:14px;border-radius:50%;background:<?= e($r['color_hex']) ?>;flex-shrink:0"></div>
        <span style="font-size:.82rem;font-weight:600;color:var(--ink-mid)">
          <?= e($lang==='id'?$r['name_id']:$r['name_en']) ?>
        </span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Rules by Category -->
  <?php foreach ($categories as $cat => $catRules): ?>
  <div style="margin-bottom:2rem">
    <div class="section-title">
      <span class="icon">📌</span>
      <?= e($catLabels[$cat][$lang] ?? $cat) ?>
    </div>
    <div style="display:flex;flex-direction:column;gap:.75rem">
      <?php foreach ($catRules as $r): ?>
      <div style="background:white;border:1px solid var(--border);border-radius:var(--radius-lg);padding:1.25rem;box-shadow:0 2px 8px var(--shadow);transition:all .2s" onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border)'">
        <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.5rem">
          <div style="width:20px;height:20px;border-radius:50%;background:<?= e($r['color_hex']) ?>;flex-shrink:0;box-shadow:0 2px 6px <?= e($r['color_hex']) ?>80"></div>
          <div>
            <span style="font-weight:700;font-size:1rem;color:var(--emerald)"><?= e($lang==='id'?$r['name_id']:$r['name_en']) ?></span>
            <?php if ($r['name_ar']): ?>
            <span style="font-family:var(--font-arabic);font-size:1.1rem;color:var(--gold);margin-right:.75rem;direction:rtl"> <?= e($r['name_ar']) ?></span>
            <?php endif; ?>
          </div>
        </div>
        <p style="font-size:.9rem;color:var(--ink-mid);line-height:1.7;margin-right:2rem">
          <?= e($lang==='id' ? ($r['desc_id']??'') : ($r['desc_en']??'')) ?>
        </p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>

  <!-- Note -->
  <div style="background:var(--emerald);border-radius:var(--radius-lg);padding:1.5rem;color:white;border:1px solid var(--gold)">
    <div style="font-weight:700;color:var(--gold-light);margin-bottom:.5rem">
      📝 <?= $lang==='id'?'Catatan Penting':'Important Note' ?>
    </div>
    <p style="font-size:.9rem;color:rgba(255,255,255,.8);line-height:1.7">
      <?= $lang==='id'
        ? 'Warna tajwid pada ayat-ayat Al-Quran dalam aplikasi ini membantu Anda mengidentifikasi hukum tajwid secara visual. Arahkan kursor ke teks berwarna untuk melihat nama kaidah tajwid yang berlaku.'
        : 'The tajwid colors on Quranic verses in this app help you visually identify tajwid rules. Hover over colored text to see the name of the applicable tajwid rule.' ?>
    </p>
  </div>

</div>
<?php pubEnd(); ?>
