<?php
declare(strict_types=1);
require_once __DIR__.'/includes/portal_session.php'; $portal=($_GET['portal']??'')==='citizen'?'citizen':'administrator'; bc_session($portal);
if (isset($_SESSION['user_id'])) {
    header('Location: '.($portal==='citizen'?'citizen/dashboard.php':'dashboard.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Welcome | BarangayConnect</title>
<link rel="stylesheet" href="css/welcome.css">
</head>
<body class="welcome-page">
<main class="welcome-shell">
    <section class="welcome-card">
        <div class="welcome-logo"><img src="assets/logo.jpg" alt="Barangay Agbanga Logo"></div>
        <div class="welcome-kicker">BARANGAY MANAGEMENT SYSTEM</div>
        <h1>Welcome to <span>BarangayConnect</span></h1>
        <p>Agbanga's centralized platform for resident records, blotter management, clearance requests, user administration, and reports.</p>
        <div class="welcome-actions">
            <a href="index.php" class="welcome-primary">Continue to Login <span>→</span></a>
            <div class="welcome-note"><span>●</span> Secure administrator access</div>
        </div>
    </section>
    <footer>© 2026 Barangay Management System · Barangay Agbanga</footer>
</main>
</body>
</html>
