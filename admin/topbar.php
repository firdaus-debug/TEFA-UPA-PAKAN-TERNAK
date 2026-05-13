<header class="topbar">
    <button class="topbar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
    <div class="topbar-right">
        <div class="topbar-user">
            <div class="user-avatar"><i class="fas fa-user"></i></div>
            <div class="user-info">
                <span class="user-name"><?= htmlspecialchars($user['nama'] ?? 'Admin') ?></span>
                <span class="user-role"><?= ucfirst($user['role'] ?? 'admin') ?></span>
            </div>
        </div>
        <a href="/upa/logout.php" class="topbar-logout" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</header>