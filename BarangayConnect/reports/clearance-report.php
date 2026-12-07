<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';$pdo=db();
$from=(string)($_GET['from']??'');$to=(string)($_GET['to']??'');
$validDate=static fn($v)=>$v===''||(preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)===1&&strtotime($v)!==false);
if(!$validDate($from)||!$validDate($to)||($from!==''&&$to!==''&&$from>$to)){ $from='';$to=''; }
$dateWhere='';$dateParams=[];if($from!==''){$dateWhere.=' AND request_date >= :from_date';$dateParams['from_date']=$from;}if($to!==''){$dateWhere.=' AND request_date <= :to_date';$dateParams['to_date']=$to;}
$st=$pdo->prepare("SELECT COUNT(*) FROM clearance_requests WHERE 1=1".$dateWhere);$st->execute($dateParams);$total=(int)$st->fetchColumn();
$st=$pdo->prepare("SELECT COUNT(*) FROM clearance_requests WHERE status='Pending'".$dateWhere);$st->execute($dateParams);$pending=(int)$st->fetchColumn();
$st=$pdo->prepare("SELECT COUNT(*) FROM clearance_requests WHERE status='Approved'".$dateWhere);$st->execute($dateParams);$approved=(int)$st->fetchColumn();
$st=$pdo->prepare("SELECT COUNT(*) FROM clearance_requests WHERE status='Released'".$dateWhere);$st->execute($dateParams);$released=(int)$st->fetchColumn();
$st=$pdo->prepare("SELECT COUNT(*) FROM clearance_requests WHERE status='Rejected'".$dateWhere);$st->execute($dateParams);$rejected=(int)$st->fetchColumn();
$st=$pdo->prepare("SELECT id,fullname,clearance_type,purpose,request_date,status FROM clearance_requests WHERE 1=1".$dateWhere." ORDER BY id DESC");$st->execute($dateParams);$rows=$st->fetchAll();
$basePath='../';$pageTitle='Clearance Report';$pageHeading='Clearance Report';$activePage='reports';$moduleCss='reports.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php';?><main class="content-container report-page">
<form class="report-filter no-print" method="get"><label>From <input type="date" name="from" value="<?=e($from)?>"></label><label>To <input type="date" name="to" value="<?=e($to)?>"></label><button class="secondary-btn" type="submit">Apply Dates</button><a class="secondary-btn" href="export.php?type=clearance&amp;from=<?=e(urlencode($from))?>&amp;to=<?=e(urlencode($to))?>">Export CSV</a></form>
<div class="module-header"><div class="module-title"><h2>Clearance Report</h2><p>Clearance transaction statistics and records.</p></div><button class="primary-btn no-print" onclick="window.print()">▤ Print Report</button></div>
<div class="kpi-grid"><div class="kpi"><div class="kpi-label">Total Requests</div><div class="kpi-number"><?=$total?></div></div><div class="kpi"><div class="kpi-label">Pending</div><div class="kpi-number"><?=$pending?></div></div><div class="kpi"><div class="kpi-label">Approved</div><div class="kpi-number"><?=$approved?></div></div><div class="kpi"><div class="kpi-label">Released</div><div class="kpi-number"><?=$released?></div></div></div>
<div class="report-panel mini-stat"><div class="report-panel-head"><h3>Rejected Requests</h3><strong><?=$rejected?></strong></div></div>
<div class="report-panel"><div class="report-panel-head"><h3>Clearance Records</h3></div><div class="table-scroll"><table class="data-table"><thead><tr><th>ID</th><th>Resident</th><th>Clearance Type</th><th>Purpose</th><th>Date</th><th>Status</th></tr></thead><tbody><?php if(!$rows):?><tr><td class="table-empty" colspan="6">No clearance requests found.</td></tr><?php else:foreach($rows as $r):?><tr><td><?=e($r['id'])?></td><td><strong><?=e($r['fullname'])?></strong></td><td><?=e($r['clearance_type'])?></td><td><?=e($r['purpose'])?></td><td><?=e(date('M d, Y',strtotime($r['request_date'])))?></td><td><span class="status-pill status-<?=e(strtolower($r['status']))?>"><?=e($r['status'])?></span></td></tr><?php endforeach;endif;?></tbody></table></div></div>
<style>.report-filter{display:flex;gap:10px;align-items:end;flex-wrap:wrap;margin:0 0 18px}.report-filter label{font-size:12px;color:#586783}.report-filter input{display:block;margin-top:4px;padding:8px;border:1px solid #dce5f5;border-radius:7px}</style></main></div><?php require __DIR__.'/../includes/admin_footer.php';?>
