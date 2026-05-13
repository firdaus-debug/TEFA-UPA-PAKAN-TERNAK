<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

/** @var PDO $pdo */

$user = getUserData();
$page = 'laporan-bulanan';
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$msg = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);

// ── Pastikan tabel ada ──────────────────────────────────────────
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

// ── Nama bulan Indonesia ─────────────────────────────────────────
$namaBulan = [
    1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
    7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'
];

// ── Handle POST: Buat/Update Laporan ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'buat') {
    $bulan   = (int)$_POST['bulan'];
    $tahun   = (int)$_POST['tahun'];
    $catatan = trim($_POST['catatan'] ?? '');

    // Gunakan nilai dari form (diisi manual atau dari pratinjau)
    $totalTrx     = (int)($_POST['total_transaksi'] ?? 0);
    $totalPend    = (float)str_replace([',','.'], ['', '.'], $_POST['total_pendapatan'] ?? '0');
    $totalSelesai = (int)($_POST['total_selesai'] ?? 0);
    $totalBatal   = (int)($_POST['total_batal'] ?? 0);

    // Jika admin belum isi manual, ambil otomatis dari DB sebagai fallback
    if ($totalTrx === 0 && $totalPend == 0 && $totalSelesai === 0 && $totalBatal === 0) {
        $stmt = $pdo->prepare("
            SELECT
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN status='selesai' THEN total_harga ELSE 0 END),0) AS pendapatan,
                COALESCE(SUM(CASE WHEN status='selesai'    THEN 1 ELSE 0 END),0) AS selesai,
                COALESCE(SUM(CASE WHEN status='dibatalkan' THEN 1 ELSE 0 END),0) AS batal
            FROM transaksi
            WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?
        ");
        $stmt->execute([$bulan, $tahun]);
        $r = $stmt->fetch();
        $totalTrx     = (int)$r['total'];
        $totalPend    = (float)$r['pendapatan'];
        $totalSelesai = (int)$r['selesai'];
        $totalBatal   = (int)$r['batal'];
    }

    // Cek sudah ada atau belum
    $cek = $pdo->prepare("SELECT id FROM laporan_bulanan WHERE bulan=? AND tahun=?");
    $cek->execute([$bulan, $tahun]);
    $existing = $cek->fetchColumn();

    if ($existing) {
        $upd = $pdo->prepare("
            UPDATE laporan_bulanan SET
                total_transaksi         = ?,
                total_pendapatan        = ?,
                total_transaksi_selesai = ?,
                total_transaksi_batal   = ?,
                catatan                 = ?,
                dibuat_oleh             = ?,
                updated_at              = NOW()
            WHERE bulan=? AND tahun=?
        ");
        $upd->execute([$totalTrx, $totalPend, $totalSelesai, $totalBatal, $catatan, $user['id'], $bulan, $tahun]);
        $_SESSION['msg'] = ['type'=>'success','text'=>"Laporan {$namaBulan[$bulan]} {$tahun} berhasil diperbarui."];
    } else {
        $ins = $pdo->prepare("
            INSERT INTO laporan_bulanan
                (bulan, tahun, total_transaksi, total_pendapatan, total_transaksi_selesai, total_transaksi_batal, catatan, dibuat_oleh)
            VALUES (?,?,?,?,?,?,?,?)
        ");
        $ins->execute([$bulan, $tahun, $totalTrx, $totalPend, $totalSelesai, $totalBatal, $catatan, $user['id']]);
        $_SESSION['msg'] = ['type'=>'success','text'=>"Laporan {$namaBulan[$bulan]} {$tahun} berhasil dibuat."];
    }
    header('Location: laporan-bulanan.php');
    exit;
}

// ── Handle: Hapus Laporan ────────────────────────────────────────
if ($action === 'hapus' && $id) {
    $pdo->prepare("DELETE FROM laporan_bulanan WHERE id=?")->execute([$id]);
    $_SESSION['msg'] = ['type'=>'success','text'=>'Laporan berhasil dihapus.'];
    header('Location: laporan-bulanan.php');
    exit;
}

// ── Ambil data untuk halaman detail ─────────────────────────────
$laporanDetail = null;
$listTransaksi  = [];
if ($action === 'detail' && $id) {
    $stmt = $pdo->prepare("SELECT lb.*, u.nama as nama_pembuat FROM laporan_bulanan lb LEFT JOIN users u ON lb.dibuat_oleh=u.id WHERE lb.id=?");
    $stmt->execute([$id]);
    $laporanDetail = $stmt->fetch();
    if ($laporanDetail) {
        $stmt2 = $pdo->prepare("
            SELECT t.*, u.nama AS nama_user
            FROM transaksi t LEFT JOIN users u ON t.id_user=u.id
            WHERE MONTH(t.created_at)=? AND YEAR(t.created_at)=?
            ORDER BY t.created_at
        ");
        $stmt2->execute([$laporanDetail['bulan'], $laporanDetail['tahun']]);
        $listTransaksi = $stmt2->fetchAll();
    }
}

// ── Daftar semua laporan ─────────────────────────────────────────
$semuaLaporan = $pdo->query("
    SELECT lb.*, u.nama as nama_pembuat
    FROM laporan_bulanan lb
    LEFT JOIN users u ON lb.dibuat_oleh=u.id
    ORDER BY lb.tahun DESC, lb.bulan DESC
")->fetchAll();

// ── Preview data untuk form buat ─────────────────────────────────
$preview = null;
$pBulan  = (int)($_GET['prev_bulan'] ?? date('n'));
$pTahun  = (int)($_GET['prev_tahun'] ?? date('Y'));
if ($action === 'buat' && isset($_GET['prev_bulan']) && isset($_GET['prev_tahun'])) {
    $pBulan = (int)$_GET['prev_bulan'];
    $pTahun = (int)$_GET['prev_tahun'];
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN status='selesai' THEN total_harga ELSE 0 END),0) AS pendapatan,
            SUM(CASE WHEN status='selesai'    THEN 1 ELSE 0 END) AS selesai,
            SUM(CASE WHEN status='dibatalkan' THEN 1 ELSE 0 END) AS batal
        FROM transaksi WHERE MONTH(created_at)=? AND YEAR(created_at)=?
    ");
    $stmt->execute([$pBulan, $pTahun]);
    $preview = $stmt->fetch();

    // ── Respons AJAX: kembalikan JSON jika diminta ──────────────────
    if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
        $cekAjax = $pdo->prepare("SELECT id FROM laporan_bulanan WHERE bulan=? AND tahun=?");
        $cekAjax->execute([$pBulan, $pTahun]);
        header('Content-Type: application/json');
        echo json_encode([
            'total'      => (int)$preview['total'],
            'pendapatan' => (float)$preview['pendapatan'],
            'selesai'    => (int)$preview['selesai'],
            'batal'      => (int)$preview['batal'],
            'exists'     => (bool)$cekAjax->fetchColumn(),
        ]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Bulanan - Admin TEFA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="admin-style.css">
    <style>
    /* ── Summary cards ──────────────────────────────────── */
    .summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }
    .summary-card {
        background: #fff;
        border-radius: 14px;
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 6px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.05);
        border-left: 4px solid transparent;
        transition: transform 0.2s;
    }
    .summary-card:hover { transform: translateY(-3px); }
    .summary-card.green  { border-color: #0e9f8e; }
    .summary-card.blue   { border-color: #3b82f6; }
    .summary-card.amber  { border-color: #f59e0b; }
    .summary-card.red    { border-color: #ef4444; }
    .summary-card .sc-label { font-size:0.75rem; color:#8fa1a9; font-weight:600; text-transform:uppercase; letter-spacing:0.5px; }
    .summary-card .sc-value { font-size:1.5rem; font-weight:800; }
    .summary-card.green  .sc-value { color:#0e9f8e; }
    .summary-card.blue   .sc-value { color:#3b82f6; }
    .summary-card.amber  .sc-value { color:#f59e0b; }
    .summary-card.red    .sc-value { color:#ef4444; }

    /* ── Preview box ────────────────────────────────────── */
    .preview-box {
        background: linear-gradient(135deg, #e8f5f3, #d1fae5);
        border: 2px solid #0e9f8e;
        border-radius: 14px;
        padding: 20px 24px;
        margin-bottom: 22px;
        display: none;
    }
    .preview-box.show { display: block; }
    .preview-box h4 { color:#064e47; font-size:0.9rem; font-weight:700; margin-bottom:12px; }
    .preview-stats { display:flex; gap:20px; flex-wrap:wrap; }
    .preview-stat  { display:flex; flex-direction:column; }
    .preview-stat .ps-val  { font-size:1.2rem; font-weight:800; color:#0e9f8e; }
    .preview-stat .ps-label{ font-size:0.75rem; color:#657d86; }

    /* ── Laporan list cards ──────────────────────────────── */
    .laporan-cards {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 18px;
        margin-top: 8px;
    }
    .laporan-card {
        background: #fff;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 2px 14px rgba(0,0,0,0.05);
        display: flex;
        flex-direction: column;
        gap: 10px;
        transition: transform 0.2s, box-shadow 0.2s;
        position: relative;
        overflow: hidden;
    }
    .laporan-card::before {
        content:'';
        position:absolute; top:0; left:0; right:0; height:4px;
        background: linear-gradient(90deg, #0e9f8e, #3b82f6);
    }
    .laporan-card:hover { transform:translateY(-4px); box-shadow:0 8px 28px rgba(0,0,0,0.1); }
    .lc-head { display:flex; justify-content:space-between; align-items:flex-start; }
    .lc-title { font-size:1rem; font-weight:700; }
    .lc-date  { font-size:0.75rem; color:#8fa1a9; }
    .lc-stats { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
    .lc-stat  { background:#f8fafc; border-radius:10px; padding:10px 12px; }
    .lc-stat .ls-val   { font-size:1rem; font-weight:700; }
    .lc-stat .ls-label { font-size:0.72rem; color:#8fa1a9; }
    .lc-pendapatan { font-size:1.1rem; font-weight:800; color:#0e9f8e; }
    .lc-actions { display:flex; gap:8px; margin-top:4px; }
    .btn-detail { flex:1; text-align:center; padding:8px; border-radius:8px; background:#e8f5f3; color:#0e9f8e; font-size:0.82rem; font-weight:600; transition:all 0.2s; }
    .btn-detail:hover  { background:#0e9f8e; color:#fff; }
    .btn-hapus  { padding:8px 12px; border-radius:8px; background:#fee2e2; color:#dc2626; font-size:0.82rem; font-weight:600; transition:all 0.2s; border:none; cursor:pointer; }
    .btn-hapus:hover   { background:#dc2626; color:#fff; }

    /* ── Form card wide ─────────────────────────────────── */
    .form-card-wide { max-width: 900px; }

    /* ── Step indicator ─────────────────────────────────── */
    .step-indicator {
        display: flex;
        align-items: center;
        gap: 0;
        margin-bottom: 28px;
        background: #f8fafc;
        border-radius: 14px;
        padding: 18px 24px;
        border: 1px solid #e8edf2;
    }
    .step-item {
        display: flex;
        align-items: center;
        gap: 12px;
        flex: 1;
    }
    .step-item:not(:last-child)::after {
        content: '';
        flex: 1;
        height: 2px;
        background: #e2e8f0;
        margin: 0 12px;
        border-radius: 2px;
    }
    .step-item.active:not(:last-child)::after { background: #0e9f8e; }
    .step-num {
        width: 34px; height: 34px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #94a3b8;
        font-size: 0.85rem;
        font-weight: 700;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
        transition: all 0.3s;
    }
    .step-item.active .step-num   { background: #0e9f8e; color: #fff; box-shadow: 0 3px 10px rgba(14,159,142,0.35); }
    .step-item.done   .step-num   { background: #059669; color: #fff; }
    .step-text { display: flex; flex-direction: column; }
    .step-text .st-title { font-size: 0.8rem; font-weight: 700; color: #344148; }
    .step-text .st-sub   { font-size: 0.7rem; color: #94a3b8; }
    .step-item.active .step-text .st-title { color: #0e9f8e; }

    /* ── Info banner ────────────────────────────────────── */
    .info-banner {
        background: linear-gradient(135deg, #eff6ff, #dbeafe);
        border: 1px solid #bfdbfe;
        border-radius: 12px;
        padding: 14px 18px;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 22px;
        font-size: 0.85rem;
        color: #1e40af;
        line-height: 1.6;
    }
    .info-banner i { font-size: 1.1rem; margin-top: 1px; flex-shrink: 0; }
    .info-banner strong { color: #1d4ed8; }

    /* ── Existing laporan warning ───────────────────────── */
    .existing-warning {
        background: linear-gradient(135deg, #fffbeb, #fef3c7);
        border: 1px solid #fcd34d;
        border-radius: 12px;
        padding: 14px 18px;
        display: none;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 22px;
        font-size: 0.85rem;
        color: #92400e;
        line-height: 1.6;
    }
    .existing-warning.show { display: flex; }
    .existing-warning i { font-size: 1.1rem; margin-top: 1px; flex-shrink: 0; color: #d97706; }
    .existing-warning strong { color: #b45309; }

    /* ── Field help text ────────────────────────────────── */
    .field-help {
        font-size: 0.75rem;
        color: #94a3b8;
        margin-top: 5px;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .field-help i { color: #cbd5e1; }

    /* ── Preview box ────────────────────────────────────── */
    .preview-box {
        background: linear-gradient(135deg, #ecfdf5, #d1fae5);
        border: 2px solid #0e9f8e;
        border-radius: 14px;
        padding: 22px 26px;
        margin-bottom: 22px;
        display: none;
    }
    .preview-box.show { display: block; }
    .preview-box-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
    }
    .preview-box-header h4 { color:#064e47; font-size:0.92rem; font-weight:700; margin:0; }
    .preview-box-header .prev-badge {
        background: #0e9f8e; color: #fff;
        font-size: 0.7rem; font-weight: 700;
        padding: 3px 10px; border-radius: 999px;
        text-transform: uppercase; letter-spacing: 0.5px;
    }
    .preview-stats { display:grid; grid-template-columns:repeat(auto-fit, minmax(140px,1fr)); gap:14px; }
    .preview-stat  {
        display:flex; flex-direction:column;
        background: rgba(255,255,255,0.65);
        padding: 12px 14px; border-radius: 10px;
        border: 1px solid rgba(14,159,142,0.15);
    }
    .preview-stat .ps-val  { font-size:1.15rem; font-weight:800; color:#0e9f8e; }
    .preview-stat .ps-label{ font-size:0.72rem; color:#657d86; margin-top:2px; }
    .preview-stat.stat-amber .ps-val { color: #d97706; }
    .preview-stat.stat-red   .ps-val { color: #dc2626; }
    .preview-stat.stat-blue  .ps-val { color: #3b82f6; }
    .preview-note {
        font-size: 0.75rem; color: #6b7280;
        margin-top: 12px; padding-top: 10px;
        border-top: 1px dashed rgba(14,159,142,0.3);
        display: flex; align-items: center; gap: 6px;
    }

    /* ── Preview loading state ──────────────────────────── */
    .preview-loading {
        background: #f8fafc;
        border: 2px dashed #e2e8f0;
        border-radius: 14px;
        padding: 22px 26px;
        margin-bottom: 22px;
        display: none;
        align-items: center;
        justify-content: center;
        gap: 12px;
        font-size: 0.85rem;
        color: #94a3b8;
    }
    .preview-loading.show { display: flex; }
    .spin { animation: spin 1s linear infinite; }
    @keyframes spin { from{transform:rotate(0deg)} to{transform:rotate(360deg)} }

    /* ── Pratinjau button ───────────────────────────────── */
    .btn-preview {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 10px 20px; border-radius: 10px;
        background: linear-gradient(135deg, #0e9f8e, #059669);
        color: #fff; font-size: 0.85rem; font-weight: 600;
        border: none; cursor: pointer;
        box-shadow: 0 3px 10px rgba(14,159,142,0.3);
        transition: all 0.2s;
    }
    .btn-preview:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(14,159,142,0.4); }
    .btn-preview:active { transform: translateY(0); }

    /* ── Section divider ────────────────────────────────── */
    .section-divider {
        display: flex; align-items: center; gap: 12px;
        margin: 22px 0 18px;
        font-size: 0.78rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: 0.8px;
        color: #94a3b8;
    }
    .section-divider::before, .section-divider::after {
        content: ''; flex: 1; height: 1px; background: #e8edf2;
    }

    /* ── Submit area ────────────────────────────────────── */
    .submit-area {
        background: #f8fafc;
        border-radius: 12px;
        padding: 18px 20px;
        margin-top: 6px;
        border: 1px solid #e8edf2;
    }
    .submit-area .sa-row {
        display: flex; gap: 12px; flex-wrap: wrap; align-items: center;
    }
    .submit-area .sa-info {
        flex: 1; min-width: 200px;
        font-size: 0.8rem; color: #64748b; line-height: 1.55;
    }
    .submit-area .sa-info ul {
        margin: 6px 0 0; padding-left: 18px;
    }
    .submit-area .sa-info ul li { margin-bottom: 3px; }

    /* ── Data input grid ──────────────────────────────────── */
    .data-input-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        background: #f8fafc;
        border: 1px solid #e8edf2;
        border-radius: 14px;
        padding: 18px 20px;
        margin-bottom: 6px;
    }
    .data-input-grid .form-group { margin-bottom: 0; }
    @media(max-width:600px) { .data-input-grid { grid-template-columns: 1fr; } }

    /* ── Laporan list cards ──────────────────────────────── */
    .laporan-cards {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 18px;
        margin-top: 8px;
    }
    .laporan-card {
        background: #fff;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 2px 14px rgba(0,0,0,0.05);
        display: flex;
        flex-direction: column;
        gap: 10px;
        transition: transform 0.2s, box-shadow 0.2s;
        position: relative;
        overflow: hidden;
    }
    .laporan-card::before {
        content:'';
        position:absolute; top:0; left:0; right:0; height:4px;
        background: linear-gradient(90deg, #0e9f8e, #3b82f6);
    }
    .laporan-card:hover { transform:translateY(-4px); box-shadow:0 8px 28px rgba(0,0,0,0.1); }
    .lc-head { display:flex; justify-content:space-between; align-items:flex-start; }
    .lc-title { font-size:1rem; font-weight:700; }
    .lc-date  { font-size:0.75rem; color:#8fa1a9; }
    .lc-stats { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
    .lc-stat  { background:#f8fafc; border-radius:10px; padding:10px 12px; }
    .lc-stat .ls-val   { font-size:1rem; font-weight:700; }
    .lc-stat .ls-label { font-size:0.72rem; color:#8fa1a9; }
    .lc-pendapatan { font-size:1.1rem; font-weight:800; color:#0e9f8e; }
    .lc-actions { display:flex; gap:8px; margin-top:4px; }
    .btn-detail { flex:1; text-align:center; padding:8px; border-radius:8px; background:#e8f5f3; color:#0e9f8e; font-size:0.82rem; font-weight:600; transition:all 0.2s; }
    .btn-detail:hover  { background:#0e9f8e; color:#fff; }
    .btn-hapus  { padding:8px 12px; border-radius:8px; background:#fee2e2; color:#dc2626; font-size:0.82rem; font-weight:600; transition:all 0.2s; border:none; cursor:pointer; }
    .btn-hapus:hover   { background:#dc2626; color:#fff; }

    /* ── Print ──────────────────────────────────────────── */
    @media print {
        .sidebar, .topbar, .no-print { display:none!important; }
        .admin-main { margin-left:0!important; }
        .laporan-card { break-inside:avoid; }
    }
    @media(max-width:600px){
        .preview-stats { grid-template-columns:1fr 1fr; gap:10px; }
        .lc-stats      { grid-template-columns:1fr; }
        .step-text .st-sub { display:none; }
    }
    </style>
</head>
<body>
<div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    <main class="admin-main">
        <?php include 'topbar.php'; ?>
        <div class="admin-content">

            <?php if ($msg): ?>
            <div class="alert alert-<?= $msg['type'] ?>">
                <i class="fas fa-<?= $msg['type']==='success'?'check-circle':'exclamation-circle' ?>"></i>
                <?= htmlspecialchars($msg['text']) ?>
            </div>
            <?php endif; ?>

            <?php /* ═══════════════════════════════════════════
                   HALAMAN DETAIL LAPORAN
            ═══════════════════════════════════════════ */ ?>
            <?php if ($action === 'detail' && $laporanDetail): ?>
            <div class="page-header-bar no-print">
                <div class="page-title">
                    <h1>Detail Laporan Bulanan</h1>
                    <p><?= $namaBulan[$laporanDetail['bulan']] ?> <?= $laporanDetail['tahun'] ?></p>
                </div>
                <div style="display:flex;gap:10px">
                    <a href="laporan-bulanan.php" class="btn-cancel"><i class="fas fa-arrow-left"></i> Kembali</a>
                    <button onclick="window.print()" class="btn-submit"><i class="fas fa-print"></i> Cetak</button>
                </div>
            </div>

            <!-- Ringkasan statistik -->
            <div class="summary-grid">
                <div class="summary-card green">
                    <span class="sc-label">Total Pendapatan</span>
                    <span class="sc-value" style="font-size:1.1rem"><?= formatRupiah($laporanDetail['total_pendapatan']) ?></span>
                </div>
                <div class="summary-card blue">
                    <span class="sc-label">Total Transaksi</span>
                    <span class="sc-value"><?= number_format($laporanDetail['total_transaksi']) ?></span>
                </div>
                <div class="summary-card amber">
                    <span class="sc-label">Transaksi Selesai</span>
                    <span class="sc-value"><?= number_format($laporanDetail['total_transaksi_selesai']) ?></span>
                </div>
                <div class="summary-card red">
                    <span class="sc-label">Transaksi Dibatal</span>
                    <span class="sc-value"><?= number_format($laporanDetail['total_transaksi_batal']) ?></span>
                </div>
            </div>

            <?php if ($laporanDetail['catatan']): ?>
            <div class="content-card" style="margin-bottom:22px">
                <div class="card-header"><h3><i class="fas fa-sticky-note"></i> Catatan</h3></div>
                <div class="card-body" style="padding:18px 22px;font-size:0.9rem;color:#344148">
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
                            <th>Kode</th>
                            <th>Pemesan</th>
                            <th>Telepon</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th class="no-print">Aksi</th>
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
                            <td class="no-print">
                                <a href="transaksi.php?action=detail&id=<?= $t['id'] ?>" class="btn-icon btn-view" title="Detail"><i class="fas fa-eye"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div style="margin-top:16px;font-size:0.78rem;color:#8fa1a9" class="no-print">
                Dibuat oleh: <strong><?= htmlspecialchars($laporanDetail['nama_pembuat'] ?? 'Sistem') ?></strong> &bull;
                Terakhir diperbarui: <?= date('d M Y H:i', strtotime($laporanDetail['updated_at'])) ?>
            </div>

            <?php /* ═══════════════════════════════════════════
                   FORM BUAT LAPORAN
            ═══════════════════════════════════════════ */ ?>
            <?php elseif ($action === 'buat'):
                // Cek apakah laporan untuk bulan ini sudah ada (untuk tampilkan warning)
                $curBulan = (int)($_GET['prev_bulan'] ?? date('n'));
                $curTahun = (int)($_GET['prev_tahun'] ?? date('Y'));
                $cekExisting = $pdo->prepare("SELECT id FROM laporan_bulanan WHERE bulan=? AND tahun=?");
                $cekExisting->execute([$curBulan, $curTahun]);
                $laporanSudahAda = $cekExisting->fetchColumn();
            ?>
            <div class="page-header-bar">
                <div class="page-title">
                    <h1>Buat Laporan Bulanan</h1>
                    <p>Rekap transaksi otomatis — ikuti langkah di bawah ini</p>
                </div>
                <a href="laporan-bulanan.php" class="btn-cancel"><i class="fas fa-arrow-left"></i> Kembali</a>
            </div>

            <!-- ✦ Step Indicator ✦ -->
            <div class="step-indicator">
                <div class="step-item <?= !$preview ? 'active' : 'done' ?>">
                    <div class="step-num"><?= !$preview ? '1' : '<i class="fas fa-check" style="font-size:0.7rem"></i>' ?></div>
                    <div class="step-text">
                        <span class="st-title">Pilih Periode</span>
                        <span class="st-sub">Bulan &amp; Tahun</span>
                    </div>
                </div>
                <div class="step-item <?= $preview ? 'active' : '' ?>">
                    <div class="step-num">2</div>
                    <div class="step-text">
                        <span class="st-title">Pratinjau Data</span>
                        <span class="st-sub">Cek ringkasan transaksi</span>
                    </div>
                </div>
                <div class="step-item">
                    <div class="step-num">3</div>
                    <div class="step-text">
                        <span class="st-title">Tambah Catatan</span>
                        <span class="st-sub">Opsional</span>
                    </div>
                </div>
                <div class="step-item">
                    <div class="step-num">4</div>
                    <div class="step-text">
                        <span class="st-title">Simpan Laporan</span>
                        <span class="st-sub">Rekap tersimpan</span>
                    </div>
                </div>
            </div>

            <!-- ✦ Panduan Singkat ✦ -->
            <div class="info-banner">
                <i class="fas fa-lightbulb" style="color:#3b82f6"></i>
                <div>
                    <strong>Cara membuat laporan bulanan:</strong><br>
                    1. Pilih <strong>Bulan</strong> dan <strong>Tahun</strong> yang ingin direkap.<br>
                    2. Klik <strong>"Pratinjau Data"</strong> untuk melihat ringkasan transaksi bulan tersebut sebelum menyimpan.<br>
                    3. Tambahkan <strong>catatan</strong> jika ada keterangan khusus (misal: kendala operasional, event tertentu).<br>
                    4. Klik <strong>"Simpan Laporan"</strong> — sistem akan otomatis merekap semua transaksi dari database.
                </div>
            </div>

            <div class="form-card form-card-wide">

                <!-- ── Warning: Laporan sudah ada ── -->
                <div class="existing-warning <?= $laporanSudahAda ? 'show' : '' ?>" id="existingWarning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>Laporan <?= $namaBulan[$curBulan] ?> <?= $curTahun ?> sudah pernah dibuat.</strong><br>
                        Jika Anda menekan <em>Simpan Laporan</em>, data lama akan <strong>diperbarui</strong> dengan data transaksi terkini. Laporan lama tidak akan dihapus, melainkan diperbarui.
                    </div>
                </div>

                <!-- ── Preview ringkasan (dari GET) ── -->
                <?php if ($preview): ?>
                <div class="preview-box show" id="previewBox">
                    <div class="preview-box-header">
                        <h4><i class="fas fa-chart-bar"></i>&nbsp; Pratinjau Data Transaksi</h4>
                        <span class="prev-badge"><?= $namaBulan[$pBulan] ?> <?= $pTahun ?></span>
                    </div>
                    <div class="preview-stats">
                        <div class="preview-stat stat-blue">
                            <span class="ps-val"><?= number_format($preview['total']) ?></span>
                            <span class="ps-label">Total Transaksi</span>
                        </div>
                        <div class="preview-stat">
                            <span class="ps-val"><?= formatRupiah($preview['pendapatan']) ?></span>
                            <span class="ps-label">Total Pendapatan</span>
                        </div>
                        <div class="preview-stat">
                            <span class="ps-val"><?= number_format($preview['selesai']) ?></span>
                            <span class="ps-label">Transaksi Selesai</span>
                        </div>
                        <div class="preview-stat stat-amber">
                            <span class="ps-val"><?= number_format($preview['total'] - $preview['selesai'] - $preview['batal']) ?></span>
                            <span class="ps-label">Sedang Diproses</span>
                        </div>
                        <div class="preview-stat stat-red">
                            <span class="ps-val"><?= number_format($preview['batal']) ?></span>
                            <span class="ps-label">Transaksi Dibatalkan</span>
                        </div>
                    </div>
                    <div class="preview-note">
                        <i class="fas fa-info-circle"></i>
                        Data ini diambil langsung dari tabel transaksi. Klik <strong>Simpan Laporan</strong> di bawah untuk menyimpan rekap ini.
                    </div>
                </div>
                <?php else: ?>
                <!-- Belum di-preview -->
                <div id="previewBox" class="preview-box"></div>
                <?php endif; ?>

                <!-- ── Loading indicator (AJAX) ── -->
                <div class="preview-loading" id="previewLoading">
                    <i class="fas fa-circle-notch spin"></i> Mengambil data transaksi…
                </div>

                <form method="POST" action="laporan-bulanan.php?action=buat" id="formLaporan">

                    <!-- LANGKAH 1: Pilih Periode -->
                    <div class="section-divider"><i class="fas fa-calendar-alt"></i> Langkah 1 — Pilih Periode Laporan</div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Bulan <span style="color:#ef4444">*</span></label>
                            <select name="bulan" id="selBulan" class="form-control" required onchange="resetPreview()">
                                <?php for ($i=1;$i<=12;$i++): ?>
                                <option value="<?= $i ?>" <?= (isset($_GET['prev_bulan']) && (int)$_GET['prev_bulan']===$i)?'selected':'' ?>>
                                    <?= $namaBulan[$i] ?>
                                </option>
                                <?php endfor; ?>
                            </select>
                            <div class="field-help"><i class="fas fa-info-circle"></i> Pilih bulan yang ingin dibuatkan laporannya</div>
                        </div>
                        <div class="form-group">
                            <label>Tahun <span style="color:#ef4444">*</span></label>
                            <input type="number" name="tahun" id="selTahun" class="form-control"
                                   value="<?= htmlspecialchars($_GET['prev_tahun'] ?? date('Y')) ?>"
                                   min="2020" max="2099" required onchange="resetPreview()">
                            <div class="field-help"><i class="fas fa-info-circle"></i> Masukkan tahun (contoh: <?= date('Y') ?>)</div>
                        </div>
                    </div>

                    <!-- LANGKAH 2: Pratinjau / Isi Data -->
                    <div class="section-divider"><i class="fas fa-eye"></i> Langkah 2 — Isi Data Laporan</div>

                    <div style="margin-bottom:16px;display:flex;align-items:center;gap:12px;flex-wrap:wrap">
                        <button type="button" onclick="pratinjauAjax()" class="btn-preview" id="btnPratinjau">
                            <i class="fas fa-magic"></i> Ambil Data Otomatis dari Transaksi
                        </button>
                        <div class="field-help" style="margin:0">
                            <i class="fas fa-info-circle"></i>
                            Klik untuk mengisi otomatis dari database, atau isi manual di bawah.
                        </div>
                    </div>

                    <!-- Input fields data laporan -->
                    <div class="data-input-grid">
                        <div class="form-group">
                            <label>Total Transaksi <span style="color:#ef4444">*</span></label>
                            <input type="number" name="total_transaksi" id="inpTotal" class="form-control"
                                   value="<?= htmlspecialchars($_POST['total_transaksi'] ?? '0') ?>"
                                   min="0" required>
                            <div class="field-help"><i class="fas fa-info-circle"></i> Jumlah semua transaksi di bulan ini</div>
                        </div>
                        <div class="form-group">
                            <label>Total Pendapatan (Rp) <span style="color:#ef4444">*</span></label>
                            <input type="number" name="total_pendapatan" id="inpPendapatan" class="form-control"
                                   value="<?= htmlspecialchars($_POST['total_pendapatan'] ?? '0') ?>"
                                   min="0" step="0.01" required>
                            <div class="field-help"><i class="fas fa-info-circle"></i> Total pendapatan dari transaksi selesai</div>
                        </div>
                        <div class="form-group">
                            <label>Transaksi Selesai <span style="color:#ef4444">*</span></label>
                            <input type="number" name="total_selesai" id="inpSelesai" class="form-control"
                                   value="<?= htmlspecialchars($_POST['total_selesai'] ?? '0') ?>"
                                   min="0" required>
                            <div class="field-help"><i class="fas fa-info-circle"></i> Jumlah transaksi berstatus selesai</div>
                        </div>
                        <div class="form-group">
                            <label>Transaksi Dibatalkan <span style="color:#ef4444">*</span></label>
                            <input type="number" name="total_batal" id="inpBatal" class="form-control"
                                   value="<?= htmlspecialchars($_POST['total_batal'] ?? '0') ?>"
                                   min="0" required>
                            <div class="field-help"><i class="fas fa-info-circle"></i> Jumlah transaksi berstatus dibatalkan</div>
                        </div>
                    </div>

                    <!-- LANGKAH 3: Catatan -->
                    <div class="section-divider"><i class="fas fa-sticky-note"></i> Langkah 3 — Catatan Tambahan (Opsional)</div>
                    <div class="form-group">
                        <label>Catatan / Keterangan Laporan</label>
                        <textarea name="catatan" class="form-control" rows="4" id="txtCatatan"
                                  placeholder="Contoh: Pendapatan bulan ini meningkat karena adanya event wisata edukasi. Terdapat 2 transaksi yang dibatalkan akibat force majeure…"><?= htmlspecialchars($_POST['catatan'] ?? '') ?></textarea>
                        <div class="field-help">
                            <i class="fas fa-info-circle"></i>
                            Opsional. Gunakan kolom ini untuk menjelaskan kondisi khusus, kendala, atau pencapaian pada bulan tersebut.
                        </div>
                    </div>

                    <!-- LANGKAH 4: Simpan -->
                    <div class="section-divider"><i class="fas fa-save"></i> Langkah 4 — Simpan Laporan</div>
                    <div class="submit-area">
                        <div class="sa-row">
                            <button type="submit" class="btn-submit" id="btnSimpan">
                                <i class="fas fa-file-alt"></i> Simpan Laporan
                            </button>
                            <a href="laporan-bulanan.php" class="btn-cancel">Batal</a>
                            <div class="sa-info">
                                <strong><i class="fas fa-info-circle" style="color:#0e9f8e"></i> Yang terjadi saat Anda klik Simpan:</strong>
                                <ul>
                                    <li>Data yang tersimpan sesuai angka yang Anda isi di atas</li>
                                    <li>Jika laporan bulan ini <strong>belum ada</strong> → laporan baru dibuat</li>
                                    <li>Jika laporan bulan ini <strong>sudah ada</strong> → data diperbarui (update)</li>
                                    <li>Laporan bisa dilihat &amp; dicetak di halaman <strong>Daftar Laporan</strong></li>
                                </ul>
                            </div>
                        </div>
                    </div>

                </form>
            </div>

            <?php /* ═══════════════════════════════════════════
                   DAFTAR LAPORAN (DEFAULT)
            ═══════════════════════════════════════════ */ ?>
            <?php else: ?>
            <div class="page-header-bar">
                <div class="page-title">
                    <h1>Laporan Bulanan</h1>
                    <p>Rekap dan arsip laporan transaksi tiap bulan</p>
                </div>
                <a href="laporan-bulanan.php?action=buat" class="btn-add">
                    <i class="fas fa-plus"></i> Buat Laporan Baru
                </a>
            </div>

            <?php if (empty($semuaLaporan)): ?>
            <div class="content-card">
                <div class="card-body" style="padding:60px 20px">
                    <div class="empty-state">
                        <i class="fas fa-file-alt"></i>
                        <p style="font-size:1rem;font-weight:600;color:#344148;margin-bottom:8px">Belum ada laporan bulanan</p>
                        <p>Klik <strong>Buat Laporan Baru</strong> untuk membuat rekap laporan pertama.</p>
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
                            <div class="ls-val" style="color:#8fa1a9"><?= number_format($l['total_transaksi'] - $l['total_transaksi_selesai'] - $l['total_transaksi_batal']) ?></div>
                            <div class="ls-label">Lainnya</div>
                        </div>
                    </div>
                    <?php if ($l['catatan']): ?>
                    <div style="font-size:0.78rem;color:#8fa1a9;font-style:italic;border-top:1px solid #f0f2f5;padding-top:8px">
                        <?= nl2br(htmlspecialchars(mb_substr($l['catatan'],0,80))) ?><?= mb_strlen($l['catatan'])>80?'…':'' ?>
                    </div>
                    <?php endif; ?>
                    <div style="font-size:0.72rem;color:#b0bec5">
                        Oleh: <?= htmlspecialchars($l['nama_pembuat'] ?? 'Sistem') ?>
                    </div>
                    <div class="lc-actions">
                        <a href="laporan-bulanan.php?action=detail&id=<?= $l['id'] ?>" class="btn-detail">
                            <i class="fas fa-eye"></i> Lihat Detail
                        </a>
                        <a href="laporan-bulanan.php?action=buat&prev_bulan=<?= $l['bulan'] ?>&prev_tahun=<?= $l['tahun'] ?>"
                           class="btn-icon btn-edit" title="Perbarui" style="width:auto;padding:0 12px">
                            <i class="fas fa-sync-alt"></i>
                        </a>
                        <button class="btn-hapus"
                            onclick="if(confirm('Hapus laporan <?= $namaBulan[$l['bulan']] ?> <?= $l['tahun'] ?>?'))location='laporan-bulanan.php?action=hapus&id=<?= $l['id'] ?>'">
                            <i class="fas fa-trash"></i>
                        </button>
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
/* Toggle sidebar mobile */
document.getElementById('sidebarToggle')?.addEventListener('click', function() {
    document.getElementById('sidebar').classList.toggle('active');
});
document.getElementById('sidebarClose')?.addEventListener('click', function() {
    document.getElementById('sidebar').classList.remove('active');
});

/* ── Pratinjau via AJAX (fetch JSON dari endpoint preview) ── */
const namaBulanJS = {
    1:'Januari',2:'Februari',3:'Maret',4:'April',5:'Mei',6:'Juni',
    7:'Juli',8:'Agustus',9:'September',10:'Oktober',11:'November',12:'Desember'
};

function formatRupiahJS(num) {
    return 'Rp ' + parseFloat(num).toLocaleString('id-ID', {minimumFractionDigits:0});
}

function resetPreview() {
    const box = document.getElementById('previewBox');
    if (box) { box.classList.remove('show'); box.innerHTML = ''; }
    const warn = document.getElementById('existingWarning');
    if (warn) warn.classList.remove('show');
}

async function pratinjauAjax() {
    const bulan = document.getElementById('selBulan')?.value;
    const tahun = document.getElementById('selTahun')?.value;
    if (!tahun || tahun < 2020 || tahun > 2099) {
        alert('Masukkan tahun yang valid (2020–2099).');
        return;
    }

    const box     = document.getElementById('previewBox');
    const loading = document.getElementById('previewLoading');
    const btn     = document.getElementById('btnPratinjau');

    // Show loading
    if (box)     { box.classList.remove('show'); box.innerHTML = ''; }
    if (loading) loading.classList.add('show');
    if (btn)     { btn.disabled = true; btn.innerHTML = '<i class="fas fa-circle-notch spin"></i> Memuat…'; }

    try {
        const url = `laporan-bulanan.php?action=buat&prev_bulan=${bulan}&prev_tahun=${tahun}&ajax=1`;
        const res  = await fetch(url);
        const data = await res.json();

        if (loading) loading.classList.remove('show');
        if (btn)     { btn.disabled = false; btn.innerHTML = '<i class="fas fa-search-dollar"></i> Pratinjau Data Transaksi'; }

        // Warn if existing
        const warn = document.getElementById('existingWarning');
        if (warn) {
            if (data.exists) {
                warn.innerHTML = `<i class="fas fa-exclamation-triangle"></i>
                    <div><strong>Laporan ${namaBulanJS[parseInt(bulan)]} ${tahun} sudah pernah dibuat.</strong><br>
                    Jika Anda menekan <em>Simpan Laporan</em>, data lama akan <strong>diperbarui</strong> dengan data transaksi terkini.</div>`;
                warn.classList.add('show');
            } else {
                warn.classList.remove('show');
            }
        }

        // Render preview
        if (!box) return;
        const pending = data.total - data.selesai - data.batal;
        box.innerHTML = `
            <div class="preview-box-header">
                <h4><i class="fas fa-chart-bar"></i>&nbsp; Data Transaksi Ditemukan</h4>
                <span class="prev-badge">${namaBulanJS[parseInt(bulan)]} ${tahun}</span>
            </div>
            <div class="preview-stats">
                <div class="preview-stat stat-blue">
                    <span class="ps-val">${parseInt(data.total).toLocaleString('id-ID')}</span>
                    <span class="ps-label">Total Transaksi</span>
                </div>
                <div class="preview-stat">
                    <span class="ps-val">${formatRupiahJS(data.pendapatan)}</span>
                    <span class="ps-label">Total Pendapatan</span>
                </div>
                <div class="preview-stat">
                    <span class="ps-val">${parseInt(data.selesai).toLocaleString('id-ID')}</span>
                    <span class="ps-label">Transaksi Selesai</span>
                </div>
                <div class="preview-stat stat-amber">
                    <span class="ps-val">${pending.toLocaleString('id-ID')}</span>
                    <span class="ps-label">Sedang Diproses</span>
                </div>
                <div class="preview-stat stat-red">
                    <span class="ps-val">${parseInt(data.batal).toLocaleString('id-ID')}</span>
                    <span class="ps-label">Transaksi Dibatalkan</span>
                </div>
            </div>
            <div class="preview-note">
                <i class="fas fa-check-circle" style="color:#059669"></i>
                Data berhasil diambil dan <strong>sudah diisikan ke form di bawah</strong>. Anda bisa edit angka jika diperlukan.
            </div>`;
        box.classList.add('show');

        // ✔ Isi input fields otomatis
        const inpTotal     = document.getElementById('inpTotal');
        const inpPendapatan= document.getElementById('inpPendapatan');
        const inpSelesai   = document.getElementById('inpSelesai');
        const inpBatal     = document.getElementById('inpBatal');
        if (inpTotal)      inpTotal.value      = data.total;
        if (inpPendapatan) inpPendapatan.value  = data.pendapatan;
        if (inpSelesai)    inpSelesai.value     = data.selesai;
        if (inpBatal)      inpBatal.value       = data.batal;

        // Update btn label
        if (btn) btn.innerHTML = '<i class="fas fa-magic"></i> Ambil Data Otomatis dari Transaksi';

        // Auto-scroll ke input grid
        document.querySelector('.data-input-grid')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

    } catch(e) {
        if (loading) loading.classList.remove('show');
        if (btn)     { btn.disabled = false; btn.innerHTML = '<i class="fas fa-magic"></i> Ambil Data Otomatis dari Transaksi'; }
        alert('Gagal memuat data. Pastikan koneksi database aktif.');
    }
}

/* Restore catatan dari sessionStorage jika ada */
window.addEventListener('DOMContentLoaded', function() {
    const saved = sessionStorage.getItem('temp_catatan');
    if (saved) {
        const ta = document.querySelector('textarea[name=catatan]');
        if (ta && !ta.value) ta.value = saved;
        sessionStorage.removeItem('temp_catatan');
    }
});
</script>
</body>
</html>
