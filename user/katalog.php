<?php
require_once '../config/database.php';
/** @var PDO $pdo */
require_once '../config/auth.php';
$activePage = 'produk';

$kategori = $_GET['kategori'] ?? '';
$sql = "SELECT * FROM produk WHERE status='aktif'";
if ($kategori) {
    $stmt = $pdo->prepare($sql . " AND kategori = ? ORDER BY nama");
    $stmt->execute([$kategori]);
} else {
    $stmt = $pdo->query($sql . " ORDER BY nama");
}
$produkList = $stmt->fetchAll();

$kategoriLabel = [
    'sapi_perah' => 'Sapi Perah',
    'sapi_potong' => 'Sapi Potong',
    'ayam_layer' => 'Ayam Layer',
    'ayam_broiler' => 'Ayam Broiler',
    'domba_kambing' => 'Domba/Kambing',
    'unggas_hobi' => 'Unggas Hobi'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Produk Pakan Ternak TEFA Politeknik Negeri Jember">
    <title>Produk Kami - TEFA Pakan Ternak POLIJE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link rel="stylesheet" href="/upa/style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <!-- ======== PAGE HEADER ======== -->
    <section class="page-header">
        <div class="page-header-overlay"></div>
        <div class="container">
            <div class="page-header-content" data-aos="fade-up">
                <div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><span>Produk Kami</span></div>
                <h1>Produk <span>Pakan Ternak</span></h1>
                <p>Berbagai produk pakan ternak berkualitas tinggi dengan kandungan nutrisi lengkap untuk mendukung pertumbuhan optimal hewan ternak Anda.</p>
            </div>
        </div>
    </section>

    <!-- ======== FILTER & PRODUCTS ======== -->
    <section class="product-section">
        <div class="container">
            <div class="filter-tabs" data-aos="fade-up">
                <a href="katalog.php" class="filter-btn <?= !$kategori ? 'active' : '' ?>">Semua Produk</a>
                <?php foreach ($kategoriLabel as $k => $v): ?>
                <a href="katalog.php?kategori=<?= $k ?>" class="filter-btn <?= $kategori === $k ? 'active' : '' ?>"><?= $v ?></a>
                <?php endforeach; ?>
                <button class="filter-btn filter-btn-custom" onclick="document.getElementById('custom-feed').scrollIntoView({behavior:'smooth'})"><i class="fas fa-magic"></i> Pakan Custom</button>
            </div>

            <div class="product-grid">
                <?php foreach ($produkList as $p): ?>
                <div class="product-card" data-aos="fade-up">
                    <div class="product-image">
                        <img src="/upa/<?= $p['foto'] ?: 'images/update gambar pakan1.png' ?>" alt="<?= htmlspecialchars($p['nama']) ?>" onerror="this.src='/upa/images/update gambar pakan1.png'">
                        <span class="product-badge"><?= $kategoriLabel[$p['kategori']] ?? $p['kategori'] ?></span>
                    </div>
                    <div class="product-info">
                        <h3><?= htmlspecialchars($p['nama']) ?></h3>
                        <p class="product-desc"><?= htmlspecialchars($p['deskripsi']) ?></p>
                        <?php if ($p['kandungan_nutrisi']): ?>
                        <div class="nutrition-toggle" onclick="toggleNutrition(this)">
                            <span><i class="fas fa-flask"></i> Kandungan Nutrisi</span>
                            <i class="fas fa-chevron-down toggle-arrow"></i>
                        </div>
                        <div class="nutrition-table-wrap">
                            <table class="nutrition-table">
                                <thead><tr><th>Nutrisi</th><th>Nilai</th></tr></thead>
                                <tbody>
                                <?php
                                $nutrients = explode(',', $p['kandungan_nutrisi']);
                                foreach ($nutrients as $n):
                                    $parts = explode(':', $n, 2);
                                    if (count($parts) === 2):
                                ?>
                                <tr><td><?= htmlspecialchars(trim($parts[0])) ?></td><td><?= htmlspecialchars(trim($parts[1])) ?></td></tr>
                                <?php endif; endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                        <div class="product-footer">
                            <span class="product-weight"><i class="fas fa-box"></i> <?= number_format($p['stok'],0) ?> <?= $p['satuan'] ?> tersedia</span>
                            <span style="font-weight:800;color:#0e9f8e;font-size:1.1rem"><?= formatRupiah($p['harga']) ?></span>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:14px;">
                            <button onclick="addToCart(<?= $p['id'] ?>,'<?= addslashes(htmlspecialchars($p['nama'])) ?>',<?= $p['harga'] ?>,'<?= $p['foto'] ?: 'images/update gambar pakan1.png' ?>')"
                                style="padding:10px 6px;background:rgba(14,159,142,0.1);color:#0e9f8e;border:2px solid rgba(14,159,142,0.25);border-radius:10px;font-family:'Inter',sans-serif;font-size:0.8rem;font-weight:700;cursor:pointer;transition:all 0.2s;display:flex;align-items:center;justify-content:center;gap:5px;"
                                onmouseover="this.style.background='rgba(14,159,142,0.2)'" onmouseout="this.style.background='rgba(14,159,142,0.1)'">
                                <i class="fas fa-shopping-cart"></i> Keranjang
                            </button>
                            <a href="/upa/user/pesan.php?produk=<?= $p['id'] ?>" class="btn btn-primary btn-sm" style="justify-content:center;font-size:0.8rem;padding:10px 6px;">
                                <i class="fas fa-bolt"></i> Pesan Kini
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ======== PAKAN CUSTOM SECTION ======== -->
    <section class="custom-feed-section" id="custom-feed">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag">Layanan Eksklusif</span>
                <h2 class="section-title">Pakan <span>Custom</span></h2>
                <p class="section-sub">Pesan pakan ternak sesuai kebutuhan spesifik hewan Anda. Tim ahli kami akan memformulasikan pakan terbaik untuk tujuan Anda.</p>
            </div>
            <div class="custom-feed-wrapper">
                <!-- Left: Info Cards -->
                <div class="custom-feed-info" data-aos="fade-right">
                    <div class="custom-info-card">
                        <div class="custom-info-icon"><i class="fas fa-lightbulb"></i></div>
                        <h3>Bagaimana Cara Kerjanya?</h3>
                        <div class="custom-steps">
                            <div class="custom-step"><div class="custom-step-num">1</div><div><strong>Pilih Kebutuhan</strong><p>Tentukan jenis ternak dan tujuan pakan</p></div></div>
                            <div class="custom-step"><div class="custom-step-num">2</div><div><strong>Konsultasi Tim Ahli</strong><p>Tim nutrisionis merancang formula terbaik</p></div></div>
                            <div class="custom-step"><div class="custom-step-num">3</div><div><strong>Produksi & Kirim</strong><p>Pakan diproduksi khusus dan dikirim</p></div></div>
                        </div>
                    </div>
                    <div class="custom-objectives" id="customObjectivesInfo">
                        <div class="objective-info-card active" data-obj="penggemukan"><div class="obj-icon"><i class="fas fa-weight-hanging"></i></div><div><h4>Pakan Penggemukan</h4><p>Formula tinggi energi & protein untuk meningkatkan bobot badan harian.</p><div class="obj-tags"><span>Protein Tinggi</span><span>TDN Tinggi</span><span>Energi Ekstra</span></div></div></div>
                        <div class="objective-info-card" data-obj="kesehatan"><div class="obj-icon"><i class="fas fa-heart-pulse"></i></div><div><h4>Pakan Kesehatan</h4><p>Formula dengan probiotik dan vitamin lengkap untuk daya tahan tubuh.</p><div class="obj-tags"><span>Probiotik</span><span>Vitamin Lengkap</span><span>Imunitas</span></div></div></div>
                        <div class="objective-info-card" data-obj="laktasi"><div class="obj-icon"><i class="fas fa-glass-water"></i></div><div><h4>Pakan Laktasi</h4><p>Formula khusus untuk meningkatkan produksi dan kualitas susu.</p><div class="obj-tags"><span>Kalsium Tinggi</span><span>Protein Premium</span><span>Produksi Susu</span></div></div></div>
                        <div class="objective-info-card" data-obj="pertumbuhan"><div class="obj-icon"><i class="fas fa-seedling"></i></div><div><h4>Pakan Pertumbuhan</h4><p>Formula untuk anakan/pedet agar tumbuh optimal.</p><div class="obj-tags"><span>Mineral Lengkap</span><span>Pertumbuhan Tulang</span><span>Nutrisi Seimbang</span></div></div></div>
                        <div class="objective-info-card" data-obj="reproduksi"><div class="obj-icon"><i class="fas fa-venus-mars"></i></div><div><h4>Pakan Reproduksi</h4><p>Formula untuk mendukung kesuburan dan kebuntingan ternak.</p><div class="obj-tags"><span>Vitamin E</span><span>Selenium</span><span>Kesuburan</span></div></div></div>
                    </div>
                </div>

                <!-- Right: Custom Feed Form -->
                <div class="custom-feed-form-area" data-aos="fade-left">
                    <div class="custom-form-card">
                        <div class="custom-form-header">
                            <div class="custom-form-badge"><i class="fas fa-magic"></i></div>
                            <h2>Buat Pakan Custom Anda</h2>
                            <p>Sesuaikan formula pakan sesuai kebutuhan ternak</p>
                        </div>
                        <form class="custom-feed-form" id="customFeedForm">
                            <div class="form-group"><label for="cf-ternak"><i class="fas fa-paw"></i> Jenis Ternak</label>
                                <div class="radio-card-group" id="cfTernakGroup">
                                    <label class="radio-card"><input type="radio" name="cf_ternak" value="Sapi" required><div class="radio-card-content"><i class="fas fa-cow"></i><span>Sapi</span></div></label>
                                    <label class="radio-card"><input type="radio" name="cf_ternak" value="Kambing"><div class="radio-card-content"><i class="fas fa-hippo"></i><span>Kambing</span></div></label>
                                    <label class="radio-card"><input type="radio" name="cf_ternak" value="Domba"><div class="radio-card-content"><i class="fas fa-horse"></i><span>Domba</span></div></label>
                                    <label class="radio-card"><input type="radio" name="cf_ternak" value="Unggas"><div class="radio-card-content"><i class="fas fa-dove"></i><span>Unggas</span></div></label>
                                    <label class="radio-card"><input type="radio" name="cf_ternak" value="Lainnya"><div class="radio-card-content"><i class="fas fa-ellipsis-h"></i><span>Lainnya</span></div></label>
                                </div>
                            </div>
                            <div class="form-group"><label><i class="fas fa-bullseye"></i> Tujuan Pakan</label>
                                <div class="objective-select-group" id="cfObjectiveGroup">
                                    <label class="objective-select"><input type="radio" name="cf_tujuan" value="Penggemukan" required><div class="objective-content"><i class="fas fa-weight-hanging"></i><strong>Penggemukan</strong><small>Menambah bobot</small></div></label>
                                    <label class="objective-select"><input type="radio" name="cf_tujuan" value="Kesehatan"><div class="objective-content"><i class="fas fa-heart-pulse"></i><strong>Kesehatan</strong><small>Daya tahan</small></div></label>
                                    <label class="objective-select"><input type="radio" name="cf_tujuan" value="Laktasi"><div class="objective-content"><i class="fas fa-glass-water"></i><strong>Laktasi</strong><small>Produksi susu</small></div></label>
                                    <label class="objective-select"><input type="radio" name="cf_tujuan" value="Pertumbuhan"><div class="objective-content"><i class="fas fa-seedling"></i><strong>Pertumbuhan</strong><small>Anakan/pedet</small></div></label>
                                    <label class="objective-select"><input type="radio" name="cf_tujuan" value="Reproduksi"><div class="objective-content"><i class="fas fa-venus-mars"></i><strong>Reproduksi</strong><small>Kesuburan</small></div></label>
                                </div>
                            </div>
                            <div class="form-group"><label for="cf-bentuk"><i class="fas fa-cubes"></i> Bentuk Fisik Pakan</label><select id="cf-bentuk" name="cf_bentuk" required><option value="" selected>-- Pilih Bentuk Fisik --</option><option value="Pellet">Pellet — Padat silinder</option><option value="Crumble">Crumble — Butiran kasar</option><option value="Fine Crumble">Fine Crumble — Butiran halus</option><option value="Tepung (Mash)">Tepung (Mash) — Serbuk halus</option><option value="Sesuai Rekomendasi">Sesuai Rekomendasi Tim Ahli</option></select></div>
                            <div class="form-row">
                                <div class="form-group"><label for="cf-nama"><i class="fas fa-user"></i> Nama Lengkap</label><input type="text" id="cf-nama" name="cf_nama" placeholder="Nama lengkap" required></div>
                                <div class="form-group"><label for="cf-telepon"><i class="fas fa-phone"></i> No. WhatsApp</label><input type="tel" id="cf-telepon" name="cf_telepon" placeholder="08xxxxxxxxxx" required></div>
                            </div>
                            <div class="form-row">
                                <div class="form-group"><label for="cf-jumlah"><i class="fas fa-sort-numeric-up"></i> Jumlah (kg)</label><input type="number" id="cf-jumlah" name="cf_jumlah" placeholder="Min 50 kg" min="50" required></div>
                                <div class="form-group"><label for="cf-jumlah-ternak"><i class="fas fa-hashtag"></i> Jumlah Ternak</label><input type="number" id="cf-jumlah-ternak" name="cf_jumlah_ternak" placeholder="Berapa ekor?" min="1"></div>
                            </div>
                            <div class="form-group"><label for="cf-alamat"><i class="fas fa-map-marker-alt"></i> Alamat Pengiriman</label><input type="text" id="cf-alamat" name="cf_alamat" placeholder="Alamat lengkap" required></div>
                            <div class="form-group"><label for="cf-catatan"><i class="fas fa-comment-dots"></i> Catatan Khusus (Opsional)</label><textarea id="cf-catatan" name="cf_catatan" rows="4" placeholder="Kebutuhan spesifik: kondisi ternak, usia, target bobot, dll."></textarea></div>
                            <div class="custom-summary" id="customSummary" style="display:none;"><h4><i class="fas fa-clipboard-list"></i> Ringkasan Pesanan</h4><div class="summary-content" id="summaryContent"></div></div>
                            <button type="submit" class="btn btn-primary btn-submit btn-wa-submit" id="customFeedSubmitBtn"><i class="fab fa-whatsapp"></i><span>Kirim Pesanan Custom via WhatsApp</span></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>

    <button class="back-to-top" id="backToTop"><i class="fas fa-chevron-up"></i></button>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="/upa/script.js"></script>
    <script>
    const CART_KEY = 'tefa_cart';
    function addToCart(id, nama, harga, foto) {
        var cart = JSON.parse(localStorage.getItem(CART_KEY) || '[]');
        var idx = cart.findIndex(function(i){ return i.id == id; });
        if (idx >= 0) { cart[idx].qty += 1; }
        else { cart.push({ id: id, nama: nama, harga: harga, foto: foto, qty: 1 }); }
        localStorage.setItem(CART_KEY, JSON.stringify(cart));
        // Update badge
        var total = cart.reduce(function(s,i){ return s + (parseInt(i.qty)||0); }, 0);
        var badge = document.getElementById('cartBadge');
        if (badge) { badge.textContent = total > 99 ? '99+' : total; badge.style.display = 'flex'; }
        // Toast
        var t = document.getElementById('toastNotif');
        if (!t) {
            t = document.createElement('div'); t.id = 'toastNotif';
            t.style.cssText = 'position:fixed;bottom:28px;right:28px;background:#0e9f8e;color:white;padding:12px 22px;border-radius:12px;font-size:0.87rem;font-weight:600;z-index:99999;box-shadow:0 6px 20px rgba(14,159,142,0.4);transition:opacity 0.4s;';
            document.body.appendChild(t);
        }
        t.textContent = '✅ ' + nama + ' ditambahkan ke keranjang!';
        t.style.opacity = '1';
        clearTimeout(t._to);
        t._to = setTimeout(function(){ t.style.opacity = '0'; }, 2500);
    }
    </script>
</body>
</html>
