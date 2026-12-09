<?php
// admin/index.php — Pintu masuk folder admin
// Otomatis redirect ke dashboard jika sudah login, atau ke login jika belum
require_once __DIR__ . '/../includes/helpers.php';

startSession();

if (isAdminLoggedIn()) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
