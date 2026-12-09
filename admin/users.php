<?php
$pageTitle = 'Pengguna Admin';
require_once __DIR__ . '/includes/header.php';

// Only superadmin can manage users
$isSuperAdmin = ($_SESSION['admin_role'] ?? '') === 'superadmin';
$action       = $_GET['action'] ?? 'list';
$id           = (int)($_GET['id'] ?? 0);
$message      = '';
$msgType      = 'success';
$currentUserId = (int)($_SESSION['admin_id'] ?? 0);

// ── POST ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isSuperAdmin) {
    $username  = trim($_POST['username']);
    $email     = trim($_POST['email']);
    $full_name = trim($_POST['full_name']);
    $role      = in_array($_POST['role'],['superadmin','admin','editor']) ? $_POST['role'] : 'editor';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $password  = trim($_POST['password'] ?? '');

    try {
        if (!empty($_POST['id'])) {
            $editId = (int)$_POST['id'];
            if ($password) {
                DB::query('UPDATE admin_users SET username=?,email=?,full_name=?,role=?,is_active=?,password=? WHERE id=?',
                    [$username,$email,$full_name,$role,$is_active, password_hash($password, PASSWORD_DEFAULT),$editId]);
            } else {
                DB::query('UPDATE admin_users SET username=?,email=?,full_name=?,role=?,is_active=? WHERE id=?',
                    [$username,$email,$full_name,$role,$is_active,$editId]);
            }
            $message = '✅ Pengguna berhasil diperbarui.';
        } else {
            if (!$password) { throw new Exception('Password wajib diisi untuk pengguna baru.'); }
            DB::query('INSERT INTO admin_users (username,email,full_name,role,is_active,password) VALUES (?,?,?,?,?,?)',
                [$username,$email,$full_name,$role,$is_active, password_hash($password, PASSWORD_DEFAULT)]);
            $message = '✅ Pengguna berhasil ditambahkan.';
        }
        $action = 'list';
    } catch (Exception $e) { $message = '❌ '.$e->getMessage(); $msgType='danger'; }
}

// ── TOGGLE ACTIVE ─────────────────────────────────────────────
if ($action === 'toggle' && $id > 0 && $isSuperAdmin && $id !== $currentUserId) {
    $cur = DB::fetchOne('SELECT is_active FROM admin_users WHERE id=?', [$id]);
    if ($cur) {
        DB::query('UPDATE admin_users SET is_active=? WHERE id=?', [$cur['is_active'] ? 0 : 1, $id]);
        $message = '✅ Status pengguna diubah.';
    }
    $action = 'list';
}

// ── DELETE ────────────────────────────────────────────────────
if ($action === 'delete' && $id > 0 && $isSuperAdmin && $id !== $currentUserId) {
    try { DB::query('DELETE FROM admin_users WHERE id=?', [$id]); $message = '✅ Pengguna dihapus.'; }
    catch (Exception $e) { $message = '❌ '.$e->getMessage(); $msgType='danger'; }
    $action = 'list';
}

// ── EDIT FETCH ────────────────────────────────────────────────
$editRow = null;
if ($action === 'edit' && $id > 0) {
    $editRow = DB::fetchOne('SELECT * FROM admin_users WHERE id=?', [$id]);
    if (!$editRow) $action = 'list';
}

// ── LIST ──────────────────────────────────────────────────────
$rows = DB::fetchAll('SELECT * FROM admin_users ORDER BY role, username');
?>

<?php if (!$isSuperAdmin && $action !== 'list'): ?>
<div class="alert alert-danger">⛔ Hanya Superadmin yang dapat mengelola pengguna.</div>
<?php $action = 'list'; endif; ?>

<?php if ($message): ?><div class="alert alert-<?= $msgType ?>"><?= e($message) ?></div><?php endif; ?>

