<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
$stats = getStats();
$recentSearches = DB::fetchAll('SELECT * FROM search_logs ORDER BY created_at DESC LIMIT 10');
$recentAyahs    = DB::fetchAll('SELECT a.*,s.name_latin FROM ayahs a JOIN surahs s ON a.surah_id=s.id ORDER BY a.updated_at DESC LIMIT 5');
?>

<!-- Stats -->
<div class="stats-row">
  <div class="stat-card"><div class="stat-icon">📚</div><div class="stat-num"><?= number_format($stats['surahs']) ?></div><div class="stat-label">Surah</div></div>
  <div class="stat-card"><div class="stat-icon">📖</div><div class="stat-num"><?= number_format($stats['ayahs']) ?></div><div class="stat-label">Ayat</div></div>
  <div class="stat-card"><div class="stat-icon">🔍</div><div class="stat-num"><?= number_format($stats['tafsir']) ?></div><div class="stat-label">Tafsir</div></div>
  <div class="stat-card"><div class="stat-icon">🎨</div><div class="stat-num"><?= number_format($stats['tajwid']) ?></div><div class="stat-label">Tajwid</div></div>
  <div class="stat-card"><div class="stat-icon">📜</div><div class="stat-num"><?= number_format($stats['asbab']) ?></div><div class="stat-label">Asbabun Nuzul</div></div>
  <div class="stat-card"><div class="stat-icon">🔎</div><div class="stat-num"><?= number_format($stats['searches']) ?></div><div class="stat-label">Total Pencarian</div></div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;flex-wrap:wrap">
  <!-- Quick Add -->
  <div class="card">
    <div class="card-head"><span class="card-title">⚡ Aksi Cepat</span></div>
    <div class="card-body" style="display:flex;flex-direction:column;gap:.5rem">
      <a href="ayahs.php?action=add" class="btn btn-primary">➕ Tambah Ayat Baru</a>
      <a href="tafsir.php?action=add" class="btn btn-gold">📖 Tambah Tafsir</a>
      <a href="tajwid.php?action=add" class="btn btn-info">🎨 Tambah Data Tajwid</a>
      <a href="asbab.php?action=add" class="btn btn-warning">📜 Tambah Asbabun Nuzul</a>
      <a href="surahs.php?action=add" class="btn btn-secondary">📚 Tambah Surah</a>
    </div>
  </div>

  <!-- Recent Searches -->
  <div class="card">
    <div class="card-head">
      <span class="card-title">🔎 Pencarian Terbaru</span>
      <a href="search_logs.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
    </div>
    <div style="overflow:auto;max-height:260px">
      <table class="data-table">
        <thead><tr><th>Kata Kunci</th><th>Bahasa</th><th>Hasil</th><th>Waktu</th></tr></thead>
        <tbody>
          <?php foreach ($recentSearches as $s): ?>
          <tr>
            <td><?= e($s['keyword']) ?></td>
            <td><span class="badge badge-info"><?= e(strtoupper($s['lang'])) ?></span></td>
            <td><?= $s['results'] ?></td>
            <td style="font-size:.78rem;color:var(--admin-muted)"><?= date('d/m H:i', strtotime($s['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($recentSearches)): ?>
          <tr><td colspan="4" style="text-align:center;color:var(--admin-muted)">Belum ada data</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Recent Ayahs -->
<div class="card" style="margin-top:1.5rem">
  <div class="card-head">
    <span class="card-title">📖 Ayat Terakhir Diperbarui</span>
    <a href="ayahs.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
  </div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead><tr><th>Surah</th><th>Ayat</th><th>Juz</th><th>Teks Arab</th><th>Terjemahan (ID)</th><th>Diperbarui</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($recentAyahs as $a): ?>
        <tr>
          <td><?= e($a['name_latin']) ?> (<?= $a['surah_number'] ?>)</td>
          <td><?= $a['ayah_number'] ?></td>
          <td><?= $a['juz_number'] ?></td>
          <td class="arabic"><?= e(mb_substr($a['arabic_text'],0,30)) ?>...</td>
          <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e(mb_substr($a['translation_id'],0,50)) ?>...</td>
          <td style="font-size:.78rem;color:var(--admin-muted)"><?= date('d/m/Y', strtotime($a['updated_at'])) ?></td>
          <td>
            <a href="ayahs.php?action=edit&id=<?= $a['id'] ?>" class="btn btn-secondary btn-sm">✏️ Edit</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- System Info -->
<div class="card" style="margin-top:1.5rem">
  <div class="card-head"><span class="card-title">ℹ️ Informasi Sistem</span></div>
  <div class="card-body" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem">
    <div><div style="font-size:.75rem;color:var(--admin-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em">Versi Aplikasi</div><div style="font-weight:600"><?= APP_VERSION ?></div></div>
    <div><div style="font-size:.75rem;color:var(--admin-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em">Versi PHP</div><div style="font-weight:600"><?= PHP_VERSION ?></div></div>
    <div><div style="font-size:.75rem;color:var(--admin-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em">Database</div><div style="font-weight:600">MySQL / MariaDB</div></div>
    <div><div style="font-size:.75rem;color:var(--admin-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em">Tanggal & Waktu</div><div style="font-weight:600"><?= date('d M Y, H:i') ?></div></div>
    <div><div style="font-size:.75rem;color:var(--admin-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em">Total Surah</div><div style="font-weight:600">114 Surah</div></div>
    <div><div style="font-size:.75rem;color:var(--admin-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em">Total Juz</div><div style="font-weight:600">30 Juz</div></div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
