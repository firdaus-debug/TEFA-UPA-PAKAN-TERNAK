<?php
// Load koneksi database, fungsi auth, dan class User
require_once 'config/database.php';
require_once 'config/auth.php';
require_once 'config/User.php';

// Jika sudah login, langsung redirect ke dashboard sesuai role
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: /upa/admin/index.php');
    } elseif (isManager()) {
        header('Location: /upa/manager/dashboard.php');
    } else {
        header('Location: /upa/user/index.php');
    }
    exit;
}

$error = ''; // Variabel untuk menampung pesan error login

// Proses form login saat tombol submit ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validasi: email dan password tidak boleh kosong
    if (empty($email) || empty($password)) {
        $error = 'Email dan password harus diisi';
    } else {
        $userModel = new User($pdo); // Buat objek User dengan koneksi database
        $user = $userModel->findByEmail($email); // Cari user di database berdasarkan email

        // Cek apakah user ditemukan dan password cocok
        if ($user && $userModel->verifyPassword($password, $user['password'])) {
            // Simpan data user ke sesi
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];

            // Catat aktivitas login ke database
            try {
                $ip        = $_SERVER['REMOTE_ADDR'] ?? '';       // IP address user
                $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';   // Info browser user
                $userModel->recordLogin($user['id'], $ip, $userAgent);
            } catch (Exception $e) {
                // Tabel mungkin belum ada, biarkan login tetap berjalan
            }

            // Redirect ke dashboard sesuai role user
            if ($user['role'] === 'admin') {
                header('Location: /upa/admin/index.php');
            } elseif ($user['role'] === 'manager') {
                header('Location: /upa/manager/dashboard.php');
            } else {
                header('Location: /upa/user/index.php');
            }
            exit;
        } else {
            $error = 'Email atau password salah'; // Login gagal
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - TEFA Pakan Ternak</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #064e47 0%, #0c8a7c 40%, #2fb5a0 100%);
            padding: 20px;
            opacity: 0;
            animation: fadeInPage 0.4s ease forwards;
        }
        @keyframes fadeInPage {
            to { opacity: 1; }
        }
        .login-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            max-width: 900px;
            width: 100%;
            background: #fff;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 80px rgba(0,0,0,0.3);
        }
        .login-banner {
            background: linear-gradient(135deg, #043a35 0%, #096f64 50%, #0e9f8e 100%);
            padding: 60px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            color: #fff;
            position: relative;
            overflow: hidden;
        }
        .login-banner::before {
            content: '';
            position: absolute;
            top: -50%; right: -50%;
            width: 200%; height: 200%;
            background: radial-gradient(ellipse, rgba(255,255,255,0.06) 0%, transparent 60%);
        }
        .login-banner > * { position: relative; z-index: 2; }
        .banner-icon {
            width: 90px; height: 90px;
            background: rgba(255,255,255,0.12);
            border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 28px;
            backdrop-filter: blur(10px);
            padding: 8px;
        }
        .banner-icon img {
            width: 100%; height: 100%;
            object-fit: contain;
        }
        .banner-title {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 14px;
            line-height: 1.2;
        }
        .banner-title span { color: #ffd97d; }
        .banner-desc { font-size: 0.95rem; opacity: 0.8; line-height: 1.7; }
        .banner-features { margin-top: 30px; display: flex; flex-direction: column; gap: 12px; }
        .banner-features div {
            display: flex; align-items: center; gap: 10px;
            font-size: 0.88rem; opacity: 0.85;
        }
        .banner-features i { color: #5cceb8; }
        .login-form-section { padding: 60px 48px; display: flex; flex-direction: column; justify-content: center; }
        .form-header { margin-bottom: 32px; }
        .form-header h2 { font-size: 1.6rem; font-weight: 700; color: #1d2b31; margin-bottom: 8px; }
        .form-header p { font-size: 0.9rem; color: #657d86; }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #344148;
            margin-bottom: 8px;
        }
        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-wrapper i {
            position: absolute; left: 16px;
            color: #8fa1a9; font-size: 1rem;
        }
        .input-wrapper input {
            width: 100%;
            padding: 14px 16px 14px 46px;
            border: 2px solid #dde4e6;
            border-radius: 12px;
            font-family: 'Inter', sans-serif;
            font-size: 0.92rem;
            transition: all 0.3s ease;
            outline: none;
        }
        .input-wrapper input:focus {
            border-color: #0e9f8e;
            box-shadow: 0 0 0 3px rgba(14,159,142,0.12);
        }
        .password-toggle {
            position: absolute; right: 16px;
            background: none; border: none;
            color: #8fa1a9; cursor: pointer;
            font-size: 1rem;
        }
        .btn-login {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #0e9f8e, #2bb89e, #5cceb8);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(14,159,142,0.4);
        }
        .error-msg {
            background: #fee2e2;
            color: #dc2626;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.85rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .demo-info {
            margin-top: 24px;
            padding: 16px;
            background: #f0fdf4;
            border-radius: 12px;
            border: 1px solid #bbf7d0;
        }
        .demo-info h4 { font-size: 0.82rem; font-weight: 700; color: #166534; margin-bottom: 8px; }
        .demo-info p { font-size: 0.78rem; color: #15803d; line-height: 1.6; }
        .demo-info code {
            background: #dcfce7; padding: 2px 6px;
            border-radius: 4px; font-size: 0.76rem;
        }
        .register-link {
            margin-top: 20px;
            text-align: center;
            font-size: 0.88rem;
            color: #657d86;
        }
        .register-link a { color: #0e9f8e; font-weight: 600; }
        .register-link a:hover { text-decoration: underline; }
        @media (max-width: 768px) {
            .login-wrapper { grid-template-columns: 1fr; max-width: 480px; }
            .login-banner { display: none; }
            .login-form-section { padding: 36px 24px; }
            .form-header h2 { font-size: 1.3rem; }
            .btn-login { padding: 13px; font-size: 0.95rem; }
        }
        @media (max-width: 480px) {
            body { padding: 12px; }
            .login-form-section { padding: 28px 18px; }
            .input-wrapper input { padding: 12px 14px 12px 42px; font-size: 0.88rem; }
            .demo-info { padding: 12px; }
            .demo-info p { font-size: 0.72rem; }
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-banner">
            <div class="banner-icon"><img src="/upa/images/UPA LOGO.png"alt="LOGO UPA"></div>
            <h1 class="banner-title">TEFA <span>Pakan Ternak</span></h1>
            <p class="banner-desc">Sistem Informasi Teaching Factory Pakan Ternak Politeknik Negeri Jember</p>
            <div class="banner-features">
                <div><i class="fas fa-check-circle"></i> Manajemen produk & stok real-time</div>
                <div><i class="fas fa-check-circle"></i> Pemesanan online via WhatsApp</div>
                <div><i class="fas fa-check-circle"></i> Dashboard admin lengkap</div>
                <div><i class="fas fa-check-circle"></i> Laporan operasional digital</div>
            </div>
        </div>
        <div class="login-form-section">                                   
            <div class="form-header">
                <h2>Selamat Datang 👋</h2>
                <p>Masuk ke akun Anda untuk melanjutkan</p>
            </div>
            <?php if ($error): ?>
            <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" placeholder="Masukkan email Anda" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword()"><i class="fas fa-eye"></i></button>
                    </div>
                </div>
                <button type="submit" class="btn-login">
                    <span>Masuk</span> <i class="fas fa-arrow-right"></i>
                </button>
            </form>
            <div class="register-link">
                Belum punya akun? <a href="register.php">Daftar di sini</a>
            </div>
            <div class="demo-info">
                <h4><i class="fas fa-info-circle"></i> Demo Account</h4>
                <p>
                    Admin: <code>admin@tefa.ac.id</code> / <code>password</code><br>
                    Manager: <code>manager@tefa.ac.id</code> / <code>password</code><br>
                    User: <code>user@tefa.ac.id</code> / <code>password</code>
                </p>
            </div>
        </div>
    </div>
    <script>
    // Toggle tampilkan/sembunyikan password saat ikon mata diklik
    function togglePassword() {
        var p = document.getElementById('password');
        var i = document.querySelector('.password-toggle i');
        if (p.type === 'password') {
            p.type = 'text';                     // Tampilkan password
            i.className = 'fas fa-eye-slash';    // Ganti ikon jadi mata dicoret
        } else {
            p.type = 'password';                 // Sembunyikan password
            i.className = 'fas fa-eye';          // Kembalikan ikon mata
        }
    }
    </script>
</body>
</html>
