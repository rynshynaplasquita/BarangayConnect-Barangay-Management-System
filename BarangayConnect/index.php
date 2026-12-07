<?php
declare(strict_types=1);

require_once __DIR__.'/includes/portal_session.php'; $portal='login'; bc_session($portal);

header('Cache-Control: no-store');
$loginSuccessPending = false;
require_once __DIR__ . '/includes/csrf.php';
$csrf = csrf_token();

$notification = $_SESSION['login_notification'] ?? null;
unset($_SESSION['login_notification']);

if ($loginSuccessPending) {
    unset($_SESSION['login_success_pending']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BarangayConnect | Login</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-page">
    <main class="page-shell">
        <section class="login-panel" id="loginContainer" aria-label="BarangayConnect Login Form">
            <div class="logo-wrap">
                <img src="assets/logo.jpg" alt="Barangay Agbanga Logo" class="barangay-logo">
            </div>

            <div class="brand-kicker">BARANGAY MANAGEMENT SYSTEM</div>
            <h1>BarangayConnect</h1>
            <p class="subtitle">Secure login to continue</p>

            <form id="loginForm" method="POST" action="api/login.php" autocomplete="on">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

                <div class="input-row">
                    <span class="input-icon" aria-hidden="true">♙</span>
                    <input id="username" name="username" type="text" placeholder="Username" maxlength="50" autocomplete="username" required aria-label="Username">
                </div>

                <div class="input-row password-row">
                    <span class="input-icon" aria-hidden="true">▣</span>
                    <input id="password" name="password" type="password" placeholder="Password" maxlength="72" autocomplete="current-password" required aria-label="Password">
                    <button type="button" class="password-toggle" id="togglePassword" aria-label="Show password">◉</button>
                </div>

                <button class="login-button" id="loginButton" type="submit">
                    <span class="button-icon" aria-hidden="true">↪</span>
                    <span id="loginButtonText">LOGIN</span>
                </button>
            </form>

            <p class="footer">© 2026 Barangay Management System</p>
        </section>
    </main>

    <?php if (is_array($notification)): ?>
        <aside class="notification-center" id="notificationCenter" aria-live="polite" aria-label="Login notification">
            <div id="notificationList">
                <div class="notice <?= htmlspecialchars((string)($notification['type'] ?? 'info'), ENT_QUOTES, 'UTF-8') ?>"><span class="notice-icon"><?= ($notification['type'] ?? '') === 'success' ? '✓' : ((($notification['type'] ?? '') === 'error') ? '!' : 'i') ?></span><span><?= htmlspecialchars((string)($notification['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></div>
            </div>
        </aside>
    <?php endif; ?>

    <script>
        window.loginDestination = <?= json_encode($_SESSION['login_destination'] ?? 'dashboard.php') ?>; window.loginSuccessPending = <?= $loginSuccessPending ? 'true' : 'false' ?>;
    </script>
    <script src="js/app.js"></script>
</body>
</html>
