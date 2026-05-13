<?php
// Load koneksi database dan paksa akses hanya untuk admin
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

$pdo = Database::getInstance()->getConnection(); // Ambil koneksi PDO

$user   = getUserData(); // Data admin yang login
$page   = 'produksi';    // Penanda menu aktif di sidebar
$action = $_GET['action'] ?? 'list'; // Aksi: list / tambah / edit / hapus
$msg    = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);

// === TAMBAH CATATAN PRODUKSI BARU ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'tambah') {
    $id_produk        = intval($_POST['id_produk']);          // ID produk yang diproduksi
    $tanggal_produksi = $_POST['tanggal_produksi'];          // Tanggal produksi
    $jumlah_produksi  = floatval($_POST['jumlah_produksi']); // Jumlah produksi (kg)
    $catatan          = trim($_POST['catatan']);

    // Kumpulkan daftar bahan baku yang digunakan
    $bahan_list = [];
    if (!empty($_POST['bahan_id'])) {
        foreach ($_POST['bahan_id'] as $i => $bid) {
            $jml = floatval($_POST['bahan_jumlah'][$i] ?? 0);
            if ($bid && $jml > 0) {
                $bahan_list[] = ['id' => $bid, 'jumlah' => $jml];
            }
        }
    }

    // Simpan semua perubahan dalam satu transaksi database
    $pdo->beginTransaction();
    try {
        // Simpan catatan produksi (bahan_digunakan disimpan dalam format JSON)
        $stmt = $pdo->prepare("INSERT INTO produksi (id_produk, tanggal_produksi, jumlah_produksi, bahan_digunakan, catatan, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id_produk, $tanggal_produksi, $jumlah_produksi, json_encode($bahan_list), $catatan, $user['id']]);

        // Tambah stok produk sesuai hasil produksi
        $pdo->prepare("UPDATE produk SET stok = stok + ? WHERE id = ?")->execute([$jumlah_produksi, $id_produk]);

        // Catat mutasi stok produk masuk
        $pdo->prepare("INSERT INTO stok_produk (id_produk, jenis, jumlah, keterangan, tanggal) VALUES (?, 'masuk', ?, 'Hasil produksi', ?)")->execute([$id_produk, $jumlah_produksi, $tanggal_produksi]);

        // Kurangi stok setiap bahan baku yang digunakan
        foreach ($bahan_list as $bahan) {
            $pdo->prepare("UPDATE stok_bahan SET jumlah = jumlah - ? WHERE id = ?")->execute([$bahan['jumlah'], $bahan['id']]);
        }

        $pdo->commit(); // Simpan semua perubahan
        $_SESSION['msg'] = ['type' => 'success', 'text' => 'Produksi berhasil dicatat. Stok produk bertambah ' . $jumlah_produksi . ' kg, bahan baku berkurang otomatis.'];
    } catch (Exception $e) {
        $pdo->rollBack(); // Batalkan semua jika ada error
        $_SESSION['msg'] = ['type' => 'error', 'text' => 'Gagal: ' . $e->getMessage()];
    }
    header('Location: produksi.php');
    exit;
}

// === EDIT CATATAN PRODUKSI ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit') {
    $id_edit  = intval($_GET['id']);
    $old_pr   = $pdo->query("SELECT * FROM produksi WHERE id = $id_edit")->fetch(); // Data produksi lama

    $id_produk        = intval($_POST['id_produk']);
    $tanggal_produksi = $_POST['tanggal_produksi'];
    $jumlah_produksi  = floatval($_POST['jumlah_produksi']);
    $catatan          = trim($_POST['catatan']);

    $bahan_list = [];
    if (!empty($_POST['bahan_id'])) {
        foreach ($_POST['bahan_id'] as $i => $bid) {
            $jml = floatval($_POST['bahan_jumlah'][$i] ?? 0);
            if ($bid && $jml > 0) {
                $bahan_list[] = ['id' => $bid, 'jumlah' => $jml];
            }
        }
    }

    $pdo->beginTransaction();
    try {
        // 1. Revert old stock — kembalikan stok ke kondisi sebelum produksi lama
        $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?")->execute([$old_pr['jumlah_produksi'], $old_pr['id_produk']]);
        $old_bahan = json_decode($old_pr['bahan_digunakan'], true) ?: [];
        foreach ($old_bahan as $ob) {
            $pdo->prepare("UPDATE stok_bahan SET jumlah = jumlah + ? WHERE id = ?")->execute([$ob['jumlah'], $ob['id']]);
        }

        // 2. Apply new stock — terapkan stok berdasarkan data produksi yang baru
        $pdo->prepare("UPDATE produk SET stok = stok + ? WHERE id = ?")->execute([$jumlah_produksi, $id_produk]);
        foreach ($bahan_list as $bahan) {
            $pdo->prepare("UPDATE stok_bahan SET jumlah = jumlah - ? WHERE id = ?")->execute([$bahan['jumlah'], $bahan['id']]);
        }

        // 3. Update record produksi dengan data terbaru
        $stmt = $pdo->prepare("UPDATE produksi SET id_produk=?, tanggal_produksi=?, jumlah_produksi=?, bahan_digunakan=?, catatan=? WHERE id=?");
        $stmt->execute([$id_produk, $tanggal_produksi, $jumlah_produksi, json_encode($bahan_list), $catatan, $id_edit]);

        $pdo->commit();
        $_SESSION['msg'] = ['type' => 'success', 'text' => 'Data produksi berhasil diperbarui.'];
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['msg'] = ['type' => 'error', 'text' => 'Gagal update: ' . $e->getMessage()];
    }
    header('Location: produksi.php');
    exit;
}

