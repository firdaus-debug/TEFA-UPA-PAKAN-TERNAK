<?php
require_once '../config/database.php';
/** @var PDO $pdo */
require_once '../config/auth.php';

$loggedIn = isLoggedIn();
$userData = getUserData();
$activePage = 'pesan';

$produkList = $pdo->query("SELECT * FROM produk WHERE status='aktif' ORDER BY nama")->fetchAll();
$selectedProduk = $_GET['produk'] ?? '';

$msg = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama    = trim($_POST['nama_pemesan']);
    $telepon = trim($_POST['telepon']);
    $alamat  = trim($_POST['alamat']);
    $catatan = trim($_POST['catatan'] ?? '');

    $produk_ids = $_POST['produk_id'] ?? [];
    $jumlahs    = $_POST['jumlah'] ?? [];

    if (empty($nama) || empty($telepon) || empty($alamat) || empty($produk_ids)) {
        $_SESSION['msg'] = ['type' => 'error', 'text' => 'Semua field wajib diisi dan pilih minimal 1 produk'];
        header('Location: pesan.php');
        exit;
    }

    $kode        = generateKodeTransaksi();
    $totalHarga  = 0;
    $items       = [];

    foreach ($produk_ids as $i => $pid) {
        $jml = floatval($jumlahs[$i] ?? 0);
        if ($pid && $jml > 0) {
            $stmt = $pdo->prepare("SELECT * FROM produk WHERE id = ? AND status = 'aktif'");
            $stmt->execute([$pid]);
            $prod = $stmt->fetch();
            if ($prod) {
                // Cek apakah stok cukup
                if ($prod['stok'] < $jml) {
                    $_SESSION['msg'] = ['type' => 'error', 'text' => 'Stok produk "' . $prod['nama'] . '" tidak mencukupi (tersedia: ' . $prod['stok'] . ' ' . $prod['satuan'] . ')'];
                    header('Location: pesan.php');
                    exit;
                }
                $subtotal    = $prod['harga'] * $jml;
                $totalHarga += $subtotal;
                $items[] = [
                    'id_produk'   => $pid,
                    'jumlah'      => $jml,
                    'harga_satuan'=> $prod['harga'],
                    'subtotal'    => $subtotal,
                    'nama'        => $prod['nama'],
                    'satuan'      => $prod['satuan'],
                ];
            }
        }
    }

    if (empty($items)) {
        $_SESSION['msg'] = ['type' => 'error', 'text' => 'Pilih minimal 1 produk dengan jumlah valid'];
        header('Location: pesan.php');
        exit;
    }

    // Simpan ke database dalam satu transaksi
    $pdo->beginTransaction();
    try {
        // Simpan header transaksi dengan status 'pending'
        // stok_dipotong=1 karena stok langsung dipotong saat user COD submit (reserved stok fisik)
        $stmt = $pdo->prepare("INSERT INTO transaksi (kode_transaksi, id_user, nama_pemesan, telepon, alamat, metode_pengiriman, total_harga, catatan, status, stok_dipotong) VALUES (?,?,?,?,?,?,?,?,'pending',1)");
        $stmt->execute([$kode, $userData['id'] ?? null, $nama, $telepon, $alamat, 'cod', $totalHarga, $catatan]);
        $transaksiId = $pdo->lastInsertId();

        foreach ($items as $item) {
            // Simpan detail transaksi
            $stmt = $pdo->prepare("INSERT INTO detail_transaksi (id_transaksi, id_produk, jumlah, harga_satuan, subtotal) VALUES (?,?,?,?,?)");
            $stmt->execute([$transaksiId, $item['id_produk'], $item['jumlah'], $item['harga_satuan'], $item['subtotal']]);

            // Kurangi stok produk langsung (reserved untuk COD — stok fisik sudah disiapkan)
            $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?")->execute([$item['jumlah'], $item['id_produk']]);

            // Catat mutasi stok keluar
            $pdo->prepare("INSERT INTO stok_produk (id_produk, jenis, jumlah, keterangan, tanggal) VALUES (?, 'keluar', ?, ?, CURDATE())")->execute([$item['id_produk'], $item['jumlah'], 'Pesanan user COD - Kode: ' . $kode]);
        }

        $pdo->commit();

        // Bangun pesan WhatsApp
        $waMsg  = "*PEMESANAN PRODUK TEFA*\n";
        $waMsg .= "-----------------------------\n";
        $waMsg .= "Kode      : $kode\n";
        $waMsg .= "Nama      : $nama\n";
        $waMsg .= "No. WA    : $telepon\n";
        $waMsg .= "Alamat    : $alamat\n";
        $waMsg .= "-----------------------------\n";
        $waMsg .= "*Detail Pesanan:*\n";
        foreach ($items as $item) {
            $waMsg .= "• {$item['nama']} ×{$item['jumlah']} {$item['satuan']} = Rp " . number_format($item['subtotal'], 0, ',', '.') . "\n";
        }
        $waMsg .= "-----------------------------\n";
        $waMsg .= "Total     : Rp " . number_format($totalHarga, 0, ',', '.') . "\n";
        $waMsg .= "Metode    : COD (Cash on Delivery)\n";
        if ($catatan) $waMsg .= "Catatan   : $catatan\n";
        $waMsg .= "\n_Dikirim dari website TEFA Pakan Ternak POLIJE_\n";
        $waMsg .= "_Pesanan sudah tercatat di sistem dengan kode {$kode}_";

        $waUrl = "https://wa.me/6285274715625?text=" . urlencode($waMsg);
        header("Location: $waUrl");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['msg'] = ['type' => 'error', 'text' => 'Gagal membuat pesanan: ' . $e->getMessage()];
        header('Location: pesan.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemesanan - TEFA Pakan Ternak</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="/upa/style.css">
    <style>
        .order-section {
            padding: 100px 0;
            background: #f7f9fa;
        }

        .order-card {
            max-width: 750px;
            margin: 0 auto;
            background: #fff;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.07);
        }

        .order-card h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin-bottom: 8px;
        }

        .order-card .sub {
            color: #657d86;
            font-size: 0.9rem;
            margin-bottom: 28px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #344148;
            margin-bottom: 6px;
        }

        .form-input {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #dde4e6;
            border-radius: 12px;
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
            outline: none;
            transition: all 0.3s;
        }

        .form-input:focus {
            border-color: #0e9f8e;
            box-shadow: 0 0 0 3px rgba(14, 159, 142, 0.12);
        }

        .product-row {
            display: grid;
            grid-template-columns: 2fr 1fr auto;
            gap: 10px;
            align-items: end;
            margin-bottom: 10px;
        }

        .remove-row {
            background: #fee2e2;
            color: #dc2626;
            border: none;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .add-product-btn {
            background: none;
            border: 2px dashed #0e9f8e;
            color: #0e9f8e;
            padding: 10px 20px;
            border-radius: 10px;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 18px;
            transition: all 0.3s;
        }

        .add-product-btn:hover {
            background: #e8f5f3;
        }

        .order-submit {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #0e9f8e, #2bb89e);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .order-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(14, 159, 142, 0.4);
        }

        .wa-note {
            background: #d1fae5;
            color: #065f46;
            padding: 14px;
            border-radius: 10px;
            font-size: 0.85rem;
            margin-top: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .error-msg {
            background: #fee2e2;
            color: #dc2626;
            padding: 12px;
            border-radius: 10px;
            font-size: 0.85rem;
            margin-bottom: 16px;
        }
    </style>
</head>

<body>
    <?php include 'navbar.php'; ?>

    <section class="page-header">
        <div class="page-header-overlay"></div>
        <div class="container">
            <div class="page-header-content">
                <div class="breadcrumb"><a href="/upa/user/index.php">Beranda</a> <i class="fas fa-chevron-right"></i> <span>Pemesanan</span></div>
                <h1>Pemesanan <span>Produk</span></h1>
                <p>Pesan produk pakan ternak via WhatsApp (COD)</p>
            </div>
        </div>
    </section>

    <section class="order-section">
        <div class="container">
            <?php if ($msg): ?>
                <div class="error-msg" style="max-width:750px;margin:0 auto 18px"><i class="fas fa-exclamation-circle"></i> <?= $msg['text'] ?></div>
            <?php endif; ?>
            <div class="order-card">
                <h2><i class="fas fa-shopping-cart" style="color:#0e9f8e"></i> Form Pemesanan</h2>
                <p class="sub">Isi data di bawah ini. Pesanan akan dikirim via WhatsApp.</p>
                <form method="POST" id="orderForm">
                    <div class="form-group">
                        <label>Nama Pemesan</label>
                        <input type="text" name="nama_pemesan" class="form-input" value="<?= htmlspecialchars($userData['nama'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>No. WhatsApp</label>
                        <input type="text" name="telepon" class="form-input" placeholder="Contoh: 081234567890" value="<?= htmlspecialchars($userData['telepon'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Alamat Pengiriman</label>
                        <textarea name="alamat" class="form-input" rows="3" required></textarea>
                    </div>

                    <h3 style="margin:24px 0 14px;font-size:1rem;color:#344148"><i class="fas fa-box-open" style="color:#0e9f8e"></i> Pilih Produk</h3>
                    <div id="product-rows">
                        <div class="product-row">
                            <div class="form-group" style="margin-bottom:0">
                                <select name="produk_id[]" class="form-input" required>
                                    <option value="">-- Pilih Produk --</option>
                                    <?php foreach ($produkList as $p): ?>
                                        <option value="<?= $p['id'] ?>" <?= ($selectedProduk == $p['id']) ? 'selected' : '' ?> data-harga="<?= $p['harga'] ?>">
                                            <?= htmlspecialchars($p['nama']) ?> - <?= formatRupiah($p['harga']) ?>/50kg (stok: <?= number_format($p['stok']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom:0">
                                <input type="number" name="jumlah[]" class="form-input" placeholder="Jumlah (unit 50kg)" min="1" value="1" required>
                            </div>
                            <button type="button" class="remove-row" onclick="this.parentElement.remove()" style="visibility:hidden"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                    <button type="button" class="add-product-btn" onclick="addProductRow()"><i class="fas fa-plus"></i> Tambah Produk Lain</button>

                    <div class="form-group">
                        <label>Catatan (Opsional)</label>
                        <textarea name="catatan" class="form-input" rows="2" placeholder="Catatan tambahan..."></textarea>
                    </div>

                    <button type="submit" class="order-submit">
                        <i class="fab fa-whatsapp" style="font-size:1.3rem"></i>
                        <span>Kirim Pesanan via WhatsApp</span>
                    </button>

                    <div class="wa-note">
                        <i class="fab fa-whatsapp" style="font-size:1.3rem"></i>
                        <span>Pesanan akan dikirim melalui WhatsApp ke nomor TEFA. Pembayaran dilakukan secara COD (Cash on Delivery).</span>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="footer-wave"><svg viewBox="0 0 1440 120" preserveAspectRatio="none">
                <path d="M0,60 C360,120 720,0 1080,60 C1260,90 1380,50 1440,60 L1440,0 L0,0 Z" fill="currentColor"></path>
            </svg></div>
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; 2026 TEFA Pakan Ternak — Politeknik Negeri Jember.</p>
            </div>
        </div>
    </footer>

    <script src="/upa/script.js"></script>
    <script>
        function addProductRow() {
            var container = document.getElementById('product-rows');
            var first = container.querySelector('.product-row');
            var clone = first.cloneNode(true);
            clone.querySelectorAll('select').forEach(function(s) { s.selectedIndex = 0; });
            clone.querySelectorAll('input').forEach(function(i) { i.value = 1; });
            clone.querySelector('.remove-row').style.visibility = 'visible';
            container.appendChild(clone);
        }

        // Validasi form sebelum submit ke PHP — JANGAN intercept dengan e.preventDefault()!
        document.getElementById('orderForm').addEventListener('submit', function(e) {
            var nama    = this.querySelector('[name="nama_pemesan"]').value.trim();
            var telepon = this.querySelector('[name="telepon"]').value.trim();
            var alamat  = this.querySelector('[name="alamat"]').value.trim();

            if (!nama || !telepon || !alamat) {
                e.preventDefault();
                alert('Harap isi Nama, No. WhatsApp, dan Alamat terlebih dahulu.');
                return;
            }

            var produkSelects = this.querySelectorAll('[name="produk_id[]"]');
            var adaProduk = false;
            produkSelects.forEach(function(sel) {
                if (sel.value) adaProduk = true;
            });

            if (!adaProduk) {
                e.preventDefault();
                alert('Pilih minimal 1 produk terlebih dahulu.');
                return;
            }

            // Tampilkan loading — form akan submit ke PHP secara normal
            var btn = this.querySelector('.order-submit');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses pesanan...';
            btn.disabled = true;
        });
    </script>
</body>

</html>