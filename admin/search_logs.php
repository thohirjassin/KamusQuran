<?php
$pageTitle = 'Log Pencarian';
require_once __DIR__ . '/includes/header.php';

$message = '';
$msgType = 'success';

// ── Clear Logs ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_logs'])) {
    $days = (int)($_POST['clear_days'] ?? 30);
    try {
        $deleted = DB::query("DELETE FROM search_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)", [$days]);
        $message = "✅ Log lebih dari $days hari terakhir berhasil dihapus.";
    } catch (Exception $e) { $message = '❌ '.$e->getMessage(); $msgType='danger'; }
}
if (isset($_GET['delete_all']) && $_GET['delete_all'] === '1') {
    try { DB::query('DELETE FROM search_logs'); $message = '✅ Semua log pencarian dihapus.'; }
    catch (Exception $e) { $message = '❌ '.$e->getMessage(); $msgType='danger'; }
}

// ── Stats ─────────────────────────────────────────────────────
$totalLogs    = (int)DB::fetchColumn('SELECT COUNT(*) FROM search_logs');
$todayLogs    = (int)DB::fetchColumn('SELECT COUNT(*) FROM search_logs WHERE DATE(created_at)=CURDATE()');
$weekLogs     = (int)DB::fetchColumn('SELECT COUNT(*) FROM search_logs WHERE created_at >= DATE_SUB(NOW(),INTERVAL 7 DAY)');
$zeroResults  = (int)DB::fetchColumn('SELECT COUNT(*) FROM search_logs WHERE results=0');

