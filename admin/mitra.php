<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

/** @var PDO $pdo */
$user = getUserData();
$page = 'mitra';
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$msg = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kelompok = trim($_POST['nama_kelompok']);
    $jenis_ternak  = trim($_POST['jenis_ternak']);
    $kontak        = trim($_POST['kontak']);
    $lokasi        = trim($_POST['lokasi']);
    $keterangan    = trim($_POST['keterangan']);
    $status        = $_POST['status'];

    if ($action === 'tambah') {
        $stmt = $pdo->prepare("INSERT INTO mitra (nama_kelompok, jenis_ternak, kontak, lokasi, keterangan, status) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$nama_kelompok, $jenis_ternak, $kontak, $lokasi, $keterangan, $status]);
        $_SESSION['msg'] = ['type' => 'success', 'text' => 'Mitra berhasil ditambahkan'];
    } elseif ($action === 'edit' && $id) {
        $stmt = $pdo->prepare("UPDATE mitra SET nama_kelompok=?, jenis_ternak=?, kontak=?, lokasi=?, keterangan=?, status=? WHERE id=?");
        $stmt->execute([$nama_kelompok, $jenis_ternak, $kontak, $lokasi, $keterangan, $status, $id]);
        $_SESSION['msg'] = ['type' => 'success', 'text' => 'Mitra berhasil diupdate'];
    }
    header('Location: mitra.php');
    exit;
}

// Toggle status aktif/nonaktif langsung dari tabel (one-click)
if ($action === 'toggle-status' && $id) {
    $current = $pdo->prepare("SELECT status FROM mitra WHERE id = ?");
    $current->execute([$id]);
    $currentStatus = $current->fetchColumn();
    $newStatus = ($currentStatus === 'aktif') ? 'nonaktif' : 'aktif';
    $pdo->prepare("UPDATE mitra SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
    $_SESSION['msg'] = ['type' => 'success', 'text' => 'Status mitra berhasil diubah menjadi ' . ucfirst($newStatus)];
    header('Location: mitra.php');
    exit;
}

if ($action === 'hapus' && $id) {
    $pdo->prepare("DELETE FROM mitra WHERE id = ?")->execute([$id]);
    $_SESSION['msg'] = ['type' => 'success', 'text' => 'Mitra berhasil dihapus'];
    header('Location: mitra.php');
    exit;
}

$editData = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM mitra WHERE id = ?");
    $stmt->execute([$id]);
    $editData = $stmt->fetch();
}

// Bersihkan duplikat dari database secara otomatis — simpan hanya record dengan id terkecil per grup unik
$pdo->exec("
    DELETE m1 FROM mitra m1
    INNER JOIN mitra m2
    WHERE m1.nama_kelompok = m2.nama_kelompok
      AND m1.jenis_ternak  = m2.jenis_ternak
      AND m1.kontak        = m2.kontak
      AND m1.id > m2.id
");

// Setelah cleanup, query biasa sudah tidak ada duplikat
$list = $pdo->query("SELECT * FROM mitra ORDER BY status DESC, nama_kelompok ASC")->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Mitra - Admin TEFA</title>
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
                    <div class="page-title"><h1>Manajemen Mitra</h1><p>Kelola data mitra peternak</p></div>
                    <a href="mitra.php?action=tambah" class="btn-add"><i class="fas fa-plus"></i> Tambah Mitra</a>
                </div>
                <div class="content-card">
                    <div class="card-body">
                        <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>Nama Kelompok</th><th>Jenis Ternak</th><th>Kontak</th><th>Lokasi</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>
                            <?php foreach ($list as $item): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($item['nama_kelompok']) ?></strong></td>
                                <td><?= htmlspecialchars($item['jenis_ternak']) ?></td>
                                <td><?= htmlspecialchars($item['kontak']) ?></td>
                                <td><?= htmlspecialchars($item['lokasi']) ?></td>
                                <td><span class="badge badge-<?= $item['status'] ?>"><?= ucfirst($item['status']) ?></span></td>
                                <td>
                                    <div class="action-btns">
                                        <!-- Toggle status langsung tanpa buka form edit -->
                                        <?php if ($item['status'] === 'aktif'): ?>
                                        <a href="mitra.php?action=toggle-status&id=<?= $item['id'] ?>"
                                           class="btn-icon"
                                           style="background:#fee2e2;color:#dc2626;"
                                           title="Klik untuk Nonaktifkan"
                                           onclick="return confirm('Nonaktifkan mitra ini? Kerja sama akan dianggap tidak berlaku.')"
                                        ><i class="fas fa-toggle-on"></i></a>
                                        <?php else: ?>
                                        <a href="mitra.php?action=toggle-status&id=<?= $item['id'] ?>"
                                           class="btn-icon"
                                           style="background:#d1fae5;color:#059669;"
                                           title="Klik untuk Aktifkan"
                                           onclick="return confirm('Aktifkan kembali mitra ini?')"
                                        ><i class="fas fa-toggle-off"></i></a>
                                        <?php endif; ?>
                                        <a href="mitra.php?action=edit&id=<?= $item['id'] ?>" class="btn-icon btn-edit"><i class="fas fa-edit"></i></a>
                                        <a href="mitra.php?action=hapus&id=<?= $item['id'] ?>" class="btn-icon btn-delete" onclick="return confirm('Yakin hapus mitra ini?')"><i class="fas fa-trash"></i></a>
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
                <div class="page-title"><h1><?= $action === 'tambah' ? 'Tambah' : 'Edit' ?> Mitra</h1></div>
                <div class="form-card">
                    <form method="POST">
                        <div class="form-group">
                            <label>Nama Kelompok</label>
                            <input type="text" name="nama_kelompok" class="form-control" value="<?= htmlspecialchars($editData['nama_kelompok'] ?? '') ?>" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Jenis Ternak</label>
                                <input type="text" name="jenis_ternak" class="form-control" value="<?= htmlspecialchars($editData['jenis_ternak'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label>Kontak</label>
                                <input type="text" name="kontak" class="form-control" value="<?= htmlspecialchars($editData['kontak'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Lokasi</label>
                            <textarea name="lokasi" class="form-control"><?= htmlspecialchars($editData['lokasi'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Keterangan</label>
                            <textarea name="keterangan" class="form-control"><?= htmlspecialchars($editData['keterangan'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="aktif" <?= ($editData['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= ($editData['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                        <div style="display:flex;gap:12px;margin-top:24px">
                            <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Simpan</button>
                            <a href="mitra.php" class="btn-cancel"><i class="fas fa-arrow-left"></i> Kembali</a>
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
