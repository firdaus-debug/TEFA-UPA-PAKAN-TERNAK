<?php
require_once 'config/database.php';
require_once 'config/auth.php';
require_once 'config/User.php';

/** @var PDO $pdo */

// Jika sudah login, redirect ke dashboard masing-masing
if (isLoggedIn()) {
    if (isAdmin()) header('Location: /upa/admin/index.php');
    elseif (isManager()) header('Location: /upa/manager/dashboard.php');
    else header('Location: /upa/user/index.php');
    exit;
}

$error   = '';
$success = '';

// Proses form registrasi saat submit — HANYA sebagai User
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama       = trim($_POST['nama'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';
    $telepon    = trim($_POST['telepon'] ?? '');
    $role       = 'user'; // Registrasi publik HANYA sebagai user

    if (empty($nama) || empty($email) || empty($password)) {
        $error = 'Nama, email, dan password wajib diisi';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter';
    } else {
        $userModel = new User($pdo);
        if ($userModel->emailExists($email)) {
            $error = 'Email sudah terdaftar. Gunakan email lain atau silakan login.';
        } else {
            $newId = $userModel->create($nama, $email, $password, $role, $telepon);
            if ($newId) {
                $success = 'Registrasi berhasil! Silakan login.';
            } else {
                $error = 'Terjadi kesalahan, coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - TEFA Pakan Ternak</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, #064e47 0%, #0c8a7c 40%, #2fb5a0 100%);
            padding: 20px;
        }
        .register-wrapper {
            display: grid;
            grid-template-columns: 1fr 1.4fr;
            max-width: 920px; width: 100%;
            background: #fff;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 80px rgba(0,0,0,0.3);
        }
        /* ── Banner (left) ── */
        .register-banner {
            background: linear-gradient(135deg, #043a35 0%, #096f64 50%, #0e9f8e 100%);
            padding: 50px 36px;
            display: flex; flex-direction: column; justify-content: center;
            color: #fff; position: relative; overflow: hidden;
        }
        .register-banner::before {
            content:''; position:absolute; top:-50%; right:-50%;
            width:200%; height:200%;
            background: radial-gradient(ellipse, rgba(255,255,255,0.06) 0%, transparent 60%);
        }
        .register-banner > * { position: relative; z-index: 2; }
        .banner-icon {
            width: 70px; height: 70px;
            background: rgba(255,255,255,0.12);
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 22px; backdrop-filter: blur(10px); padding: 8px;
        }
        .banner-icon img { width: 100%; height: 100%; object-fit: contain; }
        .banner-title { font-family: 'Playfair Display', serif; font-size: 1.7rem; font-weight: 800; margin-bottom: 12px; }
        .banner-title span { color: #ffd97d; }
        .banner-desc { font-size: 0.88rem; opacity: 0.8; line-height: 1.7; margin-bottom: 28px; }

        /* Info cards di banner */
        .info-cards { display: flex; flex-direction: column; gap: 10px; }
        .info-card {
            background: rgba(255,255,255,0.1);
            border-radius: 10px; padding: 12px 14px;
            display: flex; align-items: flex-start; gap: 10px;
            font-size: 0.82rem;
            border: 1px solid rgba(255,255,255,0.15);
        }
        .info-card-icon {
            width: 32px; height: 32px; background: rgba(255,255,255,0.15);
            border-radius: 8px; display: flex; align-items: center; justify-content: center;
            font-size: 0.9rem; flex-shrink: 0;
        }
        .info-card-text strong { display: block; margin-bottom: 2px; }
        .info-card-text span { opacity: 0.7; font-size: 0.75rem; line-height: 1.4; }
        .info-card.highlight { background: rgba(255,215,100,0.15); border-color: rgba(255,215,100,0.35); }

        /* ── Form (right) ── */
        .register-form-section { padding: 44px 40px; overflow-y: auto; max-height: 90vh; }
        .form-header { margin-bottom: 24px; }
        .form-header h2 { font-size: 1.5rem; font-weight: 700; color: #1d2b31; margin-bottom: 6px; }
        .form-header p { font-size: 0.88rem; color: #657d86; }

        /* Form groups */
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.82rem; font-weight: 600; color: #344148; margin-bottom: 6px; }
        .input-wrapper { position: relative; }
        .input-wrapper i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #8fa1a9; font-size: 0.95rem; }
        .input-wrapper input {
            width: 100%; padding: 12px 14px 12px 42px;
            border: 2px solid #dde4e6; border-radius: 10px;
            font-family: 'Inter', sans-serif; font-size: 0.88rem;
            outline: none; transition: all 0.3s ease; color: #1d2b31;
        }
        .input-wrapper input:focus { border-color: #0e9f8e; box-shadow: 0 0 0 3px rgba(14,159,142,0.12); }

        /* Info box cara jadi admin/manager */
        .admin-info-box {
            background: linear-gradient(135deg, #f0fdf4, #dcfce7);
            border: 1.5px solid #86efac;
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 18px;
            font-size: 0.82rem;
            color: #166534;
            line-height: 1.6;
        }
        .admin-info-box .info-title {
            display: flex; align-items: center; gap: 7px;
            font-weight: 700; font-size: 0.83rem; margin-bottom: 6px;
            color: #15803d;
        }
        .admin-info-box ul { padding-left: 18px; margin: 0; }
        .admin-info-box ul li { margin-bottom: 3px; }
        .admin-info-box strong { color: #15803d; }

        /* Buttons */
        .btn-register {
            width: 100%; padding: 14px;
            background: linear-gradient(135deg, #0e9f8e, #059669);
            color: #fff; border: none; border-radius: 12px;
            font-family: 'Inter', sans-serif; font-size: 1rem; font-weight: 700;
            cursor: pointer; transition: all 0.3s; display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-register:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(14,159,142,0.4); }

        .error-msg { background: #fee2e2; color: #dc2626; padding: 12px; border-radius: 10px; font-size: 0.82rem; margin-bottom: 14px; display: flex; align-items: center; gap: 8px; }
        .success-msg { background: #d1fae5; color: #059669; padding: 14px 16px; border-radius: 10px; font-size: 0.85rem; margin-bottom: 14px; display: flex; align-items: flex-start; gap: 10px; line-height: 1.6; }
        .success-msg i { flex-shrink: 0; margin-top: 2px; font-size: 1.1rem; }
        .login-link { margin-top: 18px; text-align: center; font-size: 0.85rem; color: #657d86; }
        .login-link a { color: #0e9f8e; font-weight: 600; }
        .login-link a:hover { text-decoration: underline; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .divider { border: none; border-top: 1px solid #e8edf2; margin: 16px 0; }

        @media (max-width: 768px) {
            .register-wrapper { grid-template-columns: 1fr; }
            .register-banner { display: none; }
            .register-form-section { padding: 28px 20px; }
            .form-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="register-wrapper">
        <!-- Banner kiri -->
        <div class="register-banner">
            <div class="banner-icon">
                <img src="/upa/images/UPA LOGO.png" alt="Logo UPA" onerror="this.style.display='none'">
            </div>
            <h1 class="banner-title">Daftar ke <span>TEFA</span></h1>
            <p class="banner-desc">Buat akun untuk mengakses layanan TEFA Pakan Ternak Politeknik Negeri Jember</p>

            <div class="info-cards">
                <div class="info-card">
                    <div class="info-card-icon"><i class="fas fa-user" style="color:#a7f3d0"></i></div>
                    <div class="info-card-text">
                        <strong>Akun User</strong>
                        <span>Daftar di sini untuk akses katalog, pemesanan produk &amp; layanan</span>
                    </div>
                </div>
                <div class="info-card highlight">
                    <div class="info-card-icon"><i class="fas fa-user-shield" style="color:#fbbf24"></i></div>
                    <div class="info-card-text">
                        <strong>Akun Admin / Manager</strong>
                        <span>Role ditentukan oleh Admin. Daftar sebagai User dulu, lalu minta Admin untuk mengubah role kamu.</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form kanan -->
        <div class="register-form-section">
            <div class="form-header">
                <h2><i class="fas fa-user-plus" style="color:#0e9f8e;margin-right:8px;font-size:1.2rem"></i>Daftar Akun Baru</h2>
                <p>Isi data di bawah untuk membuat akun sebagai <strong>User</strong></p>
            </div>

            <?php if ($error): ?>
            <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
            <div class="success-msg">
                <i class="fas fa-check-circle"></i>
                <span>
                    <?= htmlspecialchars($success) ?><br>
                    <a href="login.php" style="color:#059669;font-weight:700;display:inline-flex;align-items:center;gap:5px;margin-top:6px">
                        <i class="fas fa-sign-in-alt"></i> Login sekarang →
                    </a>
                </span>
            </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Nama Lengkap *</label>
                        <div class="input-wrapper">
                            <i class="fas fa-user"></i>
                            <input type="text" name="nama" placeholder="Nama lengkap" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>No. Telepon</label>
                        <div class="input-wrapper">
                            <i class="fas fa-phone"></i>
                            <input type="text" name="telepon" placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($_POST['telepon'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Email *</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" placeholder="email@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Password *</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="password" placeholder="Minimal 6 karakter" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Konfirmasi Password *</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="konfirmasi_password" placeholder="Ulangi password" required>
                        </div>
                    </div>
                </div>

                <hr class="divider">

                <!-- Info cara jadi admin/manager -->
                <div class="admin-info-box">
                    <div class="info-title"><i class="fas fa-info-circle"></i> Mau jadi Admin atau Manager?</div>
                    <ul>
                        <li>Daftar dulu di sini sebagai <strong>User biasa</strong></li>
                        <li>Hubungi <strong>Admin</strong> sistem untuk meminta perubahan role</li>
                        <li>Admin akan mengubah role kamu melalui panel <strong>Manajemen Users</strong></li>
                    </ul>
                </div>

                <button type="submit" class="btn-register">
                    <i class="fas fa-user-plus"></i> Daftar sebagai User
                </button>
            </form>

            <div class="login-link">Sudah punya akun? <a href="login.php">Masuk di sini</a></div>
        </div>
    </div>
</body>
</html>
