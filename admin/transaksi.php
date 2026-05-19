<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

$pdo = Database::getInstance()->getConnection();

$user   = getUserData();
$page   = 'transaksi';
$action = $_GET['action'] ?? 'list';
$id     = $_GET['id'] ?? null;
$msg    = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);

// Proses update status transaksi dari form admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update-status' && $id) {
    $status = $_POST['status'];

    // Ambil status lama dan flag apakah stok sudah dipotong
    $stmtOld = $pdo->prepare("SELECT status, stok_dipotong FROM transaksi WHERE id = ?");
    $stmtOld->execute([$id]);
    $trxOld    = $stmtOld->fetch();
    $oldStatus = $trxOld['status'];
    $stokSudahDipotong = (int)$trxOld['stok_dipotong'];

    $pdo->beginTransaction();
    try {
        // Update status transaksi
        $pdo->prepare("UPDATE transaksi SET status = ? WHERE id = ?")->execute([$status, $id]);

        $details = $pdo->prepare("SELECT * FROM detail_transaksi WHERE id_transaksi = ?");
        $details->execute([$id]);
        $items = $details->fetchAll();

        // Jika admin mengubah ke SELESAI dan stok BELUM dipotong → potong stok sekarang
        if ($status === 'selesai' && $stokSudahDipotong === 0) {
            foreach ($items as $d) {
                // Kurangi stok produk
                $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?")->execute([$d['jumlah'], $d['id_produk']]);
                // Catat mutasi stok keluar
                $pdo->prepare("INSERT INTO stok_produk (id_produk, jenis, jumlah, keterangan, tanggal) VALUES (?, 'keluar', ?, 'Penjualan selesai', CURDATE())")->execute([$d['id_produk'], $d['jumlah']]);
            }
            // Tandai bahwa stok sudah dipotong
            $pdo->prepare("UPDATE transaksi SET stok_dipotong = 1 WHERE id = ?")->execute([$id]);
        }

        // Jika admin MEMBATALKAN dan stok SUDAH dipotong → kembalikan stok
        if ($status === 'dibatalkan' && $oldStatus !== 'dibatalkan' && $stokSudahDipotong === 1) {
            foreach ($items as $d) {
                // Kembalikan stok produk
                $pdo->prepare("UPDATE produk SET stok = stok + ? WHERE id = ?")->execute([$d['jumlah'], $d['id_produk']]);
                // Catat mutasi stok masuk (pembatalan)
                $pdo->prepare("INSERT INTO stok_produk (id_produk, jenis, jumlah, keterangan, tanggal) VALUES (?, 'masuk', ?, 'Pembatalan pesanan', CURDATE())")->execute([$d['id_produk'], $d['jumlah']]);
            }
            // Reset flag stok dipotong
            $pdo->prepare("UPDATE transaksi SET stok_dipotong = 0 WHERE id = ?")->execute([$id]);
        }

        $pdo->commit();
        $_SESSION['msg'] = ['type' => 'success', 'text' => 'Status transaksi berhasil diupdate'];
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['msg'] = ['type' => 'error', 'text' => 'Gagal update status: ' . $e->getMessage()];
    }
    header('Location: transaksi.php');
    exit;
}

