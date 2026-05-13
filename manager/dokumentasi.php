<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireManager();

/** @var PDO $pdo */
$dokumentasi = $pdo->query("
    SELECT d.*, u.nama as uploader 
    FROM dokumentasi d 
    LEFT JOIN users u ON d.uploaded_by = u.id 
    ORDER BY d.created_at DESC
")->fetchAll();

$user = getUserData();
$page = 'dokumentasi';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dokumentasi - Manager TEFA</title>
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
                    <h1><i class="fas fa-images" style="color:#0284c7;margin-right:8px"></i> Dokumentasi Kegiatan</h1>
                    <p>Arsip foto kegiatan TEFA Pakan Ternak <span class="badge badge-read-only"><i class="fas fa-eye"></i> Read Only</span></p>
                </div>

                <?php if (empty($dokumentasi)): ?>
                <div class="content-card">
                    <div class="card-body" style="padding:22px">
                        <div class="empty-state">
                            <i class="fas fa-camera"></i>
                            <p>Belum ada dokumentasi yang diupload oleh admin</p>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="content-card">
                    <div class="card-header">
                        <h3><i class="fas fa-photo-video"></i> Galeri Dokumentasi (<?= count($dokumentasi) ?> item)</h3>
                    </div>
                    <div class="doc-grid">
                        <?php foreach ($dokumentasi as $d): ?>
                        <div class="doc-item">
                            <img src="/upa/<?= htmlspecialchars($d['file_path']) ?>" alt="<?= htmlspecialchars($d['judul']) ?>" onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22150%22><rect fill=%22%23e0f2fe%22 width=%22200%22 height=%22150%22/><text x=%2250%%22 y=%2250%%22 text-anchor=%22middle%22 fill=%22%230284c7%22 font-size=%2214%22>No Image</text></svg>'">
                            <div class="doc-item-info">
                                <h4><?= htmlspecialchars($d['judul']) ?></h4>
                                <span><i class="fas fa-tag"></i> <?= ucfirst($d['kategori']) ?></span><br>
                                <span><i class="fas fa-clock"></i> <?= date('d/m/Y', strtotime($d['created_at'])) ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Tabel Detail -->
                <div class="content-card" style="margin-top:22px">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> Detail Dokumentasi</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr><th>Judul</th><th>Kategori</th><th>Deskripsi</th><th>Upload Oleh</th><th>Tanggal</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($dokumentasi as $d): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($d['judul']) ?></strong></td>
                                <td><span class="badge badge-aktif"><?= ucfirst($d['kategori']) ?></span></td>
                                <td><?= htmlspecialchars($d['deskripsi'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($d['uploader'] ?? '-') ?></td>
                                <td><?= date('d/m/Y', strtotime($d['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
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
