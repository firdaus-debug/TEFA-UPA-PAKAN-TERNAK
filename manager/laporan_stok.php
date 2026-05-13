<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireManager();

/** @var PDO $pdo */
// Stok bahan baku
$stokBahan = $pdo->query("SELECT * FROM stok_bahan ORDER BY nama_bahan ASC")->fetchAll();
$totalBahan = $pdo->query("SELECT COALESCE(SUM(jumlah),0) FROM stok_bahan")->fetchColumn();

// Stok produk pakan
$stokProduk = $pdo->query("SELECT * FROM produk WHERE status='aktif' ORDER BY nama ASC")->fetchAll();
$totalProduk = $pdo->query("SELECT COALESCE(SUM(stok),0) FROM produk WHERE status='aktif'")->fetchColumn();

$user = getUserData();
$page = 'stok';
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
                            <span class="stat-num"><?= count($stokBahan) ?></span>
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
                            <?php foreach ($stokProduk as $p): ?>
                            <div class="stock-alert-item">
                                <div class="stock-info">
                                    <strong><?= htmlspecialchars($p['nama']) ?></strong>
                                    <span style="color: <?= $p['stok'] < 100 ? '#ef4444' : '#059669' ?>">
                                        <?= number_format($p['stok'], 0) ?> <?= $p['satuan'] ?>
                                    </span>
                                </div>
                                <div class="stock-bar <?= $p['stok'] >= 300 ? 'stock-bar-safe' : ($p['stok'] >= 100 ? 'stock-bar-warning' : '') ?>">
                                    <div class="stock-bar-fill" style="width: <?= min(($p['stok']/800)*100, 100) ?>%"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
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