// Proses tambah transaksi baru dari form admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'tambah') {
    $nama_pemesan      = trim($_POST['nama_pemesan']);
    $telepon           = trim($_POST['telepon']);
    $alamat            = trim($_POST['alamat']);
    $metode_pengiriman = $_POST['metode_pengiriman'];
    $catatan           = trim($_POST['catatan']);
    $status            = $_POST['status'];

    // Buat kode transaksi unik
    $kode_transaksi = 'TRX-' . time() . rand(100,999);

    // Kumpulkan produk yang dipilih dan hitung total harga
    $items       = [];
    $total_harga = 0;
    if (!empty($_POST['produk_id'])) {
        foreach ($_POST['produk_id'] as $i => $pid) {
            $jml = floatval($_POST['produk_jumlah'][$i] ?? 0);
            if ($pid && $jml > 0) {
                $stmt = $pdo->prepare("SELECT harga FROM produk WHERE id = ?");
                $stmt->execute([$pid]);
                $harga    = floatval($stmt->fetchColumn());
                $subtotal = $harga * $jml;
                $items[]  = ['id_produk' => $pid, 'jumlah' => $jml, 'harga' => $harga, 'subtotal' => $subtotal];
                $total_harga += $subtotal;
            }
        }
    }

    // Validasi minimal ada satu produk
    if (empty($items)) {
        $_SESSION['msg'] = ['type' => 'error', 'text' => 'Pilih minimal 1 produk.'];
        header('Location: transaksi.php?action=tambah');
        exit;
    }

    // Simpan dalam satu transaction supaya data konsisten
    $pdo->beginTransaction();
    try {
        // stok_dipotong=1 kalau langsung selesai, 0 kalau masih pending/proses
        $flagStok = ($status === 'selesai') ? 1 : 0;
        $stmt = $pdo->prepare("INSERT INTO transaksi (kode_transaksi, nama_pemesan, telepon, alamat, metode_pengiriman, total_harga, status, catatan, stok_dipotong) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$kode_transaksi, $nama_pemesan, $telepon, $alamat, $metode_pengiriman, $total_harga, $status, $catatan, $flagStok]);
        $id_transaksi = $pdo->lastInsertId();

        foreach ($items as $item) {
            $pdo->prepare("INSERT INTO detail_transaksi (id_transaksi, id_produk, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)")->execute([$id_transaksi, $item['id_produk'], $item['jumlah'], $item['harga'], $item['subtotal']]);

            // Potong stok hanya jika status langsung selesai
            if ($status === 'selesai') {
                $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?")->execute([$item['jumlah'], $item['id_produk']]);
                $pdo->prepare("INSERT INTO stok_produk (id_produk, jenis, jumlah, keterangan, tanggal) VALUES (?, 'keluar', ?, 'Penjualan langsung', CURDATE())")->execute([$item['id_produk'], $item['jumlah']]);
            }
        }
        $pdo->commit();
        $_SESSION['msg'] = ['type' => 'success', 'text' => 'Transaksi baru berhasil ditambahkan!'];
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['msg'] = ['type' => 'error', 'text' => 'Gagal: ' . $e->getMessage()];
    }
    header('Location: transaksi.php');
    exit;
}

// Ambil daftar transaksi, bisa difilter berdasarkan status
$filter = $_GET['status'] ?? '';
$sql = "SELECT t.*, u.nama as nama_user, (SELECT GROUP_CONCAT(CONCAT(p.nama, ' (', dt.jumlah, 'kg)') SEPARATOR ', ') FROM detail_transaksi dt JOIN produk p ON dt.id_produk = p.id WHERE dt.id_transaksi = t.id) as item_detail FROM transaksi t LEFT JOIN users u ON t.id_user = u.id";
if ($filter) {
    $sql .= " WHERE t.status = ?";
    $stmt = $pdo->prepare($sql . " ORDER BY t.created_at DESC");
    $stmt->execute([$filter]);
} else {
    $stmt = $pdo->query($sql . " ORDER BY t.created_at DESC");
}
$transaksiList = $stmt->fetchAll();

// Ambil detail transaksi kalau mode detail dibuka
$detail      = null;
$detailItems = [];
if ($action === 'detail' && $id) {
    $stmt = $pdo->prepare("SELECT t.*, u.nama as nama_user FROM transaksi t LEFT JOIN users u ON t.id_user = u.id WHERE t.id = ?");
    $stmt->execute([$id]);
    $detail = $stmt->fetch();

    $detailItems = $pdo->prepare("SELECT dt.*, p.nama as nama_produk FROM detail_transaksi dt JOIN produk p ON dt.id_produk = p.id WHERE dt.id_transaksi = ?");
    $detailItems->execute([$id]);
    $detailItems = $detailItems->fetchAll();
}

