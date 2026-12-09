<?php
$pageTitle = 'Pengaturan';
require_once __DIR__ . '/includes/header.php';

$isSuperAdmin = ($_SESSION['admin_role'] ?? '') === 'superadmin';
$message      = '';
$msgType      = 'success';
$tab          = $_GET['tab'] ?? 'general';

// ── Change Own Password ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $oldPw  = $_POST['old_password'] ?? '';
    $newPw  = $_POST['new_password'] ?? '';
    $confPw = $_POST['confirm_password'] ?? '';
    $userId = (int)$_SESSION['admin_id'];
    $user   = DB::fetchOne('SELECT * FROM admin_users WHERE id=?', [$userId]);

    if (!$user || !password_verify($oldPw, $user['password'])) {
        $message = '❌ Password lama tidak sesuai.'; $msgType = 'danger';
    } elseif (strlen($newPw) < 8) {
        $message = '❌ Password baru minimal 8 karakter.'; $msgType = 'danger';
    } elseif ($newPw !== $confPw) {
        $message = '❌ Konfirmasi password tidak cocok.'; $msgType = 'danger';
    } else {
        DB::query('UPDATE admin_users SET password=? WHERE id=?', [password_hash($newPw, PASSWORD_DEFAULT), $userId]);
        $message = '✅ Password berhasil diperbarui.';
    }
    $tab = 'password';
}

// ── Update Profile ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $fullName = trim($_POST['full_name']);
    $email    = trim($_POST['email']);
    $userId   = (int)$_SESSION['admin_id'];
    try {
        DB::query('UPDATE admin_users SET full_name=?, email=? WHERE id=?', [$fullName, $email, $userId]);
        $_SESSION['admin_name'] = $fullName;
        $message = '✅ Profil berhasil diperbarui.';
    } catch (Exception $e) { $message = '❌ '.$e->getMessage(); $msgType='danger'; }
    $tab = 'profile';
}

// ── System Maintenance ────────────────────────────────────────
if ($isSuperAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['maintenance_action'])) {
    $act = $_POST['maintenance_action'];
    try {
        if ($act === 'clear_search_logs') {
            DB::query('DELETE FROM search_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)');
            $message = '✅ Log pencarian lebih dari 90 hari berhasil dihapus.';
        } elseif ($act === 'optimize_tables') {
            DB::query('OPTIMIZE TABLE ayahs, surahs, tafsir, tajwid, asbabun_nuzul, search_logs');
            $message = '✅ Tabel database berhasil dioptimasi.';
        } elseif ($act === 'check_integrity') {
            $orphanTafsir = (int)DB::fetchColumn('SELECT COUNT(*) FROM tafsir t LEFT JOIN ayahs a ON t.ayah_id=a.id WHERE a.id IS NULL');
            $orphanTajwid = (int)DB::fetchColumn('SELECT COUNT(*) FROM tajwid t LEFT JOIN ayahs a ON t.ayah_id=a.id WHERE a.id IS NULL');
            $orphanAsbab  = (int)DB::fetchColumn('SELECT COUNT(*) FROM asbabun_nuzul an LEFT JOIN ayahs a ON an.ayah_id=a.id WHERE a.id IS NULL');
            $message = "✅ Cek integritas selesai. Orphan: Tafsir=$orphanTafsir, Tajwid=$orphanTajwid, Asbab=$orphanAsbab.";
        }
    } catch (Exception $e) { $message = '❌ '.$e->getMessage(); $msgType='danger'; }
    $tab = 'maintenance';
}

// Current user
$currentUser = DB::fetchOne('SELECT * FROM admin_users WHERE id=?', [(int)$_SESSION['admin_id']]);

// DB Stats
$dbStats = [
    'surahs'        => DB::fetchColumn('SELECT COUNT(*) FROM surahs'),
    'ayahs'         => DB::fetchColumn('SELECT COUNT(*) FROM ayahs'),
    'tafsir'        => DB::fetchColumn('SELECT COUNT(*) FROM tafsir'),
    'tajwid'        => DB::fetchColumn('SELECT COUNT(*) FROM tajwid'),
    'tajwid_rules'  => DB::fetchColumn('SELECT COUNT(*) FROM tajwid_rules'),
    'asbabun_nuzul' => DB::fetchColumn('SELECT COUNT(*) FROM asbabun_nuzul'),
    'search_logs'   => DB::fetchColumn('SELECT COUNT(*) FROM search_logs'),
    'admin_users'   => DB::fetchColumn('SELECT COUNT(*) FROM admin_users'),
];
?>

