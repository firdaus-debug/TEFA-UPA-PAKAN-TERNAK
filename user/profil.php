<?php
require_once '../config/database.php';
/** @var PDO $pdo */
require_once '../config/auth.php';

requireUser();
$activePage = 'profil';
$userData = getUserData();
$userId = $userData['id'];

// Ambil data lengkap user dari database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Ambil 10 riwayat transaksi terakhir milik user ini
$stmtTx = $pdo->prepare("
    SELECT t.*, COUNT(dt.id) as jml_item
    FROM transaksi t
    LEFT JOIN detail_transaksi dt ON dt.id_transaksi = t.id
    WHERE t.id_user = ?
    GROUP BY t.id
    ORDER BY t.created_at DESC
    LIMIT 10
");
$stmtTx->execute([$userId]);
$transaksi = $stmtTx->fetchAll();

$msg = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);

// Proses update profil termasuk upload foto baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_profil') {
        $nama    = trim($_POST['nama'] ?? '');
        $telepon = trim($_POST['telepon'] ?? '');
        $alamat  = trim($_POST['alamat'] ?? '');
        $foto    = $user['foto'] ?? '';

        // Upload foto kalau ada file yang dikirim
        if (!empty($_FILES['foto_profil']['name'])) {
            $uploadResult = uploadFile($_FILES['foto_profil'], 'uploads/profil');
            if ($uploadResult['success']) {
                // Hapus foto lama kalau masih ada
                if ($foto && file_exists($_SERVER['DOCUMENT_ROOT'] . '/upa/' . $foto)) {
                    @unlink($_SERVER['DOCUMENT_ROOT'] . '/upa/' . $foto);
                }
                $foto = $uploadResult['filename'];
            } else {
                $_SESSION['msg'] = ['type' => 'error', 'text' => 'Gagal upload foto: ' . $uploadResult['message']];
                header('Location: profil.php#edit');
                exit;
            }
        }

        if ($nama) {
            $pdo->prepare("UPDATE users SET nama=?, telepon=?, alamat=?, foto=? WHERE id=?")
                ->execute([$nama, $telepon, $alamat, $foto, $userId]);
            $_SESSION['nama'] = $nama;
            $_SESSION['msg']  = ['type' => 'success', 'text' => 'Profil berhasil diperbarui!'];
        }
        header('Location: profil.php#edit');
        exit;
    }
}

