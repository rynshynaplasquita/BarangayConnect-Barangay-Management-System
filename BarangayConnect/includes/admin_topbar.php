<header class="admin-topbar">
    <button class="mobile-menu" id="mobileMenu" type="button" aria-label="Open menu">☰</button>
    <div class="page-heading">
        <h1><?= e($pageHeading ?? $pageTitle ?? 'BarangayConnect') ?></h1>
        <?php if (!empty($pageSubheading)): ?><p><?= e($pageSubheading) ?></p><?php endif; ?>
    </div>
    <?php require __DIR__.'/notification_menu.php'; ?>
    <div class="admin-profile">
        <div class="profile-avatar"><?= e(admin_initials()) ?></div>
        <div><strong><?= e(admin_name()) ?></strong><span>Barangay Administrator</span></div>
    </div>
</header>