// ── Top Keywords ──────────────────────────────────────────────
$topKeywords = DB::fetchAll('SELECT keyword, COUNT(*) as cnt, SUM(results) as total_results,
    AVG(results) as avg_results
    FROM search_logs GROUP BY keyword ORDER BY cnt DESC LIMIT 20');

$topByLang = DB::fetchAll('SELECT lang, COUNT(*) as cnt FROM search_logs GROUP BY lang ORDER BY cnt DESC');

// ── Daily Chart Data ──────────────────────────────────────────
$dailyData = DB::fetchAll('SELECT DATE(created_at) as day, COUNT(*) as cnt
    FROM search_logs WHERE created_at >= DATE_SUB(NOW(),INTERVAL 14 DAY)
    GROUP BY DATE(created_at) ORDER BY day');

// ── List ──────────────────────────────────────────────────────
$search  = trim($_GET['q'] ?? '');
$lang    = trim($_GET['lang'] ?? '');
$page    = max(1,(int)($_GET['page']??1));
$limit   = 25; $offset = ($page-1)*$limit;
$conds   = []; $params = [];
if ($search) { $conds[] = 'keyword LIKE ?'; $params[] = "%$search%"; }
if ($lang)   { $conds[] = 'lang=?'; $params[] = $lang; }
$where = $conds ? 'WHERE '.implode(' AND ',$conds) : '';
$total = (int)DB::fetchColumn("SELECT COUNT(*) FROM search_logs $where", $params);
$rows  = DB::fetchAll("SELECT * FROM search_logs $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset", $params);
$pages = max(1,ceil($total/$limit));
?>

<?php if ($message): ?><div class="alert alert-<?= $msgType ?>"><?= e($message) ?></div><?php endif; ?>

<!-- Stats Row -->
<div class="stats-row" style="margin-bottom:1.5rem">
  <div class="stat-card"><div class="stat-icon">🔍</div><div class="stat-num"><?= number_format($totalLogs) ?></div><div class="stat-label">Total Log</div></div>
  <div class="stat-card"><div class="stat-icon">📅</div><div class="stat-num"><?= number_format($todayLogs) ?></div><div class="stat-label">Hari Ini</div></div>
  <div class="stat-card"><div class="stat-icon">📆</div><div class="stat-num"><?= number_format($weekLogs) ?></div><div class="stat-label">7 Hari Terakhir</div></div>
  <div class="stat-card"><div class="stat-icon">❌</div><div class="stat-num"><?= number_format($zeroResults) ?></div><div class="stat-label">Hasil Kosong</div></div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;margin-bottom:1.5rem">
  <!-- Top Keywords -->
  <div class="card">
    <div class="card-head"><span class="card-title">🏆 Kata Kunci Terpopuler</span></div>
    <div style="overflow-x:auto">
      <table class="data-table">
        <thead><tr><th>#</th><th>Kata Kunci</th><th>Dicari</th><th>Rata-rata Hasil</th></tr></thead>
        <tbody>
          <?php foreach ($topKeywords as $i => $kw): ?>
          <tr>
            <td style="color:var(--admin-muted);font-weight:600"><?= $i+1 ?></td>
            <td>
              <a href="search_logs.php?q=<?= urlencode($kw['keyword']) ?>" style="font-weight:600">
                <?= e($kw['keyword']) ?>
              </a>
            </td>
            <td><span class="badge badge-info"><?= number_format($kw['cnt']) ?>×</span></td>
            <td><?= number_format((float)$kw['avg_results'],1) ?> ayat</td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($topKeywords)): ?>
          <tr><td colspan="4" style="text-align:center;padding:2rem;color:var(--admin-muted)">Belum ada log</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Right Column -->
  <div style="display:flex;flex-direction:column;gap:1.5rem">
    <!-- By Language -->
    <div class="card">
      <div class="card-head"><span class="card-title">🌐 Per Bahasa</span></div>
      <div class="card-body">
        <?php foreach ($topByLang as $lb): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.6rem">
          <span style="font-weight:600">
            <?= $lb['lang']==='id' ? '🇮🇩 Indonesia' : ($lb['lang']==='en' ? '🇬🇧 English' : '🔤 '.strtoupper($lb['lang'])) ?>
          </span>
          <div style="display:flex;align-items:center;gap:.5rem">
            <div style="width:<?= min(100, round($lb['cnt'] / max(1,$totalLogs) * 100)) ?>px;height:8px;background:var(--admin-accent);border-radius:4px"></div>
            <span class="badge badge-dark"><?= number_format($lb['cnt']) ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Clear Logs -->
    <div class="card">
      <div class="card-head"><span class="card-title">🗑️ Hapus Log</span></div>
      <div class="card-body">
        <form method="POST" onsubmit="return confirm('Yakin hapus log?')">
          <div class="form-group">
            <label class="form-label">Hapus log lebih dari</label>
            <div style="display:flex;gap:.5rem;align-items:center">
              <input type="number" name="clear_days" class="form-control" value="30" min="1" style="width:80px">
              <span>hari</span>
            </div>
          </div>
          <button type="submit" name="clear_logs" class="btn btn-warning btn-sm">🗑️ Hapus Log Lama</button>
        </form>
        <hr style="margin:1rem 0;border:none;border-top:1px solid var(--admin-border)">
        <a href="search_logs.php?delete_all=1" class="btn btn-danger btn-sm"
           onclick="return confirm('HAPUS SEMUA log pencarian? Tindakan ini tidak dapat dibatalkan!')">
          ⚠️ Hapus Semua Log
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Log Table -->
<div class="card">
  <div class="card-head">
    <span class="card-title">📋 Riwayat Pencarian (<?= number_format($total) ?>)</span>
    <form method="GET" style="display:flex;gap:.4rem;align-items:center">
      <input type="text" name="q" class="form-control" style="width:180px;padding:.4rem .7rem"
        placeholder="Filter kata kunci..." value="<?= e($search) ?>">
      <select name="lang" class="form-control" style="padding:.4rem .7rem;width:120px" onchange="this.form.submit()">
        <option value="">Semua</option>
        <option value="id" <?= $lang==='id'?'selected':'' ?>>🇮🇩 ID</option>
        <option value="en" <?= $lang==='en'?'selected':'' ?>>🇬🇧 EN</option>
        <option value="ar" <?= $lang==='ar'?'selected':'' ?>>🔤 AR</option>
      </select>
      <button type="submit" class="btn btn-secondary btn-sm">🔍</button>
      <?php if ($search || $lang): ?><a href="search_logs.php" class="btn btn-secondary btn-sm">✕</a><?php endif; ?>
    </form>
  </div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead><tr><th>Kata Kunci</th><th>Bahasa</th><th>Hasil</th><th>IP</th><th>Waktu</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td>
            <a href="../search.php?q=<?= urlencode($r['keyword']) ?>&sl=<?= $r['lang'] ?>" target="_blank" style="font-weight:600">
              <?= e($r['keyword']) ?>
            </a>
          </td>
          <td><span class="badge badge-dark"><?= strtoupper($r['lang']) ?></span></td>
          <td>
            <span class="badge <?= $r['results'] > 0 ? 'badge-success' : 'badge-danger' ?>">
              <?= $r['results'] ?> ayat
            </span>
          </td>
          <td style="font-size:.78rem;color:var(--admin-muted)"><?= e($r['ip'] ?? '-') ?></td>
          <td style="font-size:.78rem;color:var(--admin-muted)"><?= date('d/m/Y H:i:s', strtotime($r['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?>
        <tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--admin-muted)">Tidak ada log</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
  <div style="padding:1rem 1.25rem;border-top:1px solid var(--admin-border)">
    <div class="pagination">
      <?php for ($p=1;$p<=min($pages,20);$p++): ?>
      <a href="?page=<?= $p ?><?= $search ? '&q='.urlencode($search) : '' ?><?= $lang ? '&lang='.$lang : '' ?>"
         class="page-btn <?= $p===$page?'active':'' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