<?php if ($message): ?><div class="alert alert-<?= $msgType ?>"><?= e($message) ?></div><?php endif; ?>

<!-- Tabs -->
<div style="display:flex;gap:.5rem;margin-bottom:1.5rem;border-bottom:2px solid var(--admin-border);padding-bottom:0;flex-wrap:wrap">
  <?php
  $tabs = [
      'general'     => ['⚙️','Umum'],
      'profile'     => ['👤','Profil Saya'],
      'password'    => ['🔐','Ubah Password'],
      'database'    => ['🗄️','Statistik DB'],
  ];
  if ($isSuperAdmin) $tabs['maintenance'] = ['🔧','Maintenance'];
  foreach ($tabs as $key => [$icon, $label]):
  ?>
  <a href="settings.php?tab=<?= $key ?>"
     style="padding:.6rem 1.1rem;font-weight:600;font-size:.88rem;text-decoration:none;border-radius:6px 6px 0 0;
     <?= $tab===$key ? 'background:white;border:2px solid var(--admin-border);border-bottom:2px solid white;color:var(--admin-accent)' : 'color:var(--admin-muted)' ?>">
    <?= $icon ?> <?= $label ?>
  </a>
  <?php endforeach; ?>
</div>

<?php if ($tab === 'general'): ?>
<!-- ══════ GENERAL INFO ══════ -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem">
  <div class="card">
    <div class="card-head"><span class="card-title">📱 Informasi Aplikasi</span></div>
    <div class="card-body">
      <?php $infos = [
        ['Nama Aplikasi', APP_NAME],
        ['Versi', APP_VERSION],
        ['URL Aplikasi', APP_URL],
        ['Bahasa Default', APP_LANG === 'id' ? '🇮🇩 Indonesia' : '🇬🇧 English'],
        ['Ayat per Halaman', AYAH_PER_PAGE],
        ['Session Timeout', SESSION_TIMEOUT.' detik ('.round(SESSION_TIMEOUT/3600,1).' jam)'],
      ];
      foreach ($infos as [$label,$val]): ?>
      <div style="display:flex;justify-content:space-between;padding:.6rem 0;border-bottom:1px solid var(--admin-border)">
        <span style="font-weight:600;font-size:.85rem;color:var(--admin-muted)"><?= $label ?></span>
        <span style="font-size:.88rem;font-weight:500"><?= e($val) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><span class="card-title">🖥️ Informasi Server</span></div>
    <div class="card-body">
      <?php $server = [
        ['PHP Versi', PHP_VERSION],
        ['OS Server', PHP_OS],
        ['Waktu Server', date('d M Y, H:i:s')],
        ['Database', DB_NAME . '@' . DB_HOST],
        ['Charset', DB_CHAR],
        ['Document Root', $_SERVER['DOCUMENT_ROOT'] ?? '-'],
      ];
      foreach ($server as [$label,$val]): ?>
      <div style="display:flex;justify-content:space-between;padding:.6rem 0;border-bottom:1px solid var(--admin-border)">
        <span style="font-weight:600;font-size:.85rem;color:var(--admin-muted)"><?= $label ?></span>
        <span style="font-size:.82rem;font-weight:500;font-family:monospace"><?= e($val) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="card" style="margin-top:1.5rem">
  <div class="card-head"><span class="card-title">📂 Path Konfigurasi</span></div>
  <div class="card-body">
    <div style="background:var(--admin-bg);border-radius:6px;padding:1rem;font-family:monospace;font-size:.82rem;line-height:1.8">
      <div><strong>APP_ROOT:</strong> <?= e(APP_ROOT) ?></div>
      <div><strong>Includes:</strong> <?= e(APP_ROOT . '/includes') ?></div>
      <div><strong>Admin:</strong> <?= e(APP_ROOT . '/admin') ?></div>
      <div><strong>Assets:</strong> <?= e(APP_ROOT . '/assets') ?></div>
    </div>
    <div class="form-hint" style="margin-top:.5rem">Pastikan path di atas sesuai dengan lokasi instalasi di server Anda.</div>
  </div>
</div>

