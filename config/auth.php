<?php
// Mulai sesi jika belum aktif (sesi digunakan untuk menyimpan data login user)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah user sudah login (ada session user_id)
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

// Cek apakah role user adalah 'admin'
function isAdmin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Cek apakah role user adalah 'manager'
function isManager()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'manager';
}

// Cek apakah role user adalah 'user' (pelanggan)
function isUser()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'user';
}

// Wajibkan login — redirect ke halaman login jika belum login
function requireLogin()
{
    if (!isLoggedIn()) {
        header('Location: /upa/login.php');
        exit;
    }
}

// Wajibkan login sebagai admin — redirect jika bukan admin
function requireAdmin()
{
    if (!isLoggedIn() || !isAdmin()) {
        header('Location: /upa/login.php');
        exit;
    }
}

// Wajibkan login sebagai manager — redirect jika bukan manager
function requireManager()
{
    if (!isLoggedIn() || !isManager()) {
        header('Location: /upa/login.php');
        exit;
    }
}

// Wajibkan login sebagai user biasa — redirect jika belum login
function requireUser()
{
    if (!isLoggedIn()) {
        header('Location: /upa/login.php');
        exit;
    }
}

// Ambil data user yang sedang login dari session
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

// Format angka menjadi format rupiah (contoh: 50000 → Rp 50.000)
function formatRupiah($angka)
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Generate kode transaksi unik (contoh: TRX-20260101-AB12C)
function generateKodeTransaksi()
{
    return 'TRX-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
}

// Upload file gambar ke folder tertentu
function uploadFile($file, $folder = 'uploads')
{
    // Tentukan path folder tujuan upload
    $targetDir = __DIR__ . '/../' . $folder . '/';

    // Buat folder jika belum ada
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    // Ambil ekstensi file
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    // Hanya izinkan format gambar tertentu
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed)) {
        return ['success' => false, 'message' => 'Format file tidak didukung'];
    }

    // Batasi ukuran file maksimal 5MB
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'message' => 'Ukuran file maksimal 5MB'];
    }

    // Buat nama file baru yang unik agar tidak bentrok
    $newName    = uniqid() . '_' . time() . '.' . $ext;
    $targetPath = $targetDir . $newName;

    // Pindahkan file dari temporary upload ke folder tujuan
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $folder . '/' . $newName];
    }

    return ['success' => false, 'message' => 'Gagal mengupload file'];
}
