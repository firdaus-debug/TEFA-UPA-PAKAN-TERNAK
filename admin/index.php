<?php
// Load koneksi database dan paksa akses hanya untuk admin
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin(); // Redirect ke login jika bukan admin

/** @var PDO $pdo */

// === STAT CARDS: Ambil angka-angka ringkasan untuk kartu statistik ===
$totalProduk     = $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn(); // Total semua produk
$totalMitra      = $pdo->query("SELECT COUNT(*) FROM mitra WHERE status='aktif'")->fetchColumn(); // Mitra aktif
$totalTransaksi  = $pdo->query("SELECT COUNT(*) FROM transaksi")->fetchColumn(); // Semua transaksi
$totalPending    = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status='pending'")->fetchColumn(); // Pesanan menunggu
$totalUser       = $pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn(); // Jumlah user
$totalPendapatan = $pdo->query("SELECT COALESCE(SUM(total_harga),0) FROM transaksi WHERE status='selesai'")->fetchColumn(); // Total pendapatan
$totalDiproses   = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status='diproses'")->fetchColumn(); // Sedang diproses
$totalSelesai    = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status='selesai'")->fetchColumn(); // Sudah selesai
$totalDibatalkan = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status='dibatalkan'")->fetchColumn(); // Dibatalkan
$totalDikirim    = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status='dikirim'")->fetchColumn(); // Dalam pengiriman

// Periode bulan ini dan bulan lalu untuk perbandingan
$bln   = date('Y-m');  // Format: 2026-05
$blnLL = date('Y-m', strtotime('-1 month')); // Bulan lalu
$trxBln   = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE DATE_FORMAT(created_at,'%Y-%m')='$bln'")->fetchColumn(); // Transaksi bulan ini
$trxBlnLL = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE DATE_FORMAT(created_at,'%Y-%m')='$blnLL'")->fetchColumn(); // Transaksi bulan lalu
$pdpBln   = $pdo->query("SELECT COALESCE(SUM(total_harga),0) FROM transaksi WHERE status='selesai' AND DATE_FORMAT(created_at,'%Y-%m')='$bln'")->fetchColumn(); // Pendapatan bulan ini
$pdpBlnLL = $pdo->query("SELECT COALESCE(SUM(total_harga),0) FROM transaksi WHERE status='selesai' AND DATE_FORMAT(created_at,'%Y-%m')='$blnLL'")->fetchColumn(); // Pendapatan bulan lalu

// Fungsi hitung pertumbuhan persentase (growth rate) dibanding bulan lalu
function gr($now, $old) {
    if ($old == 0) return $now > 0 ? 100 : 0; // Hindari pembagian nol
    return round((($now - $old) / $old) * 100, 1);
}
$grTrx = gr($trxBln, $trxBlnLL); // Pertumbuhan transaksi
$grPdp = gr($pdpBln, $pdpBlnLL); // Pertumbuhan pendapatan

// Data transaksi 6 bulan terakhir untuk chart bar
$grafikTrx = $pdo->query("
    SELECT DATE_FORMAT(created_at,'%Y-%m') as bln,
           SUM(CASE WHEN status='selesai' THEN 1 ELSE 0 END) as selesai,
           SUM(CASE WHEN status='dibatalkan' THEN 1 ELSE 0 END) as dibatalkan,
           COUNT(*) as total
    FROM transaksi
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at,'%Y-%m')
    ORDER BY bln ASC
")->fetchAll();

