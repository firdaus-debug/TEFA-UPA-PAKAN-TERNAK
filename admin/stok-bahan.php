<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

/** @var PDO $pdo */
$user   = getUserData();
$page   = 'stok-bahan';
$action = $_GET['action'] ?? 'list';
$id     = $_GET['id'] ?? null;
$msg    = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);

// Proses form tambah atau edit bahan baku
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_bahan      = trim($_POST['nama_bahan']);
    $jumlah          = floatval($_POST['jumlah']);
    $satuan          = trim($_POST['satuan']);
    $harga_per_satuan = floatval($_POST['harga_per_satuan']);
    $supplier        = trim($_POST['supplier']);
    $tanggal_masuk   = $_POST['tanggal_masuk'];
    $keterangan      = trim($_POST['keterangan']);

    if ($action === 'tambah') {
        // Simpan bahan baku baru ke database
        $stmt = $pdo->prepare("INSERT INTO stok_bahan (nama_bahan, jumlah, satuan, harga_per_satuan, supplier, tanggal_masuk, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nama_bahan, $jumlah, $satuan, $harga_per_satuan, $supplier, $tanggal_masuk, $keterangan]);
        $_SESSION['msg'] = ['type' => 'success', 'text' => 'Bahan baku berhasil ditambahkan'];
    } elseif ($action === 'edit' && $id) {
        // Update data bahan baku yang sudah ada
        $stmt = $pdo->prepare("UPDATE stok_bahan SET nama_bahan=?, jumlah=?, satuan=?, harga_per_satuan=?, supplier=?, tanggal_masuk=?, keterangan=? WHERE id=?");
        $stmt->execute([$nama_bahan, $jumlah, $satuan, $harga_per_satuan, $supplier, $tanggal_masuk, $keterangan, $id]);
        $_SESSION['msg'] = ['type' => 'success', 'text' => 'Bahan baku berhasil diupdate'];
    }
    header('Location: stok-bahan.php');
    exit;
}

// Hapus bahan baku berdasarkan ID
if ($action === 'hapus' && $id) {
    $pdo->prepare("DELETE FROM stok_bahan WHERE id = ?")->execute([$id]);
    $_SESSION['msg'] = ['type' => 'success', 'text' => 'Bahan baku berhasil dihapus'];
    header('Location: stok-bahan.php');
    exit;
}

// Ambil data bahan yang akan diedit
$editData = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM stok_bahan WHERE id = ?");
    $stmt->execute([$id]);
    $editData = $stmt->fetch();
}

// Ambil semua bahan baku beserta total nilai stoknya
$list       = $pdo->query("SELECT * FROM stok_bahan ORDER BY tanggal_masuk DESC")->fetchAll();
$totalNilai = $pdo->query("SELECT COALESCE(SUM(jumlah * harga_per_satuan), 0) FROM stok_bahan")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stok Bahan Baku - Admin TEFA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="admin-style.css">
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

                <?php if ($action === 'list'): ?>
                <div class="page-header-bar">
                    <div class="page-title">
                        <h1>Stok Bahan Baku</h1>
                        <p>Total nilai stok: <?= formatRupiah($totalNilai) ?></p>
                    </div>
                    <a href="stok-bahan.php?action=tambah" class="btn-add"><i class="fas fa-plus"></i> Input Bahan Masuk</a>
                </div>
                <div class="content-card">
                    <div class="card-body">
                        <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>Nama Bahan</th><th>Jumlah</th><th>Harga/Satuan</th><th>Supplier</th><th>Tgl Masuk</th><th>Aksi</th></tr></thead>
                            <tbody>
                            <?php foreach ($list as $item): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($item['nama_bahan']) ?></strong></td>
                                <td><?= number_format($item['jumlah'], 0) ?> <?= $item['satuan'] ?></td>
                                <td><?= formatRupiah($item['harga_per_satuan']) ?></td>
                                <td><?= htmlspecialchars($item['supplier']) ?></td>
                                <td><?= date('d/m/Y', strtotime($item['tanggal_masuk'])) ?></td>
                                <td>
                                    <div class="action-btns">
                                        <a href="stok-bahan.php?action=edit&id=<?= $item['id'] ?>" class="btn-icon btn-edit"><i class="fas fa-edit"></i></a>
                                        <a href="stok-bahan.php?action=hapus&id=<?= $item['id'] ?>" class="btn-icon btn-delete" onclick="return confirm('Yakin?')"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>

                <?php else: ?>
                <div class="page-title">
                    <h1><?= $action === 'tambah' ? 'Input Bahan Baku Masuk' : 'Edit Bahan Baku' ?></h1>
                </div>
                <div class="form-card">
                    <form method="POST">
                        <div class="form-group">
                            <label>Nama Bahan</label>
                            <input type="text" name="nama_bahan" class="form-control" value="<?= htmlspecialchars($editData['nama_bahan'] ?? '') ?>" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Jumlah</label>
                                <input type="number" name="jumlah" class="form-control" value="<?= $editData['jumlah'] ?? 0 ?>" step="0.01" required>
                            </div>
                            <div class="form-group">
                                <label>Satuan</label>
                                <select name="satuan" class="form-control" required>
                                    <?php
                                    $satuanList = ['kg', 'gram', 'ton', 'liter', 'ml', 'sak', 'karung', 'pcs', 'unit'];
                                    $selectedSatuan = htmlspecialchars($editData['satuan'] ?? 'kg');
                                    // Jika satuan lama bukan dari list (misal angka), default ke kg
                                    if (!in_array($selectedSatuan, $satuanList)) $selectedSatuan = 'kg';
                                    foreach ($satuanList as $s): ?>
                                    <option value="<?= $s ?>" <?= $selectedSatuan === $s ? 'selected' : '' ?>><?= $s ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Harga per Satuan</label>
                                <input type="number" name="harga_per_satuan" class="form-control" value="<?= $editData['harga_per_satuan'] ?? 0 ?>">
                            </div>
                            <div class="form-group">
                                <label>Tanggal Masuk</label>
                                <input type="date" name="tanggal_masuk" class="form-control" value="<?= $editData['tanggal_masuk'] ?? date('Y-m-d') ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Supplier</label>
                            <input type="text" name="supplier" class="form-control" value="<?= htmlspecialchars($editData['supplier'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Keterangan</label>
                            <textarea name="keterangan" class="form-control"><?= htmlspecialchars($editData['keterangan'] ?? '') ?></textarea>
                        </div>
                        <div style="display:flex;gap:12px;margin-top:24px">
                            <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Simpan</button>
                            <a href="stok-bahan.php" class="btn-cancel"><i class="fas fa-arrow-left"></i> Kembali</a>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script>
    document.getElementById('sidebarToggle')?.addEventListener('click', function() { document.getElementById('sidebar').classList.toggle('active'); });
    document.getElementById('sidebarClose')?.addEventListener('click', function() { document.getElementById('sidebar').classList.remove('active'); });
    </script>
</body>
</html>
