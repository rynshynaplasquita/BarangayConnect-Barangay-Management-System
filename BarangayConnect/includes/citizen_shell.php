<?php
declare(strict_types=1);
require_once __DIR__ . '/flash.php';

function citizenHeader(string $title, string $active, array $moduleCss = [], string $root = '../'): void {
    $userName = (string)($_SESSION['full_name'] ?? 'Resident');
    $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $userName) ?: 'RE', 0, 2));
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> | BarangayConnect</title>
<link rel="stylesheet" href="<?= e($root) ?>css/style.css">
<link rel="stylesheet" href="<?= e($root) ?>css/admin.css">
<link rel="stylesheet" href="<?= e($root) ?>css/citizen.css">
<?php foreach ($moduleCss as $css): ?><link rel="stylesheet" href="<?= e($root . $css) ?>"><?php endforeach; ?>
<link rel="stylesheet" href="<?= e($root) ?>css/portal-notices.css">
</head>
<body class="admin-page citizen-page">
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-logo"><img src="<?= e($root) ?>assets/logo.jpg" alt="Barangay Agbanga Logo"></div>
        <div class="sidebar-title">AGBANGA</div>
        <div class="sidebar-subtitle">Resident Portal</div>
    </div>
    <nav class="sidebar-nav">
        <a class="nav-item <?= $active === 'dashboard' ? 'active' : '' ?>" href="<?= e($root) ?>citizen/dashboard.php"><span class="nav-icon">▣</span><span>Dashboard</span></a>
        <a class="nav-item <?= $active === 'requests' ? 'active' : '' ?>" href="<?= e($root) ?>citizen/my-requests.php"><span class="nav-icon">◷</span><span>My Requests</span></a>
        <a class="nav-item <?= $active === 'profile' ? 'active' : '' ?>" href="<?= e($root) ?>citizen/profile.php"><span class="nav-icon">♟</span><span>Profile</span></a>
    </nav>
    <div class="sidebar-bottom">
        <a class="nav-item logout-item" href="<?= e($root) ?>logout.php?portal=citizen"><span class="nav-icon">↪</span><span>Logout</span></a>
        <div class="sidebar-copy">© 2026 Barangay Management System</div>
    </div>
</aside>
<div class="admin-main">
<header class="admin-topbar">
    <button class="mobile-menu" id="mobileMenu" type="button" aria-label="Open menu">☰</button>
    <div class="page-heading"><h1><?= e($title) ?></h1></div>
    <?php require __DIR__.'/notification_menu.php'; ?>
    <div class="admin-profile"><div class="profile-avatar"><?= e($initials) ?></div><div><strong><?= e($userName) ?></strong><span>Citizen</span></div></div>
</header>
<?php }

function citizenFooter(): void {
    $flash = pull_flash();
    ?>
    </div>
    <div class="notification-center" id="notificationCenter" aria-live="polite" aria-atomic="true" <?= $flash ? '' : 'hidden' ?>>
        <div id="notificationList">
            <?php if ($flash): ?>
                <div class="notice <?= e($flash['type'] ?? 'info') ?>">
                    <span class="notice-icon"><?= ($flash['type'] ?? '') === 'success' ? '✓' : (($flash['type'] ?? '') === 'error' ? '!' : 'i') ?></span>
                    <span><?= e($flash['message'] ?? '') ?></span>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
    (() => {
        const btn=document.getElementById('mobileMenu');
        const sidebar=document.getElementById('sidebar');
        btn?.addEventListener('click',()=>sidebar?.classList.toggle('open'));
        const center=document.getElementById('notificationCenter'), list=document.getElementById('notificationList');
        window.showToast=function(message,type='info'){
            if(!center||!list)return;
            center.hidden=false;
            const t=document.createElement('div');
            t.className='notice '+type;
            t.innerHTML=`<span class="notice-icon">${type==='success'?'✓':(type==='error'?'!':'i')}</span><span></span>`;
            t.querySelector('span:last-child').textContent=message;
            list.appendChild(t);
            setTimeout(()=>t.remove(),3600);
            setTimeout(()=>{if(!list.children.length)center.hidden=true},3700);
        };
        const first=list?.querySelector('.notice');
        if(first)setTimeout(()=>{first.remove();if(center&&!list.children.length)center.hidden=true},3600);
    })();
    </script>
</body></html>
<?php }
