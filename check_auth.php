<?php
// Endpoint untuk cek status login user, dipakai oleh script.js via AJAX
require_once 'config/auth.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isLoggedIn()) {
    $role = $_SESSION['role'] ?? 'user';
    $nama = $_SESSION['nama'] ?? 'User';

    // Tentukan URL dashboard sesuai role user
    $dashboardUrl = '/upa/user/profil.php';
    if ($role === 'admin')   $dashboardUrl = '/upa/admin/index.php';
    if ($role === 'manager') $dashboardUrl = '/upa/manager/dashboard.php';

    echo json_encode([
        'loggedIn'     => true,
        'role'         => $role,
        'nama'         => $nama,
        'dashboardUrl' => $dashboardUrl
    ]);
} else {
    // Kalau belum login, kembalikan false saja
    echo json_encode(['loggedIn' => false]);
}
