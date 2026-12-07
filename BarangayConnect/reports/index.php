<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
$pdo=db();
function safeCount(PDO $pdo,string $sql):int{try{return(int)$pdo->query($sql)->fetchColumn();}catch(Throwable $e){return 0;}}
$basePath='../';$pageTitle='Reports';$pageHeading='Reports';$activePage='reports';$moduleCss='reports.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php';?><main class="content-container">
<div class="module-header"><div class="module-title"><h2>Reports Center</h2><p>View summaries and print official system reports.</p></div></div>
<div class="report-cards">
<a class="report-card" href="resident-report.php"><div class="report-card-icon">♟</div><div><h3>Resident Report</h3><p>Resident population summary, gender breakdown, purok distribution, and resident records.</p></div><span>→</span></a>
<a class="report-card" href="blotter-report.php"><div class="report-card-icon">▤</div><div><h3>Blotter Report</h3><p>Case totals by status with the current list of barangay blotter records.</p></div><span>→</span></a>
<a class="report-card" href="clearance-report.php"><div class="report-card-icon">▧</div><div><h3>Clearance Report</h3><p>Request totals by status and a complete clearance transaction list.</p></div><span>→</span></a>
</div>
<section class="report-summary"><h3>Current Records</h3><div class="kpi-grid">
<div class="kpi"><div class="kpi-label">Residents</div><div class="kpi-number"><?=safeCount($pdo,'SELECT COUNT(*) FROM residents')?></div></div>
<div class="kpi"><div class="kpi-label">Blotter Cases</div><div class="kpi-number"><?=safeCount($pdo,'SELECT COUNT(*) FROM blotter_records')?></div></div>
<div class="kpi"><div class="kpi-label">Clearance Requests</div><div class="kpi-number"><?=safeCount($pdo,'SELECT COUNT(*) FROM clearance_requests')?></div></div>
<div class="kpi"><div class="kpi-label">User Accounts</div><div class="kpi-number"><?=safeCount($pdo,'SELECT COUNT(*) FROM users')?></div></div>
</div></section>
</main></div><?php require __DIR__.'/../includes/admin_footer.php';?>
