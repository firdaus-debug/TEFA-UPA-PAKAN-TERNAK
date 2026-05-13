<?php
// ========================================
// LAPORAN PENJUALAN - READ ONLY
// Manager hanya bisa melihat data transaksi
// ========================================
require_once '../config/database.php';
require_once '../config/auth.php';
requireManager();

$pdo = Database::getInstance()->getConnection();

// Filter bulan
$filterBulan = $_GET['bulan'] ?? '';
$where = "WHERE 1=1";
if ($filterBulan) {
    $where .= " AND DATE_FORMAT(t.created_at, '%Y-%m') = " . $pdo->quote($filterBulan);
}

// Query data transaksi dengan detail
$transaksi = $pdo->query("
    SELECT t.*, u.nama as nama_user
    FROM transaksi t 
    LEFT JOIN users u ON t.id_user = u.id 
    $where
    ORDER BY t.created_at DESC
")->fetchAll();

// Total penjualan
$totalPenjualan = 0;
$totalSelesai = 0;
foreach ($transaksi as $t) {
    if ($t['status'] === 'selesai') {
        $totalSelesai += $t['total_harga'];
    }
    $totalPenjualan += $t['total_harga'];
}

$user = getUserData();
$page = 'penjualan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - Manager TEFA</title>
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
                    <h1><i class="fas fa-chart-line" style="color:#0284c7;margin-right:8px"></i> Laporan Penjualan</h1>
                    <p>Monitoring data transaksi dan penjualan <span class="badge badge-read-only"><i class="fas fa-eye"></i> Read Only</span></p>
                </div>

                <!-- Shortcut ke Laporan Bulanan -->
                <div style="background:linear-gradient(135deg,#eff6ff,#dbeafe);border:1px solid #bfdbfe;border-radius:12px;padding:14px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:20px">
                    <div style="display:flex;align-items:center;gap:10px;color:#1e40af;font-size:0.85rem">
                        <i class="fas fa-calendar-check" style="font-size:1.1rem;color:#3b82f6"></i>
                        <div>
                            <strong>Ingin melihat Laporan Bulanan resmi?</strong><br>
                            <span style="color:#3b82f6">Lihat arsip laporan bulanan yang telah dibuat oleh Admin.</span>
                        </div>
                    </div>
                    <a href="/upa/manager/laporan_bulanan.php" style="display:inline-flex;align-items:center;gap:7px;padding:9px 18px;border-radius:9px;background:linear-gradient(135deg,#3b82f6,#0284c7);color:#fff;font-size:0.82rem;font-weight:700;text-decoration:none;white-space:nowrap;box-shadow:0 3px 10px rgba(59,130,246,0.3);transition:all 0.2s">
                        <i class="fas fa-calendar-check"></i> Lihat Laporan Bulanan
                    </a>
                </div>

                <form class="filter-bar" method="GET">
                    <label><i class="fas fa-calendar-alt"></i> Filter Bulan:</label>
                    <input type="month" name="bulan" value="<?= htmlspecialchars($filterBulan) ?>">
                    <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Filter</button>
                    <?php if ($filterBulan): ?>
                    <a href="laporan_penjualan.php" style="font-size:0.82rem;color:#dc2626;font-weight:600"><i class="fas fa-times"></i> Reset</a>
                    <?php endif; ?>
                </form>

                <!-- Ringkasan -->
                <div class="stats-grid">
                    <div class="stat-card stat-card-primary">
                        <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                        <div class="stat-info">
                            <span class="stat-num"><?= count($transaksi) ?></span>
                            <span class="stat-label">Jumlah Transaksi</span>
                        </div>
                    </div>
                    <div class="stat-card stat-card-success">
                        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-info">
                            <span class="stat-num"><?= formatRupiah($totalSelesai) ?></span>
                            <span class="stat-label">Total Selesai</span>
                        </div>
                    </div>
                    <div class="stat-card stat-card-info">
                        <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                        <div class="stat-info">
                            <span class="stat-num"><?= formatRupiah($totalPenjualan) ?></span>
                            <span class="stat-label">Total Semua</span>
                        </div>
                    </div>
                </div>

                <!-- Tabel Transaksi -->
                <div class="content-card">
                    <div class="card-header">
                        <h3><i class="fas fa-table"></i> Data Transaksi</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Pemesan</th>
                                    <th>Telepon</th>
                                    <th>Total Harga</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($transaksi)): ?>
                                <tr><td colspan="6"><div class="empty-state"><i class="fas fa-inbox"></i><p>Belum ada data transaksi</p></div></td></tr>
                            <?php else: ?>
                                <?php foreach ($transaksi as $t): ?>
                                <tr>
                                    <td><code><?= htmlspecialchars($t['kode_transaksi']) ?></code></td>
                                    <td><?= htmlspecialchars($t['nama_pemesan']) ?></td>
                                    <td><?= htmlspecialchars($t['telepon']) ?></td>
                                    <td><strong><?= formatRupiah($t['total_harga']) ?></strong></td>
                                    <td><span class="badge badge-<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></td>
                                    <td><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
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