// Buat URL foto profil kalau file-nya ada
$fotoUrl = '';
if (!empty($user['foto'])) {
    $fotoPath = $_SERVER['DOCUMENT_ROOT'] . '/upa/' . $user['foto'];
    if (file_exists($fotoPath)) {
        $fotoUrl = '/upa/' . $user['foto'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - TEFA Pakan Ternak</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="/upa/style.css">
    <style>
        .profil-section { padding: 100px 0 60px; background: #f4f7f6; min-height: 100vh; }
        .profil-grid { display: grid; grid-template-columns: 300px 1fr; gap: 28px; align-items: start; }
        @media(max-width:900px) { .profil-grid { grid-template-columns: 1fr; } }

        .pcard { background: #fff; border-radius: 20px; box-shadow: 0 4px 24px rgba(0,0,0,0.07); overflow: hidden; }

        /* Avatar sidebar */
        .pcard-avatar {
            background: linear-gradient(135deg, #0e9f8e, #2bb89e);
            padding: 36px 24px; text-align: center; color: white;
        }
        .avatar-circle {
            width: 90px; height: 90px; border-radius: 50%;
            background: rgba(255,255,255,0.25);
            display: flex; align-items: center; justify-content: center;
            font-size: 2.4rem; font-weight: 700;
            margin: 0 auto 14px;
            border: 3px solid rgba(255,255,255,0.5); color: white;
            overflow: hidden;
        }
        .avatar-circle img { width: 100%; height: 100%; object-fit: cover; }
        .pcard-avatar h3 { font-size: 1.1rem; font-weight: 700; margin: 0 0 4px; }
        .pcard-avatar .role-badge {
            display: inline-block; background: rgba(255,255,255,0.25);
            border-radius: 999px; padding: 3px 14px; font-size: 0.78rem; margin-top: 6px;
        }
        .pcard-menu { padding: 16px; }
        .pmenu-item {
            display: flex; align-items: center; gap: 12px;
            padding: 12px 14px; border-radius: 12px; cursor: pointer;
            font-size: 0.9rem; font-weight: 500; color: #555;
            transition: all 0.25s; border: none; background: none; width: 100%; text-align: left;
        }
        .pmenu-item:hover, .pmenu-item.active {
            background: linear-gradient(135deg, rgba(14,159,142,0.12), rgba(43,184,158,0.08));
            color: #0e9f8e;
        }
        .pmenu-item i { width: 20px; text-align: center; }

        /* Main panel */
        .ppanel { display: none; }
        .ppanel.active { display: block; }
        .ppanel-header { padding: 24px 28px 0; border-bottom: 1px solid #f0f0f0; margin-bottom: 28px; }
        .ppanel-header h2 { font-size: 1.3rem; font-weight: 700; color: #1a2a2a; margin: 0 0 4px; }
        .ppanel-header p { font-size: 0.85rem; color: #888; margin: 0 0 20px; }
        .ppanel-body { padding: 0 28px 28px; }

        /* Form */
        .pform-group { margin-bottom: 18px; }
        .pform-group label { display: block; font-size: 0.82rem; font-weight: 600; color: #344148; margin-bottom: 6px; }
        .pform-input {
            width: 100%; padding: 11px 14px; border: 2px solid #e4ebec; border-radius: 12px;
            font-family: 'Inter', sans-serif; font-size: 0.9rem; outline: none;
            transition: all 0.3s; box-sizing: border-box;
        }
        .pform-input:focus { border-color: #0e9f8e; box-shadow: 0 0 0 3px rgba(14,159,142,0.12); }
        .pform-input[readonly] { background: #f8fafb; color: #888; }

        .pbtn {
            padding: 11px 26px; border-radius: 12px; font-family: 'Inter', sans-serif;
            font-size: 0.9rem; font-weight: 600; cursor: pointer; border: none; transition: all 0.3s;
        }
        .pbtn-primary { background: linear-gradient(135deg, #0e9f8e, #2bb89e); color: white; }
        .pbtn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(14,159,142,0.35); }

        /* Alert */
        .palert {
            padding: 13px 16px; border-radius: 12px; font-size: 0.875rem;
            display: flex; align-items: center; gap: 10px; margin-bottom: 22px;
        }
        .palert-success { background: #d1fae5; color: #065f46; }
        .palert-error { background: #fee2e2; color: #991b1b; }

        /* Stat cards */
        .stat-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 26px; }
        @media(max-width:600px) { .stat-grid { grid-template-columns: 1fr 1fr; } }
        .stat-card {
            background: linear-gradient(135deg, rgba(14,159,142,0.08), rgba(43,184,158,0.05));
            border: 1px solid rgba(14,159,142,0.15); border-radius: 14px; padding: 16px; text-align: center;
        }
        .stat-num { font-size: 1.6rem; font-weight: 800; color: #0e9f8e; }
        .stat-lbl { font-size: 0.75rem; color: #666; margin-top: 2px; }

        /* Foto upload area */
        .foto-upload-area {
            display: flex; align-items: center; gap: 20px;
            padding: 18px; background: #f8fafb; border-radius: 14px;
            border: 2px dashed #d0e8e4; margin-bottom: 22px;
        }
        .foto-preview-wrap {
            width: 80px; height: 80px; border-radius: 50%; flex-shrink: 0;
            background: linear-gradient(135deg, #0e9f8e22, #2bb89e22);
            border: 3px solid rgba(14,159,142,0.25);
            overflow: hidden; display: flex; align-items: center; justify-content: center;
            font-size: 2rem; color: #0e9f8e; font-weight: 700;
        }
        .foto-preview-wrap img { width: 100%; height: 100%; object-fit: cover; }
        .foto-upload-info h4 { font-size: 0.9rem; font-weight: 700; color: #1a2a2a; margin: 0 0 4px; }
        .foto-upload-info p { font-size: 0.78rem; color: #888; margin: 0 0 10px; }
        .foto-upload-btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 16px; background: linear-gradient(135deg, #0e9f8e, #2bb89e);
            color: white; border-radius: 9px; font-size: 0.82rem; font-weight: 600;
            cursor: pointer; border: none; font-family: 'Inter', sans-serif;
            transition: all 0.2s;
        }
        .foto-upload-btn:hover { opacity: 0.85; }

        /* Transaksi list */
        .tx-item {
            display: flex; align-items: center; gap: 14px;
            padding: 14px 0; border-bottom: 1px solid #f2f2f2;
        }
        .tx-item:last-child { border-bottom: none; }
        .tx-icon {
            width: 42px; height: 42px; border-radius: 12px;
            background: linear-gradient(135deg, #0e9f8e22, #2bb89e22);
            display: flex; align-items: center; justify-content: center;
            color: #0e9f8e; font-size: 1.1rem; flex-shrink: 0;
        }
        .tx-info { flex: 1; }
        .tx-kode { font-weight: 700; font-size: 0.88rem; color: #1a2a2a; }
        .tx-date { font-size: 0.76rem; color: #888; margin-top: 2px; }
        .tx-right { text-align: right; }
        .tx-total { font-weight: 700; color: #0e9f8e; font-size: 0.9rem; }
        .tx-status {
            display: inline-block; padding: 2px 10px;
            border-radius: 999px; font-size: 0.72rem; font-weight: 600; margin-top: 4px;
        }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-proses  { background: #dbeafe; color: #1e40af; }
        .status-selesai { background: #d1fae5; color: #065f46; }
        .status-batal   { background: #fee2e2; color: #991b1b; }
        .tx-empty { text-align: center; padding: 40px 0; color: #aaa; }
        .tx-empty i { font-size: 3rem; margin-bottom: 12px; display: block; }

        @media(max-width:500px) {
            .tx-item { flex-direction: column; align-items: flex-start; gap: 10px; position: relative; padding: 16px 0; }
            .tx-right { text-align: left; display: flex; width: 100%; justify-content: space-between; align-items: center; }
            .tx-status { margin-top: 0; }
            .foto-upload-area { flex-direction: column; text-align: center; }
            .ppanel-header, .ppanel-body { padding: 16px; }
            .ppanel-header { padding-top: 20px; }
        }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<section class="page-header">
    <div class="page-header-overlay"></div>
    <div class="container">
        <div class="page-header-content">
            <div class="breadcrumb"><a href="/upa/user/index.php">Beranda</a> <i class="fas fa-chevron-right"></i> <span>Profil Saya</span></div>
            <h1>Profil <span>Saya</span></h1>
            <p>Kelola informasi akun dan riwayat pesanan Anda</p>
        </div>
    </div>
</section>

<section class="profil-section">
    <div class="container">
        <?php if ($msg): ?>
        <div class="palert palert-<?= $msg['type'] === 'success' ? 'success' : 'error' ?>" style="max-width:960px;margin:0 auto 20px;">
            <i class="fas fa-<?= $msg['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <?= htmlspecialchars($msg['text']) ?>
        </div>
        <?php endif; ?>

        <div class="profil-grid">
            <!-- Sidebar -->
            <div>
                <div class="pcard">
                    <div class="pcard-avatar">
                        <div class="avatar-circle">
                            <?php if ($fotoUrl): ?>
                                <img src="<?= htmlspecialchars($fotoUrl) ?>" alt="Foto Profil">
                            <?php else: ?>
                                <?= strtoupper(substr($user['nama'] ?? 'U', 0, 1)) ?>
                            <?php endif; ?>
                        </div>
                        <h3><?= htmlspecialchars($user['nama'] ?? '') ?></h3>
                        <p style="font-size:0.82rem;opacity:0.85;margin:2px 0 0;"><?= htmlspecialchars($user['email'] ?? '') ?></p>
                        <span class="role-badge"><i class="fas fa-shield-alt"></i> <?= ucfirst($user['role'] ?? 'user') ?></span>
                    </div>
                    <div class="pcard-menu">
                        <button class="pmenu-item active" id="menu-overview" onclick="switchTab('overview',this)">
                            <i class="fas fa-chart-pie"></i> Ringkasan
                        </button>
                        <button class="pmenu-item" id="menu-edit" onclick="switchTab('edit',this)">
                            <i class="fas fa-user-edit"></i> Edit Profil
                        </button>
                        <button class="pmenu-item" id="menu-riwayat" onclick="switchTab('riwayat',this)">
                            <i class="fas fa-history"></i> Riwayat Pesanan
                        </button>
                        <hr style="margin:10px 0;border:none;border-top:1px solid #f0f0f0;">
                        <a href="/upa/logout.php" class="pmenu-item" style="color:#ef4444;">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>

            <!-- Main content -->
            <div class="pcard" style="padding:0;">

                <!-- OVERVIEW -->
                <div class="ppanel active" id="tab-overview">
                    <div class="ppanel-header">
                        <h2><i class="fas fa-chart-pie" style="color:#0e9f8e"></i> Ringkasan Akun</h2>
                        <p>Informasi umum dan statistik akun Anda</p>
                    </div>
                    <div class="ppanel-body">
                        <div class="stat-grid">
                            <div class="stat-card">
                                <div class="stat-num"><?= count($transaksi) ?></div>
                                <div class="stat-lbl">Total Pesanan</div>
                            </div>
                            <div class="stat-card">
                                <?php $selesai = array_filter($transaksi, fn($t) => ($t['status'] ?? '') === 'selesai'); ?>
                                <div class="stat-num"><?= count($selesai) ?></div>
                                <div class="stat-lbl">Pesanan Selesai</div>
                            </div>
                            <div class="stat-card">
                                <?php $pending = array_filter($transaksi, fn($t) => in_array($t['status'] ?? '', ['pending','diproses','dikirim'])); ?>
                                <div class="stat-num"><?= count($pending) ?></div>
                                <div class="stat-lbl">Sedang Diproses</div>
                            </div>
                        </div>

                        <h3 style="font-size:0.95rem;font-weight:700;color:#1a2a2a;margin:0 0 14px;">
                            <i class="fas fa-info-circle" style="color:#0e9f8e"></i> Informasi Akun
                        </h3>
                        <table style="width:100%;font-size:0.87rem;border-collapse:collapse;">
                            <tr><td style="padding:9px 0;color:#888;width:40%;">Nama Lengkap</td><td style="font-weight:600;"><?= htmlspecialchars($user['nama'] ?? '-') ?></td></tr>
                            <tr><td style="padding:9px 0;color:#888;border-top:1px solid #f5f5f5;">Email</td><td style="font-weight:600;border-top:1px solid #f5f5f5;"><?= htmlspecialchars($user['email'] ?? '-') ?></td></tr>
                            <tr><td style="padding:9px 0;color:#888;border-top:1px solid #f5f5f5;">No. Telepon</td><td style="font-weight:600;border-top:1px solid #f5f5f5;"><?= htmlspecialchars($user['telepon'] ?? '-') ?></td></tr>
                            <tr><td style="padding:9px 0;color:#888;border-top:1px solid #f5f5f5;">Alamat</td><td style="font-weight:600;border-top:1px solid #f5f5f5;"><?= htmlspecialchars($user['alamat'] ?? '-') ?></td></tr>
                            <tr><td style="padding:9px 0;color:#888;border-top:1px solid #f5f5f5;">Bergabung</td><td style="font-weight:600;border-top:1px solid #f5f5f5;"><?= isset($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : '-' ?></td></tr>
                        </table>
                        <div style="margin-top:20px;">
                            <button class="pbtn pbtn-primary" onclick="switchTab('edit', document.getElementById('menu-edit'))">
                                <i class="fas fa-user-edit"></i> Edit Profil
                            </button>
                        </div>
                    </div>
                </div>

                <!-- EDIT PROFIL -->
                <div class="ppanel" id="tab-edit">
                    <div class="ppanel-header">
                        <h2><i class="fas fa-user-edit" style="color:#0e9f8e"></i> Edit Profil</h2>
                        <p>Perbarui informasi dan foto profil Anda</p>
                    </div>
                    <div class="ppanel-body">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="update_profil">

                            <!-- Foto profil upload -->
                            <div class="foto-upload-area">
                                <div class="foto-preview-wrap" id="fotoPreviewWrap">
                                    <?php if ($fotoUrl): ?>
                                        <img src="<?= htmlspecialchars($fotoUrl) ?>" alt="Foto" id="fotoPreviewImg">
                                    <?php else: ?>
                                        <span id="fotoInitial"><?= strtoupper(substr($user['nama'] ?? 'U', 0, 1)) ?></span>
                                        <img src="" alt="" id="fotoPreviewImg" style="display:none;">
                                    <?php endif; ?>
                                </div>
                                <div class="foto-upload-info">
                                    <h4>Foto Profil</h4>
                                    <p>Format: JPG, PNG, WEBP — Maks. 5MB</p>
                                    <label class="foto-upload-btn" for="foto_profil">
                                        <i class="fas fa-camera"></i> Ganti Foto
                                    </label>
                                    <input type="file" name="foto_profil" id="foto_profil" accept="image/*" style="display:none;" onchange="previewFoto(this)">
                                </div>
                            </div>

                            <div class="pform-group">
                                <label>Nama Lengkap</label>
                                <input type="text" name="nama" class="pform-input" value="<?= htmlspecialchars($user['nama'] ?? '') ?>" required>
                            </div>
                            <div class="pform-group">
                                <label>Email</label>
                                <input type="text" class="pform-input" value="<?= htmlspecialchars($user['email'] ?? '') ?>" readonly>
                                <small style="color:#aaa;font-size:0.76rem;">Email tidak dapat diubah</small>
                            </div>
                            <div class="pform-group">
                                <label>No. WhatsApp / Telepon</label>
                                <input type="text" name="telepon" class="pform-input" value="<?= htmlspecialchars($user['telepon'] ?? '') ?>" placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="pform-group">
                                <label>Alamat</label>
                                <textarea name="alamat" class="pform-input" rows="3" placeholder="Alamat lengkap Anda"><?= htmlspecialchars($user['alamat'] ?? '') ?></textarea>
                            </div>
                            <button type="submit" class="pbtn pbtn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
                        </form>
                    </div>
                </div>

                <!-- RIWAYAT PESANAN -->
                <div class="ppanel" id="tab-riwayat">
                    <div class="ppanel-header">
                        <h2><i class="fas fa-history" style="color:#0e9f8e"></i> Riwayat Pesanan</h2>
                        <p>10 pesanan terakhir Anda</p>
                    </div>
                    <div class="ppanel-body">
                        <?php if (empty($transaksi)): ?>
                        <div class="tx-empty">
                            <i class="fas fa-box-open"></i>
                            <p>Belum ada pesanan</p>
                            <a href="/upa/user/keranjang.php" class="pbtn pbtn-primary" style="display:inline-flex;align-items:center;gap:8px;margin-top:10px;text-decoration:none;">
                                <i class="fas fa-shopping-cart"></i> Mulai Belanja
                            </a>
                        </div>
                        <?php else: ?>
                        <?php foreach ($transaksi as $tx): ?>
                        <div class="tx-item">
                            <div class="tx-icon"><i class="fas fa-shopping-bag"></i></div>
                            <div class="tx-info">
                                <div class="tx-kode"><?= htmlspecialchars($tx['kode_transaksi'] ?? '-') ?></div>
                                <div class="tx-date">
                                    <i class="fas fa-clock"></i>
                                    <?= isset($tx['created_at']) ? date('d M Y, H:i', strtotime($tx['created_at'])) : '-' ?>
                                    &bull; <?= $tx['jml_item'] ?> produk
                                </div>
                            </div>
                            <div class="tx-right">
                                <div class="tx-total"><?= formatRupiah($tx['total_harga'] ?? 0) ?></div>
                                <?php
                                $st = $tx['status'] ?? 'pending';
                                $stClass = match($st) { 'selesai' => 'status-selesai', 'diproses' => 'status-proses', 'dikirim' => 'status-proses', 'dibatalkan' => 'status-batal', default => 'status-pending' };
                                $stLabel = match($st) { 'selesai' => 'Selesai', 'diproses' => 'Diproses', 'dikirim' => 'Dikirim', 'dibatalkan' => 'Dibatalkan', default => 'Pending' };
                                ?>
                                <span class="tx-status <?= $stClass ?>"><?= $stLabel ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div><!-- end main pcard -->
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
<script src="/upa/script.js"></script>
<script>
function switchTab(tab, btn) {
    document.querySelectorAll('.ppanel').forEach(function(p) { p.classList.remove('active'); });
    document.querySelectorAll('.pmenu-item').forEach(function(b) { b.classList.remove('active'); });
    var panel = document.getElementById('tab-' + tab);
    if (panel) panel.classList.add('active');
    if (btn) btn.classList.add('active');
}

// Foto preview sebelum upload
function previewFoto(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var img = document.getElementById('fotoPreviewImg');
            var initial = document.getElementById('fotoInitial');
            img.src = e.target.result;
            img.style.display = 'block';
            if (initial) initial.style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Auto-open tab dari URL hash
(function() {
    var hash = window.location.hash.replace('#', '');
    var validTabs = ['overview', 'edit', 'riwayat'];
    if (validTabs.includes(hash)) {
        var menuBtn = document.getElementById('menu-' + hash);
        switchTab(hash, menuBtn);
    }
})();
</script>
</body>
</html>
