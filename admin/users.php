<?php
// Load database, auth, dan class User
require_once '../config/database.php';
require_once '../config/auth.php';
require_once '../config/User.php';
requireAdmin(); // Hanya admin yang boleh akses

/** @var PDO $pdo */
$user      = getUserData(); // Data admin yang sedang login
$page      = 'users';       // Penanda menu aktif di sidebar
$msg       = $_SESSION['msg'] ?? null; // Pesan notifikasi
unset($_SESSION['msg']);

$userModel = new User($pdo); // Inisialisasi model User
$action    = $_GET['action'] ?? 'list'; // Aksi yang dilakukan

// ── Handle: Hapus User ────────────────────────────────────────────
// Tidak boleh hapus diri sendiri (id user login = id target)
if ($action === 'hapus' && !empty($_GET['id']) && (int)$_GET['id'] !== $user['id']) {
    $targetId = (int)$_GET['id'];
    $target   = $userModel->findById($targetId); // Cari user yang mau dihapus
    if ($target) {
        $userModel->delete($targetId); // Hapus dari database
        $_SESSION['msg'] = ['type' => 'success', 'text' => "User '{$target['nama']}' berhasil dihapus"];
    }
    header('Location: users.php');
    exit;
}

// ── Handle: Ubah Role ─────────────────────────────────────────────
// Admin bisa mengubah role user lain (kecuali dirinya sendiri)
if ($action === 'ubah-role' && !empty($_GET['id']) && !empty($_GET['role']) && (int)$_GET['id'] !== $user['id']) {
    $targetId = (int)$_GET['id'];
    $newRole  = $_GET['role'];
    if (in_array($newRole, ['user', 'admin', 'manager'])) {
        $userModel->update($targetId, ['role' => $newRole]); // Update role di database
        $_SESSION['msg'] = ['type' => 'success', 'text' => "Role berhasil diubah ke " . ucfirst($newRole)];
    }
    header('Location: users.php');
    exit;
}