// === HAPUS CATATAN PRODUKSI ===
if ($action === 'hapus' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $pr = $pdo->query("SELECT * FROM produksi WHERE id = $id")->fetch();
    if ($pr) {
        $pdo->beginTransaction();
        try {
            // Kurangi stok produk kembali
            $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?")->execute([$pr['jumlah_produksi'], $pr['id_produk']]);
            // Kembalikan stok bahan baku yang pernah digunakan
            $bahan_list = json_decode($pr['bahan_digunakan'], true) ?: [];
            foreach ($bahan_list as $bahan) {
                $pdo->prepare("UPDATE stok_bahan SET jumlah = jumlah + ? WHERE id = ?")->execute([$bahan['jumlah'], $bahan['id']]);
            }
            // Hapus entri mutasi stok terkait
            $pdo->prepare("DELETE FROM stok_produk WHERE id_produk = ? AND tanggal = ? AND jenis = 'masuk' AND keterangan = 'Hasil produksi' LIMIT 1")->execute([$pr['id_produk'], $pr['tanggal_produksi']]);
            // Hapus data produksi
            $pdo->prepare("DELETE FROM produksi WHERE id = ?")->execute([$id]);
            $pdo->commit();
            $_SESSION['msg'] = ['type' => 'success', 'text' => 'Data produksi dihapus dan stok dikembalikan.'];
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['msg'] = ['type' => 'error', 'text' => 'Gagal menghapus: ' . $e->getMessage()];
        }
    }
    header('Location: produksi.php');
    exit;
}