<?php elseif ($tab === 'profile'): ?>
<!-- ══════ PROFILE ══════ -->
<div class="card" style="max-width:550px">
  <div class="card-head"><span class="card-title">👤 Edit Profil</span></div>
  <div class="card-body">
    <form method="POST">
      <div class="form-group">
        <label class="form-label">Username</label>
        <input type="text" class="form-control" value="<?= e($currentUser['username']) ?>" disabled
          style="background:var(--admin-bg);color:var(--admin-muted)">
        <div class="form-hint">Username tidak dapat diubah.</div>
      </div>
      <div class="form-group">
        <label class="form-label">Nama Lengkap</label>
        <input type="text" name="full_name" class="form-control" value="<?= e($currentUser['full_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" required value="<?= e($currentUser['email']) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Role</label>
        <input type="text" class="form-control" value="<?= e($currentUser['role']) ?>" disabled
          style="background:var(--admin-bg);color:var(--admin-muted)">
      </div>
      <button type="submit" name="update_profile" class="btn btn-primary">💾 Simpan Profil</button>
    </form>
  </div>
</div>

<?php elseif ($tab === 'password'): ?>
<!-- ══════ CHANGE PASSWORD ══════ -->
<div class="card" style="max-width:500px">
  <div class="card-head"><span class="card-title">🔐 Ubah Password</span></div>
  <div class="card-body">
    <form method="POST" autocomplete="off">
      <div class="form-group">
        <label class="form-label">Password Lama *</label>
        <input type="password" name="old_password" class="form-control" required autocomplete="current-password">
      </div>
      <div class="form-group">
        <label class="form-label">Password Baru *</label>
        <input type="password" name="new_password" class="form-control" required
          minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter">
      </div>
      <div class="form-group">
        <label class="form-label">Konfirmasi Password Baru *</label>
        <input type="password" name="confirm_password" class="form-control" required
          autocomplete="new-password" placeholder="Ulangi password baru">
      </div>
      <div style="background:#FFF3E0;border:1px solid #FFCC80;border-radius:6px;padding:.75rem;margin-bottom:1rem;font-size:.85rem">
        💡 <strong>Tips keamanan:</strong> Gunakan kombinasi huruf besar, kecil, angka, dan simbol. Minimal 8 karakter.
      </div>
      <button type="submit" name="change_password" class="btn btn-primary">🔐 Ubah Password</button>
    </form>
  </div>
</div>

