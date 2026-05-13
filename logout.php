<?php
// Hapus semua data sesi (logout user)
require_once 'config/auth.php';
session_destroy();

// Redirect ke halaman login setelah logout
header('Location: /upa/login.php');
exit;
