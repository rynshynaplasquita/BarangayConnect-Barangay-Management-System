<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';$pdo=db();
$from=(string)($_GET['from']??'');$to=(string)($_GET['to']??'');
$validDate=static fn($v)=>$v===''||(preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)===1&&strtotime($v)!==false);
if(!$validDate($from)||!$validDate($to)||($from!==''&&$to!==''&&$from>$to)){ $from='';$to=''; }
$dateWhere='';$dateParams=[];if($from!==''){$dateWhere.=' AND created_at >= :from_date';$dateParams['from_date']=$from;}if($to!==''){$dateWhere.=' AND created_at <= :to_date';$dateParams['to_date']=$to;}
$st=$pdo->prepare("SELECT COUNT(*) FROM residents WHERE 1=1".$dateWhere);$st->execute($dateParams);$total=(int)$st->fetchColumn();
$st=$pdo->prepare("SELECT COUNT(*) FROM residents WHERE gender='Male'".$dateWhere);$st->execute($dateParams);$male=(int)$st->fetchColumn();
$st=$pdo->prepare("SELECT COUNT(*) FROM residents WHERE gender='Female'".$dateWhere);$st->execute($dateParams);$female=(int)$st->fetchColumn();
$st=$pdo->prepare("SELECT purok,COUNT(*) total FROM residents WHERE 1=1".$dateWhere." GROUP BY purok ORDER BY purok");$st->execute($dateParams);$puroks=$st->fetchAll();
$st=$pdo->prepare("SELECT id,first_name,middle_name,last_name,suffix,gender,civil_status,purok,contact FROM residents WHERE 1=1".$dateWhere." ORDER BY last_name,first_name");$st->execute($dateParams);$rows=$st->fetchAll();
$basePath='../';$pageTitle='Resident Report';$pageHeading='Resident Report';$activePage='reports';$moduleCss='reports.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php';?><main class="content-container report-page">
<form class="report-filter no-print" method="get"><label>From <input type="date" name="from" value="<?=e($from)?>"></label><label>To <input type="date" name="to" value="<?=e($to)?>"></label><button class="secondary-btn" type="submit">Apply Dates</button><a class="secondary-btn" href="export.php?type=resident&amp;from=<?=e(urlencode($from))?>&amp;to=<?=e(urlencode($to))?>">Export CSV</a></form>
<div class="module-header"><div class="module-title"><h2>Resident Report</h2><p>Resident population statistics and current records.</p></div><button class="primary-btn no-print" onclick="window.print()">▤ Print Report</button></div>
<div class="kpi-grid"><div class="kpi"><div class="kpi-label">Total Residents</div><div class="kpi-number"><?=$total?></div></div><div class="kpi"><div class="kpi-label">Male</div><div class="kpi-number"><?=$male?></div></div><div class="kpi"><div class="kpi-label">Female</div><div class="kpi-number"><?=$female?></div></div><div class="kpi"><div class="kpi-label">Other / Unspecified</div><div class="kpi-number"><?=$total-$male-$female?></div></div></div>
<div class="report-panel"><div class="report-panel-head"><h3>Residents by Purok</h3></div><div class="purok-grid"><?php foreach($puroks as $p):?><div class="purok-card"><span><?=e($p['purok'])?></span><strong><?=e($p['total'])?></strong></div><?php endforeach;if(!$puroks):?><div class="report-empty">No resident records yet.</div><?php endif;?></div></div>
<div class="report-panel"><div class="report-panel-head"><h3>Resident Records</h3></div><div class="table-scroll"><table class="data-table"><thead><tr><th>ID</th><th>Full Name</th><th>Gender</th><th>Civil Status</th><th>Purok</th><th>Contact</th></tr></thead><tbody><?php if(!$rows):?><tr><td class="table-empty" colspan="6">No resident records found.</td></tr><?php else:foreach($rows as $r):?><tr><td><?=e($r['id'])?></td><td><strong><?=e(trim(implode(' ',array_filter([$r['first_name'],$r['middle_name'],$r['last_name'],$r['suffix']]))))?></strong></td><td><?=e($r['gender'])?></td><td><?=e($r['civil_status'])?></td><td><?=e($r['purok'])?></td><td><?=e($r['contact'])?></td></tr><?php endforeach;endif;?></tbody></table></div></div>
<style>.report-filter{display:flex;gap:10px;align-items:end;flex-wrap:wrap;margin:0 0 18px}.report-filter label{font-size:12px;color:#586783}.report-filter input{display:block;margin-top:4px;padding:8px;border:1px solid #dce5f5;border-radius:7px}</style></main></div><?php require __DIR__.'/../includes/admin_footer.php';?>
