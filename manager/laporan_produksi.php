<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireManager();

/** @var PDO $pdo */
$produksi = $pdo->query("
    SELECT p.*, pr.nama as nama_produk 
    FROM produksi p 
    LEFT JOIN produk pr ON p.id_produk = pr.id 
    ORDER BY p.tanggal_produksi DESC
")->fetchAll();

$totalProduksi = $pdo->query("SELECT COALESCE(SUM(jumlah_produksi),0) FROM produksi")->fetchColumn();
$produksiBulanIni = $pdo->query("SELECT COALESCE(SUM(jumlah_produksi),0) FROM produksi WHERE DATE_FORMAT(tanggal_produksi,'%Y-%m') = '".date('Y-m')."'")->fetchColumn();

// Buat mapping id bahan ke nama bahan untuk decode JSON bahan_digunakan
$bahanRaw = $pdo->query("SELECT id, nama_bahan, satuan FROM stok_bahan ORDER BY nama_bahan")->fetchAll();
$bahanMap = [];
foreach ($bahanRaw as $b) {
    $bahanMap[$b['id']] = $b['nama_bahan'] . ' (' . $b['satuan'] . ')';
}

$user = getUserData();
$page = 'produksi';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Produksi - Manager TEFA</title>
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
                    <h1><i class="fas fa-industry" style="color:#0284c7;margin-right:8px"></i> Laporan Produksi</h1>
                    <p>Data aktivitas produksi pakan ternak <span class="badge badge-read-only"><i class="fas fa-eye"></i> Read Only</span></p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card stat-card-primary">
                        <div class="stat-icon"><i class="fas fa-cogs"></i></div>
                        <div class="stat-info">
                            <span class="stat-num"><?= count($produksi) ?></span>
                            <span class="stat-label">Total Batch Produksi</span>
                        </div>
                    </div>
                    <div class="stat-card stat-card-success">
                        <div class="stat-icon"><i class="fas fa-weight-hanging"></i></div>
                        <div class="stat-info">
                            <span class="stat-num"><?= number_format($totalProduksi, 0) ?> kg</span>
                            <span class="stat-label">Total Produksi</span>
                        </div>
                    </div>
                    <div class="stat-card stat-card-info">
                        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                        <div class="stat-info">
                            <span class="stat-num"><?= number_format($produksiBulanIni, 0) ?> kg</span>
                            <span class="stat-label">Produksi Bulan Ini</span>
                        </div>
                    </div>
                </div>

                <div class="content-card">
                    <div class="card-header">
                        <h3><i class="fas fa-table"></i> Data Produksi</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jenis Pakan</th>
                                    <th>Jumlah</th>
                                    <th>Bahan Digunakan</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($produksi)): ?>
                                <tr><td colspan="5"><div class="empty-state"><i class="fas fa-inbox"></i><p>Belum ada data produksi</p></div></td></tr>
                            <?php else: ?>
                                <?php foreach ($produksi as $p): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($p['tanggal_produksi'])) ?></td>
                                    <td><strong><?= htmlspecialchars($p['nama_produk'] ?? '-') ?></strong></td>
                                    <td><?= number_format($p['jumlah_produksi'], 0) ?> kg</td>
                                    <td>
                                        <?php
                                        $b_list = json_decode($p['bahan_digunakan'], true) ?: [];
                                        if (empty($b_list)) {
                                            echo '<span style="color:#8fa1a9;font-size:0.85rem">Tidak ada</span>';
                                        } else {
                                            echo '<ul style="margin:0;padding-left:16px;font-size:0.83rem;color:#475569;line-height:1.6">';
                                            foreach ($b_list as $b) {
                                                $nama_b = $bahanMap[$b['id']] ?? 'Bahan #' . $b['id'];
                                                echo '<li>' . htmlspecialchars($nama_b) . ': <strong>' . $b['jumlah'] . '</strong></li>';
                                            }
                                            echo '</ul>';
                                        }
                                        ?>
                                    </td>
                                    <td><?= htmlspecialchars($p['catatan'] ?? '-') ?></td>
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
