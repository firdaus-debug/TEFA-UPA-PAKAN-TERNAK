<header class="topbar">
    <div class="topbar-left">
        <button class="topbar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <div class="topbar-breadcrumb">
            <i class="fas fa-home"></i>
            <i class="fas fa-chevron-right"></i>
            <span><?= ucfirst($page ?? 'Dashboard') ?></span>
        </div>
    </div>
    <div class="topbar-right">
        <div class="topbar-time">
            <i class="fas fa-clock"></i>
            <span id="liveTime">--:--:--</span>
        </div>
        <div class="topbar-badge-monitor">Live Monitor</div>
        <div class="topbar-user">
            <div class="user-avatar"><i class="fas fa-user-tie"></i></div>
            <div class="user-info">
                <span class="user-name"><?= htmlspecialchars($user['nama'] ?? 'Manager') ?></span>
                <span class="user-role">Manager</span>
            </div>
        </div>
        <a href="/upa/logout.php" class="topbar-logout" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</header>
<script>
// Live Clock (runs for all pages using this topbar)
(function() {
    const el = document.getElementById('liveTime');
    if (!el) return;
    const tick = () => { el.textContent = new Date().toLocaleTimeString('id-ID', {hour12: false}); };
    tick(); setInterval(tick, 1000);
})();
</script>