// Ambil daftar produksi beserta nama produk
$produksiList  = $pdo->query("SELECT pr.*, p.nama as nama_produk FROM produksi pr JOIN produk p ON pr.id_produk = p.id ORDER BY pr.tanggal_produksi DESC")->fetchAll();
// Ambil daftar produk aktif untuk dropdown
$produkOptions = $pdo->query("SELECT id, nama FROM produk WHERE status='aktif' ORDER BY nama")->fetchAll();
// Ambil daftar bahan baku untuk dropdown
$bahanOptions  = $pdo->query("SELECT id, nama_bahan, jumlah, satuan FROM stok_bahan ORDER BY nama_bahan")->fetchAll();
// Buat mapping id bahan => nama bahan untuk tampilan tabel
$bahanMap = [];
foreach($bahanOptions as $bo) {
    $bahanMap[$bo['id']] = $bo['nama_bahan'] . ' (' . $bo['satuan'] . ')';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produksi - Admin TEFA</title>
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
                        <h1>Catatan Produksi</h1>
                        <p>Catat produksi & kurangi bahan baku otomatis</p>
                    </div>
                    <a href="produksi.php?action=tambah" class="btn-add"><i class="fas fa-plus"></i> Catat Produksi</a>
                </div>
                <div class="content-card">
                    <div class="card-body">
                        <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>Tanggal</th><th>Produk</th><th>Jumlah</th><th>Bahan Digunakan</th><th>Catatan</th><th>Aksi</th></tr></thead>
                            <tbody>
                            <?php foreach ($produksiList as $pr): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($pr['tanggal_produksi'])) ?></td>
                                <td><strong><?= htmlspecialchars($pr['nama_produk']) ?></strong></td>
                                <td><?= number_format($pr['jumlah_produksi'], 0) ?> kg</td>
                                <td>
                                    <?php 
                                    $b_list = json_decode($pr['bahan_digunakan'], true) ?: [];
                                    if (empty($b_list)) {
                                        echo '<span style="color:#8fa1a9;font-size:0.85rem">Tidak ada</span>';
                                    } else {
                                        echo '<ul style="margin:0;padding-left:16px;font-size:0.85rem;color:#475569">';
                                        foreach($b_list as $b) {
                                            $nama_b = $bahanMap[$b['id']] ?? 'Bahan #'.$b['id'];
                                            echo '<li>' . htmlspecialchars($nama_b) . ': <strong>' . $b['jumlah'] . '</strong></li>';
                                        }
                                        echo '</ul>';
                                    }
                                    ?>
                                </td>
                                <td><?= htmlspecialchars($pr['catatan'] ?: '-') ?></td>
                                <td style="white-space:nowrap;">
                                    <a href="produksi.php?action=edit&id=<?= $pr['id'] ?>" style="color:#3b82f6;text-decoration:none;margin-right:12px;" title="Edit"><i class="fas fa-edit"></i> Edit</a>
                                    <a href="produksi.php?action=hapus&id=<?= $pr['id'] ?>" style="color:#ef4444;text-decoration:none;" onclick="return confirm('Yakin ingin menghapus data produksi ini? Stok produk dan bahan baku akan otomatis dikembalikan.')" title="Hapus"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>

                <?php elseif ($action === 'tambah' || ($action === 'edit' && isset($_GET['id']))): 
                    $id_edit = $_GET['id'] ?? null;
                    $pr = null;
                    $bahan_used = [];
                    if ($action === 'edit') {
                        $pr = $pdo->query("SELECT * FROM produksi WHERE id = " . intval($id_edit))->fetch();
                        if (!$pr) { header('Location: produksi.php'); exit; }
                        $bahan_used = json_decode($pr['bahan_digunakan'], true) ?: [];
                    }
                ?>
                <div class="page-title">
                    <h1><?= $action === 'edit' ? 'Edit Catatan Produksi' : 'Catat Produksi Baru' ?></h1>
                    <p><?= $action === 'edit' ? 'Perbarui detail produksi (stok akan dikalkulasi ulang otomatis)' : 'Stok produk akan bertambah dan bahan baku akan berkurang secara otomatis' ?></p>
                </div>
                <div class="form-card">
                    <form method="POST">
                        <div class="form-group">
                            <label>Produk yang Diproduksi</label>
                            <select name="id_produk" class="form-control" required>
                                <option value="">-- Pilih Produk --</option>
                                <?php foreach ($produkOptions as $po): ?>
                                <option value="<?= $po['id'] ?>" <?= ($pr && $pr['id_produk'] == $po['id']) ? 'selected' : '' ?>><?= htmlspecialchars($po['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Tanggal Produksi</label>
                                <input type="date" name="tanggal_produksi" class="form-control" value="<?= $pr ? $pr['tanggal_produksi'] : date('Y-m-d') ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Jumlah Produksi (kg)</label>
                                <input type="number" name="jumlah_produksi" class="form-control" step="0.01" value="<?= $pr ? $pr['jumlah_produksi'] : '' ?>" required>
                            </div>
                        </div>

                        <h3 style="margin:24px 0 14px;font-size:1rem;color:#344148"><i class="fas fa-warehouse" style="color:#0e9f8e"></i> Bahan Baku yang Digunakan</h3>
                        <div id="bahan-container">
                            <?php 
                            if (empty($bahan_used)) { $bahan_used[] = ['id'=>'', 'jumlah'=>'']; }
                            foreach ($bahan_used as $bu): 
                            ?>
                            <div class="form-row" style="margin-bottom:10px">
                                <div class="form-group">
                                    <label>Bahan</label>
                                    <select name="bahan_id[]" class="form-control">
                                        <option value="">-- Pilih --</option>
                                        <?php foreach ($bahanOptions as $bo): ?>
                                        <option value="<?= $bo['id'] ?>" <?= ($bu['id'] == $bo['id']) ? 'selected' : '' ?>><?= htmlspecialchars($bo['nama_bahan']) ?> (stok: <?= number_format($bo['jumlah']) ?> <?= $bo['satuan'] ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Jumlah Dipakai (kg)</label>
                                    <input type="number" name="bahan_jumlah[]" class="form-control" step="0.01" value="<?= $bu['jumlah'] ?>">
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" onclick="addBahan()" style="background:none;border:1px dashed #0e9f8e;color:#0e9f8e;padding:8px 16px;border-radius:8px;cursor:pointer;font-size:0.85rem;margin-bottom:14px"><i class="fas fa-plus"></i> Tambah Bahan</button>

                        <div class="form-group">
                            <label>Catatan</label>
                            <textarea name="catatan" class="form-control" placeholder="Catatan tambahan..."><?= $pr ? htmlspecialchars($pr['catatan']) : '' ?></textarea>
                        </div>
                        <div style="display:flex;gap:12px;margin-top:24px">
                            <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Simpan Produksi</button>
                            <a href="produksi.php" class="btn-cancel"><i class="fas fa-arrow-left"></i> Kembali</a>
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

    function addBahan() {
        var c = document.getElementById('bahan-container');
        var row = c.querySelector('.form-row').cloneNode(true);
        row.querySelectorAll('input').forEach(function(i) { i.value = ''; });
        row.querySelectorAll('select').forEach(function(s) { s.selectedIndex = 0; });
        c.appendChild(row);
    }
    </script>
</body>
</html>
