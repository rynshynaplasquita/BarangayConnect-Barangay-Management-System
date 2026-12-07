<?php
$activePage = $activePage ?? '';
$isBlotterPage = $activePage === 'blotter';
$isBlotterRequestPage = $isBlotterPage && basename($_SERVER['PHP_SELF']) === 'requests.php';
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-logo"><img src="<?= e($basePath) ?>assets/logo.jpg" alt="Barangay Agbanga Logo"></div>
        <div class="sidebar-title">AGBANGA</div>
        <div class="sidebar-subtitle">Barangay Management System</div>
    </div>

    <nav class="sidebar-nav" aria-label="Main navigation">
        <a class="nav-item <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="<?= e($basePath) ?>dashboard.php">
            <span class="nav-icon">▣</span><span>Dashboard</span>
        </a>
        <a class="nav-item <?= $activePage === 'residents' ? 'active' : '' ?>" href="<?= e($basePath) ?>residents.php">
            <span class="nav-icon">♟</span><span>Residents</span>
        </a>

        <details class="nav-group" <?= $isBlotterPage ? 'open' : '' ?>>
            <summary class="nav-item nav-group-toggle <?= $isBlotterPage ? 'active' : '' ?>" aria-label="Toggle Blotter Management submenu">
                <span class="nav-icon">▤</span><span class="nav-label">Blotter Management</span>
                <span class="nav-chevron" aria-hidden="true">⌄</span>
            </summary>
            <div class="nav-submenu">
                <a class="nav-subitem <?= ($isBlotterPage && !$isBlotterRequestPage) ? 'active' : '' ?>" href="<?= e($basePath) ?>blotter/index.php">
                    <span class="nav-subicon">▤</span><span>Blotter Records</span>
                </a>
                <a class="nav-subitem <?= $isBlotterRequestPage ? 'active' : '' ?>" href="<?= e($basePath) ?>blotter/requests.php">
                    <span class="nav-subicon">⚑</span><span>Blotter Requests</span>
                </a>
            </div>
        </details>

        <a class="nav-item <?= $activePage === 'clearance' ? 'active' : '' ?>" href="<?= e($basePath) ?>clearance/index.php">
            <span class="nav-icon">▧</span><span>Requests</span>
        </a>
        <a class="nav-item <?= $activePage === 'users' ? 'active' : '' ?>" href="<?= e($basePath) ?>users/index.php">
            <span class="nav-icon">♟</span><span>User Management</span>
        </a>
        <a class="nav-item <?= $activePage === 'reports' ? 'active' : '' ?>" href="<?= e($basePath) ?>reports/index.php">
            <span class="nav-icon">▥</span><span>Reports</span>
        </a>
    </nav>

    <div class="sidebar-bottom">
        <a class="nav-item logout-item" href="<?= e($basePath) ?>logout.php">
            <span class="nav-icon">↪</span><span>Logout</span>
        </a>
        <div class="sidebar-copy">© 2026 Barangay Management System</div>
    </div>
</aside>
