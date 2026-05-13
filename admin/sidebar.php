<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="/upa/admin/index.php" class="sidebar-logo">
            <img src="/upa/images/UPA LOGO.png" alt="Logo" onerror="this.style.display='none'">
            <span>TEFA Admin</span>
        </a>
        <button class="sidebar-close" id="sidebarClose"><i class="fas fa-times"></i></button>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">
            <span class="nav-section-title">Menu Utama</span>
            <a href="/upa/admin/index.php" class="sidebar-link <?= ($page ?? '') === 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i><span>Dashboard</span>
            </a>
        </div>
        <div class="nav-section">
            <span class="nav-section-title">Manajemen Data</span>
            <a href="/upa/admin/produk.php" class="sidebar-link <?= ($page ?? '') === 'produk' ? 'active' : '' ?>">
                <i class="fas fa-box-open"></i><span>Produk</span>
            </a>
            <a href="/upa/admin/stok-bahan.php" class="sidebar-link <?= ($page ?? '') === 'stok-bahan' ? 'active' : '' ?>">
                <i class="fas fa-warehouse"></i><span>Stok Bahan Baku</span>
            </a>
            <a href="/upa/admin/produksi.php" class="sidebar-link <?= ($page ?? '') === 'produksi' ? 'active' : '' ?>">
                <i class="fas fa-industry"></i><span>Produksi</span>
            </a>
            <a href="/upa/admin/transaksi.php" class="sidebar-link <?= ($page ?? '') === 'transaksi' ? 'active' : '' ?>">
                <i class="fas fa-receipt"></i><span>Transaksi</span>
            </a>
            <a href="/upa/admin/laporan-bulanan.php" class="sidebar-link <?= ($page ?? '') === 'laporan-bulanan' ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i><span>Laporan Bulanan</span>
            </a>
        </div>
        <div class="nav-section">
            <span class="nav-section-title">Lainnya</span>
            <a href="/upa/admin/mitra.php" class="sidebar-link <?= ($page ?? '') === 'mitra' ? 'active' : '' ?>">
                <i class="fas fa-handshake"></i><span>Mitra</span>
            </a>
            <a href="/upa/admin/dokumentasi.php" class="sidebar-link <?= ($page ?? '') === 'dokumentasi' ? 'active' : '' ?>">
                <i class="fas fa-images"></i><span>Dokumentasi</span>
            </a>
            <a href="/upa/admin/users.php" class="sidebar-link <?= ($page ?? '') === 'users' ? 'active' : '' ?>">
                <i class="fas fa-users-cog"></i><span>Users</span>
            </a>
        </div>
        <div class="nav-section">
            <span class="nav-section-title">Website</span>
            <a href="/upa/user/index.php" class="sidebar-link" target="_blank">
                <i class="fas fa-external-link-alt"></i><span>Lihat Website</span>
            </a>
            <a href="/upa/logout.php" class="sidebar-link sidebar-link-danger">
                <i class="fas fa-sign-out-alt"></i><span>Logout</span>
            </a>
        </div>
    </nav>
</aside>