// Ambil data laporan berdasarkan bulan dan tahun yang dipilih
$bulan = $_GET['bulan'] ?? '';
$tahun = $_GET['tahun'] ?? '';
if ($action === 'laporan' && $bulan && $tahun) {
    $laporanData = $pdo->prepare("SELECT t.*, u.nama as nama_user FROM transaksi t LEFT JOIN users u ON t.id_user = u.id WHERE MONTH(t.created_at) = ? AND YEAR(t.created_at) = ? ORDER BY t.created_at");
    $laporanData->execute([$bulan, $tahun]);
    $laporanData = $laporanData->fetchAll();
    $totalLaporan = $pdo->prepare("SELECT COALESCE(SUM(total_harga),0) FROM transaksi WHERE MONTH(created_at) = ? AND YEAR(created_at) = ? AND status='selesai'");
    $totalLaporan->execute([$bulan, $tahun]);
    $totalLaporan = $totalLaporan->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - Admin TEFA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="admin-style.css">
    <style>
    .filter-bar { display:flex;gap:8px;margin-bottom:18px;flex-wrap:wrap; }
    .filter-link { padding:8px 16px;border-radius:8px;font-size:0.82rem;font-weight:600;background:#fff;border:1px solid #dde4e6;color:#657d86;transition:all 0.2s;text-decoration:none; }
    .filter-link:hover,.filter-link.active { background:#0e9f8e;color:#fff;border-color:#0e9f8e; }
    .filter-link.active-pending    { background:#f59e0b;border-color:#f59e0b;color:#fff; }
    .filter-link.active-diproses   { background:#3b82f6;border-color:#3b82f6;color:#fff; }
    .filter-link.active-dikirim    { background:#8b5cf6;border-color:#8b5cf6;color:#fff; }
    .filter-link.active-dibatalkan { background:#ef4444;border-color:#ef4444;color:#fff; }
    .detail-card { background:#fff;border-radius:16px;padding:28px;box-shadow:0 2px 12px rgba(0,0,0,0.04);margin-bottom:20px; }
    .detail-row { display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #f0f2f5; }
    .detail-label { font-size:0.85rem;color:#657d86;font-weight:500; }
    .detail-value { font-size:0.85rem;font-weight:600; }
    /* Alur status transaksi */
    .status-flow {
        display:flex; align-items:center; gap:0;
        background:#f8fafc; border-radius:12px; padding:16px 20px;
        margin-bottom:22px; border:1px solid #e8edf2; flex-wrap:wrap; gap:8px;
    }
    .sf-step {
        display:flex; align-items:center; gap:8px; flex:1; min-width:120px;
    }
    .sf-step:not(:last-child)::after {
        content:'→'; color:#cbd5e1; font-size:1.1rem; margin:0 4px; flex-shrink:0;
    }
    .sf-dot {
        width:32px; height:32px; border-radius:50%;
        display:flex; align-items:center; justify-content:center;
        font-size:0.75rem; flex-shrink:0; border:2px solid transparent;
    }
    .sf-step.done   .sf-dot { background:#d1fae5; color:#059669; border-color:#059669; }
    .sf-step.active .sf-dot { background:#0e9f8e; color:#fff; border-color:#0e9f8e; box-shadow:0 0 0 3px rgba(14,159,142,0.2); }
    .sf-step.idle   .sf-dot { background:#f0f2f5; color:#94a3b8; border-color:#e2e8f0; }
    .sf-text { font-size:0.75rem; font-weight:600; }
    .sf-step.active .sf-text { color:#0e9f8e; }
    .sf-step.done   .sf-text { color:#059669; }
    .sf-step.idle   .sf-text { color:#94a3b8; }
    /* Status update card */
    .update-card { background:linear-gradient(135deg,#f0fdf4,#ecfdf5); border:1px solid #bbf7d0; border-radius:14px; padding:22px; }
    .update-card h3 { font-size:0.95rem; margin-bottom:14px; color:#064e47; }
    .status-options { display:flex; gap:10px; flex-wrap:wrap; }
    .status-opt {
        flex:1; min-width:100px; padding:12px 8px; border-radius:10px;
        border:2px solid #e8edf2; background:#fff; cursor:pointer; text-align:center;
        font-size:0.78rem; font-weight:600; transition:all 0.2s; color:#657d86;
    }
    .status-opt:hover { transform:translateY(-2px); }
    .status-opt.selected { border-color:#0e9f8e; color:#0e9f8e; background:#d1fae5; }
    .status-opt i { display:block; font-size:1.1rem; margin-bottom:4px; }
    @media print { .sidebar,.topbar,.no-print { display:none!important; } .admin-main { margin-left:0!important; } }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>
        <main class="admin-main">
            <?php include 'topbar.php'; ?>
            <div class="admin-content">
                <?php if ($msg): ?>
                <div class="alert alert-<?= $msg['type'] ?>"><i class="fas fa-<?= $msg['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i> <?= $msg['text'] ?></div>
                <?php endif; ?>

                <?php if ($action === 'detail' && $detail): ?>
                <?php
                $statusOrder = ['pending','diproses','dikirim','selesai','dibatalkan'];
                $statusIcons = [
                    'pending'    => 'fa-clock',
                    'diproses'   => 'fa-cogs',
                    'dikirim'    => 'fa-truck',
                    'selesai'    => 'fa-check-circle',
                    'dibatalkan' => 'fa-times-circle',
                ];
                $curStatus = $detail['status'];
                $curIdx    = array_search($curStatus, $statusOrder);
                ?>
                <div class="page-header-bar no-print">
                    <div class="page-title">
                        <h1>Detail Transaksi</h1>
                        <p>Kode: <code><?= htmlspecialchars($detail['kode_transaksi']) ?></code></p>
                    </div>
                    <div style="display:flex;gap:10px">
                        <a href="transaksi.php" class="btn-cancel"><i class="fas fa-arrow-left"></i> Kembali</a>
                        <button onclick="window.print()" class="btn-submit"><i class="fas fa-print"></i> Cetak</button>
                    </div>
                </div>

                <!-- ── Alur Status Transaksi ── -->
                <div class="status-flow no-print">
                    <?php
                    $flowSteps = ['pending'=>'Menunggu','diproses'=>'Diproses','dikirim'=>'Dikirim','selesai'=>'Selesai'];
                    if ($curStatus === 'dibatalkan') {
                        echo '<div style="color:#dc2626;font-weight:700;font-size:0.88rem"><i class="fas fa-times-circle"></i> Transaksi ini telah DIBATALKAN</div>';
                    } else {
                        $stepIdx = 0;
                        foreach ($flowSteps as $s => $label) {
                            $idx = array_search($s, array_keys($flowSteps));
                            $curFlowIdx = array_search($curStatus, array_keys($flowSteps));
                            if ($s === $curStatus) $cls = 'active';
                            elseif ($idx < $curFlowIdx) $cls = 'done';
                            else $cls = 'idle';
                            echo "<div class='sf-step $cls'><div class='sf-dot'><i class='fas {$statusIcons[$s]}'></i></div><span class='sf-text'>$label</span></div>";
                        }
                    }
                    ?>
                </div>

                <div class="detail-card">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0">
                        <div>
                            <div class="detail-row"><span class="detail-label"><i class="fas fa-user" style="width:16px;color:#8fa1a9"></i> Pemesan</span><span class="detail-value"><?= htmlspecialchars($detail['nama_pemesan']) ?></span></div>
                            <div class="detail-row"><span class="detail-label"><i class="fas fa-phone" style="width:16px;color:#8fa1a9"></i> Telepon</span><span class="detail-value"><?= htmlspecialchars($detail['telepon']) ?></span></div>
                            <div class="detail-row"><span class="detail-label"><i class="fas fa-map-marker-alt" style="width:16px;color:#8fa1a9"></i> Alamat</span><span class="detail-value"><?= htmlspecialchars($detail['alamat']) ?></span></div>
                        </div>
                        <div>
                            <div class="detail-row"><span class="detail-label"><i class="fas fa-truck" style="width:16px;color:#8fa1a9"></i> Metode</span><span class="detail-value"><?= $detail['metode_pengiriman'] === 'cod' ? 'COD (Antar)' : 'Ambil Sendiri' ?></span></div>
                            <div class="detail-row"><span class="detail-label"><i class="fas fa-money-bill" style="width:16px;color:#8fa1a9"></i> Total</span><span class="detail-value" style="color:#0e9f8e;font-size:1.1rem"><?= formatRupiah($detail['total_harga']) ?></span></div>
                            <div class="detail-row"><span class="detail-label"><i class="fas fa-calendar" style="width:16px;color:#8fa1a9"></i> Tanggal</span><span class="detail-value"><?= date('d/m/Y H:i', strtotime($detail['created_at'])) ?></span></div>
                        </div>
                    </div>
                    <?php if ($detail['bukti_pembayaran']): ?>
                    <div class="detail-row"><span class="detail-label">Bukti Bayar</span><span class="detail-value"><a href="/upa/<?= $detail['bukti_pembayaran'] ?>" target="_blank"><img src="/upa/<?= $detail['bukti_pembayaran'] ?>" style="max-width:200px;border-radius:8px"></a></span></div>
                    <?php endif; ?>
                    <?php if ($detail['catatan']): ?>
                    <div class="detail-row"><span class="detail-label">Catatan</span><span class="detail-value" style="white-space:pre-wrap"><?= htmlspecialchars($detail['catatan']) ?></span></div>
                    <?php endif; ?>
                </div>
                <div class="content-card" style="margin-bottom:20px">
                    <div class="card-header"><h3>Item Pesanan</h3></div>
                    <div class="card-body">
                        <table class="data-table">
                            <thead><tr><th>Produk</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th></tr></thead>
                            <tbody>
                            <?php foreach ($detailItems as $di): ?>
                            <tr>
                                <td><?= htmlspecialchars($di['nama_produk']) ?></td>
                                <td><?= number_format($di['jumlah'], 0) ?> kg</td>
                                <td><?= formatRupiah($di['harga_satuan']) ?></td>
                                <td><?= formatRupiah($di['subtotal']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php if ($detail['status'] !== 'selesai' && $detail['status'] !== 'dibatalkan'): ?>
                <div class="form-card no-print">
                    <h3 style="margin-bottom:14px">Update Status</h3>
                    <form method="POST" action="transaksi.php?action=update-status&id=<?= $detail['id'] ?>" style="display:flex;gap:12px;align-items:end">
                        <div class="form-group" style="flex:1;margin-bottom:0">
                            <select name="status" class="form-control">
                                <option value="pending" <?= $detail['status']==='pending'?'selected':'' ?>>Pending</option>
                                <option value="diproses" <?= $detail['status']==='diproses'?'selected':'' ?>>Diproses</option>
                                <option value="dikirim" <?= $detail['status']==='dikirim'?'selected':'' ?>>Dikirim</option>
                                <option value="selesai" <?= $detail['status']==='selesai'?'selected':'' ?>>Selesai</option>
                                <option value="dibatalkan" <?= $detail['status']==='dibatalkan'?'selected':'' ?>>Dibatalkan</option>
                            </select>
                        </div>
                        <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update</button>
                    </form>
                </div>
                <?php endif; ?>
                <div style="margin-top:14px" class="no-print">
                    <a href="transaksi.php" class="btn-cancel"><i class="fas fa-arrow-left"></i> Kembali</a>
                    <button onclick="window.print()" class="btn-submit" style="margin-left:8px"><i class="fas fa-print"></i> Cetak</button>
                </div>

                <?php elseif ($action === 'laporan'): ?>
                <div class="page-title"><h1>Laporan Bulanan</h1></div>
                <div class="form-card no-print" style="margin-bottom:20px">
                    <form method="GET" style="display:flex;gap:12px;align-items:end">
                        <input type="hidden" name="action" value="laporan">
                        <div class="form-group" style="margin-bottom:0">
                            <label>Bulan</label>
                            <select name="bulan" class="form-control">
                                <?php for ($i=1;$i<=12;$i++): ?>
                                <option value="<?= $i ?>" <?= ($bulan == $i)?'selected':'' ?>><?= date('F', mktime(0,0,0,$i)) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0">
                            <label>Tahun</label>
                            <input type="number" name="tahun" class="form-control" value="<?= $tahun ?: date('Y') ?>">
                        </div>
                        <button type="submit" class="btn-submit"><i class="fas fa-search"></i> Tampilkan</button>
                    </form>
                </div>
                <?php if (!empty($laporanData)): ?>
                <div class="content-card">
                    <div class="card-header">
                        <h3>Laporan <?= date('F', mktime(0,0,0,$bulan)) ?> <?= $tahun ?></h3>
                        <span style="font-weight:700;color:#0e9f8e">Total: <?= formatRupiah($totalLaporan) ?></span>
                    </div>
                    <div class="card-body">
                        <table class="data-table">
                            <thead><tr><th>Kode</th><th>Pemesan</th><th>Total</th><th>Status</th><th>Tanggal</th></tr></thead>
                            <tbody>
                            <?php foreach ($laporanData as $l): ?>
                            <tr>
                                <td><code><?= $l['kode_transaksi'] ?></code></td>
                                <td><?= htmlspecialchars($l['nama_pemesan']) ?></td>
                                <td><?= formatRupiah($l['total_harga']) ?></td>
                                <td><span class="badge badge-<?= $l['status'] ?>"><?= ucfirst($l['status']) ?></span></td>
                                <td><?= date('d/m/Y', strtotime($l['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <button onclick="window.print()" class="btn-submit no-print" style="margin-top:14px"><i class="fas fa-print"></i> Cetak Laporan</button>
                <?php endif; ?>

                <?php elseif ($action === 'tambah'): 
                $produkOptions = $pdo->query("SELECT id, nama, harga FROM produk WHERE status='aktif' ORDER BY nama")->fetchAll();
                ?>
                <div class="page-title">
                    <h1>Tambah Transaksi Baru</h1>
                    <p>Catat pesanan secara manual. Stok akan otomatis terpotong jika status "Selesai".</p>
                </div>
                <div class="form-card">
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Nama Pemesan</label>
                                <input type="text" name="nama_pemesan" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Telepon</label>
                                <input type="text" name="telepon" class="form-control" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Alamat Lengkap</label>
                            <textarea name="alamat" class="form-control" required></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Metode Pengiriman</label>
                                <select name="metode_pengiriman" class="form-control">
                                    <option value="cod">COD (Antar ke alamat)</option>
                                    <option value="ambil">Ambil Sendiri (Pabrik)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Status Awal</label>
                                <select name="status" class="form-control">
                                    <option value="selesai">Selesai (Langsung potong stok)</option>
                                    <option value="pending">Pending</option>
                                    <option value="diproses">Diproses</option>
                                    <option value="dikirim">Dikirim</option>
                                </select>
                            </div>
                        </div>
                        <h3 style="margin:24px 0 14px;font-size:1rem;color:#344148"><i class="fas fa-box" style="color:#0e9f8e"></i> Item Pesanan</h3>
                        <div id="produk-container">
                            <div class="form-row" style="margin-bottom:10px">
                                <div class="form-group">
                                    <label>Produk</label>
                                    <select name="produk_id[]" class="form-control">
                                        <option value="">-- Pilih Produk --</option>
                                        <?php foreach ($produkOptions as $po): ?>
                                        <option value="<?= $po['id'] ?>"><?= htmlspecialchars($po['nama']) ?> (<?= formatRupiah($po['harga']) ?>/kg)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Jumlah (kg)</label>
                                    <input type="number" name="produk_jumlah[]" class="form-control" step="0.01">
                                </div>
                            </div>
                        </div>
                        <button type="button" onclick="addProduk()" style="background:none;border:1px dashed #0e9f8e;color:#0e9f8e;padding:8px 16px;border-radius:8px;cursor:pointer;font-size:0.85rem;margin-bottom:14px"><i class="fas fa-plus"></i> Tambah Item Produk</button>
                        
                        <div class="form-group">
                            <label>Catatan Tambahan (Opsional)</label>
                            <textarea name="catatan" class="form-control"></textarea>
                        </div>
                        
                        <div style="display:flex;gap:12px;margin-top:24px">
                            <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Simpan Transaksi</button>
                            <a href="transaksi.php" class="btn-cancel"><i class="fas fa-arrow-left"></i> Batal</a>
                        </div>
                    </form>
                </div>

                <?php else: ?>
                <div class="page-header-bar">
                    <div class="page-title"><h1>Manajemen Transaksi</h1><p>Kelola semua pesanan masuk</p></div>
                    <a href="transaksi.php?action=tambah" class="btn-add"><i class="fas fa-plus"></i> Tambah Transaksi</a>
                </div>
                <div class="filter-bar">
                    <a href="transaksi.php" class="filter-link <?= !$filter?'active':'' ?>">Semua</a>
                    <a href="transaksi.php?status=pending" class="filter-link <?= $filter==='pending'?'active':'' ?>">Pending</a>
                    <a href="transaksi.php?status=diproses" class="filter-link <?= $filter==='diproses'?'active':'' ?>">Diproses</a>
                    <a href="transaksi.php?status=dikirim" class="filter-link <?= $filter==='dikirim'?'active':'' ?>">Dikirim</a>
                    <a href="transaksi.php?status=selesai" class="filter-link <?= $filter==='selesai'?'active':'' ?>">Selesai</a>
                    <a href="transaksi.php?status=dibatalkan" class="filter-link <?= $filter==='dibatalkan'?'active':'' ?>">Dibatalkan</a>
                </div>
                <div class="content-card">
                    <div class="card-body">
                        <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>Kode</th><th>Pemesan</th><th>Item</th><th>Total</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                            <tbody>
                            <?php foreach ($transaksiList as $t): ?>
                            <tr>
                                <td><code><?= $t['kode_transaksi'] ?></code></td>
                                <td><?= htmlspecialchars($t['nama_pemesan']) ?><br><small style="color:#8fa1a9"><?= htmlspecialchars($t['telepon']) ?></small></td>
                                <td style="max-width:200px;font-size:0.85rem;color:#475569;line-height:1.4"><?= htmlspecialchars($t['item_detail'] ?: '-') ?></td>
                                <td><?= formatRupiah($t['total_harga']) ?></td>
                                <td><span class="badge badge-<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></td>
                                <td><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></td>
                                <td><a href="transaksi.php?action=detail&id=<?= $t['id'] ?>" class="btn-icon btn-view"><i class="fas fa-eye"></i></a></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script>
    // Toggle buka/tutup sidebar di mobile
    document.getElementById('sidebarToggle')?.addEventListener('click', function() { document.getElementById('sidebar').classList.toggle('active'); });
    document.getElementById('sidebarClose')?.addEventListener('click', function() { document.getElementById('sidebar').classList.remove('active'); });
    
    // Duplikat baris produk untuk tambah item baru di form transaksi
    function addProduk() {
        var c   = document.getElementById('produk-container');
        var row = c.querySelector('.form-row').cloneNode(true); // Salin baris pertama
        row.querySelectorAll('input').forEach(function(i) { i.value = ''; });          // Kosongkan input
        row.querySelectorAll('select').forEach(function(s) { s.selectedIndex = 0; }); // Reset select
        c.appendChild(row); // Tambahkan baris baru ke container
    }
    </script>
</body>
</html>
