<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireManager();

$pdo = Database::getInstance()->getConnection();

// === DATA STATISTIK UTAMA ===
$totalProduk       = $pdo->query("SELECT COUNT(*) FROM produk WHERE status='aktif'")->fetchColumn();
$totalTransaksi    = $pdo->query("SELECT COUNT(*) FROM transaksi")->fetchColumn();
$totalMitra        = $pdo->query("SELECT COUNT(*) FROM mitra WHERE status='aktif'")->fetchColumn();
$totalStokProduk   = $pdo->query("SELECT COALESCE(SUM(stok),0) FROM produk WHERE status='aktif'")->fetchColumn();
$totalPendapatan   = $pdo->query("SELECT COALESCE(SUM(total_harga),0) FROM transaksi WHERE status='selesai'")->fetchColumn();
$totalBahanBaku    = $pdo->query("SELECT COALESCE(SUM(jumlah),0) FROM stok_bahan")->fetchColumn();

// Produksi bulan ini & lalu
$bulanIni           = date('Y-m');
$bulanLalu          = date('Y-m', strtotime('-1 month'));
$produksiBulanIni   = $pdo->query("SELECT COALESCE(SUM(jumlah_produksi),0) FROM produksi WHERE DATE_FORMAT(tanggal_produksi, '%Y-%m') = '$bulanIni'")->fetchColumn();
$produksiBulanLalu  = $pdo->query("SELECT COALESCE(SUM(jumlah_produksi),0) FROM produksi WHERE DATE_FORMAT(tanggal_produksi, '%Y-%m') = '$bulanLalu'")->fetchColumn();

// Transaksi bulan ini & bulan lalu
$transBulanIni      = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE DATE_FORMAT(created_at, '%Y-%m') = '$bulanIni'")->fetchColumn();
$transBulanLalu     = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE DATE_FORMAT(created_at, '%Y-%m') = '$bulanLalu'")->fetchColumn();

// Pendapatan bulan ini & lalu
$pendapatanBulanIni  = $pdo->query("SELECT COALESCE(SUM(total_harga),0) FROM transaksi WHERE status='selesai' AND DATE_FORMAT(created_at, '%Y-%m') = '$bulanIni'")->fetchColumn();
$pendapatanBulanLalu = $pdo->query("SELECT COALESCE(SUM(total_harga),0) FROM transaksi WHERE status='selesai' AND DATE_FORMAT(created_at, '%Y-%m') = '$bulanLalu'")->fetchColumn();

