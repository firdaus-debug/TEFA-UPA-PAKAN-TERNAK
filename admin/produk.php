<?php
// Load koneksi database dan paksa akses hanya untuk admin
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

/** @var PDO $pdo */ // $pdo di-set oleh config/database.php
$user   = getUserData(); // Data admin yang login
$page   = 'produk';      // Penanda menu aktif di sidebar
$action = $_GET['action'] ?? 'list'; // Aksi: list / tambah / edit / hapus
$id     = $_GET['id'] ?? null;       // ID produk yang dipilih
$msg    = $_SESSION['msg'] ?? null;  // Notifikasi dari aksi sebelumnya
unset($_SESSION['msg']);

// Proses form tambah / edit produk
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil semua data dari form
    $nama              = trim($_POST['nama']);
    $kategori          = $_POST['kategori'];
    $harga             = floatval($_POST['harga']);
    $kandungan_nutrisi = trim($_POST['kandungan_nutrisi']);
    $bentuk_pakan      = trim($_POST['bentuk_pakan']);
    $deskripsi         = trim($_POST['deskripsi']);
    $peruntukan        = trim($_POST['peruntukan']);
    $stok              = floatval($_POST['stok']);
    $satuan            = trim($_POST['satuan']);
    $status            = $_POST['status'];

    // Upload foto produk jika ada
    $foto = null;
    if (!empty($_FILES['foto']['name'])) {
        $upload = uploadFile($_FILES['foto'], 'uploads/produk');
        if ($upload['success']) {
            $foto = $upload['filename']; // Simpan path file foto
        }
    }

    if ($action === 'tambah') {
        // Insert produk baru ke database
        $sql  = "INSERT INTO produk (nama, kategori, harga, kandungan_nutrisi, bentuk_pakan, deskripsi, peruntukan, foto, stok, satuan, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nama, $kategori, $harga, $kandungan_nutrisi, $bentuk_pakan, $deskripsi, $peruntukan, $foto, $stok, $satuan, $status]);
        $_SESSION['msg'] = ['type' => 'success', 'text' => 'Produk berhasil ditambahkan'];
    } elseif ($action === 'edit' && $id) {
        if ($foto) {
            // Update produk termasuk foto baru
            $sql  = "UPDATE produk SET nama=?, kategori=?, harga=?, kandungan_nutrisi=?, bentuk_pakan=?, deskripsi=?, peruntukan=?, foto=?, stok=?, satuan=?, status=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nama, $kategori, $harga, $kandungan_nutrisi, $bentuk_pakan, $deskripsi, $peruntukan, $foto, $stok, $satuan, $status, $id]);
        } else {
            // Update produk tanpa ganti foto
            $sql  = "UPDATE produk SET nama=?, kategori=?, harga=?, kandungan_nutrisi=?, bentuk_pakan=?, deskripsi=?, peruntukan=?, stok=?, satuan=?, status=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nama, $kategori, $harga, $kandungan_nutrisi, $bentuk_pakan, $deskripsi, $peruntukan, $stok, $satuan, $status, $id]);
        }
        $_SESSION['msg'] = ['type' => 'success', 'text' => 'Produk berhasil diupdate'];
    }
    header('Location: produk.php');
    exit;
}

// Hapus produk berdasarkan ID
if ($action === 'hapus' && $id) {
    $pdo->prepare("DELETE FROM produk WHERE id = ?")->execute([$id]);
    $_SESSION['msg'] = ['type' => 'success', 'text' => 'Produk berhasil dihapus'];
    header('Location: produk.php');
    exit;
}

// Ambil data produk yang akan diedit
$produkEdit = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM produk WHERE id = ?");
    $stmt->execute([$id]);
    $produkEdit = $stmt->fetch();
}

// Ambil semua produk untuk ditampilkan di tabel
$produkList = $pdo->query("SELECT * FROM produk ORDER BY created_at DESC")->fetchAll();