<?php if (($action === 'add' || $action === 'edit') && $isSuperAdmin): ?>
<!-- ══════════ FORM ══════════ -->
<div class="card">
  <div class="card-head">
    <span class="card-title"><?= $action==='edit' ? '✏️ Edit Pengguna' : '➕ Tambah Pengguna Admin' ?></span>
    <a href="users.php" class="btn btn-secondary btn-sm">← Kembali</a>
  </div>
  <div class="card-body">
    <form method="POST" autocomplete="off">
      <?php if ($editRow): ?><input type="hidden" name="id" value="<?= $editRow['id'] ?>"><?php endif; ?>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Username *</label>
          <input type="text" name="username" class="form-control" required autocomplete="off"
            value="<?= e($editRow['username'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Email *</label>
          <input type="email" name="email" class="form-control" required
            value="<?= e($editRow['email'] ?? '') ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" name="full_name" class="form-control"
            value="<?= e($editRow['full_name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Role *</label>
          <select name="role" class="form-control">
            <option value="editor"     <?= ($editRow['role']??'') === 'editor'     ? 'selected':'' ?>>Editor</option>
            <option value="admin"      <?= ($editRow['role']??'') === 'admin'       ? 'selected':'' ?>>Admin</option>
            <option value="superadmin" <?= ($editRow['role']??'') === 'superadmin'  ? 'selected':'' ?>>Superadmin</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Password <?= $editRow ? '(kosongkan jika tidak diubah)' : '*' ?></label>
          <input type="password" name="password" class="form-control" autocomplete="new-password"
            <?= $editRow ? '' : 'required' ?> placeholder="Minimal 8 karakter">
        </div>
        <div class="form-group" style="display:flex;align-items:center;padding-top:1.8rem">
          <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer">
            <input type="checkbox" name="is_active" value="1" <?= ($editRow['is_active'] ?? 1) ? 'checked':'' ?>>
            <span>Akun Aktif</span>
          </label>
        </div>
      </div>
      <button type="submit" class="btn btn-primary">💾 Simpan Pengguna</button>
      <a href="users.php" class="btn btn-secondary">Batal</a>
    </form>
  </div>
</div>

<?php else: ?>
<!-- ══════════ LIST ══════════ -->
<div class="card">
  <div class="card-head">
    <span class="card-title">👤 Daftar Pengguna Admin (<?= count($rows) ?>)</span>
    <?php if ($isSuperAdmin): ?>
    <a href="users.php?action=add" class="btn btn-primary btn-sm">➕ Tambah Pengguna</a>
    <?php endif; ?>
  </div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead>
        <tr><th>Username</th><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th>Login Terakhir</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr <?= $r['id'] == $currentUserId ? 'style="background:#F0FDF4"' : '' ?>>
          <td>
            <strong><?= e($r['username']) ?></strong>
            <?php if ($r['id'] == $currentUserId): ?>
            <span class="badge badge-success" style="margin-right:.3rem">Anda</span>
            <?php endif; ?>
          </td>
          <td><?= e($r['full_name'] ?? '-') ?></td>
          <td style="font-size:.85rem"><?= e($r['email']) ?></td>
          <td>
            <?php $roleColor = ['superadmin'=>'badge-danger','admin'=>'badge-info','editor'=>'badge-dark']; ?>
            <span class="badge <?= $roleColor[$r['role']] ?? 'badge-dark' ?>"><?= e($r['role']) ?></span>
          </td>
          <td>
            <span class="badge <?= $r['is_active'] ? 'badge-success' : 'badge-warning' ?>">
              <?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?>
            </span>
          </td>
          <td style="font-size:.78rem;color:var(--admin-muted)">
            <?= $r['last_login'] ? date('d/m/Y H:i', strtotime($r['last_login'])) : 'Belum pernah' ?>
          </td>
          <td style="white-space:nowrap">
            <?php if ($isSuperAdmin): ?>
            <a href="users.php?action=edit&id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm">✏️</a>
            <?php if ($r['id'] !== $currentUserId): ?>
            <a href="users.php?action=toggle&id=<?= $r['id'] ?>" class="btn btn-warning btn-sm"
               onclick="return confirm('<?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> pengguna ini?')"
               title="<?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
              <?= $r['is_active'] ? '🔒' : '🔓' ?>
            </a>
            <button class="btn btn-danger btn-sm"
              onclick="if(confirm('Hapus pengguna <?= e($r['username']) ?>?')) location.href='users.php?action=delete&id=<?= $r['id'] ?>'">🗑️</button>
            <?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Role Info -->
<div class="card" style="margin-top:1.5rem">
  <div class="card-head"><span class="card-title">🔑 Keterangan Role</span></div>
  <div class="card-body" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem">
    <div style="padding:1rem;background:#FFEBEE;border-radius:8px;border-left:4px solid #C62828">
      <div style="font-weight:700;color:#C62828;margin-bottom:.4rem">🔴 Superadmin</div>
      <div style="font-size:.85rem;color:var(--admin-text)">Akses penuh termasuk kelola pengguna admin, pengaturan sistem.</div>
    </div>
    <div style="padding:1rem;background:#E3F2FD;border-radius:8px;border-left:4px solid #01579B">
      <div style="font-weight:700;color:#01579B;margin-bottom:.4rem">🔵 Admin</div>
      <div style="font-size:.85rem;color:var(--admin-text)">Kelola semua konten: surah, ayat, tafsir, tajwid, asbabun nuzul.</div>
    </div>
    <div style="padding:1rem;background:#ECEFF1;border-radius:8px;border-left:4px solid #37474F">
      <div style="font-weight:700;color:#37474F;margin-bottom:.4rem">⚪ Editor</div>
      <div style="font-size:.85rem;color:var(--admin-text)">Hanya dapat menambah dan mengedit konten, tidak dapat menghapus.</div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
