<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';$pdo=db();
$from=(string)($_GET['from']??'');$to=(string)($_GET['to']??'');
$validDate=static fn($v)=>$v===''||(preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)===1&&strtotime($v)!==false);
if(!$validDate($from)||!$validDate($to)||($from!==''&&$to!==''&&$from>$to)){ $from='';$to=''; }
$dateWhere='';$dateParams=[];if($from!==''){$dateWhere.=' AND incident_date >= :from_date';$dateParams['from_date']=$from;}if($to!==''){$dateWhere.=' AND incident_date <= :to_date';$dateParams['to_date']=$to;}
$st=$pdo->prepare("SELECT COUNT(*) FROM blotter_records WHERE 1=1".$dateWhere);$st->execute($dateParams);$total=(int)$st->fetchColumn();
$st=$pdo->prepare("SELECT COUNT(*) FROM blotter_records WHERE status IN ('Ongoing','Mediation Scheduled','Mediation Rescheduled')".$dateWhere);$st->execute($dateParams);$pending=(int)$st->fetchColumn();
$st=$pdo->prepare("SELECT COUNT(*) FROM blotter_records WHERE status='Referred'".$dateWhere);$st->execute($dateParams);$forwarded=(int)$st->fetchColumn();
$st=$pdo->prepare("SELECT COUNT(*) FROM blotter_records WHERE status='Settled'".$dateWhere);$st->execute($dateParams);$settled=(int)$st->fetchColumn();
$st=$pdo->prepare("SELECT id,complainant,respondent,incident_type,incident_date,status,officer_assigned FROM blotter_records WHERE 1=1".$dateWhere." ORDER BY id DESC");$st->execute($dateParams);$rows=$st->fetchAll();
$basePath='../';$pageTitle='Blotter Report';$pageHeading='Blotter Report';$activePage='reports';$moduleCss='reports.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php';?><main class="content-container report-page">
<form class="report-filter no-print" method="get"><label>From <input type="date" name="from" value="<?=e($from)?>"></label><label>To <input type="date" name="to" value="<?=e($to)?>"></label><button class="secondary-btn" type="submit">Apply Dates</button><a class="secondary-btn" href="export.php?type=blotter&amp;from=<?=e(urlencode($from))?>&amp;to=<?=e(urlencode($to))?>">Export CSV</a></form>
<div class="module-header"><div class="module-title"><h2>Blotter Report</h2><p>Case statistics and current barangay blotter records.</p></div><button class="primary-btn no-print" onclick="window.print()">▤ Print Report</button></div>
<div class="kpi-grid"><div class="kpi"><div class="kpi-label">Total Cases</div><div class="kpi-number"><?=$total?></div></div><div class="kpi"><div class="kpi-label">Active</div><div class="kpi-number"><?=$pending?></div></div><div class="kpi"><div class="kpi-label">Referred</div><div class="kpi-number"><?=$forwarded?></div></div><div class="kpi"><div class="kpi-label">Settled</div><div class="kpi-number"><?=$settled?></div></div></div>
<div class="report-panel"><div class="report-panel-head"><h3>Blotter Records</h3></div><div class="table-scroll"><table class="data-table"><thead><tr><th>ID</th><th>Complainant</th><th>Respondent</th><th>Incident Type</th><th>Date</th><th>Officer</th><th>Status</th></tr></thead><tbody><?php if(!$rows):?><tr><td class="table-empty" colspan="7">No blotter records found.</td></tr><?php else:foreach($rows as $r):?><tr><td><?=e($r['id'])?></td><td><strong><?=e($r['complainant'])?></strong></td><td><?=e($r['respondent'])?></td><td><?=e($r['incident_type'])?></td><td><?=e(date('M d, Y',strtotime($r['incident_date'])))?></td><td><?=e($r['officer_assigned']?:'—')?></td><td><span class="status-pill status-<?=e(strtolower($r['status']))?>"><?=e($r['status'])?></span></td></tr><?php endforeach;endif;?></tbody></table></div></div>
<style>.report-filter{display:flex;gap:10px;align-items:end;flex-wrap:wrap;margin:0 0 18px}.report-filter label{font-size:12px;color:#586783}.report-filter input{display:block;margin-top:4px;padding:8px;border:1px solid #dce5f5;border-radius:7px}</style></main></div><?php require __DIR__.'/../includes/admin_footer.php';?>
