<?php
// Mulai sesi kalau belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah user sudah login berdasarkan session
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

// Cek apakah user punya role admin
function isAdmin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Cek apakah user punya role manager
function isManager()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'manager';
}

// Cek apakah user punya role user biasa
function isUser()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'user';
}

// Paksa user untuk login dulu sebelum bisa akses halaman
function requireLogin()
{
    if (!isLoggedIn()) {
        header('Location: /upa/login.php');
        exit;
    }
}

// Paksa akses khusus admin, selain itu langsung redirect ke login
function requireAdmin()
{
    if (!isLoggedIn() || !isAdmin()) {
        header('Location: /upa/login.php');
        exit;
    }
}

// Paksa akses khusus manager, selain itu redirect ke login
function requireManager()
{
    if (!isLoggedIn() || !isManager()) {
        header('Location: /upa/login.php');
        exit;
    }
}

// Paksa user untuk login dulu, dipakai di halaman-halaman user
function requireUser()
{
    if (!isLoggedIn()) {
        header('Location: /upa/login.php');
        exit;
    }
}

// Ambil data user yang lagi login dari session
function getUserData()
{
    if (isLoggedIn()) {
        return [
            'id'    => $_SESSION['user_id'],
            'nama'  => $_SESSION['nama'],
            'email' => $_SESSION['email'],
            'role'  => $_SESSION['role']
        ];
    }
    return null;
}

// Format angka ke rupiah, contoh: 50000 jadi Rp 50.000
function formatRupiah($angka)
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Buat kode transaksi unik berdasarkan tanggal sekarang
function generateKodeTransaksi()
{
    return 'TRX-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
}

// Upload foto ke folder tertentu, kembalikan path file atau pesan error
function uploadFile($file, $folder = 'uploads')
{
    $targetDir = __DIR__ . '/../' . $folder . '/';

    // Buat folder tujuan kalau belum ada
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    // Cek apakah format file diizinkan
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed)) {
        return ['success' => false, 'message' => 'Format file tidak didukung'];
    }

    // Tolak file yang ukurannya lebih dari 5MB
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'message' => 'Ukuran file maksimal 5MB'];
    }

    // Pakai nama file acak supaya tidak bentrok dengan file lain
    $newName    = uniqid() . '_' . time() . '.' . $ext;
    $targetPath = $targetDir . $newName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $folder . '/' . $newName];
    }

    return ['success' => false, 'message' => 'Gagal mengupload file'];
}
