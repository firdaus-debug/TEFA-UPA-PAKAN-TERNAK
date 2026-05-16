<?php
// Load fungsi-fungsi autentikasi dari config/auth.php
require_once 'config/auth.php';

// Set tipe response sebagai JSON
header('Content-Type: application/json');

// Mulai sesi jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah user sudah login
if (isLoggedIn()) {
    $role = $_SESSION['role'] ?? 'user';
    $nama = $_SESSION['nama'] ?? 'User';

    // Tentukan URL dashboard sesuai role
    $dashboardUrl = '/upa/user/profil.php';
    if ($role === 'admin')   $dashboardUrl = '/upa/admin/index.php';
    if ($role === 'manager') $dashboardUrl = '/upa/manager/dashboard.php';

    // Kirim respons JSON: user sudah login beserta data-nya
    echo json_encode([
        'loggedIn'     => true,
        'role'         => $role,
        'nama'         => $nama,
        'dashboardUrl' => $dashboardUrl
    ]);
} else {
    // Kirim respons JSON: user belum login
    echo json_encode(['loggedIn' => false]);
}
