<?php
require_once __DIR__ . '/../config/auth.php';
$loggedIn = isLoggedIn();
$userData = getUserData();
?>
<nav class="navbar <?= ($activePage ?? '') !== 'home' ? 'scrolled' : '' ?>" id="navbar">
    <div class="nav-container">
        <a href="/upa/user/index.php" class="nav-logo">
            <img src="/upa/images/UPA LOGO.png" alt="Logo TEFA" class="logo-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <div class="logo-fallback" style="display:none;"><i class="fas fa-leaf"></i></div>
        </a>
        <div class="nav-menu" id="navMenu">
            <a href="/upa/user/index.php#tentang" class="nav-link <?= ($activePage ?? '') === 'home' ? 'active' : '' ?>">Tentang Kami</a>
            <a href="/upa/user/katalog.php" class="nav-link <?= ($activePage ?? '') === 'produk' ? 'active' : '' ?>">Produk Kami</a>
            <a href="/upa/user/hewan.php" class="nav-link <?= ($activePage ?? '') === 'hewan' ? 'active' : '' ?>">Hewan Ternak</a>
            <a href="/upa/user/index.php#layanan" class="nav-link <?= ($activePage ?? '') === 'layanan' ? 'active' : '' ?>">Layanan</a>
            <a href="/upa/user/eduwisata.php" class="nav-link nav-cta-btn <?= ($activePage ?? '') === 'eduwisata' ? 'active' : '' ?>"><i class="fas fa-ticket"></i> Eduwisata</a>
            <a href="/upa/user/keranjang.php" class="nav-link nav-cart-btn <?= ($activePage ?? '') === 'keranjang' ? 'active' : '' ?>" id="navCartBtn" title="Keranjang Belanja">
                <i class="fas fa-shopping-cart"></i>
                <span class="cart-badge" id="cartBadge" style="display:none;">0</span>
            </a>
            <div class="user-nav-bar">
                <?php if ($loggedIn): ?>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="/upa/admin/index.php" class="user-nav-btn user-nav-login" style="padding: 6px 16px; border-radius: 9999px; background: #0ea5e9; color: white; display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size: 0.85rem; text-decoration:none;"><i class="fas fa-tachometer-alt"></i> Admin Panel</a>
                    <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'manager'): ?>
                    <a href="/upa/manager/dashboard.php" class="user-nav-btn user-nav-login" style="padding: 6px 16px; border-radius: 9999px; background: #0ea5e9; color: white; display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size: 0.85rem; text-decoration:none;"><i class="fas fa-chart-pie"></i> Manager Panel</a>
                    <?php else: ?>
                    <a href="/upa/user/profil.php" class="user-nav-btn user-nav-login" style="padding: 6px 16px; border-radius: 9999px; background: linear-gradient(135deg, #0e9f8e, #2bb89e); color: white; display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size: 0.85rem; text-decoration:none;"><i class="fas fa-user"></i> Halo, <?= htmlspecialchars(explode(' ', $userData['nama'] ?? 'User')[0]) ?></a>
                    <?php endif; ?>
                    <a href="/upa/logout.php" class="user-nav-btn user-nav-login" style="padding: 6px 16px; border-radius: 9999px; background: #ef4444 !important; color: white; display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size: 0.85rem; text-decoration:none; margin-left: 6px;"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php else: ?>
                <a href="/upa/login.php" class="user-nav-btn user-nav-login" style="padding: 6px 18px; border-radius: 9999px; background: linear-gradient(135deg, #0e9f8e, #2bb89e); color: white; display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size: 0.85rem; text-decoration:none; box-shadow:0 2px 10px rgba(14,159,142,0.3);"><i class="fas fa-sign-in-alt"></i> Login</a>
                <?php endif; ?>
            </div>
        </div>
        <button class="nav-toggle" id="navToggle" aria-label="Toggle Navigation">
            <span></span><span></span><span></span>
        </button>
    </div>
</nav>
<style>
.nav-cart-btn {
    position: relative;
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(14,159,142,0.1);
    color: #0e9f8e !important;
    font-size: 1.05rem;
    transition: all 0.3s;
    margin-right: 4px;
}
.nav-cart-btn:hover, .nav-cart-btn.active {
    background: #0e9f8e !important;
    color: white !important;
    transform: scale(1.1);
}
.cart-badge {
    position: absolute;
    top: -4px;
    right: -4px;
    background: #ef4444;
    color: white;
    font-size: 0.62rem;
    font-weight: 700;
    min-width: 18px;
    height: 18px;
    border-radius: 9999px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 4px;
    border: 2px solid white;
    pointer-events: none;
}
</style>
<script>
(function() {
    var cart = JSON.parse(localStorage.getItem('tefa_cart') || '[]');
    var total = cart.reduce(function(s, i) { return s + (parseInt(i.qty) || 0); }, 0);
    var badge = document.getElementById('cartBadge');
    if (badge && total > 0) {
        badge.textContent = total > 99 ? '99+' : total;
        badge.style.display = 'flex';
    }
})();
</script>
