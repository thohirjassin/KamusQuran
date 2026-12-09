<?php
// admin/login.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

startSession();

if (isAdminLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = clean($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    if ($u && $p) {
        if (adminLogin($u, $p)) {
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Username atau password salah!';
    } else {
        $error = 'Harap isi semua field.';
    }
}

// Hitung URL CSS dari __DIR__ — tidak bergantung APP_ROOT sama sekali
// __DIR__ = C:/xampp/htdocs/KamusQuran/admin
$_docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
$_thisDir = rtrim(str_replace('\\', '/', __DIR__), '/');
$_adminUrl = str_replace($_docRoot, '', $_thisDir); // /KamusQuran/admin
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= htmlspecialchars($_adminUrl) ?>/admin.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <div class="login-logo">
      <div class="login-logo-icon">☪</div>
      <h1><?= e(APP_NAME) ?></h1>
      <p>Dashboard Admin</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-control"
          placeholder="admin" autocomplete="username" required>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control"
          placeholder="••••••••" autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn btn-primary"
        style="width:100%;justify-content:center;padding:.75rem">
        🔐 Masuk
      </button>
    </form>

    <div style="text-align:center;margin-top:1.5rem;font-size:.8rem;color:#6B7A99">
      <a href="../index.php">← Kembali ke Halaman Utama</a>
    </div>
    <div style="text-align:center;margin-top:.5rem;font-size:.75rem;color:#9BA8C0">
      Default: admin / Admin@123
    </div>
  </div>
</div>
</body>
</html>