// Data produksi 6 bulan terakhir untuk chart line
$grafikProduksi = $pdo->query("
    SELECT DATE_FORMAT(tanggal_produksi,'%Y-%m') as bln,
           COALESCE(SUM(jumlah_produksi),0) as total_kg
    FROM produksi
    WHERE tanggal_produksi >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(tanggal_produksi,'%Y-%m')
    ORDER BY bln ASC
")->fetchAll();

// Data pendapatan 6 bulan terakhir untuk chart
$grafikPendapatan = $pdo->query("
    SELECT DATE_FORMAT(created_at,'%Y-%m') as bln,
           COALESCE(SUM(total_harga),0) as total
    FROM transaksi
    WHERE status='selesai' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at,'%Y-%m')
    ORDER BY bln ASC
")->fetchAll();

// Target produksi bulan ini (dalam kg)
$targetBulan = 5000; // Target statis: 5000 kg
$produksiBln = $pdo->query("SELECT COALESCE(SUM(jumlah_produksi),0) FROM produksi WHERE DATE_FORMAT(tanggal_produksi,'%Y-%m')='$bln'")->fetchColumn();
$sisaTarget  = max(0, $targetBulan - $produksiBln); // Sisa target yang belum tercapai
$pctTarget   = min(round(($produksiBln / $targetBulan) * 100), 100); // Persentase pencapaian

// Distribusi produk aktif berdasarkan kategori
$distribusiProduk = $pdo->query("
    SELECT kategori, COUNT(*) as jumlah, COALESCE(SUM(stok),0) as total_stok
    FROM produk WHERE status='aktif'
    GROUP BY kategori
")->fetchAll();

// 6 transaksi terbaru untuk tabel dashboard
$transaksiTerbaru = $pdo->query("
    SELECT t.*, u.nama as nama_user
    FROM transaksi t LEFT JOIN users u ON t.id_user = u.id
    ORDER BY t.created_at DESC LIMIT 6
")->fetchAll();

// Produk dengan stok rendah (di bawah 100 unit)
$stokRendah  = $pdo->query("SELECT * FROM produk WHERE stok < 100 AND status='aktif' ORDER BY stok ASC LIMIT 5")->fetchAll();
// Bahan baku dengan stok rendah (di bawah 200 kg)
$bahanRendah = $pdo->query("SELECT * FROM stok_bahan WHERE jumlah < 200 ORDER BY jumlah ASC LIMIT 4")->fetchAll();

// Data user yang sedang login
$user = getUserData();
$page = 'dashboard'; // Penanda halaman aktif untuk sidebar
$monthNames = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des']; // Label bulan

// Mapping kode kategori ke label yang mudah dibaca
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
    <title>Dashboard Admin — TEFA UPA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="admin-style.css?v=<?= filemtime(__DIR__.'/admin-style.css') ?>">
    <style>
        /* ── TOP PROGRESS BAR ─────────────────────── */
        #page-progress {
            position: fixed; top:0; left:0; z-index:9999;
            height: 3px; width: 0;
            background: linear-gradient(90deg, #14b8a6, #a78bfa, #fbbf24, #fb7185);
            background-size: 300% 100%;
            animation: progressGradient 1.5s linear infinite;
            border-radius: 0 3px 3px 0;
            box-shadow: 0 0 12px rgba(20,184,166,0.6);
            transition: width 0.4s ease;
        }
        @keyframes progressGradient {
            0%   { background-position: 0% 50%; }
            100% { background-position: 300% 50%; }
        }

        /* ── SKELETON SHIMMER ─────────────────────── */
        .skeleton-chart {
            height: 248px; border-radius: 10px;
            background: linear-gradient(90deg, #f0f4f8 25%, #e2e8f0 50%, #f0f4f8 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
            margin: 16px 20px 20px;
        }
        .skeleton-chart-sm {
            height: 220px; border-radius: 10px;
            background: linear-gradient(90deg, #f0f4f8 25%, #e2e8f0 50%, #f0f4f8 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
            margin: 16px 20px 20px;
        }
        @keyframes shimmer {
            0%   { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        .chart-canvas-wrap { display:none; }
        .chart-canvas-wrap.loaded { display:block; }

        /* ── PROGRESS RING on chart cards ────────────── */
        .card-progress-ring {
            display: flex; align-items: center; gap: 8px;
        }
        .ring-svg {
            width: 36px; height: 36px;
            transform: rotate(-90deg);
            flex-shrink: 0;
        }
        .ring-svg circle {
            fill: none;
            stroke-width: 3.5;
            stroke-linecap: round;
        }
        .ring-bg   { stroke: #f1f5f9; }
        .ring-fill { stroke-dasharray: 88; stroke-dashoffset: 88; transition: stroke-dashoffset 1.8s cubic-bezier(0.4,0,0.2,1); }
        .ring-label {
            font-size: 0.72rem; font-weight: 800;
            color: var(--text-1); min-width: 30px;
        }
        /* ============================================================
           ADMIN DASHBOARD v3 — Vibrant Colorful Edition
        ============================================================ */
        :root {
            --teal:      #0d9488; --teal-l: #14b8a6; --teal-bg: #ccfbf1;
            --violet:    #7c3aed; --violet-l: #a78bfa; --violet-bg: #ede9fe;
            --amber:     #d97706; --amber-l: #fbbf24; --amber-bg: #fef3c7;
            --rose:      #e11d48; --rose-l:  #fb7185; --rose-bg:  #ffe4e6;
            --indigo:    #4f46e5; --indigo-l:#818cf8; --indigo-bg:#e0e7ff;
            --emerald:   #059669; --emerald-l:#34d399; --emerald-bg:#d1fae5;
            --sky:       #0284c7; --sky-l:   #38bdf8; --sky-bg:   #e0f2fe;

            --bg:    #f0f4f8;
            --white: #ffffff;
            --card-border: rgba(0,0,0,0.06);
            --text-1: #0f172a;
            --text-2: #475569;
            --text-3: #94a3b8;
            --radius: 18px;
            --radius-sm: 12px;
            --shadow: 0 1px 3px rgba(0,0,0,0.05), 0 8px 24px rgba(0,0,0,0.06);
            --shadow-hover: 0 4px 6px rgba(0,0,0,0.07), 0 16px 40px rgba(0,0,0,0.10);
        }

        body { background: var(--bg); }
        .admin-content { padding: 28px 32px 56px; }

        /* ── WELCOME BANNER ────────────────────────── */
        .welcome-banner {
            background: linear-gradient(135deg, #064e47 0%, #0d9488 50%, #14b8a6 100%);
            border-radius: var(--radius);
            padding: 28px 32px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(13,148,136,0.35);
        }
        .welcome-banner::before {
            content: '';
            position: absolute;
            top: -60%; right: -10%;
            width: 320px; height: 320px;
            border-radius: 50%;
            background: rgba(255,255,255,0.06);
        }
        .welcome-banner::after {
            content: '';
            position: absolute;
            bottom: -80%; left: 30%;
            width: 260px; height: 260px;
            border-radius: 50%;
            background: rgba(255,255,255,0.04);
        }
        .wb-left { position: relative; z-index: 2; }
        .wb-greeting {
            font-size: 0.82rem;
            font-weight: 600;
            color: rgba(255,255,255,0.7);
            margin-bottom: 4px;
        }
        .wb-title {
            font-size: 1.6rem;
            font-weight: 900;
            color: #fff;
            margin-bottom: 6px;
            letter-spacing: -0.5px;
        }
        .wb-title span { color: #fde68a; }
        .wb-sub {
            font-size: 0.82rem;
            color: rgba(255,255,255,0.68);
        }
        .wb-right {
            position: relative; z-index: 2;
            display: flex; gap: 12px;
        }
        .wb-stat {
            background: rgba(255,255,255,0.12);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.18);
            border-radius: 14px;
            padding: 14px 20px;
            text-align: center;
            min-width: 100px;
        }
        .wb-stat-num {
            font-size: 1.5rem;
            font-weight: 900;
            color: #fff;
            letter-spacing: -1px;
            line-height: 1;
        }
        .wb-stat-label {
            font-size: 0.68rem;
            color: rgba(255,255,255,0.65);
            font-weight: 600;
            margin-top: 4px;
        }

        /* ── KPI CARDS ────────────────────────────── */
        .kpi-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 22px;
        }
        .kpi-card {
            border-radius: var(--radius);
            padding: 22px 22px 18px;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: transform 0.25s, box-shadow 0.25s;
            animation: fadeUp 0.5s ease both;
            cursor: pointer;
        }
        .kpi-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }
        .kpi-card::before {
            content: '';
            position: absolute;
            top: -30%; right: -15%;
            width: 110px; height: 110px;
            border-radius: 50%;
            background: rgba(255,255,255,0.12);
        }
        .kpi-card::after {
            content: '';
            position: absolute;
            bottom: -40%; left: 60%;
            width: 80px; height: 80px;
            border-radius: 50%;
            background: rgba(255,255,255,0.08);
        }

        /* Gradient presets per card */
        .kpi-teal    { background: linear-gradient(135deg, #0d9488, #14b8a6, #5eead4); color:#fff; }
        .kpi-violet  { background: linear-gradient(135deg, #6d28d9, #7c3aed, #a78bfa); color:#fff; }
        .kpi-amber   { background: linear-gradient(135deg, #b45309, #d97706, #fbbf24); color:#fff; }
        .kpi-rose    { background: linear-gradient(135deg, #be185d, #e11d48, #fb7185); color:#fff; }

        .kpi-icon {
            width: 44px; height: 44px;
            border-radius: 12px;
            background: rgba(255,255,255,0.2);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem;
            color: #fff;
            margin-bottom: 14px;
            position: relative; z-index: 2;
        }
        .kpi-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: rgba(255,255,255,0.75);
            margin-bottom: 4px;
            position: relative; z-index: 2;
        }
        .kpi-num {
            font-size: 2.2rem;
            font-weight: 900;
            color: #fff;
            letter-spacing: -2px;
            line-height: 1;
            margin-bottom: 10px;
            position: relative; z-index: 2;
        }
        .kpi-num.sm { font-size: 1.15rem; letter-spacing: -0.5px; }
        .kpi-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.68rem;
            font-weight: 700;
            background: rgba(255,255,255,0.22);
            color: #fff;
            position: relative; z-index: 2;
        }
        .kpi-link {
            position: absolute;
            bottom: 16px; right: 16px;
            width: 32px; height: 32px;
            background: rgba(255,255,255,0.18);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 0.78rem;
            text-decoration: none;
            transition: background 0.2s;
            z-index: 2;
        }
        .kpi-link:hover { background: rgba(255,255,255,0.32); }

        /* ── CHART ROW ────────────────────────────── */
        .chart-row {
            display: grid;
            grid-template-columns: 1.8fr 1fr;
            gap: 18px;
            margin-bottom: 18px;
        }
        .chart-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            margin-bottom: 18px;
        }
        .dash-card {
            background: var(--white);
            border-radius: var(--radius);
            border: 1px solid var(--card-border);
            box-shadow: var(--shadow);
            overflow: hidden;
            animation: fadeUp 0.5s ease both;
        }
        .dash-card-header {
            padding: 18px 22px 14px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            border-bottom: 1px solid #f1f5f9;
        }
        .dash-card-title {
            font-size: 0.97rem;
            font-weight: 800;
            color: var(--text-1);
            margin-bottom: 2px;
        }
        .dash-card-sub {
            font-size: 0.73rem;
            color: var(--text-3);
            font-weight: 500;
        }
        .card-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.68rem;
            font-weight: 700;
        }
        .cb-teal    { background: var(--teal-bg); color: var(--teal); }
        .cb-violet  { background: var(--violet-bg); color: var(--violet); }
        .cb-amber   { background: var(--amber-bg); color: var(--amber); }
        .cb-emerald { background: var(--emerald-bg); color: var(--emerald); }
        .cb-rose    { background: var(--rose-bg); color: var(--rose); }
        .cb-sky     { background: var(--sky-bg); color: var(--sky); }

        .chart-area  { padding: 16px 20px 20px; height: 248px; position: relative; }
        .chart-area canvas  { width:100%!important; height:100%!important; }
        .chart-area-sm { padding: 16px 20px 20px; height: 220px; position: relative; }
        .chart-area-sm canvas { width:100%!important; height:100%!important; }

        /* Donut center */
        .donut-wrap { position: relative; width: 160px; height: 160px; margin: 0 auto; }
        .donut-wrap canvas { width:160px!important; height:160px!important; }
        .donut-center {
            position: absolute; top:50%; left:50%;
            transform: translate(-50%,-50%);
            text-align: center;
        }
        .donut-num  { display:block; font-size:1.85rem; font-weight:900; color:var(--text-1); letter-spacing:-2px; line-height:1; }
        .donut-sub  { display:block; font-size:0.68rem; color:var(--text-3); font-weight:600; margin-top:2px; }

        .target-body {
            padding: 18px 22px 20px;
            display: flex; flex-direction: column;
            align-items: center; gap: 14px;
        }
        .target-stats {
            display: flex; width: 100%; justify-content: space-around;
            padding: 12px 0;
            border-top: 1px solid #f1f5f9;
        }
        .ts-item { text-align: center; }
        .ts-num  { font-size: 1rem; font-weight: 800; color: var(--text-1); }
        .ts-label { font-size: 0.68rem; color: var(--text-3); font-weight:600; }

        /* ── TRANSAKSI TABLE ──────────────────────── */
        .table-section {
            background: var(--white);
            border-radius: var(--radius);
            border: 1px solid var(--card-border);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 18px;
            animation: fadeUp 0.5s ease both;
        }
        .table-header {
            padding: 18px 22px;
            display: flex; align-items: center; justify-content: space-between;
            border-bottom: 1px solid #f1f5f9;
            background: linear-gradient(135deg, #f8fafc 0%, #f0f9ff 100%);
        }
        .table-title { font-size: 0.97rem; font-weight: 800; color: var(--text-1); }
        .search-box {
            display: flex; align-items: center; gap: 8px;
            padding: 8px 14px;
            background: #fff;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.8rem;
        }
        .search-box input {
            border: none; background: transparent;
            font-family: inherit; font-size: 0.8rem; color: var(--text-1);
            outline: none; width: 160px;
        }
        .search-box input::placeholder { color: var(--text-3); }
        .btn-ext {
            width: 36px; height: 36px;
            background: linear-gradient(135deg, var(--teal), var(--teal-l));
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 0.78rem;
            text-decoration: none; transition: all 0.2s;
        }
        .btn-ext:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(13,148,136,0.4); }

        .mod-table { width: 100%; border-collapse: collapse; }
        .mod-table th {
            padding: 10px 16px;
            background: #f8fafc;
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--text-3);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-align: left;
            border-bottom: 1px solid #f1f5f9;
        }
        .mod-table td {
            padding: 13px 16px;
            font-size: 0.83rem;
            color: var(--text-1);
            border-bottom: 1px solid #f8fafc;
            vertical-align: middle;
        }
        .mod-table tbody tr:last-child td { border-bottom: none; }
        .mod-table tbody tr:hover td { background: #fafcff; }

        .ua-wrap { display:flex; align-items:center; gap:10px; }
        .ua-avatar {
            width: 36px; height: 36px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.72rem; font-weight: 800; flex-shrink: 0;
        }
        .ua-name { font-weight: 600; font-size: 0.82rem; }
        .ua-sub  { font-size: 0.68rem; color: var(--text-3); margin-top:1px; }
        .trx-code {
            font-family: monospace; font-size: 0.76rem;
            background: #f0fdf4; padding: 3px 8px; border-radius: 5px;
            color: #065f46; font-weight: 700; border: 1px solid #bbf7d0;
        }

        .sp {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 4px 11px; border-radius: 20px;
            font-size: 0.7rem; font-weight: 700;
        }
        .sp-selesai    { background:#d1fae5; color:#065f46; }
        .sp-pending    { background:#fef3c7; color:#92400e; }
        .sp-diproses   { background:#e0e7ff; color:#3730a3; }
        .sp-dikirim    { background:#e0f2fe; color:#0369a1; }
        .sp-dibatalkan { background:#ffe4e6; color:#9f1239; }

        .act-a {
            width: 32px; height: 32px;
            background: var(--sky-bg);
            color: var(--sky);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.8rem; text-decoration: none; transition: all 0.2s;
        }
        .act-a:hover { background: var(--sky); color: #fff; }

        /* ── BOTTOM 3-COL ─────────────────────────── */
        .bottom-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 18px;
        }
        .mini-card {
            background: var(--white);
            border-radius: var(--radius);
            border: 1px solid var(--card-border);
            box-shadow: var(--shadow);
            overflow: hidden;
            animation: fadeUp 0.5s ease both;
        }
        .mini-header {
            padding: 14px 18px;
            border-bottom: 1px solid #f1f5f9;
            display: flex; align-items: center; justify-content: space-between;
        }
        .mini-title {
            font-size: 0.85rem; font-weight: 700; color: var(--text-1);
            display: flex; align-items: center; gap: 8px;
        }
        .mini-title-icon {
            width: 28px; height: 28px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.75rem;
        }
        .mti-rose    { background: var(--rose-bg); color: var(--rose); }
        .mti-amber   { background: var(--amber-bg); color: var(--amber); }
        .mti-violet  { background: var(--violet-bg); color: var(--violet); }

        .mini-body { padding: 4px 0; max-height: 280px; overflow-y: auto; }
        .mini-body::-webkit-scrollbar { width:3px; }
        .mini-body::-webkit-scrollbar-thumb { background:#e2e8f0; border-radius:4px; }

        .mini-item {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 18px;
            border-bottom: 1px solid #f8fafc;
            transition: background 0.15s;
        }
        .mini-item:last-child { border-bottom: none; }
        .mini-item:hover { background: #fafcff; }
        .mi-icon {
            width: 34px; height: 34px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.8rem; flex-shrink: 0;
        }
        .mi-icon-rose   { background: var(--rose-bg);   color: var(--rose); }
        .mi-icon-amber  { background: var(--amber-bg);  color: var(--amber); }
        .mi-icon-teal   { background: var(--teal-bg);   color: var(--teal); }
        .mi-icon-violet { background: var(--violet-bg); color: var(--violet); }
        .mi-icon-sky    { background: var(--sky-bg);    color: var(--sky); }
        .mi-icon-emerald{ background: var(--emerald-bg);color: var(--emerald); }

        .mi-info { flex: 1; min-width: 0; }
        .mi-name { font-size: 0.79rem; font-weight: 600; color: var(--text-1); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .mi-bar  { height: 4px; background: #f0f4f8; border-radius: 10px; margin-top: 5px; overflow: hidden; }
        .mi-fill { height: 100%; border-radius: 10px; transition: width 1.2s cubic-bezier(0.4,0,0.2,1); }
        .fill-rose    { background: linear-gradient(90deg, #e11d48, #fb7185); }
        .fill-amber   { background: linear-gradient(90deg, #d97706, #fbbf24); }
        .fill-violet  { background: linear-gradient(90deg, #7c3aed, #a78bfa); }
        .fill-teal    { background: linear-gradient(90deg, #0d9488, #5eead4); }
        .mi-val { font-size: 0.8rem; font-weight: 800; flex-shrink: 0; }

        .mini-empty {
            text-align: center; padding: 30px 16px; color: var(--text-3);
        }
        .mini-empty i { font-size: 1.6rem; opacity:0.3; margin-bottom:6px; display:block; }
        .mini-empty span { font-size: 0.78rem; }

        /* ── TOPBAR EXTRAS ─────────────────────────── */
        .topbar-title  { font-size: 1.2rem; font-weight: 800; color: var(--text-1); }
        .topbar-date {
            display: flex; align-items: center; gap: 7px;
            padding: 6px 14px;
            background: linear-gradient(135deg, #f0fdf4, #ccfbf1);
            border: 1px solid #a7f3d0;
            border-radius: 10px;
            font-size: 0.76rem; color: #047857; font-weight: 600;
        }

        /* ── CHART LEGEND ─────────────────────────── */
        .chart-legend {
            display: flex; gap: 14px; flex-wrap: wrap;
            padding: 0 22px 14px;
        }
        .cl-item {
            display: flex; align-items: center; gap: 6px;
            font-size: 0.74rem; color: var(--text-2); font-weight: 600;
        }
        .cl-dot { width: 8px; height: 8px; border-radius: 50%; }

        /* ── KPI counter flash ───────────────────── */
        @keyframes kpiPop {
            0%   { transform: scale(1); }
            40%  { transform: scale(1.08); }
            100% { transform: scale(1); }
        }
        .kpi-num.popping { animation: kpiPop 0.4s ease; }

        /* ── ANIMATIONS ──────────────────────────── */
        @keyframes fadeUp {
            from { opacity:0; transform:translateY(16px); }
            to   { opacity:1; transform:translateY(0); }
        }
        .kpi-card:nth-child(1) { animation-delay: 0.05s; }
        .kpi-card:nth-child(2) { animation-delay: 0.10s; }
        .kpi-card:nth-child(3) { animation-delay: 0.15s; }
        .kpi-card:nth-child(4) { animation-delay: 0.20s; }

        /* ══════════════════════════════════════════
           RESPONSIVE — Full Mobile-First Overhaul
        ══════════════════════════════════════════ */

        /* ── Tablet landscape & small desktop (≤1280px) ── */
        @media (max-width: 1280px) {
            .kpi-row     { grid-template-columns: repeat(2, 1fr); }
            .chart-row   { grid-template-columns: 1fr; }
            .chart-row-2 { grid-template-columns: 1fr; }
            .bottom-row  { grid-template-columns: 1fr 1fr; }
        }

        /* ── Tablet portrait (≤1024px) ── */
        @media (max-width: 1024px) {
            .wb-right        { gap: 8px; }
            .wb-stat         { min-width: 80px; padding: 10px 14px; }
            .wb-stat-num     { font-size: 1.25rem; }
            .admin-content   { padding: 20px 20px 48px; }
            .card-progress-ring .ring-label { min-width: 24px; font-size: 0.68rem; }
        }

        /* ── Tablet / large phone (≤900px) ── */
        @media (max-width: 900px) {
            .wb-right        { display: none; }
            .bottom-row      { grid-template-columns: 1fr; }
            .chart-row       { grid-template-columns: 1fr; }
            .chart-row-2     { grid-template-columns: 1fr; }
            /* Status dist card: stack vertically */
            .dist-inner      { flex-direction: column; align-items: center; }
        }

        /* ── Phone landscape / tablet small (≤768px) ── */
        @media (max-width: 768px) {
            .admin-content   { padding: 12px 12px 72px; }

            /* Welcome banner */
            .welcome-banner  { padding: 18px 18px; flex-direction: column; gap: 0; }
            .wb-title        { font-size: 1.25rem; }
            .wb-sub          { font-size: 0.75rem; }
            .wb-right        { display: none; }

            /* KPI cards */
            .kpi-row         { grid-template-columns: 1fr 1fr; gap: 10px; }
            .kpi-num         { font-size: 1.75rem; }
            .kpi-num.sm      { font-size: 1rem; }
            .kpi-icon        { width: 38px; height: 38px; font-size: 1rem; margin-bottom: 10px; }
            .kpi-card        { padding: 16px 16px 36px; }

            /* Chart rows: single column */
            .chart-row       { grid-template-columns: 1fr; gap: 12px; }
            .chart-row-2     { grid-template-columns: 1fr; gap: 12px; }
            .bottom-row      { grid-template-columns: 1fr; gap: 12px; }

            /* Chart heights: reduce on mobile */
            .chart-area      { height: 200px; padding: 12px 14px 16px; }
            .chart-area-sm   { height: 180px; padding: 12px 14px 16px; }
            .skeleton-chart  { height: 200px; margin: 12px 14px 16px; }
            .skeleton-chart-sm { height: 180px; margin: 12px 14px 16px; }

            /* Progress ring — shrink on mobile */
            .ring-svg        { width: 28px; height: 28px; }
            .card-progress-ring { gap: 5px; }
            .ring-label      { display: none; }
            .dash-card-header { flex-wrap: wrap; gap: 8px; padding: 14px 16px 10px; }
            .dash-card-title { font-size: 0.9rem; }
            .dash-card-sub   { font-size: 0.7rem; }

            /* Table header: stack search */
            .table-header    { flex-wrap: wrap; gap: 10px; padding: 14px 16px; }
            .search-box      { width: 100%; }
            .search-box input { width: 100%; }

            /* Table: hide less critical columns */
            .mod-table th:nth-child(3),
            .mod-table td:nth-child(3),
            .mod-table th:nth-child(4),
            .mod-table td:nth-child(4) { display: none; }

            /* Mini cards */
            .mini-header     { padding: 12px 14px; }
            .mini-item       { padding: 9px 14px; }

            /* Target section */
            .target-body     { padding: 14px 16px 16px; }

            /* Topbar */
            .topbar-date     { display: none; }
            .topbar-title    { font-size: 1rem; }
            .user-info       { display: none; }
        }

        /* ── Phone portrait (≤480px) ── */
        @media (max-width: 480px) {
            .admin-content   { padding: 10px 10px 72px; }
            .welcome-banner  { padding: 16px; border-radius: 14px; }
            .wb-title        { font-size: 1.1rem; }
            .wb-greeting     { font-size: 0.75rem; }

            /* KPI: 1 column on very small screens */
            .kpi-row         { grid-template-columns: 1fr 1fr; gap: 8px; }
            .kpi-num         { font-size: 1.5rem; letter-spacing: -1px; }
            .kpi-num.sm      { font-size: 0.88rem; }
            .kpi-card        { padding: 14px 14px 34px; border-radius: 14px; }
            .kpi-label       { font-size: 0.7rem; }
            .kpi-badge       { font-size: 0.62rem; padding: 2px 7px; }
            .kpi-icon        { width: 34px; height: 34px; font-size: 0.9rem; }

            /* Charts */
            .chart-area      { height: 180px; }
            .chart-area-sm   { height: 160px; }
            .skeleton-chart  { height: 180px; }
            .skeleton-chart-sm { height: 160px; }

            /* Donut */
            .donut-wrap      { width: 130px; height: 130px; }
            .donut-num       { font-size: 1.5rem; }
            .target-stats    { gap: 4px; }
            .ts-num          { font-size: 0.88rem; }

            /* Table: hide more columns */
            .mod-table th:nth-child(5),
            .mod-table td:nth-child(5) { display: none; }
            .mod-table td    { padding: 10px 10px; font-size: 0.78rem; }
            .mod-table th    { padding: 8px 10px; }
            .ua-avatar       { width: 30px; height: 30px; font-size: 0.65rem; }
            .ua-sub          { display: none; }

            /* Mini items */
            .mini-item       { padding: 8px 12px; }
            .mi-icon         { width: 28px; height: 28px; font-size: 0.72rem; }
            .mi-name         { font-size: 0.75rem; }
            .mi-val          { font-size: 0.74rem; }

            /* Topbar */
            .topbar          { padding: 10px 14px; }
            .topbar-right    { gap: 8px; }
            .user-avatar     { width: 32px; height: 32px; font-size: 0.8rem; }
            .topbar-logout   { width: 32px; height: 32px; font-size: 0.85rem; }

            /* Card radius reduce */
            .dash-card, .table-section, .mini-card { border-radius: 14px; }
        }

        /* ── Very small phones (≤360px) ── */
        @media (max-width: 360px) {
            .kpi-row         { grid-template-columns: 1fr; }
            .kpi-card        { padding: 14px 14px 30px; }
        }
    </style>
</head>
<body>
<!-- TOP PROGRESS BAR -->
<div id="page-progress"></div>
<div class="admin-layout">
    <!-- Mobile sidebar backdrop -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <?php include 'sidebar.php'; ?>
    <main class="admin-main">

        <!-- TOPBAR -->
        <header class="topbar">
            <button class="topbar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
            <span class="topbar-title">Dashboard</span>
            <div class="topbar-right">
                <div class="topbar-date">
                    <i class="fas fa-calendar-day"></i>
                    <span><?= date('d M Y') ?></span>
                </div>
                <div class="topbar-user">
                    <div class="user-avatar"><i class="fas fa-user-shield"></i></div>
                    <div class="user-info">
                        <span class="user-name"><?= htmlspecialchars($user['nama'] ?? 'Admin') ?></span>
                        <span class="user-role">Super Admin</span>
                    </div>
                </div>
                <a href="/upa/logout.php" class="topbar-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
            </div>
        </header>

        <div class="admin-content">

            <!-- ══ WELCOME BANNER ══ -->
            <div class="welcome-banner">
                <div class="wb-left">
                    <div class="wb-greeting">👋 Selamat datang kembali,</div>
                    <div class="wb-title"><?= htmlspecialchars($user['nama'] ?? 'Administrator') ?> <span>✨</span></div>
                    <div class="wb-sub">
                        <i class="fas fa-clock" style="opacity:.7"></i>
                        <?= date('l, d F Y — H:i') ?> WIB &nbsp;·&nbsp;
                        TEFA Pakan Ternak Control Panel
                    </div>
                </div>
                <div class="wb-right">
                    <div class="wb-stat">
                        <div class="wb-stat-num"><?= number_format($totalPending) ?></div>
                        <div class="wb-stat-label">Pesanan Pending</div>
                    </div>
                    <div class="wb-stat">
                        <div class="wb-stat-num"><?= number_format($trxBln) ?></div>
                        <div class="wb-stat-label">Transaksi Bulan Ini</div>
                    </div>
                    <div class="wb-stat">
                        <div class="wb-stat-num"><?= $pctTarget ?>%</div>
                        <div class="wb-stat-label">Target Produksi</div>
                    </div>
                </div>
            </div>

            <!-- ══ 4 KPI CARDS ══ -->
            <div class="kpi-row">

                <!-- Pesanan Pending -->
                <div class="kpi-card kpi-rose">
                    <div class="kpi-icon"><i class="fas fa-clock"></i></div>
                    <div class="kpi-label">Pesanan Pending</div>
                    <div class="kpi-num" data-count="<?= (int)$totalPending ?>" data-prefix="" data-suffix="">0</div>
                    <div class="kpi-badge"><i class="fas fa-circle" style="font-size:0.45rem"></i> Menunggu diproses</div>
                    <a href="transaksi.php" class="kpi-link"><i class="fas fa-arrow-up-right-from-square"></i></a>
                </div>

                <!-- Total Transaksi -->
                <div class="kpi-card kpi-teal">
                    <div class="kpi-icon"><i class="fas fa-receipt"></i></div>
                    <div class="kpi-label">Total Transaksi</div>
                    <div class="kpi-num" data-count="<?= (int)$totalTransaksi ?>" data-prefix="" data-suffix="">0</div>
                    <div class="kpi-badge">
                        <i class="fas fa-arrow-up"></i>
                        <span data-count="<?= (int)$trxBln ?>" data-prefix="" data-suffix=" bulan ini">0 bulan ini</span>
                    </div>
                    <a href="transaksi.php" class="kpi-link"><i class="fas fa-arrow-up-right-from-square"></i></a>
                </div>

                <!-- Total Pendapatan -->
                <div class="kpi-card kpi-amber">
                    <div class="kpi-icon"><i class="fas fa-coins"></i></div>
                    <div class="kpi-label">Total Pendapatan</div>
                    <div class="kpi-num sm" data-count="<?= (int)$totalPendapatan ?>" data-prefix="Rp " data-suffix="" data-format="currency">Rp 0</div>
                    <div class="kpi-badge">
                        <i class="fas fa-arrow-<?= $grPdp >= 0 ? 'up' : 'down' ?>"></i>
                        <?= abs($grPdp) ?>% vs bln lalu
                    </div>
                    <a href="transaksi.php" class="kpi-link"><i class="fas fa-arrow-up-right-from-square"></i></a>
                </div>

                <!-- Produk Aktif -->
                <div class="kpi-card kpi-violet">
                    <div class="kpi-icon"><i class="fas fa-box-open"></i></div>
                    <div class="kpi-label">Produk Aktif</div>
                    <div class="kpi-num" data-count="<?= (int)$totalProduk ?>" data-prefix="" data-suffix="">0</div>
                    <div class="kpi-badge">
                        <i class="fas fa-handshake"></i>
                        <span data-count="<?= (int)$totalMitra ?>" data-prefix="" data-suffix=" mitra aktif">0 mitra aktif</span>
                    </div>
                    <a href="produk.php" class="kpi-link"><i class="fas fa-arrow-up-right-from-square"></i></a>
                </div>

            </div><!-- /kpi-row -->

            <!-- ══ CHART ROW 1: Transaksi 6 Bln + Target Produksi ══ -->
            <div class="chart-row">

                <!-- Transaksi Overview Bar Chart -->
                <div class="dash-card">
                    <div class="dash-card-header">
                        <div>
                            <div class="dash-card-title">Tren Transaksi 6 Bulan</div>
                            <div class="dash-card-sub">Pesanan selesai vs dibatalkan per bulan</div>
                        </div>
                        <div class="card-progress-ring">
                            <svg class="ring-svg" viewBox="0 0 32 32">
                                <circle class="ring-bg"   cx="16" cy="16" r="14"/>
                                <circle class="ring-fill" cx="16" cy="16" r="14" stroke="#0d9488"
                                    data-pct="<?= $totalTransaksi > 0 ? min(round(($totalSelesai/$totalTransaksi)*100),100) : 0 ?>"/>
                            </svg>
                            <span class="ring-label" data-count="<?= $totalTransaksi > 0 ? min(round(($totalSelesai/$totalTransaksi)*100),100) : 0 ?>" data-suffix="%">0%</span>
                            <span class="card-badge cb-teal">6 Bulan</span>
                        </div>
                    </div>
                    <div class="skeleton-chart" id="skel-trx"></div>
                    <div class="chart-canvas-wrap" id="wrap-trx">
                        <div class="chart-area">
                            <canvas id="chartTrxBar"></canvas>
                        </div>
                        <div class="chart-legend">
                            <div class="cl-item"><div class="cl-dot" style="background:#0d9488"></div> Selesai</div>
                            <div class="cl-item"><div class="cl-dot" style="background:#e11d48"></div> Dibatalkan</div>
                            <div class="cl-item"><div class="cl-dot" style="background:#94a3b8"></div> Total</div>
                        </div>
                    </div>
                </div>

                <!-- Target Produksi Donut -->
                <div class="dash-card">
                    <div class="dash-card-header">
                        <div>
                            <div class="dash-card-title">Target Produksi</div>
                            <div class="dash-card-sub">Pencapaian bulan <?= date('F Y') ?></div>
                        </div>
                        <div class="card-progress-ring">
                            <svg class="ring-svg" viewBox="0 0 32 32">
                                <circle class="ring-bg"   cx="16" cy="16" r="14"/>
                                <circle class="ring-fill" cx="16" cy="16" r="14" stroke="#7c3aed"
                                    data-pct="<?= $pctTarget ?>"/>
                            </svg>
                            <span class="ring-label" data-count="<?= $pctTarget ?>" data-suffix="%">0%</span>
                            <span class="card-badge cb-violet">Bulan Ini</span>
                        </div>
                    </div>
                    <div id="skel-target" class="skeleton-chart" style="height:200px"></div>
                    <div class="chart-canvas-wrap" id="wrap-target">
                    <div class="target-body">
                        <div class="donut-wrap">
                            <canvas id="chartTarget"></canvas>
                            <div class="donut-center">
                                <span class="donut-num" data-count="<?= $pctTarget ?>" data-suffix="%">0%</span>
                                <span class="donut-sub">Tercapai</span>
                            </div>
                        </div>
                        <div class="target-stats">
                            <div class="ts-item">
                                <div class="ts-num" style="color:#7c3aed"><?= number_format($produksiBln) ?> <span style="font-size:0.65rem;font-weight:600;opacity:.7">kg</span></div>
                                <div class="ts-label">Diproduksi</div>
                            </div>
                            <div class="ts-item">
                                <div class="ts-num" style="color:#94a3b8"><?= number_format($sisaTarget) ?> <span style="font-size:0.65rem;font-weight:600;opacity:.7">kg</span></div>
                                <div class="ts-label">Sisa Target</div>
                            </div>
                            <div class="ts-item">
                                <div class="ts-num" style="color:#0d9488"><?= number_format($targetBulan) ?> <span style="font-size:0.65rem;font-weight:600;opacity:.7">kg</span></div>
                                <div class="ts-label">Total Target</div>
                            </div>
                        </div>
                    </div>
                </div>

            </div><!-- /chart-row -->

            <!-- ══ CHART ROW 2: Produksi Bulanan + Status Distribusi ══ -->
            <div class="chart-row-2">

                <!-- Produksi Bulanan Line Chart -->
                <div class="dash-card">
                    <div class="dash-card-header">
                        <div>
                            <div class="dash-card-title">Produksi Bulanan (kg)</div>
                            <div class="dash-card-sub">Volume produksi 6 bulan terakhir</div>
                        </div>
                        <div class="card-progress-ring">
                            <svg class="ring-svg" viewBox="0 0 32 32">
                                <circle class="ring-bg"   cx="16" cy="16" r="14"/>
                                <circle class="ring-fill" cx="16" cy="16" r="14" stroke="#059669"
                                    data-pct="<?= $pctTarget ?>"/>
                            </svg>
                            <span class="ring-label" data-count="<?= (int)$produksiBln ?>" data-suffix=" kg" data-format="compact">0 kg</span>
                            <span class="card-badge cb-emerald">Produksi</span>
                        </div>
                    </div>
                    <div class="skeleton-chart-sm" id="skel-prod"></div>
                    <div class="chart-canvas-wrap" id="wrap-prod">
                        <div class="chart-area-sm">
                            <canvas id="chartProduksi"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Distribusi Status Transaksi Donut -->
                <div class="dash-card">
                    <div class="dash-card-header">
                        <div>
                            <div class="dash-card-title">Distribusi Status Transaksi</div>
                            <div class="dash-card-sub">Proporsi semua status transaksi</div>
                        </div>
                        <div class="card-progress-ring">
                            <svg class="ring-svg" viewBox="0 0 32 32">
                                <circle class="ring-bg"   cx="16" cy="16" r="14"/>
                                <circle class="ring-fill" cx="16" cy="16" r="14" stroke="#d97706"
                                    data-pct="<?= $totalTransaksi > 0 ? min(round(($totalSelesai/$totalTransaksi)*100),100) : 0 ?>"/>
                            </svg>
                            <span class="ring-label" data-count="<?= (int)$totalTransaksi ?>" data-suffix=" trx">0 trx</span>
                            <span class="card-badge cb-amber">All Time</span>
                        </div>
                    </div>
                    <div class="skeleton-chart-sm" id="skel-dist" style="height:198px"></div>
                    <div class="chart-canvas-wrap" id="wrap-dist">
                    <div class="dist-inner" style="display:flex; align-items:center; gap:20px; padding:16px 22px 20px; flex-wrap:wrap;">
                        <div style="flex-shrink:0; width:160px; height:160px; position:relative;">
                            <canvas id="chartStatusDist"></canvas>
                        </div>
                        <div style="flex:1; min-width:140px; display:flex; flex-direction:column; gap:8px;">
                            <?php
                            $statusData = [
                                ['label'=>'Selesai',    'val'=>$totalSelesai,    'color'=>'#0d9488', 'bg'=>'#ccfbf1'],
                                ['label'=>'Pending',    'val'=>$totalPending,    'color'=>'#d97706', 'bg'=>'#fef3c7'],
                                ['label'=>'Diproses',   'val'=>$totalDiproses,   'color'=>'#4f46e5', 'bg'=>'#e0e7ff'],
                                ['label'=>'Dikirim',    'val'=>$totalDikirim,    'color'=>'#0284c7', 'bg'=>'#e0f2fe'],
                                ['label'=>'Dibatalkan', 'val'=>$totalDibatalkan, 'color'=>'#e11d48', 'bg'=>'#ffe4e6'],
                            ];
                            foreach ($statusData as $sd):
                                $pct = $totalTransaksi > 0 ? round(($sd['val']/$totalTransaksi)*100) : 0;
                            ?>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <div style="width:10px; height:10px; border-radius:50%; background:<?= $sd['color'] ?>; flex-shrink:0;"></div>
                                <span style="font-size:0.76rem; color:var(--text-2); font-weight:600; flex:1;"><?= $sd['label'] ?></span>
                                <span style="font-size:0.76rem; font-weight:800; color:<?= $sd['color'] ?>"><?= $sd['val'] ?></span>
                                <span style="font-size:0.68rem; color:var(--text-3);">(<?= $pct ?>%)</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    </div><!-- /chart-canvas-wrap -->
                </div>

            </div><!-- /chart-row-2 -->

            <!-- ══ PESANAN TERBARU TABLE ══ -->
            <div class="table-section">
                <div class="table-header">
                    <div class="table-title">
                        <i class="fas fa-list-ul" style="color:var(--teal);margin-right:8px;"></i>
                        Pesanan Terbaru
                    </div>
                    <div style="display:flex; gap:10px; align-items:center;">
                        <div class="search-box">
                            <i class="fas fa-search" style="color:var(--text-3);font-size:0.75rem;"></i>
                            <input type="text" placeholder="Cari pesanan..." id="searchInput" onkeyup="filterTable()">
                        </div>
                        <a href="transaksi.php" class="btn-ext" title="Lihat Semua">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                    </div>
                </div>
                <?php if (empty($transaksiTerbaru)): ?>
                <div class="mini-empty" style="padding:48px">
                    <i class="fas fa-inbox"></i>
                    <span>Belum ada transaksi</span>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="mod-table" id="recentTable">
                        <thead>
                            <tr>
                                <th>Pemesan</th>
                                <th>Kode Transaksi</th>
                                <th>Tanggal</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $avatarColors = [
                            ['bg'=>'#ccfbf1','color'=>'#0d9488'],
                            ['bg'=>'#ede9fe','color'=>'#7c3aed'],
                            ['bg'=>'#fef3c7','color'=>'#d97706'],
                            ['bg'=>'#ffe4e6','color'=>'#e11d48'],
                            ['bg'=>'#e0f2fe','color'=>'#0284c7'],
                            ['bg'=>'#d1fae5','color'=>'#059669'],
                        ];
                        foreach ($transaksiTerbaru as $i => $t):
                            $initials = strtoupper(substr($t['nama_pemesan'] ?? 'U', 0, 2));
                            $tgl = '';
                            if (!empty($t['created_at'])) {
                                $d = new DateTime($t['created_at']);
                                $tgl = $d->format('d M Y') . ' <span style="color:var(--text-3);font-size:0.68rem">' . $d->format('H:i') . '</span>';
                            }
                            $spClass = 'sp-' . $t['status'];
                            $spIcon  = ['selesai'=>'check-circle','pending'=>'clock','diproses'=>'spinner','dikirim'=>'truck','dibatalkan'=>'times-circle'][$t['status']] ?? 'circle';
                            $spLabel = ucfirst($t['status']);
                            $ac = $avatarColors[$i % count($avatarColors)];
                        ?>
                        <tr>
                            <td>
                                <div class="ua-wrap">
                                    <div class="ua-avatar" style="background:<?= $ac['bg'] ?>;color:<?= $ac['color'] ?>"><?= $initials ?></div>
                                    <div>
                                        <div class="ua-name"><?= htmlspecialchars($t['nama_pemesan']) ?></div>
                                        <div class="ua-sub"><?= htmlspecialchars($t['nama_user'] ?? 'Guest') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="trx-code"><?= htmlspecialchars($t['kode_transaksi']) ?></span></td>
                            <td style="font-size:0.8rem;color:var(--text-2)"><?= $tgl ?></td>
                            <td style="font-weight:700;font-size:0.85rem"><?= formatRupiah($t['total_harga']) ?></td>
                            <td>
                                <span class="sp <?= $spClass ?>">
                                    <i class="fas fa-<?= $spIcon ?>" style="font-size:0.55rem"></i>
                                    <?= $spLabel ?>
                                </span>
                            </td>
                            <td>
                                <a href="transaksi.php" class="act-a" title="Lihat Detail">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <!-- ══ BOTTOM 3-COL ══ -->
            <div class="bottom-row">

                <!-- Stok Produk Rendah -->
                <div class="mini-card">
                    <div class="mini-header">
                        <div class="mini-title">
                            <div class="mini-title-icon mti-rose"><i class="fas fa-exclamation-triangle"></i></div>
                            Stok Produk Rendah
                        </div>
                        <?php if (!empty($stokRendah)): ?>
                        <span class="card-badge cb-rose"><?= count($stokRendah) ?> item</span>
                        <?php endif; ?>
                    </div>
                    <div class="mini-body">
                    <?php if (empty($stokRendah)): ?>
                        <div class="mini-empty">
                            <i class="fas fa-check-circle" style="color:#059669;opacity:0.6"></i>
                            <span style="color:#059669">Semua stok aman!</span>
                        </div>
                    <?php else: foreach ($stokRendah as $s): ?>
                        <div class="mini-item">
                            <div class="mi-icon mi-icon-rose"><i class="fas fa-box"></i></div>
                            <div class="mi-info">
                                <div class="mi-name"><?= htmlspecialchars($s['nama']) ?></div>
                                <div class="mi-bar"><div class="mi-fill fill-rose" style="width:<?= min(($s['stok']/100)*100,100) ?>%"></div></div>
                            </div>
                            <div class="mi-val" style="color:var(--rose)"><?= number_format($s['stok']) ?><span style="font-size:0.6rem;opacity:.6"> <?= $s['satuan'] ?></span></div>
                        </div>
                    <?php endforeach; endif; ?>
                    </div>
                </div>

                <!-- Bahan Baku Rendah -->
                <div class="mini-card">
                    <div class="mini-header">
                        <div class="mini-title">
                            <div class="mini-title-icon mti-amber"><i class="fas fa-warehouse"></i></div>
                            Bahan Baku Rendah
                        </div>
                        <?php if (!empty($bahanRendah)): ?>
                        <span class="card-badge cb-amber"><?= count($bahanRendah) ?> item</span>
                        <?php endif; ?>
                    </div>
                    <div class="mini-body">
                    <?php if (empty($bahanRendah)): ?>
                        <div class="mini-empty">
                            <i class="fas fa-check-circle" style="color:#059669;opacity:0.6"></i>
                            <span style="color:#059669">Semua bahan aman!</span>
                        </div>
                    <?php else: foreach ($bahanRendah as $b): ?>
                        <div class="mini-item">
                            <div class="mi-icon mi-icon-amber"><i class="fas fa-flask"></i></div>
                            <div class="mi-info">
                                <div class="mi-name"><?= htmlspecialchars($b['nama_bahan']) ?></div>
                                <div class="mi-bar"><div class="mi-fill fill-amber" style="width:<?= min(($b['jumlah']/200)*100,100) ?>%"></div></div>
                            </div>
                            <div class="mi-val" style="color:var(--amber)"><?= number_format($b['jumlah']) ?><span style="font-size:0.6rem;opacity:.6"> <?= $b['satuan'] ?></span></div>
                        </div>
                    <?php endforeach; endif; ?>
                    </div>
                </div>

                <!-- Ringkasan Sistem -->
                <div class="mini-card">
                    <div class="mini-header">
                        <div class="mini-title">
                            <div class="mini-title-icon mti-violet"><i class="fas fa-chart-pie"></i></div>
                            Ringkasan Sistem
                        </div>
                        <span class="card-badge cb-violet">Live</span>
                    </div>
                    <div class="mini-body">
                        <div class="mini-item">
                            <div class="mi-icon mi-icon-violet"><i class="fas fa-users"></i></div>
                            <div class="mi-info">
                                <div class="mi-name">Total User</div>
                                <div class="mi-bar"><div class="mi-fill fill-violet" style="width:70%"></div></div>
                            </div>
                            <div class="mi-val" style="color:var(--violet)"><?= number_format($totalUser) ?></div>
                        </div>
                        <div class="mini-item">
                            <div class="mi-icon mi-icon-teal"><i class="fas fa-handshake"></i></div>
                            <div class="mi-info">
                                <div class="mi-name">Mitra Aktif</div>
                                <div class="mi-bar"><div class="mi-fill fill-teal" style="width:60%"></div></div>
                            </div>
                            <div class="mi-val" style="color:var(--teal)"><?= number_format($totalMitra) ?></div>
                        </div>
                        <div class="mini-item">
                            <div class="mi-icon mi-icon-emerald"><i class="fas fa-check-circle"></i></div>
                            <div class="mi-info">
                                <div class="mi-name">Transaksi Selesai</div>
                                <div class="mi-bar"><div class="mi-fill" style="width:<?= $totalTransaksi > 0 ? round(($totalSelesai/$totalTransaksi)*100) : 0 ?>%;background:linear-gradient(90deg,#059669,#34d399)"></div></div>
                            </div>
                            <div class="mi-val" style="color:var(--emerald)"><?= number_format($totalSelesai) ?></div>
                        </div>
                        <div class="mini-item">
                            <div class="mi-icon mi-icon-sky"><i class="fas fa-money-bill-wave"></i></div>
                            <div class="mi-info">
                                <div class="mi-name">Pendapatan (Bulan Ini)</div>
                                <div class="mi-bar"><div class="mi-fill" style="width:75%;background:linear-gradient(90deg,#0284c7,#38bdf8)"></div></div>
                            </div>
                            <div class="mi-val" style="color:var(--sky);font-size:0.7rem"><?= formatRupiah($pdpBln) ?></div>
                        </div>
                    </div>
                </div>

            </div><!-- /bottom-row -->

        </div><!-- /admin-content -->
    </main>
</div>

<script>
// ════════════════════════════════════════════════════
//  TEFA ADMIN DASHBOARD — Progress & Animation Engine
// ════════════════════════════════════════════════════

// ── SIDEBAR TOGGLE ──────────────────────────────────
const sidebarToggle  = document.getElementById('sidebarToggle');
const sidebar        = document.getElementById('sidebar');
const sidebarClose   = document.getElementById('sidebarClose');
const sidebarOverlay = document.getElementById('sidebarOverlay');

function openSidebar() {
    sidebar.classList.add('active');
    sidebarOverlay && sidebarOverlay.classList.add('active');
    document.body.style.overflow = 'hidden';
}
function closeSidebar() {
    sidebar.classList.remove('active');
    sidebarOverlay && sidebarOverlay.classList.remove('active');
    document.body.style.overflow = '';
}

if (sidebarToggle)  sidebarToggle.addEventListener('click',  openSidebar);
if (sidebarClose)   sidebarClose.addEventListener('click',   closeSidebar);
if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);

// ── SEARCH TABLE ────────────────────────────────────
function filterTable() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('#recentTable tbody tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}

// ══════════════════════════════════════════════════════
//  1. TOP PAGE-LOAD PROGRESS BAR
// ══════════════════════════════════════════════════════
(function() {
    const bar = document.getElementById('page-progress');
    if (!bar) return;
    let w = 0;
    bar.style.width = '0%';

    // Phase 1: Fast sweep to 80%
    const t1 = setInterval(() => {
        w += Math.random() * 18 + 8;
        if (w >= 80) { w = 80; clearInterval(t1); }
        bar.style.width = w + '%';
    }, 90);

    // Phase 2: Slow creep to 95%
    setTimeout(() => {
        const t2 = setInterval(() => {
            if (w < 95) w += 0.8;
            else clearInterval(t2);
            bar.style.width = w + '%';
        }, 80);
    }, 800);

    // Phase 3: Complete + fade out
    window.addEventListener('load', () => {
        clearInterval(t1);
        bar.style.width = '100%';
        bar.style.transition = 'width 0.3s ease, opacity 0.5s ease 0.3s';
        setTimeout(() => { bar.style.opacity = '0'; }, 350);
        setTimeout(() => { bar.remove(); }, 900);
    });
})();

// ══════════════════════════════════════════════════════
//  2. COUNT-UP ANIMATION
// ══════════════════════════════════════════════════════
function countUp(el, target, duration, format, prefix, suffix) {
    const start = 0;
    const startTime = performance.now();

    function easeOut(t) { return 1 - Math.pow(1 - t, 3); }

    function formatNum(n) {
        if (format === 'currency') {
            // Rp abbreviation: juta, ribu
            if (n >= 1000000) return prefix + (n / 1000000).toFixed(1) + ' Jt' + suffix;
            if (n >= 1000)    return prefix + (n / 1000).toFixed(0) + ' Rb' + suffix;
            return prefix + n.toLocaleString('id-ID') + suffix;
        }
        if (format === 'compact') {
            if (n >= 1000) return prefix + (n / 1000).toFixed(1) + 'k' + suffix;
            return prefix + Math.round(n).toLocaleString('id-ID') + suffix;
        }
        return prefix + Math.round(n).toLocaleString('id-ID') + suffix;
    }

    function update(now) {
        const elapsed = now - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const current  = start + (target - start) * easeOut(progress);
        el.textContent = formatNum(current);
        if (progress < 1) requestAnimationFrame(update);
        else {
            el.textContent = formatNum(target);
            // pop effect at end
            el.classList.add('popping');
            setTimeout(() => el.classList.remove('popping'), 400);
        }
    }
    requestAnimationFrame(update);
}

// Run count-ups with staggered delay
function runCountUps(delay = 0) {
    document.querySelectorAll('[data-count]').forEach((el, i) => {
        const target = parseFloat(el.dataset.count) || 0;
        const format = el.dataset.format || '';
        const prefix = el.dataset.prefix || '';
        const suffix = el.dataset.suffix || '';
        setTimeout(() => countUp(el, target, 1400, format, prefix, suffix), delay + i * 120);
    });
}

// ══════════════════════════════════════════════════════
//  3. PROGRESS RINGS (SVG) ANIMATION
// ══════════════════════════════════════════════════════
function animateRings(delay = 0) {
    document.querySelectorAll('.ring-fill[data-pct]').forEach((circle, i) => {
        const pct = parseFloat(circle.dataset.pct) || 0;
        const circumference = 88; // 2 * π * 14 ≈ 88
        const offset = circumference - (pct / 100) * circumference;
        setTimeout(() => {
            circle.style.strokeDashoffset = offset;
        }, delay + i * 200);
    });
}

// ══════════════════════════════════════════════════════
//  4. SKELETON → CHART REVEAL (Staggered)
// ══════════════════════════════════════════════════════
const chartSequence = [
    { skel: 'skel-trx',    wrap: 'wrap-trx',    delay: 600,  build: buildTrxChart },
    { skel: 'skel-target', wrap: 'wrap-target',  delay: 1000, build: buildTargetChart },
    { skel: 'skel-prod',   wrap: 'wrap-prod',    delay: 1400, build: buildProdChart },
    { skel: 'skel-dist',   wrap: 'wrap-dist',    delay: 1800, build: buildDistChart },
];

function revealChart({ skel, wrap, delay, build }) {
    setTimeout(() => {
        const skelEl = document.getElementById(skel);
        const wrapEl = document.getElementById(wrap);
        if (!skelEl || !wrapEl) return;

        // Fade out skeleton
        skelEl.style.transition = 'opacity 0.3s ease';
        skelEl.style.opacity = '0';
        setTimeout(() => {
            skelEl.style.display = 'none';
            // Reveal chart
            wrapEl.classList.add('loaded');
            wrapEl.style.opacity = '0';
            wrapEl.style.transform = 'translateY(8px)';
            wrapEl.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            requestAnimationFrame(() => {
                wrapEl.style.opacity = '1';
                wrapEl.style.transform = 'translateY(0)';
            });
            // Build chart after reveal
            setTimeout(build, 100);
        }, 350);
    }, delay);
}

// ── DATA FROM PHP ────────────────────────────────────
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.font.size   = 11;

const trxData  = <?= json_encode($grafikTrx) ?>;
const prodData = <?= json_encode($grafikProduksi) ?>;

function fmtMonth(ym) {
    const d = new Date(ym + '-01');
    return d.toLocaleString('id-ID', { month: 'short', year: '2-digit' });
}

// ══════════════════════════════════════════════════════
//  CHART BUILDERS
// ══════════════════════════════════════════════════════

function buildTrxChart() {
    const ctx = document.getElementById('chartTrxBar');
    if (!ctx) return;

    const labels    = trxData.length > 0 ? trxData.map(d => fmtMonth(d.bln)) : ['Jan','Feb','Mar','Apr','Mei','Jun'];
    const selesaiArr = trxData.map(d => parseInt(d.selesai)   || 0);
    const batalArr   = trxData.map(d => parseInt(d.dibatalkan) || 0);
    const totalArr   = trxData.map(d => parseInt(d.total)      || 0);
    const maxSel     = Math.max(...selesaiArr, 1);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Selesai',
                    data: selesaiArr,
                    backgroundColor: selesaiArr.map(v => v === maxSel ? '#0d9488' : 'rgba(13,148,136,0.22)'),
                    hoverBackgroundColor: '#0d9488',
                    borderRadius: { topLeft:10, topRight:10 },
                    borderSkipped: false,
                    barPercentage: 0.52,
                    categoryPercentage: 0.7
                },
                {
                    label: 'Dibatalkan',
                    data: batalArr,
                    backgroundColor: 'rgba(225,29,72,0.28)',
                    hoverBackgroundColor: '#e11d48',
                    borderRadius: { topLeft:10, topRight:10 },
                    borderSkipped: false,
                    barPercentage: 0.52,
                    categoryPercentage: 0.7
                },
                {
                    label: 'Total',
                    data: totalArr,
                    type: 'line',
                    borderColor: '#94a3b8',
                    backgroundColor: 'transparent',
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#475569',
                    pointBorderWidth: 2.5,
                    pointRadius: 5,
                    borderWidth: 2,
                    borderDash: [5, 4],
                    tension: 0.4,
                    yAxisID: 'y'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#94a3b8', font: { weight: '600' } } },
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { color: '#94a3b8', precision: 0 } }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#fff',
                    titleColor: '#0f172a',
                    bodyColor: '#475569',
                    borderColor: '#e2e8f0',
                    borderWidth: 1,
                    padding: 14,
                    cornerRadius: 12,
                    callbacks: { label: c => ` ${c.dataset.label}: ${c.parsed.y}` }
                }
            },
            animation: {
                duration: 1600,
                easing: 'easeOutQuart',
                delay: (ctx) => ctx.dataIndex * 80
            }
        }
    });
}

function buildTargetChart() {
    const ctx = document.getElementById('chartTarget');
    if (!ctx) return;
    const achieved  = <?= (float)$produksiBln ?>;
    const remaining = <?= (float)$sisaTarget ?>;
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            datasets: [{
                data: [achieved, remaining || 1],
                backgroundColor: ['#7c3aed', '#f1f5f9'],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            cutout: '76%',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { tooltip: { enabled: false } },
            animation: { animateRotate: true, duration: 2000, easing: 'easeOutQuart' }
        }
    });
}

function buildProdChart() {
    const ctx = document.getElementById('chartProduksi');
    if (!ctx) return;

    const labels = prodData.length > 0 ? prodData.map(d => fmtMonth(d.bln)) : ['Jan','Feb','Mar','Apr','Mei','Jun'];
    const kgArr  = prodData.map(d => parseFloat(d.total_kg) || 0);

    const grad = ctx.getContext('2d').createLinearGradient(0, 0, 0, 220);
    grad.addColorStop(0, 'rgba(5,150,105,0.40)');
    grad.addColorStop(1, 'rgba(5,150,105,0.02)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Produksi (kg)',
                data: kgArr,
                borderColor: '#059669',
                backgroundColor: grad,
                borderWidth: 3,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#059669',
                pointBorderWidth: 2.5,
                pointRadius: 5,
                pointHoverRadius: 8,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { grid: { display: false }, ticks: { color: '#94a3b8', font: { weight: '600' } } },
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { color: '#94a3b8', precision: 0 } }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#fff',
                    titleColor: '#0f172a',
                    bodyColor: '#059669',
                    borderColor: '#e2e8f0',
                    borderWidth: 1,
                    padding: 14,
                    cornerRadius: 12,
                    callbacks: { label: c => ` ${c.parsed.y.toLocaleString('id-ID')} kg` }
                }
            },
            animation: { duration: 1800, easing: 'easeOutQuart' }
        }
    });
}

function buildDistChart() {
    const ctx = document.getElementById('chartStatusDist');
    if (!ctx) return;
    const data   = [<?= $totalSelesai ?>, <?= $totalPending ?>, <?= $totalDiproses ?>, <?= $totalDikirim ?>, <?= $totalDibatalkan ?>];
    const colors = ['#0d9488','#d97706','#4f46e5','#0284c7','#e11d48'];
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Selesai','Pending','Diproses','Dikirim','Dibatalkan'],
            datasets: [{
                data,
                backgroundColor: colors,
                borderWidth: 4,
                borderColor: '#fff',
                hoverOffset: 8
            }]
        },
        options: {
            cutout: '62%',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#fff',
                    titleColor: '#0f172a',
                    bodyColor: '#475569',
                    borderColor: '#e2e8f0',
                    borderWidth: 1,
                    padding: 12,
                    cornerRadius: 10
                }
            },
            animation: { animateRotate: true, duration: 1800, easing: 'easeOutQuart' }
        }
    });
}

// ══════════════════════════════════════════════════════
//  KICK OFF ALL ANIMATIONS (sequential)
// ══════════════════════════════════════════════════════
window.addEventListener('DOMContentLoaded', () => {

    // A. Count-ups start immediately
    runCountUps(200);

    // B. Progress rings animate after 300ms
    animateRings(300);

    // C. Each chart skeleton → chart reveal in sequence
    chartSequence.forEach(revealChart);

    // D. Mini progress bars animate
    setTimeout(() => {
        document.querySelectorAll('.mi-fill').forEach((el, i) => {
            const targetW = el.style.width;
            el.style.width = '0';
            setTimeout(() => {
                el.style.transition = 'width 1.4s cubic-bezier(0.4,0,0.2,1)';
                el.style.width = targetW;
            }, 200 + i * 80);
        });
    }, 400);

    // E. WB stats quick count-up
    document.querySelectorAll('.wb-stat-num').forEach((el, i) => {
        const orig = el.textContent.trim();
        const num  = parseFloat(orig.replace(/[^0-9.]/g, '')) || 0;
        const hasPct = orig.includes('%');
        el.textContent = '0' + (hasPct ? '%' : '');
        setTimeout(() => countUp(el, num, 1200, '', '', hasPct ? '%' : ''), 300 + i * 150);
    });
});
</script>
</body>
</html>
