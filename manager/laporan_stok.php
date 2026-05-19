<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireManager();

/** @var PDO $pdo */

// Stok bahan baku — ambil semua, GROUP BY nama+supplier agar tidak duplikat
$stokBahan = $pdo->query("
    SELECT nama_bahan, satuan, supplier,
           SUM(jumlah) as jumlah
    FROM stok_bahan
    GROUP BY nama_bahan, satuan, supplier
    ORDER BY nama_bahan ASC
")->fetchAll();
$totalBahan = $pdo->query("SELECT COALESCE(SUM(jumlah),0) FROM stok_bahan")->fetchColumn();
$jenisBahan = $pdo->query("SELECT COUNT(DISTINCT nama_bahan) FROM stok_bahan")->fetchColumn();

// Stok produk pakan — GROUP BY nama agar tidak duplikat, ambil total stok per produk unik
$stokProduk = $pdo->query("
    SELECT nama, kategori, satuan,
           SUM(stok) as stok,
           MIN(harga) as harga
    FROM produk
    WHERE status = 'aktif'
    GROUP BY nama, kategori, satuan
    ORDER BY nama ASC
")->fetchAll();
$totalProduk = $pdo->query("SELECT COALESCE(SUM(stok),0) FROM produk WHERE status='aktif'")->fetchColumn();
$jenisProduk = $pdo->query("SELECT COUNT(DISTINCT nama) FROM produk WHERE status='aktif'")->fetchColumn();

// Transaksi pending yang belum diproses (info untuk manager)
$totalPending = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status='pending'")->fetchColumn();

$user = getUserData();
$page = 'stok';

// Label kategori produk
$kategoriLabel = [
    'sapi_perah'    => 'Sapi Perah',
    'sapi_potong'   => 'Sapi Potong',
    'ayam_layer'    => 'Ayam Layer',
    'ayam_broiler'  => 'Ayam Broiler',
    'domba_kambing' => 'Domba/Kambing',
    'unggas_hobi'   => 'Unggas Hobi',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Stok - Manager TEFA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="manager-style.css">
</head>
<body>
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>
        <main class="admin-main">
            <?php include 'topbar.php'; ?>
            <div class="admin-content">
                <div class="page-title">
                    <h1><i class="fas fa-warehouse" style="color:#0284c7;margin-right:8px"></i> Laporan Stok</h1>
                    <p>Monitoring stok bahan baku & produk pakan <span class="badge badge-read-only"><i class="fas fa-eye"></i> Read Only</span></p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card stat-card-primary">
                        <div class="stat-icon"><i class="fas fa-cubes"></i></div>
                        <div class="stat-info">
                            <span class="stat-num"><?= $jenisBahan ?></span>
                            <span class="stat-label">Jenis Bahan Baku</span>
                        </div>
                    </div>
                    <div class="stat-card stat-card-warning">
                        <div class="stat-icon"><i class="fas fa-weight-hanging"></i></div>
                        <div class="stat-info">
                            <span class="stat-num"><?= number_format($totalBahan, 0) ?> kg</span>
                            <span class="stat-label">Total Bahan Baku</span>
                        </div>
                    </div>
                    <div class="stat-card stat-card-success">
                        <div class="stat-icon"><i class="fas fa-box-open"></i></div>
                        <div class="stat-info">
                            <span class="stat-num"><?= number_format($totalProduk, 0) ?> kg</span>
                            <span class="stat-label">Total Stok Produk</span>
                        </div>
                    </div>
                </div>

                <?php if ($totalPending > 0): ?>
                <div style="background:linear-gradient(135deg,#fef3c7,#fde68a);border:1px solid #fbbf24;border-radius:12px;padding:14px 20px;margin-bottom:20px;display:flex;align-items:center;gap:12px;">
                    <i class="fas fa-bell" style="color:#d97706;font-size:1.2rem;"></i>
                    <span style="color:#92400e;font-weight:600;font-size:0.9rem;">
                        Ada <strong><?= $totalPending ?> pesanan baru</strong> (status <em>Pending</em>) yang menunggu konfirmasi admin. Stok akan berkurang otomatis setelah admin memproses pesanan.
                    </span>
                </div>
                <?php endif; ?>

                <div class="dashboard-grid">
                    <!-- Stok Bahan Baku -->
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h3><i class="fas fa-seedling"></i> Stok Bahan Baku</h3>
                        </div>
                        <div class="card-body">
                            <?php if (empty($stokBahan)): ?>
                            <div class="empty-state"><i class="fas fa-inbox"></i><p>Belum ada data</p></div>
                            <?php else: ?>
                            <table class="data-table">
                                <thead><tr><th>Bahan</th><th>Jumlah</th><th>Supplier</th><th>Status</th></tr></thead>
                                <tbody>
                                <?php foreach ($stokBahan as $b): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($b['nama_bahan']) ?></strong></td>
                                    <td><?= number_format($b['jumlah'], 0) ?> <?= $b['satuan'] ?></td>
                                    <td><?= htmlspecialchars($b['supplier'] ?? '-') ?></td>
                                    <td>
                                        <?php if ($b['jumlah'] < 200): ?>
                                        <span class="badge badge-pending">⚠ Hampir Habis</span>
                                        <?php else: ?>
                                        <span class="badge badge-aktif">✓ Aman</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Stok Produk Pakan -->
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h3><i class="fas fa-box-open"></i> Stok Produk Pakan</h3>
                        </div>
                        <div class="card-body">
                            <?php if (empty($stokProduk)): ?>
                            <div class="empty-state"><i class="fas fa-inbox"></i><p>Belum ada data</p></div>
                            <?php else: ?>
                            <table class="data-table">
                                <thead><tr><th>Produk</th><th>Kategori</th><th>Stok</th><th>Status</th></tr></thead>
                                <tbody>
                                <?php foreach ($stokProduk as $p):
                                    $maxStok = 1000;
                                    $pct = min(($p['stok'] / $maxStok) * 100, 100);
                                    $barColor = $p['stok'] >= 300 ? '#059669' : ($p['stok'] >= 100 ? '#d97706' : '#ef4444');
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($p['nama']) ?></strong>
                                        <div style="margin-top:4px;height:4px;background:#f0f2f5;border-radius:4px;overflow:hidden;width:120px;">
                                            <div style="height:100%;width:<?= $pct ?>%;background:<?= $barColor ?>;border-radius:4px;transition:width 0.6s;"></div>
                                        </div>
                                    </td>
                                    <td style="font-size:0.8rem;color:#657d86;"><?= $kategoriLabel[$p['kategori']] ?? ucfirst($p['kategori']) ?></td>
                                    <td><strong style="color:<?= $barColor ?>"><?= number_format($p['stok'], 0) ?> <?= $p['satuan'] ?></strong></td>
                                    <td>
                                        <?php if ($p['stok'] < 100): ?>
                                        <span class="badge badge-pending">⚠ Kritis</span>
                                        <?php elseif ($p['stok'] < 300): ?>
                                        <span class="badge" style="background:#fef3c7;color:#92400e;">⚡ Menipis</span>
                                        <?php else: ?>
                                        <span class="badge badge-aktif">✓ Aman</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script>
    var toggle = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('sidebar');
    var close = document.getElementById('sidebarClose');
    if (toggle) toggle.addEventListener('click', function() { sidebar.classList.add('active'); });
    if (close) close.addEventListener('click', function() { sidebar.classList.remove('active'); });
    </script>
</body>
</html>

