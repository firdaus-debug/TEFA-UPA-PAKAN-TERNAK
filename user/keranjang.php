<?php
require_once '../config/database.php';
/** @var PDO $pdo */
require_once '../config/auth.php';

$loggedIn = isLoggedIn();
$userData = getUserData();
$activePage = 'keranjang';

// Ambil semua produk aktif untuk nama & harga referensi
$produkMap = [];
$allProduk = $pdo->query("SELECT * FROM produk WHERE status='aktif' ORDER BY nama")->fetchAll();
foreach ($allProduk as $p) {
    $produkMap[$p['id']] = $p;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - TEFA Pakan Ternak</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="/upa/style.css">
    <style>
        .cart-section { padding: 100px 0 60px; background: #f4f7f6; min-height: 100vh; }
        .cart-layout { display: grid; grid-template-columns: 1fr 340px; gap: 28px; align-items: start; }
        @media(max-width:900px) { .cart-layout { grid-template-columns: 1fr; } }

        .ccard {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.07);
            overflow: hidden;
        }
        .ccard-header {
            padding: 22px 28px;
            border-bottom: 1px solid #f0f0f0;
            display: flex; align-items: center; justify-content: space-between;
        }
        .ccard-header h2 { font-size: 1.15rem; font-weight: 700; color: #1a2a2a; margin: 0; }
        .ccard-body { padding: 20px 28px; }

        /* Cart items */
        .cart-item {
            display: grid;
            grid-template-columns: 70px 1fr auto auto;
            gap: 14px;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid #f5f5f5;
        }
        .cart-item:last-child { border-bottom: none; }
        .cart-img {
            width: 70px; height: 70px; border-radius: 12px;
            object-fit: cover;
            background: #f0f5f4;
        }
        .cart-item-info h4 { font-size: 0.92rem; font-weight: 700; color: #1a2a2a; margin: 0 0 4px; }
        .cart-item-info .cat { font-size: 0.76rem; color: #0e9f8e; margin-bottom: 6px; }
        .cart-item-info .price { font-size: 0.88rem; font-weight: 700; color: #0e9f8e; }

        .qty-ctrl { display: flex; align-items: center; gap: 8px; }
        .qty-btn {
            width: 30px; height: 30px; border-radius: 8px;
            border: 2px solid #e4ebec;
            background: white; cursor: pointer;
            font-size: 0.9rem; font-weight: 700; color: #0e9f8e;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.2s;
        }
        .qty-btn:hover { background: #0e9f8e; color: white; border-color: #0e9f8e; }
        .qty-val { font-size: 0.95rem; font-weight: 700; min-width: 28px; text-align: center; }

        .del-btn {
            background: #fee2e2; color: #dc2626;
            border: none; width: 34px; height: 34px;
            border-radius: 9px; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.2s; font-size: 0.85rem;
        }
        .del-btn:hover { background: #dc2626; color: white; }

        @media(max-width:500px) {
            .cart-item { grid-template-columns: 60px 1fr; gap: 10px; position: relative; padding-bottom: 50px; }
            .cart-img { width: 60px; height: 60px; }
            .qty-ctrl { position: absolute; left: 0; bottom: 12px; }
            .del-btn { position: absolute; right: 0; bottom: 12px; }
            .ccard-header, .ccard-body { padding: 16px; }
        }

        /* Empty cart */
        .cart-empty { text-align: center; padding: 60px 20px; }
        .cart-empty i { font-size: 4rem; color: #ccc; margin-bottom: 16px; display: block; }
        .cart-empty p { color: #888; font-size: 0.95rem; margin-bottom: 20px; }

        /* Summary */
        .summary-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; font-size: 0.9rem; }
        .summary-row:not(:last-child) { border-bottom: 1px solid #f5f5f5; }
        .summary-row.total { font-size: 1.05rem; font-weight: 800; color: #0e9f8e; }
        .summary-label { color: #555; }

        .order-btn {
            width: 100%; padding: 15px;
            background: linear-gradient(135deg, #0e9f8e, #2bb89e);
            color: white; border: none; border-radius: 13px;
            font-family: 'Inter', sans-serif;
            font-size: 1rem; font-weight: 700;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 10px;
            transition: all 0.3s; text-decoration: none;
            margin-top: 16px;
        }
        .order-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(14,159,142,0.4); color: white; }
        .order-btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }

        .clear-btn {
            background: none; border: 2px solid #fee2e2;
            color: #dc2626; padding: 7px 14px;
            border-radius: 9px; cursor: pointer;
            font-size: 0.8rem; font-weight: 600;
            font-family: 'Inter', sans-serif;
            transition: all 0.2s;
        }
        .clear-btn:hover { background: #fee2e2; }

        /* Produk suggestion */
        .suggest-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 14px; margin-top: 8px; }
        .suggest-card {
            border: 2px solid #e8f5f3;
            border-radius: 14px; padding: 14px;
            text-align: center; cursor: pointer;
            transition: all 0.25s;
        }
        .suggest-card:hover { border-color: #0e9f8e; box-shadow: 0 4px 14px rgba(14,159,142,0.15); }
        .suggest-card img { width: 60px; height: 60px; object-fit: cover; border-radius: 10px; margin-bottom: 8px; }
        .suggest-card h5 { font-size: 0.8rem; font-weight: 600; color: #1a2a2a; margin: 0 0 4px; }
        .suggest-card .sprice { font-size: 0.78rem; color: #0e9f8e; font-weight: 700; }
        .add-suggest-btn {
            margin-top: 8px; width: 100%; padding: 6px;
            background: linear-gradient(135deg, #0e9f8e, #2bb89e);
            color: white; border: none; border-radius: 8px;
            font-size: 0.75rem; font-weight: 600;
            cursor: pointer; transition: all 0.2s;
        }
        .add-suggest-btn:hover { opacity: 0.85; }

        /* Pesan form overlay */
        .modal-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,0.5); z-index: 9999;
            align-items: center; justify-content: center;
        }
        .modal-overlay.open { display: flex; }
        .modal-box {
            background: white; border-radius: 20px;
            width: 90%; max-width: 540px;
            padding: 32px; max-height: 90vh; overflow-y: auto;
        }
        .modal-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; }
        .modal-header h3 { font-size: 1.2rem; font-weight: 700; }
        .close-modal { background: none; border: none; font-size: 1.3rem; cursor: pointer; color: #888; }
        .mform-group { margin-bottom: 16px; }
        .mform-group label { display: block; font-size: 0.82rem; font-weight: 600; color: #344148; margin-bottom: 6px; }
        .mform-input {
            width: 100%; padding: 11px 14px;
            border: 2px solid #e4ebec; border-radius: 12px;
            font-family: 'Inter', sans-serif; font-size: 0.9rem;
            outline: none; box-sizing: border-box; transition: all 0.3s;
        }
        .mform-input:focus { border-color: #0e9f8e; box-shadow: 0 0 0 3px rgba(14,159,142,0.12); }
        .wa-note { background: #d1fae5; color: #065f46; padding: 12px; border-radius: 10px; font-size: 0.83rem; display: flex; align-items: center; gap: 10px; margin-top: 14px; }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<section class="page-header">
    <div class="page-header-overlay"></div>
    <div class="container">
        <div class="page-header-content">
            <div class="breadcrumb"><a href="/upa/user/index.php">Beranda</a> <i class="fas fa-chevron-right"></i> <span>Keranjang</span></div>
            <h1>Keranjang <span>Belanja</span></h1>
            <p>Produk yang sudah Anda pilih akan tersimpan di sini</p>
        </div>
    </div>
</section>

<section class="cart-section">
    <div class="container">
        <div class="cart-layout">
            <!-- Left: Cart Items -->
            <div>
                <div class="ccard">
                    <div class="ccard-header">
                        <h2><i class="fas fa-shopping-cart" style="color:#0e9f8e"></i> Item Keranjang (<span id="cartCount">0</span>)</h2>
                        <button class="clear-btn" onclick="clearCart()"><i class="fas fa-trash"></i> Kosongkan</button>
                    </div>
                    <div class="ccard-body">
                        <div id="cartItemsContainer">
                            <div class="cart-empty" id="cartEmpty">
                                <i class="fas fa-shopping-cart"></i>
                                <p>Keranjang masih kosong</p>
                                <a href="/upa/user/katalog.php" class="btn-lihat-produk">
                                    <i class="fas fa-store"></i> Lihat Produk
                                </a>
                            </div>
                            <div id="cartList"></div>
                        </div>
                    </div>
                </div>

                <!-- Saran Produk -->
                <div class="ccard" style="margin-top:20px;">
                    <div class="ccard-header">
                        <h2><i class="fas fa-star" style="color:#f59e0b"></i> Produk Lainnya</h2>
                    </div>
                    <div class="ccard-body">
                        <div class="suggest-grid">
                            <?php foreach (array_slice($allProduk, 0, 6) as $p): ?>
                            <div class="suggest-card">
                                <img src="/upa/<?= $p['foto'] ?: 'images/update gambar pakan1.png' ?>"
                                     onerror="this.src='/upa/images/update gambar pakan1.png'"
                                     alt="<?= htmlspecialchars($p['nama']) ?>">
                                <h5><?= htmlspecialchars($p['nama']) ?></h5>
                                <div class="sprice">Rp <?= number_format($p['harga'], 0, ',', '.') ?>/50kg</div>
                                <button class="add-suggest-btn"
                                    onclick="addToCart(<?= $p['id'] ?>, '<?= addslashes(htmlspecialchars($p['nama'])) ?>', <?= $p['harga'] ?>, '<?= $p['foto'] ?: 'images/update gambar pakan1.png' ?>')">
                                    <i class="fas fa-plus"></i> Tambah
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Summary -->
            <div class="ccard" id="cartSummaryCard">
                <div class="ccard-header">
                    <h2><i class="fas fa-receipt" style="color:#0e9f8e"></i> Ringkasan</h2>
                </div>
                <div class="ccard-body">
                    <div class="summary-row">
                        <span class="summary-label">Subtotal (<span id="summaryQty">0</span> item)</span>
                        <span id="summarySubtotal" style="font-weight:600;">Rp 0</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Pengiriman</span>
                        <span style="color:#0e9f8e;font-weight:600;">COD</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span id="summaryTotal">Rp 0</span>
                    </div>
                    <button class="order-btn" id="checkoutBtn" onclick="openCheckout()" disabled>
                        <i class="fab fa-whatsapp" style="font-size:1.2rem"></i> Pesan via WhatsApp
                    </button>
                    <a href="/upa/user/katalog.php" style="display:block;text-align:center;margin-top:12px;font-size:0.83rem;color:#888;text-decoration:none;">
                        <i class="fas fa-arrow-left"></i> Lanjut Belanja
                    </a>

                    <div class="wa-note" style="margin-top:16px;">
                        <i class="fab fa-whatsapp" style="font-size:1.2rem"></i>
                        <span>Pesanan dikonfirmasi via WhatsApp & pembayaran COD</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modal Checkout -->
<div class="modal-overlay" id="checkoutModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="fas fa-shopping-bag" style="color:#0e9f8e"></i> Data Pengiriman</h3>
            <button class="close-modal" onclick="closeCheckout()"><i class="fas fa-times"></i></button>
        </div>
        <form id="checkoutForm" onsubmit="submitOrder(event)">
            <div class="mform-group">
                <label>Nama Pemesan</label>
                <input type="text" name="nama" class="mform-input" id="chkNama"
                    value="<?= htmlspecialchars($userData['nama'] ?? '') ?>" required placeholder="Nama lengkap">
            </div>
            <div class="mform-group">
                <label>No. WhatsApp</label>
                <input type="text" name="telepon" class="mform-input" id="chkTelepon"
                    value="<?= htmlspecialchars($userData['telepon'] ?? '') ?>" required placeholder="08xxxxxxxxxx">
            </div>
            <div class="mform-group">
                <label>Alamat Pengiriman</label>
                <textarea name="alamat" class="mform-input" id="chkAlamat" rows="3" required placeholder="Alamat lengkap"></textarea>
            </div>
            <div class="mform-group">
                <label>Catatan (Opsional)</label>
                <textarea name="catatan" class="mform-input" id="chkCatatan" rows="2" placeholder="Catatan tambahan..."></textarea>
            </div>
            <!-- Ringkasan pesanan -->
            <div id="orderSummaryPreview" style="background:#f8fafb;border-radius:12px;padding:14px;margin-bottom:14px;font-size:0.85rem;"></div>
            <button type="submit" class="order-btn">
                <i class="fab fa-whatsapp" style="font-size:1.2rem"></i> Kirim Pesanan via WhatsApp
            </button>
        </form>
        <div class="wa-note">
            <i class="fab fa-whatsapp" style="font-size:1.2rem"></i>
            <span>Pesanan dikirim ke WhatsApp TEFA. Pembayaran COD saat barang tiba.</span>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
<script src="/upa/script.js"></script>
<style>
.btn-lihat-produk {
    display: inline-flex !important;
    align-items: center;
    gap: 8px;
    padding: 10px 22px !important;
    background: linear-gradient(135deg, #0e9f8e, #2bb89e) !important;
    color: white !important;
    border-radius: 12px;
    font-size: 0.88rem;
    font-weight: 600;
    text-decoration: none;
    margin-top: 8px;
    width: auto !important;
}
</style>
<script>
var CART_KEY = 'tefa_cart';
var CART_WA  = '6285274715625';

/* ====== CART HELPERS ====== */
function getCart() { return JSON.parse(localStorage.getItem(CART_KEY) || '[]'); }
function saveCart(cart) {
    localStorage.setItem(CART_KEY, JSON.stringify(cart));
    updateCartBadge();
}
function updateCartBadge() {
    var cart = getCart();
    var total = cart.reduce(function(s,i){ return s + (parseInt(i.qty)||0); },0);
    var badge = document.getElementById('cartBadge');
    if (badge) {
        badge.textContent = total > 99 ? '99+' : total;
        badge.style.display = total > 0 ? 'flex' : 'none';
    }
}

function addToCart(id, nama, harga, foto) {
    var cart = getCart();
    var idx = cart.findIndex(function(i){ return i.id == id; });
    if (idx >= 0) {
        cart[idx].qty += 1;
    } else {
        cart.push({ id: id, nama: nama, harga: harga, foto: foto, qty: 1 });
    }
    saveCart(cart);
    renderCart();
    // Notif
    showToast('✅ ' + nama + ' ditambahkan ke keranjang!');
}

function showToast(msg) {
    var t = document.getElementById('toastNotif');
    if (!t) {
        t = document.createElement('div');
        t.id = 'toastNotif';
        t.style.cssText = 'position:fixed;bottom:28px;right:28px;background:#0e9f8e;color:white;padding:12px 20px;border-radius:12px;font-size:0.87rem;font-weight:600;z-index:99999;box-shadow:0 6px 20px rgba(14,159,142,0.4);transition:opacity 0.4s;';
        document.body.appendChild(t);
    }
    t.textContent = msg;
    t.style.opacity = '1';
    clearTimeout(t._to);
    t._to = setTimeout(function() { t.style.opacity = '0'; }, 2500);
}

function removeFromCart(id) {
    var cart = getCart().filter(function(i){ return i.id != id; });
    saveCart(cart);
    renderCart();
}

function updateQty(id, delta) {
    var cart = getCart();
    var idx = cart.findIndex(function(i){ return i.id == id; });
    if (idx < 0) return;
    cart[idx].qty += delta;
    if (cart[idx].qty <= 0) { cart.splice(idx, 1); }
    saveCart(cart);
    renderCart();
}

function clearCart() {
    if (!confirm('Kosongkan semua item dari keranjang?')) return;
    saveCart([]);
    renderCart();
}

function formatRp(n) {
    return 'Rp ' + parseInt(n).toLocaleString('id-ID');
}

/* ====== RENDER ====== */
function renderCart() {
    var cart = getCart();
    var listEl   = document.getElementById('cartList');
    var emptyEl  = document.getElementById('cartEmpty');
    var countEl  = document.getElementById('cartCount');
    var qtyEl    = document.getElementById('summaryQty');
    var subEl    = document.getElementById('summarySubtotal');
    var totEl    = document.getElementById('summaryTotal');
    var btn      = document.getElementById('checkoutBtn');

    var totalQty = cart.reduce(function(s,i){ return s + i.qty; }, 0);
    var totalHarga = cart.reduce(function(s,i){ return s + (i.harga * i.qty); }, 0);

    countEl.textContent = totalQty;
    qtyEl.textContent   = totalQty;
    subEl.textContent   = formatRp(totalHarga);
    totEl.textContent   = formatRp(totalHarga);
    btn.disabled        = cart.length === 0;

    if (cart.length === 0) {
        emptyEl.style.display = 'block';
        listEl.innerHTML = '';
        return;
    }
    emptyEl.style.display = 'none';

    listEl.innerHTML = cart.map(function(item) {
        var subtotal = item.harga * item.qty;
        var imgSrc = item.foto ? '/upa/' + item.foto : '/upa/images/update gambar pakan1.png';
        return '<div class="cart-item">' +
            '<img class="cart-img" src="' + imgSrc + '" onerror="this.src=\'/upa/images/update gambar pakan1.png\'" alt="' + item.nama + '">' +
            '<div class="cart-item-info">' +
                '<h4>' + item.nama + '</h4>' +
                '<div class="price">' + formatRp(item.harga) + '/50kg</div>' +
                '<div style="font-size:0.8rem;color:#555;margin-top:4px;">Subtotal: <strong style="color:#0e9f8e">' + formatRp(subtotal) + '</strong></div>' +
            '</div>' +
            '<div class="qty-ctrl">' +
                '<button class="qty-btn" onclick="updateQty(' + item.id + ', -1)">−</button>' +
                '<span class="qty-val">' + item.qty + '</span>' +
                '<button class="qty-btn" onclick="updateQty(' + item.id + ', 1)">+</button>' +
            '</div>' +
            '<button class="del-btn" onclick="removeFromCart(' + item.id + ')"><i class="fas fa-trash"></i></button>' +
        '</div>';
    }).join('');
}

/* ====== CHECKOUT MODAL ====== */
function openCheckout() {
    var cart = getCart();
    if (cart.length === 0) return;

    // Build preview
    var prev = document.getElementById('orderSummaryPreview');
    var total = cart.reduce(function(s,i){ return s + (i.harga * i.qty); },0);
    prev.innerHTML = '<strong>Rincian Pesanan:</strong><br>' +
        cart.map(function(i){ return '• ' + i.nama + ' × ' + i.qty + ' = ' + formatRp(i.harga * i.qty); }).join('<br>') +
        '<br><strong>Total: ' + formatRp(total) + '</strong>';

    document.getElementById('checkoutModal').classList.add('open');
}
function closeCheckout() {
    document.getElementById('checkoutModal').classList.remove('open');
}
// Close on outside click
document.getElementById('checkoutModal').addEventListener('click', function(e){
    if (e.target === this) closeCheckout();
});

function submitOrder(e) {
    e.preventDefault();
    var nama    = document.getElementById('chkNama').value.trim();
    var telepon = document.getElementById('chkTelepon').value.trim();
    var alamat  = document.getElementById('chkAlamat').value.trim();
    var catatan = document.getElementById('chkCatatan').value.trim();
    var cart    = getCart();

    if (!nama || !telepon || !alamat) { alert('Harap isi semua field yang wajib.'); return; }
    if (cart.length === 0) { alert('Keranjang kosong!'); return; }

    var total = cart.reduce(function(s,i){ return s + (i.harga * i.qty); }, 0);

    var msg = '*PEMESANAN PRODUK TEFA*\n';
    msg += '-----------------------------\n';
    msg += 'Nama       : ' + nama + '\n';
    msg += 'No. WA     : ' + telepon + '\n';
    msg += 'Alamat     : ' + alamat + '\n';
    msg += '-----------------------------\n';
    msg += '*Detail Pesanan:*\n';
    cart.forEach(function(item) {
        msg += '• ' + item.nama + ' ×' + item.qty + ' unit = ' + formatRp(item.harga * item.qty) + '\n';
    });
    msg += '-----------------------------\n';
    msg += 'Total      : ' + formatRp(total) + '\n';
    msg += 'Metode     : COD (Cash on Delivery)\n';
    if (catatan) msg += 'Catatan    : ' + catatan + '\n';
    msg += '\n_Dikirim dari website TEFA Pakan Ternak POLIJE_';

    // Kosongkan keranjang setelah pesan
    saveCart([]);
    renderCart();
    closeCheckout();

    window.open('https://wa.me/' + CART_WA + '?text=' + encodeURIComponent(msg), '_blank');
}

// Init — tunggu DOM siap agar semua elemen ada
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', renderCart);
} else {
    renderCart();
}
</script>
</body>
</html>
