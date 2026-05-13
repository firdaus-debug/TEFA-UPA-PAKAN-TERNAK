<?php
// ========================================
// LAPORAN BULANAN - READ ONLY (MANAGER)
// Manager hanya bisa MELIHAT laporan yang dibuat admin
// ========================================
require_once '../config/database.php';
require_once '../config/auth.php';
requireManager();

$pdo = Database::getInstance()->getConnection();

$user = getUserData();
$page = 'laporan_bulanan';
$action = $_GET['action'] ?? 'list';
$id     = $_GET['id']     ?? null;

// Pastikan tabel ada (baca saja, tidak insert)
$pdo->exec("
    CREATE TABLE IF NOT EXISTS laporan_bulanan (
        id              INT AUTO_INCREMENT PRIMARY KEY,
        bulan           TINYINT NOT NULL COMMENT '1-12',
        tahun           YEAR    NOT NULL,
        total_transaksi INT     NOT NULL DEFAULT 0,
        total_pendapatan DECIMAL(16,2) NOT NULL DEFAULT 0,
        total_transaksi_selesai INT NOT NULL DEFAULT 0,
        total_transaksi_batal   INT NOT NULL DEFAULT 0,
        catatan         TEXT,
        dibuat_oleh     INT DEFAULT NULL,
        created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_bulan_tahun (bulan, tahun),
        FOREIGN KEY fk_laporan_user (dibuat_oleh) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$namaBulan = [
    1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
    7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'
];

// ── Filter tahun ─────────────────────────────────────────
$filterTahun = (int)($_GET['tahun'] ?? 0);
$yearWhere   = $filterTahun ? "AND lb.tahun = $filterTahun" : '';

// ── Ambil semua laporan ───────────────────────────────────
$semuaLaporan = $pdo->query("
    SELECT lb.*, u.nama AS nama_pembuat
    FROM laporan_bulanan lb
    LEFT JOIN users u ON lb.dibuat_oleh = u.id
    WHERE 1=1 $yearWhere
    ORDER BY lb.tahun DESC, lb.bulan DESC
")->fetchAll();

// ── Ambil daftar tahun tersedia untuk filter ──────────────
$daftarTahun = $pdo->query("SELECT DISTINCT tahun FROM laporan_bulanan ORDER BY tahun DESC")->fetchAll(PDO::FETCH_COLUMN);

// ── Detail laporan ────────────────────────────────────────
$laporanDetail = null;
$listTransaksi  = [];
if ($action === 'detail' && $id) {
    $stmt = $pdo->prepare("
        SELECT lb.*, u.nama AS nama_pembuat
        FROM laporan_bulanan lb
        LEFT JOIN users u ON lb.dibuat_oleh = u.id
        WHERE lb.id = ?
    ");
    $stmt->execute([$id]);
    $laporanDetail = $stmt->fetch();

    if ($laporanDetail) {
        $stmt2 = $pdo->prepare("
            SELECT t.*, u.nama AS nama_user
            FROM transaksi t
            LEFT JOIN users u ON t.id_user = u.id
            WHERE MONTH(t.created_at) = ? AND YEAR(t.created_at) = ?
            ORDER BY t.created_at
        ");
        $stmt2->execute([$laporanDetail['bulan'], $laporanDetail['tahun']]);
        $listTransaksi = $stmt2->fetchAll();
    }
}

// ── Hitung ringkasan total keseluruhan ───────────────────
$totalPendapatanAll = array_sum(array_column($semuaLaporan, 'total_pendapatan'));
$totalTrxAll        = array_sum(array_column($semuaLaporan, 'total_transaksi'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Bulanan - Manager TEFA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="manager-style.css">
    <style>
    /* ── Breadcrumb ─────────────────────────────── */
    .breadcrumb {
        display: flex; align-items: center; gap: 8px;
        font-size: 0.8rem; color: #94a3b8; margin-bottom: 6px;
    }
    .breadcrumb a { color: #0284c7; text-decoration: none; }
    .breadcrumb a:hover { text-decoration: underline; }

    /* ── Read-only badge ─────────────────────────── */
    .badge-read-only {
        background: linear-gradient(135deg,#e0f2fe,#bae6fd);
        color: #0369a1; font-size: 0.72rem; font-weight: 700;
        padding: 3px 10px; border-radius: 999px;
        display: inline-flex; align-items: center; gap: 5px;
    }

    /* ── Info banner ─────────────────────────────── */
    .info-banner {
        background: linear-gradient(135deg, #eff6ff, #dbeafe);
        border: 1px solid #bfdbfe; border-radius: 12px;
        padding: 14px 18px; display: flex;
        align-items: flex-start; gap: 12px;
        margin-bottom: 22px; font-size: 0.85rem;
        color: #1e40af; line-height: 1.6;
    }
    .info-banner i { font-size: 1.1rem; margin-top: 1px; flex-shrink: 0; }

    /* ── Summary top cards ──────────────────────── */
    .summary-top {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 16px; margin-bottom: 24px;
    }
    .summary-card {
        background: #fff; border-radius: 14px; padding: 20px;
        display: flex; flex-direction: column; gap: 6px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.05);
        border-left: 4px solid transparent; transition: transform 0.2s;
    }
    .summary-card:hover { transform: translateY(-3px); }
    .summary-card.teal  { border-color: #0e9f8e; }
    .summary-card.blue  { border-color: #3b82f6; }
    .summary-card.amber { border-color: #f59e0b; }
    .summary-card .sc-label { font-size:0.75rem; color:#8fa1a9; font-weight:600; text-transform:uppercase; letter-spacing:0.5px; }
    .summary-card .sc-value { font-size:1.4rem; font-weight:800; }
    .summary-card.teal  .sc-value { color:#0e9f8e; }
    .summary-card.blue  .sc-value { color:#3b82f6; }
    .summary-card.amber .sc-value { color:#f59e0b; }

    /* ── Filter bar ──────────────────────────────── */
    .filter-section {
        display: flex; align-items: center; gap: 12px;
        flex-wrap: wrap; margin-bottom: 20px;
    }
    .filter-section label {
        font-size: 0.85rem; font-weight: 600; color: #4a5568;
    }
    .filter-section select {
        padding: 8px 14px; border-radius: 8px;
        border: 1px solid #e2e8f0; font-size: 0.85rem;
        background: #fff; color: #344148; outline: none;
        transition: border 0.2s;
    }
    .filter-section select:focus { border-color: #0284c7; }

    /* ── Laporan cards grid ──────────────────────── */
    .laporan-cards {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 18px; margin-top: 8px;
    }
    .laporan-card {
        background: #fff; border-radius: 16px; padding: 22px;
        box-shadow: 0 2px 14px rgba(0,0,0,0.05);
        display: flex; flex-direction: column; gap: 10px;
        transition: transform 0.2s, box-shadow 0.2s;
        position: relative; overflow: hidden;
        cursor: default;
    }
    .laporan-card::before {
        content:''; position:absolute; top:0; left:0; right:0; height:4px;
        background: linear-gradient(90deg, #0284c7, #0e9f8e);
    }
    .laporan-card:hover { transform:translateY(-4px); box-shadow:0 8px 28px rgba(0,0,0,0.1); }
    .lc-head { display:flex; justify-content:space-between; align-items:flex-start; }
    .lc-title { font-size:1rem; font-weight:700; color: #1a202c; }
    .lc-date  { font-size:0.72rem; color:#8fa1a9; }
    .lc-pendapatan { font-size:1.1rem; font-weight:800; color:#0e9f8e; }
    .lc-stats { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
    .lc-stat  { background:#f8fafc; border-radius:10px; padding:10px 12px; }
    .lc-stat .ls-val   { font-size:1rem; font-weight:700; }
    .lc-stat .ls-label { font-size:0.72rem; color:#8fa1a9; }
    .lc-actions { margin-top: 4px; }
    .btn-detail-full {
        display: block; text-align: center;
        padding: 9px; border-radius: 8px;
        background: linear-gradient(135deg, #e0f2fe, #bae6fd);
        color: #0284c7; font-size: 0.82rem; font-weight: 700;
        transition: all 0.2s; text-decoration: none;
    }
    .btn-detail-full:hover { background: linear-gradient(135deg, #0284c7, #0369a1); color: #fff; }
    .badge-pembuat {
        font-size: 0.72rem; color: #94a3b8; display: flex; align-items: center; gap: 5px;
    }

    /* ── Detail view ────────────────────────────── */
    .detail-summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 16px; margin-bottom: 24px;
    }
    .detail-card {
        background: #fff; border-radius: 14px; padding: 20px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.05);
        border-left: 4px solid transparent;
    }
    .detail-card.green  { border-color: #0e9f8e; }
    .detail-card.blue   { border-color: #3b82f6; }
    .detail-card.amber  { border-color: #f59e0b; }
    .detail-card.red    { border-color: #ef4444; }
    .detail-card .dc-label { font-size:0.75rem; color:#8fa1a9; font-weight:600; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:6px; }
    .detail-card .dc-value { font-size:1.5rem; font-weight:800; }
    .detail-card.green  .dc-value { color:#0e9f8e; }
    .detail-card.blue   .dc-value { color:#3b82f6; }
    .detail-card.amber  .dc-value { color:#f59e0b; }
    .detail-card.red    .dc-value { color:#ef4444; }

    /* ── Empty state ────────────────────────────── */
    .empty-state-full {
        text-align: center; padding: 60px 20px;
        color: #94a3b8;
    }
    .empty-state-full i { font-size: 3rem; margin-bottom: 16px; display: block; color: #cbd5e1; }
    .empty-state-full p { font-size: 0.95rem; }
    .empty-state-full .hint { font-size: 0.82rem; color: #b0bec5; margin-top: 6px; }

    /* ── Print ──────────────────────────────────── */
    @media print {
        .sidebar, .topbar, .no-print { display:none!important; }
        .admin-main { margin-left:0!important; }
    }

    @media(max-width:600px) {
        .lc-stats { grid-template-columns:1fr; }
        .detail-summary-grid { grid-template-columns: 1fr 1fr; }
    }
    </style>
</head>
<body>
<div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    <main class="admin-main">
        <?php include 'topbar.php'; ?>
        <div class="admin-content">

        <?php if ($action === 'detail' && $laporanDetail): ?>
        <!-- ═══════════════════ HALAMAN DETAIL ═══════════════════ -->

        <div class="no-print">
            <div class="breadcrumb">
                <a href="laporan_bulanan.php"><i class="fas fa-file-chart-bar"></i> Laporan Bulanan</a>
                <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
                <span><?= $namaBulan[$laporanDetail['bulan']] ?> <?= $laporanDetail['tahun'] ?></span>
            </div>
            <div class="page-title" style="margin-bottom:22px">
                <h1><i class="fas fa-file-alt" style="color:#0284c7;margin-right:8px"></i>
                    Detail Laporan <?= $namaBulan[$laporanDetail['bulan']] ?> <?= $laporanDetail['tahun'] ?>
                </h1>
                <p>Laporan bulanan oleh: <strong><?= htmlspecialchars($laporanDetail['nama_pembuat'] ?? 'Sistem') ?></strong>
                    &bull; <span class="badge-read-only"><i class="fas fa-eye"></i> Read Only</span>
                </p>
            </div>
            <div style="display:flex;gap:10px;margin-bottom:24px">
                <a href="laporan_bulanan.php" class="btn-filter" style="text-decoration:none">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <button onclick="window.print()" class="btn-filter" style="border:none;cursor:pointer">
                    <i class="fas fa-print"></i> Cetak
                </button>
            </div>
        </div>

        <!-- Ringkasan statistik -->
        <div class="detail-summary-grid">
            <div class="detail-card green">
                <div class="dc-label">Total Pendapatan</div>
                <div class="dc-value" style="font-size:1.15rem"><?= formatRupiah($laporanDetail['total_pendapatan']) ?></div>
            </div>
            <div class="detail-card blue">
                <div class="dc-label">Total Transaksi</div>
                <div class="dc-value"><?= number_format($laporanDetail['total_transaksi']) ?></div>
            </div>
            <div class="detail-card amber">
                <div class="dc-label">Transaksi Selesai</div>
                <div class="dc-value"><?= number_format($laporanDetail['total_transaksi_selesai']) ?></div>
            </div>
            <div class="detail-card red">
                <div class="dc-label">Transaksi Dibatal</div>
                <div class="dc-value"><?= number_format($laporanDetail['total_transaksi_batal']) ?></div>
            </div>
        </div>

        <?php if ($laporanDetail['catatan']): ?>
        <div class="content-card" style="margin-bottom:22px">
            <div class="card-header"><h3><i class="fas fa-sticky-note"></i> Catatan dari Admin</h3></div>
            <div class="card-body" style="padding:18px 22px;font-size:0.9rem;color:#344148;line-height:1.7">
                <?= nl2br(htmlspecialchars($laporanDetail['catatan'])) ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> Daftar Transaksi <?= $namaBulan[$laporanDetail['bulan']] ?> <?= $laporanDetail['tahun'] ?></h3>
                <span style="font-size:0.82rem;color:#8fa1a9"><?= count($listTransaksi) ?> transaksi</span>
            </div>
            <div class="card-body">
            <?php if (empty($listTransaksi)): ?>
                <div class="empty-state"><i class="fas fa-inbox"></i><p>Tidak ada transaksi pada bulan ini.</p></div>
            <?php else: ?>
                <div class="table-responsive">
                <table class="data-table">
                    <thead><tr>
                        <th>Kode</th><th>Pemesan</th><th>Telepon</th>
                        <th>Total</th><th>Status</th><th>Tanggal</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($listTransaksi as $t): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($t['kode_transaksi']) ?></code></td>
                        <td><?= htmlspecialchars($t['nama_pemesan']) ?></td>
                        <td><?= htmlspecialchars($t['telepon']) ?></td>
                        <td><?= formatRupiah($t['total_harga']) ?></td>
                        <td><span class="badge badge-<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></td>
                        <td><?= date('d/m/Y', strtotime($t['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php endif; ?>
            </div>
        </div>

        <div style="margin-top:14px;font-size:0.78rem;color:#94a3b8" class="no-print">
            Dibuat oleh: <strong><?= htmlspecialchars($laporanDetail['nama_pembuat'] ?? 'Sistem') ?></strong>
            &bull; Terakhir diperbarui: <?= date('d M Y H:i', strtotime($laporanDetail['updated_at'])) ?>
        </div>

        <?php else: ?>
        <!-- ═══════════════════ HALAMAN DAFTAR ═══════════════════ -->

        <div class="page-title" style="margin-bottom:6px">
            <h1><i class="fas fa-calendar-check" style="color:#0284c7;margin-right:8px"></i> Laporan Bulanan</h1>
            <p>Arsip laporan bulanan yang dibuat oleh Admin &nbsp;<span class="badge-read-only"><i class="fas fa-eye"></i> Read Only</span></p>
        </div>

        <!-- Info banner -->
        <div class="info-banner">
            <i class="fas fa-info-circle" style="color:#3b82f6"></i>
            <div>
                Halaman ini menampilkan <strong>laporan bulanan resmi</strong> yang telah dibuat dan disahkan oleh Admin.
                Sebagai Manager, Anda dapat <strong>melihat</strong> dan <strong>mencetak</strong> laporan, namun tidak dapat membuat atau mengubah laporan.
                Untuk membuat laporan baru, silakan hubungi Admin.
            </div>
        </div>

        <!-- Ringkasan keseluruhan -->
        <?php if (!empty($semuaLaporan)): ?>
        <div class="summary-top">
            <div class="summary-card teal">
                <span class="sc-label">Total Laporan</span>
                <span class="sc-value"><?= count($semuaLaporan) ?></span>
            </div>
            <div class="summary-card teal">
                <span class="sc-label">Total Pendapatan</span>
                <span class="sc-value" style="font-size:1.1rem"><?= formatRupiah($totalPendapatanAll) ?></span>
            </div>
            <div class="summary-card blue">
                <span class="sc-label">Total Transaksi</span>
                <span class="sc-value"><?= number_format($totalTrxAll) ?></span>
            </div>
            <?php if (!empty($daftarTahun)): ?>
            <div class="summary-card amber">
                <span class="sc-label">Tahun Terlengkap</span>
                <span class="sc-value"><?= $daftarTahun[0] ?></span>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Filter tahun -->
        <?php if (!empty($daftarTahun)): ?>
        <form class="filter-section" method="GET">
            <label><i class="fas fa-filter"></i> Filter Tahun:</label>
            <select name="tahun" onchange="this.form.submit()">
                <option value="">-- Semua Tahun --</option>
                <?php foreach ($daftarTahun as $y): ?>
                <option value="<?= $y ?>" <?= $filterTahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($filterTahun): ?>
            <a href="laporan_bulanan.php" style="font-size:0.82rem;color:#dc2626;font-weight:600;text-decoration:none">
                <i class="fas fa-times"></i> Reset
            </a>
            <?php endif; ?>
        </form>
        <?php endif; ?>

        <!-- Daftar kartu laporan -->
        <?php if (empty($semuaLaporan)): ?>
        <div class="content-card">
            <div class="card-body">
                <div class="empty-state-full">
                    <i class="fas fa-file-alt"></i>
                    <p>Belum ada laporan bulanan yang tersedia.</p>
                    <p class="hint">Admin belum membuat laporan bulanan. Silakan hubungi Admin untuk membuat laporan.</p>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="laporan-cards">
            <?php foreach ($semuaLaporan as $l): ?>
            <div class="laporan-card">
                <div class="lc-head">
                    <span class="lc-title"><?= $namaBulan[$l['bulan']] ?> <?= $l['tahun'] ?></span>
                    <span class="lc-date"><?= date('d M Y', strtotime($l['created_at'])) ?></span>
                </div>
                <div class="lc-pendapatan"><?= formatRupiah($l['total_pendapatan']) ?></div>
                <div class="lc-stats">
                    <div class="lc-stat">
                        <div class="ls-val"><?= number_format($l['total_transaksi']) ?></div>
                        <div class="ls-label">Total Transaksi</div>
                    </div>
                    <div class="lc-stat">
                        <div class="ls-val" style="color:#059669"><?= number_format($l['total_transaksi_selesai']) ?></div>
                        <div class="ls-label">Selesai</div>
                    </div>
                    <div class="lc-stat">
                        <div class="ls-val" style="color:#dc2626"><?= number_format($l['total_transaksi_batal']) ?></div>
                        <div class="ls-label">Dibatalkan</div>
                    </div>
                    <div class="lc-stat">
                        <div class="ls-val" style="color:#8fa1a9">
                            <?= number_format($l['total_transaksi'] - $l['total_transaksi_selesai'] - $l['total_transaksi_batal']) ?>
                        </div>
                        <div class="ls-label">Lainnya</div>
                    </div>
                </div>
                <?php if ($l['catatan']): ?>
                <div style="font-size:0.78rem;color:#8fa1a9;font-style:italic;border-top:1px solid #f0f2f5;padding-top:8px">
                    <?= nl2br(htmlspecialchars(mb_substr($l['catatan'],0,80))) ?><?= mb_strlen($l['catatan'])>80?'…':'' ?>
                </div>
                <?php endif; ?>
                <div class="badge-pembuat">
                    <i class="fas fa-user-shield"></i>
                    Oleh: <?= htmlspecialchars($l['nama_pembuat'] ?? 'Sistem') ?>
                </div>
                <div class="lc-actions">
                    <a href="laporan_bulanan.php?action=detail&id=<?= $l['id'] ?>" class="btn-detail-full">
                        <i class="fas fa-eye"></i> Lihat Detail
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php endif; ?>

        </div><!-- /admin-content -->
    </main>
</div><!-- /admin-layout -->

<script>
var toggle  = document.getElementById('sidebarToggle');
var sidebar = document.getElementById('sidebar');
var close   = document.getElementById('sidebarClose');
if (toggle) toggle.addEventListener('click', function() { sidebar.classList.add('active'); });
if (close)  close.addEventListener('click',  function() { sidebar.classList.remove('active'); });
</script>
</body>
</html>
