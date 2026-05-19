<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireManager();

/** @var PDO $pdo */
// Data mitra dari DB — duplikat sudah dibersihkan otomatis oleh halaman admin
$mitra = $pdo->query("SELECT * FROM mitra ORDER BY status DESC, nama_kelompok ASC")->fetchAll();
$totalAktif    = $pdo->query("SELECT COUNT(*) FROM mitra WHERE status='aktif'")->fetchColumn();
$totalNonaktif = $pdo->query("SELECT COUNT(*) FROM mitra WHERE status='nonaktif'")->fetchColumn();

$user = getUserData();
$page = 'mitra';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mitra - Manager TEFA</title>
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
                    <h1><i class="fas fa-handshake" style="color:#0284c7;margin-right:8px"></i> Data Mitra Peternak</h1>
                    <p>Daftar mitra kelompok peternak TEFA <span class="badge badge-read-only"><i class="fas fa-eye"></i> Read Only</span></p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card stat-card-primary">
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                        <div class="stat-info">
                            <span class="stat-num"><?= count($mitra) ?></span>
                            <span class="stat-label">Total Mitra</span>
                        </div>
                    </div>
                    <div class="stat-card stat-card-success">
                        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-info">
                            <span class="stat-num"><?= $totalAktif ?></span>
                            <span class="stat-label">Mitra Aktif</span>
                        </div>
                    </div>
                    <?php if ($totalNonaktif > 0): ?>
                    <div class="stat-card" style="background:linear-gradient(135deg,#fef2f2,#fee2e2);border:1px solid #fecaca;">
                        <div class="stat-icon" style="background:#fee2e2;color:#dc2626;"><i class="fas fa-times-circle"></i></div>
                        <div class="stat-info">
                            <span class="stat-num" style="color:#dc2626;"><?= $totalNonaktif ?></span>
                            <span class="stat-label">Mitra Nonaktif</span>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="content-card">
                    <div class="card-header">
                        <h3><i class="fas fa-table"></i> Daftar Mitra Peternak</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Kelompok</th>
                                    <th>Jenis Ternak</th>
                                    <th>Kontak</th>
                                    <th>Lokasi</th>
                                    <th>Status</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($mitra)): ?>
                                <tr><td colspan="7"><div class="empty-state"><i class="fas fa-inbox"></i><p>Belum ada data mitra</p></div></td></tr>
                            <?php else: ?>
                                <?php foreach ($mitra as $i => $m): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><strong><?= htmlspecialchars($m['nama_kelompok']) ?></strong></td>
                                    <td><?= htmlspecialchars($m['jenis_ternak'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($m['kontak'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($m['lokasi'] ?? '-') ?></td>
                                    <td><span class="badge badge-<?= $m['status'] ?>"><?= ucfirst($m['status']) ?></span></td>
                                    <td><?= htmlspecialchars($m['keterangan'] ?? '-') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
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
