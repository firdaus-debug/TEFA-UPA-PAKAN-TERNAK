<?php
/**
 * Galeri & Dokumentasi Kegiatan
 * Fitur: Upload foto kegiatan, produksi, transaksi, dan lainnya
 * Admin dapat mengelola galeri foto sebagai arsip visual kegiatan UPA
 */
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

/** @var PDO $pdo */ // $pdo di-set oleh config/database.php
$user = getUserData();
$page = 'dokumentasi';
$msg  = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);

// ── Handle Upload ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_upload'])) {
    $judul    = trim($_POST['judul'] ?? '');
    $kategori = $_POST['kategori'] ?? 'kegiatan';
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if (empty($judul)) {
        $_SESSION['msg'] = ['type' => 'error', 'text' => 'Judul tidak boleh kosong'];
    } elseif (!empty($_FILES['file']['name'])) {
        $upload = uploadFile($_FILES['file'], 'uploads/dokumentasi');
        if ($upload['success']) {
            $stmt = $pdo->prepare("INSERT INTO dokumentasi (judul, kategori, file_path, deskripsi, uploaded_by) VALUES (?,?,?,?,?)");
            $stmt->execute([$judul, $kategori, $upload['filename'], $deskripsi, $user['id']]);
            $_SESSION['msg'] = ['type' => 'success', 'text' => "Foto '$judul' berhasil diupload ke galeri"];
        } else {
            $_SESSION['msg'] = ['type' => 'error', 'text' => $upload['message']];
        }
    } else {
        $_SESSION['msg'] = ['type' => 'error', 'text' => 'Pilih file foto terlebih dahulu'];
    }
    header('Location: dokumentasi.php');
    exit;
}

// ── Handle Hapus ──────────────────────────────────────────────────
if (isset($_GET['action']) && $_GET['action'] === 'hapus' && !empty($_GET['id'])) {
    $docId = (int)$_GET['id'];
    $doc = $pdo->prepare("SELECT * FROM dokumentasi WHERE id = ?");
    $doc->execute([$docId]);
    $doc = $doc->fetch();
    if ($doc) {
        // Hapus file fisik jika ada
        $filePath = __DIR__ . '/../../upa/' . $doc['file_path'];
        if (file_exists($filePath)) @unlink($filePath);
        $pdo->prepare("DELETE FROM dokumentasi WHERE id = ?")->execute([$docId]);
        $_SESSION['msg'] = ['type' => 'success', 'text' => "Foto '{$doc['judul']}' berhasil dihapus"];
    }
    header('Location: dokumentasi.php');
    exit;
}

// ── Filter Kategori ───────────────────────────────────────────────
$filterKat = $_GET['kat'] ?? '';
$where     = $filterKat ? "WHERE d.kategori = " . $pdo->quote($filterKat) : '';