// === DATA UNTUK GRAFIK ===
// Distribusi produk per kategori
$distribusiProduk = $pdo->query("
    SELECT kategori, COUNT(*) as jumlah, COALESCE(SUM(stok),0) as total_stok
    FROM produk WHERE status='aktif'
    GROUP BY kategori ORDER BY total_stok DESC
")->fetchAll();

// Status transaksi
$statusTransaksi = $pdo->query("
    SELECT status, COUNT(*) as jumlah
    FROM transaksi GROUP BY status
")->fetchAll();

// Penjualan 6 bulan terakhir
$grafikPenjualan = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as bulan,
           COALESCE(SUM(total_harga),0) as total,
           COUNT(*) as jml_transaksi
    FROM transaksi
    WHERE status != 'dibatalkan'
    AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY bulan ASC
")->fetchAll();

// Produksi per bulan
$grafikProduksi = $pdo->query("
    SELECT DATE_FORMAT(tanggal_produksi, '%Y-%m') as bulan,
           COALESCE(SUM(jumlah_produksi),0) as total
    FROM produksi
    WHERE tanggal_produksi >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(tanggal_produksi, '%Y-%m')
    ORDER BY bulan ASC
")->fetchAll();

// Stok bahan baku
$stokBahan  = $pdo->query("SELECT nama_bahan, jumlah, satuan, harga_per_satuan FROM stok_bahan ORDER BY jumlah DESC LIMIT 6")->fetchAll();

// Top produk by stok
$topProduk  = $pdo->query("SELECT nama, stok, satuan, kategori, harga FROM produk WHERE status='aktif' ORDER BY stok DESC LIMIT 5")->fetchAll();

// Transaksi terbaru (sebagai alert log)
$transaksiTerbaru = $pdo->query("
    SELECT t.*, u.nama as nama_user
    FROM transaksi t LEFT JOIN users u ON t.id_user = u.id
    ORDER BY t.created_at DESC LIMIT 6
")->fetchAll();

// Stok rendah
$stokRendah  = $pdo->query("SELECT * FROM produk WHERE stok < 100 AND status='aktif' ORDER BY stok ASC LIMIT 5")->fetchAll();

// Bahan baku rendah
$bahanRendah = $pdo->query("SELECT * FROM stok_bahan WHERE jumlah < 200 ORDER BY jumlah ASC LIMIT 5")->fetchAll();

// Mitra terbaru
$mitraList   = $pdo->query("SELECT * FROM mitra WHERE status='aktif' ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Kategori label mapping
$kategoriLabels = [
    'sapi_perah'    => 'Sapi Perah',
    'sapi_potong'   => 'Sapi Potong',
    'ayam_layer'    => 'Ayam Layer',
    'ayam_broiler'  => 'Ayam Broiler',
    'domba_kambing' => 'Domba & Kambing',
    'unggas_hobi'   => 'Unggas Hobi'
];

$statusLabels = [
    'pending'     => 'Pending',
    'diproses'    => 'Diproses',
    'dikirim'     => 'Dikirim',
    'selesai'     => 'Selesai',
    'dibatalkan'  => 'Dibatalkan'
];

function calcGrowth($current, $previous) {
    if ($previous == 0) return $current > 0 ? 100 : 0;
    return round((($current - $previous) / $previous) * 100, 1);
}

$growthProduksi   = calcGrowth($produksiBulanIni,  $produksiBulanLalu);
$growthTransaksi  = calcGrowth($transBulanIni,      $transBulanLalu);
$growthPendapatan = calcGrowth($pendapatanBulanIni, $pendapatanBulanLalu);

$user   = getUserData();
$page   = 'dashboard';
$dayNames = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$monthNames = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$tglHari = $dayNames[date('w')] . ', ' . date('j') . ' ' . $monthNames[(int)date('n')] . ' ' . date('Y');

// Hitung % stok per kategori untuk horizontal bar
$stokColumns = !empty($distribusiProduk) ? array_column($distribusiProduk, 'total_stok') : [1];
$maxStokKat = max($stokColumns ?: [1]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Manager — TEFA UPA</title>
    <meta name="description" content="Dashboard analytics operasional TEFA UPA - Panel Manager">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="/upa/manager/manager-style.css?v=<?= filemtime(__DIR__.'/manager-style.css') ?>">

    <style>
        /* Emergency inline fallback — pastikan layout tidak collapse kalau CSS ext gagal */
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f0f2f5; margin: 0; }
        .admin-layout { display: flex; min-height: 100vh; }
        .admin-main { flex: 1; margin-left: 260px; display: flex; flex-direction: column; }
        .admin-content { padding: 24px 28px; flex: 1; }
        .kpi-analytics-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 16px; margin-bottom: 24px; }
        .main-analytics-grid { display: grid; grid-template-columns: 1.4fr 1fr; gap: 20px; margin-bottom: 20px; align-items: start; }
        .analytics-col-left, .analytics-col-right { display: flex; flex-direction: column; gap: 20px; }
        .bottom-analytics-row { display: grid; grid-template-columns: repeat(3,1fr); gap: 20px; }
        @media (max-width: 768px) {
            .admin-main { margin-left: 0; }
            .kpi-analytics-grid { grid-template-columns: 1fr 1fr; }
            .main-analytics-grid { grid-template-columns: 1fr; }
            .bottom-analytics-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="admin-layout">

        <!-- ========= SIDEBAR ========= -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="/upa/manager/dashboard.php" class="sidebar-logo">
                    <img src="/upa/images/UPA LOGO.png" alt="Logo" onerror="this.style.display='none'">
                    <div class="sidebar-logo-text">
                        <span>TEFA Manager</span>
                        <span>UPA Pakan Ternak</span>
                    </div>
                </a>
                <button class="sidebar-close" id="sidebarClose"><i class="fas fa-times"></i></button>
            </div>

            <div class="sidebar-user">
                <div class="sidebar-user-avatar">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="sidebar-user-info">
                    <div class="sidebar-user-name"><?= htmlspecialchars($user['nama'] ?? 'Manager') ?></div>
                    <div class="sidebar-user-role">Manager</div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section">
                    <span class="nav-section-title">Menu Utama</span>
                    <a href="/upa/manager/dashboard.php" class="sidebar-link <?= $page === 'dashboard' ? 'active' : '' ?>">
                        <i class="fas fa-chart-pie"></i><span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-section">
                    <span class="nav-section-title">Laporan</span>
                    <a href="/upa/manager/laporan_penjualan.php" class="sidebar-link <?= $page === 'penjualan' ? 'active' : '' ?>">
                        <i class="fas fa-chart-line"></i><span>Laporan Penjualan</span>
                    </a>
                    <a href="/upa/manager/laporan_produksi.php" class="sidebar-link <?= $page === 'produksi' ? 'active' : '' ?>">
                        <i class="fas fa-industry"></i><span>Laporan Produksi</span>
                    </a>
                    <a href="/upa/manager/laporan_stok.php" class="sidebar-link <?= $page === 'stok' ? 'active' : '' ?>">
                        <i class="fas fa-warehouse"></i><span>Laporan Stok</span>
                    </a>
                </div>
                <div class="nav-section">
                    <span class="nav-section-title">Data</span>
                    <a href="/upa/manager/data_mitra.php" class="sidebar-link <?= $page === 'mitra' ? 'active' : '' ?>">
                        <i class="fas fa-handshake"></i><span>Data Mitra</span>
                    </a>
                    <a href="/upa/manager/dokumentasi.php" class="sidebar-link <?= $page === 'dokumentasi' ? 'active' : '' ?>">
                        <i class="fas fa-images"></i><span>Dokumentasi</span>
                    </a>
                </div>
                <div class="nav-section">
                    <span class="nav-section-title">Lainnya</span>
                    <a href="/upa/user/index.php" class="sidebar-link" target="_blank">
                        <i class="fas fa-external-link-alt"></i><span>Lihat Website</span>
                    </a>
                    <a href="/upa/logout.php" class="sidebar-link sidebar-link-danger">
                        <i class="fas fa-sign-out-alt"></i><span>Logout</span>
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <p class="sidebar-footer-label">TEFA UPA © <?= date('Y') ?></p>
            </div>
        </aside>

        <!-- ========= MAIN ========= -->
        <main class="admin-main">

            <!-- TOPBAR -->
            <header class="topbar">
                <div class="topbar-left">
                    <button class="topbar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
                    <div class="topbar-title-wrap">
                        <span class="topbar-menu-icon"><i class="fas fa-bars"></i></span>
                        <h2 class="topbar-page-title">Dashboard</h2>
                    </div>
                </div>
                <div class="topbar-right">
                    <div class="topbar-time">
                        <i class="fas fa-clock"></i>
                        <span id="liveTime">--:--:--</span>
                    </div>
                    <div class="topbar-badge-monitor">
                        <span class="pulse-dot"></span>
                        Live Monitor
                    </div>
                    <div class="topbar-user">
                        <div class="user-avatar"><i class="fas fa-user-tie"></i></div>
                        <div class="user-info">
                            <span class="user-name"><?= htmlspecialchars($user['nama'] ?? 'Manager') ?></span>
                            <span class="user-role">Manager</span>
                        </div>
                    </div>
                    <a href="/upa/logout.php" class="topbar-logout" title="Logout">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </header>

            <!-- CONTENT -->
            <div class="admin-content">

                <!-- ===== REPORT ANALYTICS HEADER ===== -->
                <div class="analytics-header">
                    <div class="analytics-header-left">
                        <h1 class="analytics-title">Report Analytics</h1>
                        <p class="analytics-subtitle">Pantau operasional TEFA UPA secara real-time</p>
                    </div>
                    <div class="analytics-header-right">
                        <div class="analytics-filter-group">
                            <div class="analytics-filter">
                                <i class="fas fa-database"></i>
                                <span>Total Produk (<?= $totalProduk ?>)</span>
                                <i class="fas fa-chevron-down small"></i>
                            </div>
                            <div class="analytics-filter active-filter">
                                <i class="fas fa-calendar-alt"></i>
                                <span><?= date('d M Y') ?></span>
                                <i class="fas fa-chevron-down small"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ===== KPI CARDS ===== -->
                <div class="kpi-analytics-grid">

                    <!-- Produk Aktif -->
                    <div class="kpi-analytics-card kpi-a-blue">
                        <div class="kpi-a-top">
                            <span class="kpi-a-label">Produk Aktif</span>
                            <div class="kpi-a-icon kpi-ai-blue">
                                <i class="fas fa-box-open"></i>
                            </div>
                        </div>
                        <div class="kpi-a-value"><?= number_format($totalProduk) ?></div>
                        <div class="kpi-a-sub">
                            <span class="kpi-a-trend trend-neutral">
                                <i class="fas fa-minus"></i> Produk tersedia
                            </span>
                        </div>
                        <div class="kpi-a-sparkline"></div>
                    </div>

                    <!-- Total Transaksi -->
                    <div class="kpi-analytics-card kpi-a-green">
                        <div class="kpi-a-top">
                            <span class="kpi-a-label">Total Transaksi</span>
                            <div class="kpi-a-icon kpi-ai-green">
                                <i class="fas fa-receipt"></i>
                            </div>
                        </div>
                        <div class="kpi-a-value"><?= number_format($totalTransaksi) ?></div>
                        <div class="kpi-a-sub">
                            <span class="kpi-a-trend <?= $growthTransaksi >= 0 ? 'trend-up' : 'trend-down' ?>">
                                <i class="fas fa-arrow-<?= $growthTransaksi >= 0 ? 'up' : 'down' ?>"></i>
                                <?= abs($growthTransaksi) ?>% dari bulan lalu
                            </span>
                        </div>
                        <div class="kpi-a-sparkline"></div>
                    </div>

                    <!-- Total Pendapatan -->
                    <div class="kpi-analytics-card kpi-a-orange">
                        <div class="kpi-a-top">
                            <span class="kpi-a-label">Total Pendapatan</span>
                            <div class="kpi-a-icon kpi-ai-orange">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                        </div>
                        <div class="kpi-a-value kpi-a-rupiah"><?= formatRupiah($totalPendapatan) ?></div>
                        <div class="kpi-a-sub">
                            <span class="kpi-a-trend <?= $growthPendapatan >= 0 ? 'trend-up' : 'trend-down' ?>">
                                <i class="fas fa-arrow-<?= $growthPendapatan >= 0 ? 'up' : 'down' ?>"></i>
                                <?= abs($growthPendapatan) ?>% dari bulan lalu
                            </span>
                        </div>
                        <div class="kpi-a-sparkline"></div>
                    </div>

                    <!-- Produksi Bulan Ini -->
                    <div class="kpi-analytics-card kpi-a-pink">
                        <div class="kpi-a-top">
                            <span class="kpi-a-label">Produksi Bulan Ini</span>
                            <div class="kpi-a-icon kpi-ai-pink">
                                <i class="fas fa-industry"></i>
                            </div>
                        </div>
                        <div class="kpi-a-value"><?= number_format($produksiBulanIni) ?> <small>kg</small></div>
                        <div class="kpi-a-sub">
                            <span class="kpi-a-trend <?= $growthProduksi >= 0 ? 'trend-up' : 'trend-down' ?>">
                                <i class="fas fa-arrow-<?= $growthProduksi >= 0 ? 'up' : 'down' ?>"></i>
                                <?= abs($growthProduksi) ?>% dari bulan lalu
                            </span>
                        </div>
                        <div class="kpi-a-sparkline"></div>
                    </div>

                </div><!-- /kpi-analytics-grid -->

                <!-- ===== MAIN GRID: 2 KOLOM ===== -->
                <div class="main-analytics-grid">

                    <!-- KOLOM KIRI -->
                    <div class="analytics-col-left">

                        <!-- Distribusi Kategori Produk (Pie + Bar horizontal) -->
                        <div class="an-card">
                            <div class="an-card-header">
                                <div class="an-card-title">
                                    <i class="fas fa-chart-pie"></i>
                                    Distribusi Kategori Produk
                                    <span class="an-header-sub">Stok per kategori pakan ternak</span>
                                </div>
                                <div class="an-card-badge">Top Rated <i class="fas fa-chevron-down"></i></div>
                            </div>
                            <div class="an-card-body distribusi-body">
                                <!-- Pie chart kiri -->
                                <div class="distribusi-pie-wrap">
                                    <div class="pie-chart-container">
                                        <canvas id="chartPieDistribusi"></canvas>
                                        <div class="pie-center-label">
                                            <span class="pie-center-num"><?= number_format($totalProduk) ?></span>
                                            <span class="pie-center-txt">Produk</span>
                                        </div>
                                    </div>
                                    <div class="pie-legend" id="legendPieDistribusi"></div>
                                </div>
                                <!-- Horizontal bar kanan -->
                                <div class="distribusi-hbar-wrap">
                                    <?php
                                    $totalStokAll = array_sum(array_column($distribusiProduk, 'total_stok')) ?: 1;
                                    $barColors = ['#3b82f6','#10b981','#f59e0b','#8b5cf6','#06b6d4','#ef4444'];
                                    foreach ($distribusiProduk as $idx => $dp):
                                        $pct = round(($dp['total_stok'] / $totalStokAll) * 100);
                                        $color = $barColors[$idx % count($barColors)];
                                    ?>
                                    <div class="hbar-item">
                                        <div class="hbar-label"><?= $kategoriLabels[$dp['kategori']] ?? $dp['kategori'] ?></div>
                                        <div class="hbar-track">
                                            <div class="hbar-fill" style="width:<?= $pct ?>%;background:<?= $color ?>;"></div>
                                        </div>
                                        <div class="hbar-val"><?= number_format($dp['total_stok']) ?></div>
                                    </div>
                                    <?php endforeach; ?>
                                    <?php if (empty($distribusiProduk)): ?>
                                    <div class="empty-hbar">Belum ada data produk</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Bar Chart Produksi -->
                        <div class="an-card">
                            <div class="an-card-header">
                                <div class="an-card-title">
                                    <i class="fas fa-chart-bar"></i>
                                    Produksi & Penjualan
                                    <span class="an-header-sub">6 bulan terakhir</span>
                                </div>
                                <div class="an-header-tabs">
                                    <button class="an-tab active" id="tabProduksi" onclick="switchChart('produksi')">Produksi</button>
                                    <button class="an-tab" id="tabPenjualan" onclick="switchChart('penjualan')">Penjualan</button>
                                </div>
                            </div>
                            <div class="an-card-body">
                                <div class="main-bar-chart-wrap">
                                    <canvas id="chartBarProduksi"></canvas>
                                    <canvas id="chartBarPenjualan" style="display:none;"></canvas>
                                </div>
                            </div>
                        </div>

                    </div><!-- /col-left -->

                    <!-- KOLOM KANAN -->
                    <div class="analytics-col-right">

                        <!-- Real-time Alert Log -->
                        <div class="an-card an-card-alert">
                            <div class="an-card-header">
                                <div class="an-card-title">
                                    <i class="fas fa-bell"></i>
                                    Real-time Alert Log
                                </div>
                                <a href="laporan_penjualan.php" class="an-view-all">Lihat Semua <i class="fas fa-arrow-right"></i></a>
                            </div>
                            <div class="alert-log-list">
                                <?php if (empty($transaksiTerbaru)): ?>
                                <div class="alert-log-empty">
                                    <i class="fas fa-check-circle"></i>
                                    <span>Tidak ada aktivitas</span>
                                </div>
                                <?php else: ?>
                                <?php foreach ($transaksiTerbaru as $t):
                                    $isWarning = in_array($t['status'], ['pending','diproses']);
                                    $isDanger  = $t['status'] === 'dibatalkan';
                                    $alertClass = $isDanger ? 'log-danger' : ($isWarning ? 'log-warning' : 'log-success');
                                    $alertIcon  = $isDanger ? 'exclamation-triangle' : ($isWarning ? 'clock' : 'check-circle');
                                    $timeAgo = '';
                                    if (!empty($t['created_at'])) {
                                        $diff = time() - strtotime($t['created_at']);
                                        if ($diff < 3600) $timeAgo = round($diff/60) . ' menit lalu';
                                        elseif ($diff < 86400) $timeAgo = round($diff/3600) . ' jam lalu';
                                        else $timeAgo = round($diff/86400) . ' hari lalu';
                                    }
                                ?>
                                <div class="alert-log-item <?= $alertClass ?>">
                                    <div class="alert-log-icon">
                                        <i class="fas fa-<?= $alertIcon ?>"></i>
                                    </div>
                                    <div class="alert-log-content">
                                        <div class="alert-log-name"><?= htmlspecialchars($t['nama_pemesan'] ?? 'Transaksi') ?></div>
                                        <div class="alert-log-meta">
                                            <i class="fas fa-tag"></i>
                                            <?= htmlspecialchars($t['kode_transaksi']) ?> · <?= formatRupiah($t['total_harga']) ?>
                                        </div>
                                    </div>
                                    <div class="alert-log-time"><?= $timeAgo ?></div>
                                </div>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Tren Penjualan per Mitra (Line chart) -->
                        <div class="an-card">
                            <div class="an-card-header">
                                <div class="an-card-title">
                                    <i class="fas fa-chart-line"></i>
                                    Tren Penjualan
                                    <span class="an-header-sub">6 bulan terakhir</span>
                                </div>
                            </div>
                            <div class="an-card-body">
                                <div class="trend-chart-wrap">
                                    <canvas id="chartTrendPenjualan"></canvas>
                                </div>
                            </div>
                        </div>

                        <!-- Status Transaksi Panel -->
                        <div class="an-card">
                            <div class="an-card-header">
                                <div class="an-card-title">
                                    <i class="fas fa-tasks"></i>
                                    Status Transaksi
                                    <span class="an-header-sub">Overview semua transaksi</span>
                                </div>
                            </div>
                            <div class="an-card-body status-panel-body">
                                <?php
                                $statusPalette = [
                                    'pending'    => ['color'=>'#f59e0b','icon'=>'clock','label'=>'Pending'],
                                    'diproses'   => ['color'=>'#3b82f6','icon'=>'spinner','label'=>'Diproses'],
                                    'dikirim'    => ['color'=>'#8b5cf6','icon'=>'truck','label'=>'Dikirim'],
                                    'selesai'    => ['color'=>'#10b981','icon'=>'check-circle','label'=>'Selesai'],
                                    'dibatalkan' => ['color'=>'#ef4444','icon'=>'times-circle','label'=>'Dibatalkan'],
                                ];
                                $totalTrx = array_sum(array_column($statusTransaksi ?: [[0,'jumlah'=>0]], 'jumlah')) ?: 1;
                                foreach ($statusPalette as $key => $sp):
                                    $jumlah = 0;
                                    foreach ($statusTransaksi as $st) {
                                        if ($st['status'] === $key) { $jumlah = $st['jumlah']; break; }
                                    }
                                    $pct = round(($jumlah / $totalTrx) * 100);
                                ?>
                                <div class="status-panel-item">
                                    <div class="status-panel-icon" style="background:<?= $sp['color'] ?>22;color:<?= $sp['color'] ?>">
                                        <i class="fas fa-<?= $sp['icon'] ?>"></i>
                                    </div>
                                    <div class="status-panel-info">
                                        <div class="status-panel-label"><?= $sp['label'] ?></div>
                                        <div class="status-panel-bar">
                                            <div class="status-panel-fill" style="width:<?= $pct ?>%;background:<?= $sp['color'] ?>"></div>
                                        </div>
                                    </div>
                                    <div class="status-panel-num" style="color:<?= $sp['color'] ?>"><?= $jumlah ?></div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                    </div><!-- /col-right -->

                </div><!-- /main-analytics-grid -->

                <!-- ===== BOTTOM ROW: Stok Rendah + Bahan Baku + Mitra ===== -->
                <div class="bottom-analytics-row">

                    <!-- Stok Produk Rendah -->
                    <div class="an-card an-card-danger-border">
                        <div class="an-card-header">
                            <div class="an-card-title">
                                <i class="fas fa-exclamation-triangle" style="color:#ef4444"></i>
                                Stok Produk Rendah
                                <span class="an-header-sub">Di bawah 100 unit</span>
                            </div>
                            <?php if (!empty($stokRendah)): ?>
                            <span class="an-badge-danger"><?= count($stokRendah) ?> item</span>
                            <?php endif; ?>
                        </div>
                        <div class="bottom-card-body">
                            <?php if (empty($stokRendah)): ?>
                            <div class="bottom-empty success">
                                <i class="fas fa-check-circle"></i>
                                <span>Semua stok aman!</span>
                            </div>
                            <?php else: ?>
                            <?php foreach ($stokRendah as $s): ?>
                            <div class="bottom-item">
                                <div class="bottom-item-icon danger">
                                    <i class="fas fa-box"></i>
                                </div>
                                <div class="bottom-item-info">
                                    <div class="bottom-item-name"><?= htmlspecialchars($s['nama']) ?></div>
                                    <div class="bottom-item-bar">
                                        <div class="bottom-bar-fill danger" style="width:<?= min(($s['stok']/100)*100,100) ?>%"></div>
                                    </div>
                                </div>
                                <div class="bottom-item-val danger"><?= number_format($s['stok']) ?> <small><?= $s['satuan'] ?></small></div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Bahan Baku Rendah -->
                    <div class="an-card an-card-warning-border">
                        <div class="an-card-header">
                            <div class="an-card-title">
                                <i class="fas fa-warehouse" style="color:#f59e0b"></i>
                                Bahan Baku Rendah
                                <span class="an-header-sub">Di bawah 200 unit</span>
                            </div>
                            <?php if (!empty($bahanRendah)): ?>
                            <span class="an-badge-warning"><?= count($bahanRendah) ?> item</span>
                            <?php endif; ?>
                        </div>
                        <div class="bottom-card-body">
                            <?php if (empty($bahanRendah)): ?>
                            <div class="bottom-empty success">
                                <i class="fas fa-check-circle"></i>
                                <span>Semua bahan aman!</span>
                            </div>
                            <?php else: ?>
                            <?php foreach ($bahanRendah as $b): ?>
                            <div class="bottom-item">
                                <div class="bottom-item-icon warning">
                                    <i class="fas fa-flask"></i>
                                </div>
                                <div class="bottom-item-info">
                                    <div class="bottom-item-name"><?= htmlspecialchars($b['nama_bahan']) ?></div>
                                    <div class="bottom-item-bar">
                                        <div class="bottom-bar-fill warning" style="width:<?= min(($b['jumlah']/200)*100,100) ?>%"></div>
                                    </div>
                                </div>
                                <div class="bottom-item-val warning"><?= number_format($b['jumlah']) ?> <small><?= $b['satuan'] ?></small></div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Mitra Aktif -->
                    <div class="an-card">
                        <div class="an-card-header">
                            <div class="an-card-title">
                                <i class="fas fa-handshake" style="color:#8b5cf6"></i>
                                Mitra Aktif
                                <span class="an-header-sub"><?= $totalMitra ?> mitra terdaftar</span>
                            </div>
                            <a href="data_mitra.php" class="an-view-all">Lihat <i class="fas fa-arrow-right"></i></a>
                        </div>
                        <div class="bottom-card-body">
                            <?php if (empty($mitraList)): ?>
                            <div class="bottom-empty">
                                <i class="fas fa-user-friends"></i>
                                <span>Belum ada mitra</span>
                            </div>
                            <?php else: ?>
                            <?php foreach ($mitraList as $m): ?>
                            <div class="bottom-item mitra-row">
                                <div class="mitra-avatar-an"><?= strtoupper(substr($m['nama_kelompok'], 0, 2)) ?></div>
                                <div class="bottom-item-info">
                                    <div class="bottom-item-name"><?= htmlspecialchars($m['nama_kelompok']) ?></div>
                                    <div class="bottom-item-sub"><i class="fas fa-paw"></i> <?= htmlspecialchars($m['jenis_ternak']) ?></div>
                                </div>
                                <span class="mitra-badge-aktif"><i class="fas fa-circle"></i> Aktif</span>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                </div><!-- /bottom-analytics-row -->

            </div><!-- /admin-content -->
        </main>
    </div>

    <script>
    // ========== SIDEBAR TOGGLE ==========
    const sidebarToggle  = document.getElementById('sidebarToggle');
    const sidebar        = document.getElementById('sidebar');
    const sidebarClose   = document.getElementById('sidebarClose');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    function openSidebar()  { sidebar.classList.add('active'); if (sidebarOverlay) sidebarOverlay.classList.add('active'); document.body.style.overflow = 'hidden'; }
    function closeSidebar() { sidebar.classList.remove('active'); if (sidebarOverlay) sidebarOverlay.classList.remove('active'); document.body.style.overflow = ''; }

    if (sidebarToggle)  sidebarToggle.addEventListener('click', openSidebar);
    if (sidebarClose)   sidebarClose.addEventListener('click', closeSidebar);
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeSidebar(); });
    window.addEventListener('resize', () => { if (window.innerWidth > 768) closeSidebar(); });

    // ========== LIVE CLOCK ==========
    (function clock() {
        const el = document.getElementById('liveTime');
        if (!el) return;
        const tick = () => { el.textContent = new Date().toLocaleTimeString('id-ID', {hour12: false}); };
        tick(); setInterval(tick, 1000);
    })();

    // ========== INTERSECTION OBSERVER ==========
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) { entry.target.classList.add('an-visible'); observer.unobserve(entry.target); }
        });
    }, { threshold: 0.06 });
    document.querySelectorAll('.kpi-analytics-card, .an-card').forEach(el => observer.observe(el));

    // ========== CHART.JS DEFAULTS ==========
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size   = 11;
    Chart.defaults.plugins.legend.display = false;

    // ========== COLOR PALETTE ==========
    const colors = ['#3b82f6','#10b981','#f59e0b','#8b5cf6','#06b6d4','#ef4444','#0e9f8e'];

    // ========== 1. PIE CHART DISTRIBUSI ==========
    const produkData = <?= json_encode($distribusiProduk) ?>;
    const kLabels    = <?= json_encode($kategoriLabels) ?>;

    if (produkData.length > 0) {
        const ctx1 = document.getElementById('chartPieDistribusi').getContext('2d');
        new Chart(ctx1, {
            type: 'doughnut',
            data: {
                labels: produkData.map(d => kLabels[d.kategori] || d.kategori),
                datasets: [{
                    data: produkData.map(d => parseInt(d.jumlah)),
                    backgroundColor: colors,
                    borderWidth: 3,
                    borderColor: '#ffffff',
                    hoverOffset: 10
                }]
            },
            options: {
                cutout: '65%',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        backgroundColor: '#fff',
                        titleColor: '#1d2b31',
                        bodyColor: '#657d86',
                        borderColor: '#e8edf0',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 10,
                        callbacks: { label: ctx => `${ctx.label}: ${ctx.parsed} produk` }
                    }
                },
                animation: { animateRotate: true, duration: 1200 }
            }
        });

        // Custom legend
        const legendContainer = document.getElementById('legendPieDistribusi');
        if (legendContainer) {
            legendContainer.innerHTML = produkData.map((d, i) => `
                <div class="pie-legend-item">
                    <span class="pie-legend-dot" style="background:${colors[i]}"></span>
                    <span class="pie-legend-label">${kLabels[d.kategori] || d.kategori}</span>
                    <span class="pie-legend-val">${parseInt(d.jumlah)}</span>
                </div>
            `).join('');
        }
    }

    // ========== 2. BAR PRODUKSI ==========
    const produksiData = <?= json_encode($grafikProduksi) ?>;
    let chartBarProduksi, chartBarPenjualan;

    if (produksiData.length > 0) {
        const ctx2 = document.getElementById('chartBarProduksi').getContext('2d');
        const grad2 = ctx2.createLinearGradient(0, 0, 0, 300);
        grad2.addColorStop(0, '#3b82f6');
        grad2.addColorStop(1, 'rgba(59,130,246,0.4)');

        chartBarProduksi = new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: produksiData.map(d => {
                    const dt = new Date(d.bulan + '-01');
                    return dt.toLocaleString('id-ID', {month:'short', year:'2-digit'});
                }),
                datasets: [{
                    label: 'Produksi (kg)',
                    data: produksiData.map(d => d.total),
                    backgroundColor: (ctx) => {
                        const max = Math.max(...produksiData.map(d => d.total));
                        return ctx.raw === max ? '#3b82f6' : 'rgba(59,130,246,0.3)';
                    },
                    borderRadius: 8,
                    borderSkipped: false,
                    hoverBackgroundColor: '#3b82f6'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#8fa1a9', font: { weight: '600' } } },
                    y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' }, ticks: { color: '#8fa1a9' } }
                },
                plugins: {
                    tooltip: {
                        backgroundColor: '#fff',
                        titleColor: '#1d2b31',
                        bodyColor: '#657d86',
                        borderColor: '#e8edf0',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 10,
                        callbacks: { label: ctx => ctx.parsed.y.toLocaleString() + ' kg' }
                    }
                },
                animation: { duration: 1200 }
            }
        });
    }

    // ========== 3. BAR PENJUALAN ==========
    const penjualanData = <?= json_encode($grafikPenjualan) ?>;

    if (penjualanData.length > 0) {
        const ctx3 = document.getElementById('chartBarPenjualan').getContext('2d');
        chartBarPenjualan = new Chart(ctx3, {
            type: 'bar',
            data: {
                labels: penjualanData.map(d => {
                    const dt = new Date(d.bulan + '-01');
                    return dt.toLocaleString('id-ID', {month:'short', year:'2-digit'});
                }),
                datasets: [{
                    label: 'Penjualan',
                    data: penjualanData.map(d => d.total),
                    backgroundColor: (ctx) => {
                        const max = Math.max(...penjualanData.map(d => d.total));
                        return ctx.raw === max ? '#10b981' : 'rgba(16,185,129,0.3)';
                    },
                    borderRadius: 8,
                    borderSkipped: false,
                    hoverBackgroundColor: '#10b981'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#8fa1a9', font: { weight: '600' } } },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.05)' },
                        ticks: { color: '#8fa1a9', callback: v => 'Rp ' + (v/1000).toLocaleString() + 'k' }
                    }
                },
                plugins: {
                    tooltip: {
                        backgroundColor: '#fff',
                        titleColor: '#1d2b31',
                        bodyColor: '#657d86',
                        borderColor: '#e8edf0',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 10,
                        callbacks: { label: ctx => 'Rp ' + ctx.parsed.y.toLocaleString() }
                    }
                },
                animation: { duration: 1200 }
            }
        });
    }

    // ========== SWITCH CHART TAB ==========
    function switchChart(type) {
        const el1 = document.getElementById('chartBarProduksi');
        const el2 = document.getElementById('chartBarPenjualan');
        const tab1 = document.getElementById('tabProduksi');
        const tab2 = document.getElementById('tabPenjualan');
        if (type === 'produksi') {
            el1.style.display = 'block'; el2.style.display = 'none';
            tab1.classList.add('active'); tab2.classList.remove('active');
        } else {
            el1.style.display = 'none'; el2.style.display = 'block';
            tab1.classList.remove('active'); tab2.classList.add('active');
        }
    }

    // ========== 4. TREND LINE ==========
    if (penjualanData.length > 0) {
        const ctx4 = document.getElementById('chartTrendPenjualan').getContext('2d');
        const grad4 = ctx4.createLinearGradient(0, 0, 0, 160);
        grad4.addColorStop(0, 'rgba(245,158,11,0.18)');
        grad4.addColorStop(1, 'rgba(245,158,11,0)');

        new Chart(ctx4, {
            type: 'line',
            data: {
                labels: penjualanData.map(d => {
                    const dt = new Date(d.bulan + '-01');
                    return dt.toLocaleString('id-ID', {month:'short'});
                }),
                datasets: [{
                    data: penjualanData.map(d => d.total),
                    fill: true,
                    backgroundColor: grad4,
                    borderColor: '#f59e0b',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#f59e0b',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 8,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#8fa1a9', font: { size: 10 } } },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.04)' },
                        ticks: { color: '#8fa1a9', font: { size: 10 }, callback: v => 'Rp ' + (v/1000).toLocaleString() + 'k' }
                    }
                },
                plugins: {
                    tooltip: {
                        backgroundColor: '#fff',
                        titleColor: '#1d2b31',
                        bodyColor: '#657d86',
                        borderColor: '#e8edf0',
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 10,
                        callbacks: { label: ctx => 'Rp ' + ctx.parsed.y.toLocaleString() }
                    }
                },
                animation: { duration: 1200 }
            }
        });
    }

    // ========== ANIMATE BARS ON LOAD ==========
    setTimeout(() => {
        document.querySelectorAll('.hbar-fill, .status-panel-fill, .bottom-bar-fill').forEach(el => {
            const w = el.style.width;
            el.style.width = '0';
            setTimeout(() => { el.style.width = w; }, 100);
        });
    }, 300);
    </script>
</body>
</html>
