<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="/upa/manager/dashboard.php" class="sidebar-logo">
            <img src="/upa/images/UPA LOGO.png" alt="Logo" onerror="this.style.display='none'">
            <div class="sidebar-logo-text">
                <span>TEFA Manager</span>
                <span>Pakan Ternak</span>
            </div>
        </a>
        <button class="sidebar-close" id="sidebarClose"><i class="fas fa-times"></i></button>
    </div>

    <div class="sidebar-user">
        <div class="sidebar-user-avatar">
            <i class="fas fa-user-tie"></i>
        </div>
        <div class="sidebar-user-info">
            <div class="sidebar-user-name"><?= htmlspecialchars($user['nama'] ?? 'Manager') ?></div>
            <div class="sidebar-user-role">Manager</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">
            <span class="nav-section-title">Menu Utama</span>
            <a href="/upa/manager/dashboard.php" class="sidebar-link <?= ($page ?? '') === 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-chart-pie"></i><span>Dashboard</span>
            </a>
        </div>
        <div class="nav-section">
            <span class="nav-section-title">Laporan</span>
            <a href="/upa/manager/laporan_bulanan.php" class="sidebar-link <?= ($page ?? '') === 'laporan_bulanan' ? 'active' : '' ?>">
                <i class="fas fa-calendar-check"></i><span>Laporan Bulanan</span>
            </a>
            <a href="/upa/manager/laporan_penjualan.php" class="sidebar-link <?= ($page ?? '') === 'penjualan' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i><span>Laporan Penjualan</span>
            </a>
            <a href="/upa/manager/laporan_produksi.php" class="sidebar-link <?= ($page ?? '') === 'produksi' ? 'active' : '' ?>">
                <i class="fas fa-industry"></i><span>Laporan Produksi</span>
            </a>
            <a href="/upa/manager/laporan_stok.php" class="sidebar-link <?= ($page ?? '') === 'stok' ? 'active' : '' ?>">
                <i class="fas fa-warehouse"></i><span>Laporan Stok</span>
            </a>
        </div>
        <div class="nav-section">
            <span class="nav-section-title">Data</span>
            <a href="/upa/manager/data_mitra.php" class="sidebar-link <?= ($page ?? '') === 'mitra' ? 'active' : '' ?>">
                <i class="fas fa-handshake"></i><span>Data Mitra</span>
            </a>
        </div>
        <div class="nav-section">
            <span class="nav-section-title">Lainnya</span>
            <a href="/upa/user/index.php" class="sidebar-link" target="_blank">
                <i class="fas fa-external-link-alt"></i><span>Lihat Website</span>
            </a>
            <a href="/upa/logout.php" class="sidebar-link sidebar-link-danger">
                <i class="fas fa-sign-out-alt"></i><span>Logout</span>
            </a>
        </div>
    </nav>

    <div class="sidebar-footer">
        <p class="sidebar-footer-label">TEFA Pakan Ternak &copy; <?= date('Y') ?></p>
    </div>
</aside>