// ── Ambil data lengkap ────────────────────────────────────────────
// Coba ambil data user beserta info login terakhir dari tabel login_activity
try {
    $list = $pdo->query("
        SELECT u.*,
               la.last_login_time,
               la.login_count
        FROM users u
        LEFT JOIN (
            SELECT user_id,
                   MAX(created_at) AS last_login_time, -- Waktu login terakhir
                   COUNT(*) AS login_count              -- Total login
            FROM login_activity
            GROUP BY user_id
        ) la ON u.id = la.user_id
        ORDER BY u.role ASC, u.created_at DESC
    ")->fetchAll();
} catch (Exception $e) {
    // Fallback jika tabel login_activity belum ada
    $list = $userModel->getAll();
    foreach ($list as &$u) {
        $u['last_login_time'] = $u['last_login'] ?? null;
        $u['login_count']     = null;
    }
}

// ── Statistik ringkasan ───────────────────────────────────────────
$totalUsers   = count($list); // Total semua user
$countAdmin   = count(array_filter($list, fn($u) => $u['role'] === 'admin'));
$countManager = count(array_filter($list, fn($u) => $u['role'] === 'manager'));
$countUser    = count(array_filter($list, fn($u) => $u['role'] === 'user'));

// Ambil 10 aktivitas login terbaru untuk panel samping
try {
    $recentLogins = $pdo->query("
        SELECT la.*, u.nama, u.email, u.role
        FROM login_activity la
        JOIN users u ON la.user_id = u.id
        ORDER BY la.created_at DESC
        LIMIT 10
    ")->fetchAll();
} catch (Exception $e) {
    $recentLogins = []; // Kosong jika tabel belum ada
}

// Filter tampilan berdasarkan role yang dipilih
$filterRole = $_GET['filter'] ?? '';
if ($filterRole && in_array($filterRole, ['admin', 'manager', 'user'])) {
    $list = array_filter($list, fn($u) => $u['role'] === $filterRole);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Users - Admin TEFA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="admin-style.css">
    <style>
    /* ── Stats row ── */
    .user-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:22px; }
    .user-stat-card {
        background:#fff; border-radius:14px; padding:18px 20px;
        display:flex; align-items:center; gap:14px;
        box-shadow:0 2px 12px rgba(0,0,0,0.04);
        border-left:4px solid transparent;
    }
    .user-stat-card.all     { border-color:#6366f1; }
    .user-stat-card.admins  { border-color:#ef4444; }
    .user-stat-card.managers{ border-color:#f59e0b; }
    .user-stat-card.users   { border-color:#0e9f8e; }
    .usc-icon {
        width:44px; height:44px; border-radius:12px;
        display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0;
    }
    .all .usc-icon     { background:#ede9fe; color:#6366f1; }
    .admins .usc-icon  { background:#fee2e2; color:#ef4444; }
    .managers .usc-icon{ background:#fef3c7; color:#f59e0b; }
    .users .usc-icon   { background:#d1fae5; color:#0e9f8e; }
    .usc-num  { font-size:1.6rem; font-weight:800; line-height:1; }
    .usc-label{ font-size:0.75rem; color:#8fa1a9; font-weight:600; text-transform:uppercase; margin-top:2px; }
    .all .usc-num     { color:#6366f1; }
    .admins .usc-num  { color:#ef4444; }
    .managers .usc-num{ color:#f59e0b; }
    .users .usc-num   { color:#0e9f8e; }

    /* ── Filter bar ── */
    .filter-bar { display:flex; gap:8px; margin-bottom:18px; flex-wrap:wrap; align-items:center; }
    .filter-link {
        padding:7px 16px; border-radius:8px; font-size:0.8rem; font-weight:600;
        background:#fff; border:1px solid #dde4e6; color:#657d86; transition:all 0.2s;
        text-decoration:none;
    }
    .filter-link:hover, .filter-link.active { background:#0e9f8e; color:#fff; border-color:#0e9f8e; }
    .filter-link.active-admin   { background:#ef4444; border-color:#ef4444; color:#fff; }
    .filter-link.active-manager { background:#f59e0b; border-color:#f59e0b; color:#fff; }

    /* ── Table ── */
    .role-badge {
        display:inline-flex; align-items:center; gap:5px;
        padding:4px 10px; border-radius:20px; font-size:0.73rem; font-weight:700;
    }
    .role-badge.admin   { background:#fee2e2; color:#dc2626; }
    .role-badge.manager { background:#fef3c7; color:#d97706; }
    .role-badge.user    { background:#d1fae5; color:#059669; }

    .user-avatar {
        width:34px; height:34px; border-radius:10px;
        display:inline-flex; align-items:center; justify-content:center;
        font-size:0.82rem; font-weight:700; color:#fff; flex-shrink:0;
    }
    .user-name-cell { display:flex; align-items:center; gap:10px; }

    /* ── Role change dropdown ── */
    .dropdown { position:relative; display:inline-block; }
    .dropdown-menu {
        display:none; position:absolute; right:0; top:100%; z-index:100;
        background:#fff; border-radius:10px; box-shadow:0 8px 25px rgba(0,0,0,0.12);
        border:1px solid #e8edf2; min-width:140px; padding:4px;
    }
    .dropdown:hover .dropdown-menu { display:block; }
    .dropdown-item {
        display:flex; align-items:center; gap:8px;
        padding:8px 12px; font-size:0.8rem; font-weight:500; color:#344148;
        border-radius:7px; transition:all 0.15s; text-decoration:none;
    }
    .dropdown-item:hover { background:#f0fdf4; color:#0e9f8e; }

    /* ── Recent activity ── */
    .activity-item {
        display:flex; align-items:center; gap:12px;
        padding:10px 0; border-bottom:1px solid #f0f2f5; font-size:0.82rem;
    }
    .activity-item:last-child { border-bottom:none; }
    .activity-avatar {
        width:32px; height:32px; border-radius:8px;
        display:flex; align-items:center; justify-content:center;
        font-size:0.8rem; font-weight:700; color:#fff; flex-shrink:0;
    }
    .activity-info { flex:1; }
    .activity-name  { font-weight:600; color:#1d2b31; }
    .activity-time  { color:#8fa1a9; font-size:0.75rem; margin-top:1px; }
    .activity-role  { font-size:0.7rem; }

    @media(max-width:768px) { .user-stats { grid-template-columns:1fr 1fr; } }
    @media(max-width:480px) { .user-stats { grid-template-columns:1fr; } }
    </style>
</head>
<body>
<div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    <main class="admin-main">
        <?php include 'topbar.php'; ?>
        <div class="admin-content">

            <?php if ($msg): ?>
            <div class="alert alert-<?= $msg['type'] ?>"><i class="fas fa-<?= $msg['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i> <?= htmlspecialchars($msg['text']) ?></div>
            <?php endif; ?>

            <div class="page-title">
                <h1>Manajemen Users</h1>
                <p>Monitor dan kelola semua pengguna yang terdaftar dalam sistem</p>
            </div>

            <!-- ── Stat Cards ── -->
            <div class="user-stats">
                <a href="users.php" class="user-stat-card all" style="text-decoration:none">
                    <div class="usc-icon"><i class="fas fa-users"></i></div>
                    <div><div class="usc-num"><?= $totalUsers ?></div><div class="usc-label">Total Pengguna</div></div>
                </a>
                <a href="users.php?filter=admin" class="user-stat-card admins" style="text-decoration:none">
                    <div class="usc-icon"><i class="fas fa-user-shield"></i></div>
                    <div><div class="usc-num"><?= $countAdmin ?></div><div class="usc-label">Admin</div></div>
                </a>
                <a href="users.php?filter=manager" class="user-stat-card managers" style="text-decoration:none">
                    <div class="usc-icon"><i class="fas fa-user-tie"></i></div>
                    <div><div class="usc-num"><?= $countManager ?></div><div class="usc-label">Manager</div></div>
                </a>
                <a href="users.php?filter=user" class="user-stat-card users" style="text-decoration:none">
                    <div class="usc-icon"><i class="fas fa-user"></i></div>
                    <div><div class="usc-num"><?= $countUser ?></div><div class="usc-label">User</div></div>
                </a>
            </div>

            <div style="display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start">
                <!-- ── Tabel Users ── -->
                <div>
                    <!-- Filter -->
                    <div class="filter-bar">
                        <a href="users.php" class="filter-link <?= !$filterRole ? 'active' : '' ?>"><i class="fas fa-list"></i> Semua</a>
                        <a href="users.php?filter=admin" class="filter-link <?= $filterRole === 'admin' ? 'active active-admin' : '' ?>"><i class="fas fa-user-shield"></i> Admin</a>
                        <a href="users.php?filter=manager" class="filter-link <?= $filterRole === 'manager' ? 'active active-manager' : '' ?>"><i class="fas fa-user-tie"></i> Manager</a>
                        <a href="users.php?filter=user" class="filter-link <?= $filterRole === 'user' ? 'active' : '' ?>"><i class="fas fa-user"></i> User</a>
                        <a href="/upa/register.php" class="filter-link" style="margin-left:auto;background:#0e9f8e;color:#fff;border-color:#0e9f8e"><i class="fas fa-user-plus"></i> Tambah User</a>
                    </div>

                    <div class="content-card">
                        <div class="card-body">
                            <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Pengguna</th>
                                        <th>Role</th>
                                        <th>Telepon</th>
                                        <th>Login Terakhir</th>
                                        <th>Terdaftar</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php
                                $avatarColors = [
                                    'admin'   => ['#dc2626', '#fee2e2'],
                                    'manager' => ['#d97706', '#fef3c7'],
                                    'user'    => ['#059669', '#d1fae5'],
                                ];
                                foreach ($list as $u):
                                    [$bg, $lightBg] = $avatarColors[$u['role']];
                                    $initials = strtoupper(substr($u['nama'], 0, 1));
                                    $lastLogin = $u['last_login_time'] ?? ($u['last_login'] ?? null);
                                ?>
                                <tr>
                                    <td>
                                        <div class="user-name-cell">
                                            <div class="user-avatar" style="background:<?= $bg ?>">
                                                <?= $initials ?>
                                            </div>
                                            <div>
                                                <div style="font-weight:600;color:#1d2b31"><?= htmlspecialchars($u['nama']) ?></div>
                                                <div style="font-size:0.75rem;color:#8fa1a9"><?= htmlspecialchars($u['email']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="role-badge <?= $u['role'] ?>">
                                            <i class="fas fa-<?= $u['role'] === 'admin' ? 'user-shield' : ($u['role'] === 'manager' ? 'user-tie' : 'user') ?>"></i>
                                            <?= ucfirst($u['role']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($u['telepon'] ?: '-') ?></td>
                                    <td>
                                        <?php if ($lastLogin): ?>
                                            <span style="font-size:0.8rem">
                                                <?= date('d/m/Y', strtotime($lastLogin)) ?><br>
                                                <span style="color:#8fa1a9;font-size:0.72rem"><?= date('H:i', strtotime($lastLogin)) ?></span>
                                            </span>
                                        <?php else: ?>
                                            <span style="color:#8fa1a9;font-size:0.8rem">Belum pernah login</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span style="font-size:0.8rem"><?= date('d/m/Y', strtotime($u['created_at'])) ?></span></td>
                                    <td>
                                        <?php if ((int)$u['id'] !== (int)$user['id']): ?>
                                        <div style="display:flex;gap:6px">
                                            <!-- Ubah Role -->
                                            <div class="dropdown">
                                                <button class="btn-icon" style="background:#eff6ff;color:#3b82f6" title="Ubah Role">
                                                    <i class="fas fa-exchange-alt"></i>
                                                </button>
                                                <div class="dropdown-menu">
                                                    <?php foreach (['admin','manager','user'] as $r): if ($r === $u['role']) continue; ?>
                                                    <a href="users.php?action=ubah-role&id=<?= $u['id'] ?>&role=<?= $r ?>"
                                                       class="dropdown-item"
                                                       onclick="return confirm('Ubah role ke <?= ucfirst($r) ?>?')">
                                                        <i class="fas fa-<?= $r === 'admin' ? 'user-shield' : ($r === 'manager' ? 'user-tie' : 'user') ?>"></i>
                                                        Jadikan <?= ucfirst($r) ?>
                                                    </a>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                            <!-- Hapus -->
                                            <a href="users.php?action=hapus&id=<?= $u['id'] ?>"
                                               class="btn-icon btn-delete"
                                               onclick="return confirm('Yakin hapus user <?= htmlspecialchars($u['nama'], ENT_QUOTES) ?>?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                        <?php else: ?>
                                        <span style="font-size:0.75rem;color:#8fa1a9;font-style:italic">Anda</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($list)): ?>
                                <tr><td colspan="6"><div class="empty-state"><i class="fas fa-users"></i><p>Belum ada pengguna</p></div></td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ── Sidebar: Aktivitas Login Terbaru ── -->
                <div>
                    <div class="content-card">
                        <div class="card-header">
                            <h3><i class="fas fa-clock" style="color:#3b82f6"></i> Login Terbaru</h3>
                        </div>
                        <div class="card-body" style="padding:12px 16px">
                            <?php if (empty($recentLogins)): ?>
                            <div style="text-align:center;padding:20px;color:#8fa1a9;font-size:0.82rem">
                                <i class="fas fa-history" style="font-size:1.5rem;margin-bottom:8px;display:block"></i>
                                Belum ada aktivitas login
                            </div>
                            <?php else: ?>
                            <?php
                            $colors = ['admin'=>'#dc2626','manager'=>'#d97706','user'=>'#059669'];
                            foreach ($recentLogins as $la):
                                $c = $colors[$la['role']] ?? '#6366f1';
                            ?>
                            <div class="activity-item">
                                <div class="activity-avatar" style="background:<?= $c ?>">
                                    <?= strtoupper(substr($la['nama'], 0, 1)) ?>
                                </div>
                                <div class="activity-info">
                                    <div class="activity-name"><?= htmlspecialchars($la['nama']) ?></div>
                                    <div class="activity-time">
                                        <?= date('d/m/Y H:i', strtotime($la['created_at'])) ?>
                                        <span class="role-badge <?= $la['role'] ?>" style="padding:2px 6px;font-size:0.65rem">
                                            <?= ucfirst($la['role']) ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Panduan Role -->
                    <div class="content-card" style="margin-top:16px">
                        <div class="card-header"><h3><i class="fas fa-info-circle" style="color:#0e9f8e"></i> Info Role</h3></div>
                        <div class="card-body" style="padding:14px 16px;font-size:0.82rem">
                            <div style="display:flex;flex-direction:column;gap:10px">
                                <div style="display:flex;gap:10px;align-items:flex-start">
                                    <span class="role-badge admin" style="flex-shrink:0"><i class="fas fa-user-shield"></i> Admin</span>
                                    <span style="color:#657d86">Akses penuh ke semua fitur manajemen, transaksi, laporan, dan users.</span>
                                </div>
                                <div style="display:flex;gap:10px;align-items:flex-start">
                                    <span class="role-badge manager" style="flex-shrink:0"><i class="fas fa-user-tie"></i> Manager</span>
                                    <span style="color:#657d86">Akses monitoring laporan, produksi, dan data mitra. Read-only.</span>
                                </div>
                                <div style="display:flex;gap:10px;align-items:flex-start">
                                    <span class="role-badge user" style="flex-shrink:0"><i class="fas fa-user"></i> User</span>
                                    <span style="color:#657d86">Akses website publik, katalog produk, dan pemesanan.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>
<script>
document.getElementById('sidebarToggle')?.addEventListener('click', function() {
    document.getElementById('sidebar').classList.toggle('active');
});
document.getElementById('sidebarClose')?.addEventListener('click', function() {
    document.getElementById('sidebar').classList.remove('active');
});
</script>
</body>
</html>