// Label tampilan untuk setiap kode kategori
$kategoriLabel = [
    'sapi_perah'    => 'Sapi Perah',
    'sapi_potong'   => 'Sapi Potong',
    'ayam_layer'    => 'Ayam Layer',
    'ayam_broiler'  => 'Ayam Broiler',
    'domba_kambing' => 'Domba/Kambing',
    'unggas_hobi'   => 'Unggas Hobi'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Produk - Admin TEFA</title>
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
                        <h1>Manajemen Produk</h1>
                        <p>Kelola data produk pakan ternak</p>
                    </div>
                    <a href="produk.php?action=tambah" class="btn-add"><i class="fas fa-plus"></i> Tambah Produk</a>
                </div>
                <div class="content-card">
                    <div class="card-body">
                        <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Foto</th><th>Nama Produk</th><th>Kategori</th><th>Harga/50kg</th><th>Stok</th><th>Status</th><th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($produkList as $p): ?>
                            <tr>
                                <td>
                                    <img src="/upa/<?= $p['foto'] ?: 'images/update gambar pakan1.png' ?>" class="product-thumb" alt="" onerror="this.src='/upa/images/update gambar pakan1.png'">
                                </td>
                                <td><strong><?= htmlspecialchars($p['nama']) ?></strong></td>
                                <td><?= $kategoriLabel[$p['kategori']] ?? $p['kategori'] ?></td>
                                <td><?= formatRupiah($p['harga']) ?></td>
                                <td><?= number_format($p['stok'], 0) ?> <?= $p['satuan'] ?></td>
                                <td><span class="badge badge-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                                <td>
                                    <div class="action-btns">
                                        <a href="produk.php?action=edit&id=<?= $p['id'] ?>" class="btn-icon btn-edit" title="Edit"><i class="fas fa-edit"></i></a>
                                        <a href="produk.php?action=hapus&id=<?= $p['id'] ?>" class="btn-icon btn-delete" title="Hapus" onclick="return confirm('Yakin ingin menghapus produk ini?')"><i class="fas fa-trash"></i></a>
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
                    <h1><?= $action === 'tambah' ? 'Tambah' : 'Edit' ?> Produk</h1>
                    <p><?= $action === 'tambah' ? 'Tambah produk baru ke katalog' : 'Perbarui data produk' ?></p>
                </div>
                <div class="form-card">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Nama Produk</label>
                            <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($produkEdit['nama'] ?? '') ?>" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Kategori</label>
                                <select name="kategori" class="form-control" required>
                                    <option value="">-- Pilih --</option>
                                    <?php foreach ($kategoriLabel as $k => $v): ?>
                                    <option value="<?= $k ?>" <?= ($produkEdit['kategori'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Harga (per 50kg)</label>
                                <input type="number" name="harga" class="form-control" value="<?= $produkEdit['harga'] ?? 0 ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Kandungan Nutrisi</label>
                            <textarea name="kandungan_nutrisi" class="form-control"><?= htmlspecialchars($produkEdit['kandungan_nutrisi'] ?? '') ?></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Bentuk Pakan</label>
                                <input type="text" name="bentuk_pakan" class="form-control" value="<?= htmlspecialchars($produkEdit['bentuk_pakan'] ?? '') ?>" placeholder="Pellet, Crumble, Mash">
                            </div>
                            <div class="form-group">
                                <label>Peruntukan</label>
                                <input type="text" name="peruntukan" class="form-control" value="<?= htmlspecialchars($produkEdit['peruntukan'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Deskripsi</label>
                            <textarea name="deskripsi" class="form-control"><?= htmlspecialchars($produkEdit['deskripsi'] ?? '') ?></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Stok</label>
                                <input type="number" name="stok" class="form-control" value="<?= $produkEdit['stok'] ?? 0 ?>" step="0.01">
                            </div>
                            <div class="form-group">
                                <label>Satuan</label>
                                <input type="text" name="satuan" class="form-control" value="<?= htmlspecialchars($produkEdit['satuan'] ?? 'kg') ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Foto Produk</label>
                            <input type="file" name="foto" class="form-control" accept="image/*">
                            <?php if (!empty($produkEdit['foto'])): ?>
                            <img src="/upa/<?= $produkEdit['foto'] ?>" class="img-preview" alt="">
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="aktif" <?= ($produkEdit['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= ($produkEdit['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                        <div style="display:flex;gap:12px;margin-top:24px">
                            <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Simpan</button>
                            <a href="produk.php" class="btn-cancel"><i class="fas fa-arrow-left"></i> Kembali</a>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script>
    document.getElementById('sidebarToggle')?.addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('active');
    });
    document.getElementById('sidebarClose')?.addEventListener('click', function() {
        document.getElementById('sidebar').classList.remove('active');
    });
    </script>
</body>
</html>