$list = $pdo->query("
    SELECT d.*, u.nama as uploader
    FROM dokumentasi d
    LEFT JOIN users u ON d.uploaded_by = u.id
    $where
    ORDER BY d.created_at DESC
")->fetchAll();

// Statistik per kategori
$stats = $pdo->query("SELECT kategori, COUNT(*) as total FROM dokumentasi GROUP BY kategori")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalAll = array_sum($stats);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galeri Dokumentasi - Admin TEFA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="admin-style.css">
    <style>
    /* ── Category Tabs ── */
    .kat-tabs { display:flex; gap:8px; margin-bottom:22px; flex-wrap:wrap; }
    .kat-tab {
        display:flex; align-items:center; gap:6px;
        padding:8px 16px; border-radius:10px; font-size:0.82rem; font-weight:600;
        background:#fff; border:1px solid #dde4e6; color:#657d86;
        text-decoration:none; transition:all 0.2s;
    }
    .kat-tab:hover { background:#f0fdf4; color:#0e9f8e; border-color:#0e9f8e; }
    .kat-tab.active { background:#0e9f8e; color:#fff; border-color:#0e9f8e; }
    .kat-tab .kat-count { background:rgba(255,255,255,0.25); border-radius:99px; padding:1px 7px; font-size:0.72rem; }
    .kat-tab:not(.active) .kat-count { background:#f0f2f5; color:#8fa1a9; }

    /* ── Upload Form ── */
    .upload-area {
        border:2px dashed #dde4e6; border-radius:14px;
        padding:28px; text-align:center; cursor:pointer;
        transition:all 0.3s; background:#fafbfc;
    }
    .upload-area:hover, .upload-area.dragover {
        border-color:#0e9f8e; background:#f0fdf4;
    }
    .upload-area i { font-size:2rem; color:#8fa1a9; margin-bottom:10px; }
    .upload-area p { font-size:0.85rem; color:#657d86; }
    .upload-area strong { color:#0e9f8e; }

    /* ── Gallery Grid ── */
    .gallery-grid {
        display:grid;
        grid-template-columns:repeat(auto-fill, minmax(240px, 1fr));
        gap:18px;
    }
    .gallery-card {
        background:#fff; border-radius:14px;
        overflow:hidden; box-shadow:0 2px 12px rgba(0,0,0,0.05);
        transition:all 0.3s; position:relative;
    }
    .gallery-card:hover { transform:translateY(-4px); box-shadow:0 10px 30px rgba(0,0,0,0.1); }
    .gallery-img-wrap { position:relative; height:180px; overflow:hidden; }
    .gallery-img-wrap img { width:100%; height:100%; object-fit:cover; transition:transform 0.3s; }
    .gallery-card:hover .gallery-img-wrap img { transform:scale(1.05); }
    .gallery-overlay {
        position:absolute; inset:0;
        background:linear-gradient(to top, rgba(0,0,0,0.5) 0%, transparent 60%);
        opacity:0; transition:opacity 0.3s;
        display:flex; align-items:flex-end; padding:12px;
    }
    .gallery-card:hover .gallery-overlay { opacity:1; }
    .gallery-overlay a {
        color:#fff; font-size:0.8rem; font-weight:600;
        background:rgba(255,255,255,0.2); padding:6px 12px;
        border-radius:8px; text-decoration:none; backdrop-filter:blur(4px);
        margin-right:6px; display:flex; align-items:center; gap:5px;
    }
    .gallery-info { padding:14px; }
    .gallery-info h4 { font-size:0.88rem; font-weight:600; color:#1d2b31; margin-bottom:6px; }
    .gallery-info p { font-size:0.75rem; color:#8fa1a9; }
    .kat-badge {
        display:inline-flex; align-items:center; gap:4px;
        font-size:0.68rem; font-weight:700; padding:3px 8px;
        border-radius:99px; text-transform:uppercase; letter-spacing:0.3px;
    }
    .kat-kegiatan   { background:#d1fae5; color:#059669; }
    .kat-transaksi  { background:#dbeafe; color:#2563eb; }
    .kat-produksi   { background:#fef3c7; color:#d97706; }
    .kat-lainnya    { background:#f3f4f6; color:#6b7280; }
    .gallery-footer { display:flex; justify-content:space-between; align-items:center; padding:0 14px 12px; }
    .btn-hapus-gal {
        width:28px; height:28px; border-radius:8px;
        background:#fee2e2; color:#dc2626; border:none; cursor:pointer;
        display:flex; align-items:center; justify-content:center; font-size:0.78rem;
        transition:all 0.2s;
    }
    .btn-hapus-gal:hover { background:#dc2626; color:#fff; }

    /* ── Upload form row ── */
    .upload-form-row { display:grid; grid-template-columns:2fr 1fr 2fr; gap:12px; margin-bottom:14px; }
    @media(max-width:640px) { .upload-form-row { grid-template-columns:1fr; } }

    /* ── Lightbox ── */
    #lightbox {
        display:none; position:fixed; inset:0; z-index:9999;
        background:rgba(0,0,0,0.9); align-items:center; justify-content:center;
    }
    #lightbox.show { display:flex; }
    #lightbox img { max-width:90vw; max-height:85vh; border-radius:12px; }
    #lightboxClose {
        position:absolute; top:20px; right:20px;
        color:#fff; font-size:1.5rem; cursor:pointer;
        width:40px; height:40px; background:rgba(255,255,255,0.1);
        border-radius:10px; display:flex; align-items:center; justify-content:center;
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
                <i class="fas fa-<?= $msg['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <?= htmlspecialchars($msg['text']) ?>
            </div>
            <?php endif; ?>

            <div class="page-header-bar">
                <div class="page-title">
                    <h1>Galeri & Dokumentasi</h1>
                    <p>Arsip visual kegiatan, produksi, dan transaksi UPA TEFA</p>
                </div>
                <button class="btn-add" onclick="document.getElementById('uploadSection').scrollIntoView({behavior:'smooth'})">
                    <i class="fas fa-camera"></i> Upload Foto
                </button>
            </div>

            <!-- ── Kategori Tabs ── -->
            <div class="kat-tabs">
                <a href="dokumentasi.php" class="kat-tab <?= !$filterKat ? 'active' : '' ?>">
                    <i class="fas fa-images"></i> Semua
                    <span class="kat-count"><?= $totalAll ?></span>
                </a>
                <?php
                $katConfig = [
                    'kegiatan'  => ['icon' => 'fa-calendar-check', 'label' => 'Kegiatan'],
                    'produksi'  => ['icon' => 'fa-industry',        'label' => 'Produksi'],
                    'transaksi' => ['icon' => 'fa-receipt',          'label' => 'Transaksi'],
                    'lainnya'   => ['icon' => 'fa-folder',           'label' => 'Lainnya'],
                ];
                foreach ($katConfig as $k => $kc):
                ?>
                <a href="dokumentasi.php?kat=<?= $k ?>" class="kat-tab <?= $filterKat === $k ? 'active' : '' ?>">
                    <i class="fas <?= $kc['icon'] ?>"></i> <?= $kc['label'] ?>
                    <span class="kat-count"><?= $stats[$k] ?? 0 ?></span>
                </a>
                <?php endforeach; ?>
            </div>

            <!-- ── Gallery Grid ── -->
            <?php if (empty($list)): ?>
            <div class="empty-state" style="padding:60px">
                <i class="fas fa-images"></i>
                <p>Belum ada foto <?= $filterKat ? "kategori " . ucfirst($filterKat) : "" ?></p>
                <p style="font-size:0.82rem;color:#8fa1a9;margin-top:4px">Upload foto pertama di bawah ini</p>
            </div>
            <?php else: ?>
            <div class="gallery-grid">
                <?php foreach ($list as $doc): ?>
                <div class="gallery-card">
                    <div class="gallery-img-wrap">
                        <img src="/upa/<?= htmlspecialchars($doc['file_path']) ?>"
                             alt="<?= htmlspecialchars($doc['judul']) ?>"
                             onerror="this.parentElement.innerHTML='<div style=\'background:#f0f2f5;width:100%;height:100%;display:flex;align-items:center;justify-content:center\'><i class=\'fas fa-image\' style=\'font-size:2rem;color:#cbd5e1\'></i></div>'"
                             loading="lazy">
                        <div class="gallery-overlay">
                            <a href="#" onclick="openLightbox('/upa/<?= htmlspecialchars($doc['file_path']) ?>');return false">
                                <i class="fas fa-expand"></i> Lihat
                            </a>
                            <a href="/upa/<?= htmlspecialchars($doc['file_path']) ?>" download>
                                <i class="fas fa-download"></i>
                            </a>
                        </div>
                    </div>
                    <div class="gallery-info">
                        <h4><?= htmlspecialchars($doc['judul']) ?></h4>
                        <p>
                            <span class="kat-badge kat-<?= $doc['kategori'] ?>"><?= ucfirst($doc['kategori']) ?></span>
                            · <?= date('d/m/Y', strtotime($doc['created_at'])) ?>
                        </p>
                        <?php if ($doc['deskripsi']): ?>
                        <p style="margin-top:5px;color:#657d86;font-size:0.75rem;line-height:1.5"><?= htmlspecialchars(substr($doc['deskripsi'], 0, 80)) ?><?= strlen($doc['deskripsi']) > 80 ? '…' : '' ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="gallery-footer">
                        <span style="font-size:0.72rem;color:#8fa1a9"><i class="fas fa-user" style="margin-right:3px"></i><?= htmlspecialchars($doc['uploader'] ?? 'Admin') ?></span>
                        <button class="btn-hapus-gal" onclick="hapusDoc(<?= $doc['id'] ?>, '<?= htmlspecialchars($doc['judul'], ENT_QUOTES) ?>')" title="Hapus foto ini">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- ── Upload Section ── -->
            <div class="form-card" style="margin-top:32px" id="uploadSection">
                <h3 style="margin-bottom:16px;font-size:1rem"><i class="fas fa-upload" style="color:#0e9f8e"></i> Upload Foto Baru</h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action_upload" value="1">
                    <div class="upload-form-row">
                        <div class="form-group" style="margin-bottom:0">
                            <label>Judul Foto *</label>
                            <input type="text" name="judul" class="form-control" placeholder="Contoh: Kegiatan Produksi Pakan April 2026" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0">
                            <label>Kategori</label>
                            <select name="kategori" class="form-control">
                                <option value="kegiatan">Kegiatan</option>
                                <option value="produksi">Produksi</option>
                                <option value="transaksi">Transaksi</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0">
                            <label>Deskripsi (opsional)</label>
                            <input type="text" name="deskripsi" class="form-control" placeholder="Keterangan singkat foto...">
                        </div>
                    </div>
                    <div class="upload-area" id="uploadArea" onclick="document.getElementById('fileInput').click()">
                        <i class="fas fa-cloud-upload-alt" id="uploadIcon"></i>
                        <p><strong>Klik untuk pilih foto</strong> atau drag & drop di sini</p>
                        <p style="font-size:0.75rem;margin-top:4px">Format: JPG, PNG, WebP — Maks. 5MB</p>
                        <div id="filePreview" style="display:none;margin-top:10px"></div>
                    </div>
                    <input type="file" name="file" id="fileInput" accept="image/*" style="display:none" required>
                    <div style="margin-top:12px;display:flex;gap:10px;justify-content:flex-end">
                        <button type="submit" class="btn-submit"><i class="fas fa-upload"></i> Upload ke Galeri</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<!-- Lightbox -->
<div id="lightbox" onclick="closeLightbox()">
    <div id="lightboxClose" onclick="closeLightbox()"><i class="fas fa-times"></i></div>
    <img id="lightboxImg" src="" alt="">
</div>

<script>
// Sidebar toggle
document.getElementById('sidebarToggle')?.addEventListener('click', function() { document.getElementById('sidebar').classList.toggle('active'); });
document.getElementById('sidebarClose')?.addEventListener('click', function() { document.getElementById('sidebar').classList.remove('active'); });

// Upload drag & drop
const area  = document.getElementById('uploadArea');
const input = document.getElementById('fileInput');
area.addEventListener('dragover', e => { e.preventDefault(); area.classList.add('dragover'); });
area.addEventListener('dragleave', () => area.classList.remove('dragover'));
area.addEventListener('drop', e => {
    e.preventDefault(); area.classList.remove('dragover');
    if (e.dataTransfer.files[0]) { input.files = e.dataTransfer.files; showPreview(e.dataTransfer.files[0]); }
});
input.addEventListener('change', () => { if (input.files[0]) showPreview(input.files[0]); });

function showPreview(file) {
    const reader = new FileReader();
    reader.onload = e => {
        const prev = document.getElementById('filePreview');
        prev.innerHTML = `<img src="${e.target.result}" style="max-height:160px;border-radius:10px;box-shadow:0 4px 12px rgba(0,0,0,0.1)">
                          <p style="margin-top:6px;font-size:0.78rem;color:#059669"><i class="fas fa-check-circle"></i> ${file.name}</p>`;
        prev.style.display = 'block';
        document.getElementById('uploadIcon').style.display = 'none';
    };
    reader.readAsDataURL(file);
}

// Hapus confirm
function hapusDoc(id, judul) {
    if (confirm(`Yakin hapus foto "${judul}"? File akan dihapus permanen.`)) {
        window.location.href = `dokumentasi.php?action=hapus&id=${id}`;
    }
}

// Lightbox
function openLightbox(src) {
    document.getElementById('lightboxImg').src = src;
    document.getElementById('lightbox').classList.add('show');
}
function closeLightbox() { document.getElementById('lightbox').classList.remove('show'); }
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLightbox(); });
</script>
</body>
</html>
