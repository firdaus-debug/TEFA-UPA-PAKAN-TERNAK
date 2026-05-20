<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

function isAdmin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}


function isManager()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'manager';
}

function isUser()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'user';
}


function requireLogin()
{
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}


function requireAdmin()
{
    if (!isLoggedIn() || !isAdmin()) {
        header('Location: /login.php');
        exit;
    }
}

function requireManager()
{
    if (!isLoggedIn() || !isManager()) {
        header('Location: /login.php');
        exit;
    }
}

function requireUser()
{
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}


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

function formatRupiah($angka)
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function generateKodeTransaksi()
{
    return 'TRX-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
}

function uploadFile($file, $folder = 'uploads')
{
    $targetDir = __DIR__ . '/../' . $folder . '/';

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed)) {
        return ['success' => false, 'message' => 'Format file tidak didukung'];
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'message' => 'Ukuran file maksimal 5MB'];
    }

    $newName    = uniqid() . '_' . time() . '.' . $ext;
    $targetPath = $targetDir . $newName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $folder . '/' . $newName];
    }

    return ['success' => false, 'message' => 'Gagal mengupload file'];
}