<?php elseif ($tab === 'database'): ?>
<!-- ══════ DATABASE STATS ══════ -->
<div class="card">
  <div class="card-head"><span class="card-title">🗄️ Statistik Database</span></div>
  <div class="card-body">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;margin-bottom:1.5rem">
      <?php $dbIcons = ['surahs'=>'📚','ayahs'=>'📖','tafsir'=>'🔍','tajwid'=>'🎨','tajwid_rules'=>'📋','asbabun_nuzul'=>'📜','search_logs'=>'🔎','admin_users'=>'👤'];
      foreach ($dbStats as $tbl => $cnt): ?>
      <div style="text-align:center;padding:1rem;background:var(--admin-bg);border-radius:8px;border:1px solid var(--admin-border)">
        <div style="font-size:1.6rem;margin-bottom:.25rem"><?= $dbIcons[$tbl] ?? '📊' ?></div>
        <div style="font-size:1.6rem;font-weight:700;color:var(--admin-accent)"><?= number_format((int)$cnt) ?></div>
        <div style="font-size:.75rem;color:var(--admin-muted);font-weight:600;text-transform:capitalize">
          <?= str_replace('_',' ',$tbl) ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Completeness per Surah -->
    <div style="font-weight:600;margin-bottom:.75rem;font-size:.9rem">📊 Kelengkapan Data per Surah (5 surah pertama)</div>
    <?php
    $surahs5 = DB::fetchAll('SELECT s.number, s.name_latin, s.total_ayahs,
        (SELECT COUNT(*) FROM ayahs WHERE surah_number=s.number) as have_ayah,
        (SELECT COUNT(DISTINCT t.ayah_id) FROM tafsir t JOIN ayahs a ON t.ayah_id=a.id WHERE a.surah_number=s.number) as have_tafsir,
        (SELECT COUNT(DISTINCT tj.ayah_id) FROM tajwid tj JOIN ayahs a ON tj.ayah_id=a.id WHERE a.surah_number=s.number) as have_tajwid,
        (SELECT COUNT(*) FROM asbabun_nuzul an JOIN ayahs a ON an.ayah_id=a.id WHERE a.surah_number=s.number) as have_asbab
        FROM surahs s ORDER BY s.number LIMIT 5');
    ?>
    <div style="overflow-x:auto">
      <table class="data-table">
        <thead><tr><th>Surah</th><th>Total Ayat</th><th>Ayat Terisi</th><th>Punya Tafsir</th><th>Punya Tajwid</th><th>Punya Asbab</th></tr></thead>
        <tbody>
          <?php foreach ($surahs5 as $s):
            $pct = $s['total_ayahs'] > 0 ? round($s['have_ayah']/$s['total_ayahs']*100) : 0; ?>
          <tr>
            <td><strong><?= $s['number'] ?>.</strong> <?= e($s['name_latin']) ?></td>
            <td><?= $s['total_ayahs'] ?></td>
            <td>
              <div style="display:flex;align-items:center;gap:.5rem">
                <div style="flex:1;height:6px;background:var(--admin-border);border-radius:3px">
                  <div style="width:<?= $pct ?>%;height:100%;background:var(--admin-accent);border-radius:3px"></div>
                </div>
                <span style="font-size:.8rem;font-weight:600;min-width:35px"><?= $s['have_ayah'] ?>/<?= $s['total_ayahs'] ?></span>
              </div>
            </td>
            <td><span class="badge <?= $s['have_tafsir']>0?'badge-success':'badge-danger' ?>"><?= $s['have_tafsir'] ?></span></td>
            <td><span class="badge <?= $s['have_tajwid']>0?'badge-success':'badge-danger' ?>"><?= $s['have_tajwid'] ?></span></td>
            <td><span class="badge <?= $s['have_asbab']>0?'badge-success':'badge-danger' ?>"><?= $s['have_asbab'] ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php elseif ($tab === 'maintenance' && $isSuperAdmin): ?>
<!-- ══════ MAINTENANCE ══════ -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem">
  <div class="card">
    <div class="card-head"><span class="card-title">🔧 Aksi Maintenance</span></div>
    <div class="card-body" style="display:flex;flex-direction:column;gap:.75rem">
      <form method="POST" onsubmit="return confirm('Jalankan aksi ini?')">
        <input type="hidden" name="maintenance_action" value="optimize_tables">
        <button type="submit" class="btn btn-info" style="width:100%;justify-content:center">
          ⚡ Optimasi Tabel Database
        </button>
        <div class="form-hint">Jalankan OPTIMIZE TABLE pada semua tabel utama.</div>
      </form>
      <form method="POST" onsubmit="return confirm('Jalankan cek integritas?')">
        <input type="hidden" name="maintenance_action" value="check_integrity">
        <button type="submit" class="btn btn-warning" style="width:100%;justify-content:center">
          🔍 Cek Integritas Data
        </button>
        <div class="form-hint">Periksa data orphan (tafsir/tajwid/asbab tanpa ayat induk).</div>
      </form>
      <form method="POST" onsubmit="return confirm('Hapus log pencarian lama (>90 hari)?')">
        <input type="hidden" name="maintenance_action" value="clear_search_logs">
        <button type="submit" class="btn btn-danger" style="width:100%;justify-content:center">
          🗑️ Hapus Log Lama (>90 hari)
        </button>
        <div class="form-hint">Membersihkan log pencarian yang lebih dari 90 hari.</div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><span class="card-title">⚠️ Zona Berbahaya</span></div>
    <div class="card-body">
      <div style="background:#FFEBEE;border:1px solid #EF9A9A;border-radius:8px;padding:1rem;margin-bottom:1rem">
        <div style="font-weight:700;color:#C62828;margin-bottom:.4rem">⚠️ Peringatan</div>
        <div style="font-size:.85rem;color:#B71C1C">
          Tindakan di bawah ini bersifat permanen dan tidak dapat dibatalkan.
          Pastikan Anda sudah memiliki backup database sebelum melanjutkan.
        </div>
      </div>
      <div style="display:flex;flex-direction:column;gap:.5rem">
        <a href="search_logs.php?delete_all=1" class="btn btn-danger"
           style="justify-content:center"
           onclick="return confirm('HAPUS SEMUA log pencarian? Ini permanen!')">
          🗑️ Hapus Semua Log Pencarian
        </a>
      </div>
      <div style="margin-top:1rem;padding:.75rem;background:var(--admin-bg);border-radius:6px;font-size:.8rem;color:var(--admin-muted)">
        💡 Untuk backup database, gunakan phpMyAdmin atau mysqldump dari terminal.
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
