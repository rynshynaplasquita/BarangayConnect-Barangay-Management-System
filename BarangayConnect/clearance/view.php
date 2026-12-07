<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
$pdo=db();$id=(int)($_GET['id']??0);$st=$pdo->prepare("SELECT * FROM clearance_requests WHERE id=:id");$st->execute(['id'=>$id]);$row=$st->fetch();if(!$row){header('Location:index.php');exit;}
$basePath='../';$pageTitle='View Clearance';$pageHeading='Clearance Request Details';$activePage='clearance';$moduleCss='clearance.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php';?><main class="content-container"><a class="back-link" href="index.php">← Back to Clearance Requests</a>
<div class="module-header"><div class="module-title"><h2>Request #<?=e($row['id'])?></h2><p>Complete clearance transaction information.</p></div><div class="actions"><a class="secondary-btn" href="edit.php?id=<?=e($row['id'])?>">✎ Update</a><?php if(in_array($row['status'],['Approved','Released'],true)):?><a class="primary-btn" target="_blank" href="print.php?id=<?=e($row['id'])?>">▤ Print</a><?php endif;?></div></div>
<div class="form-card"><section class="form-section"><h3>Resident Information</h3><div class="detail-grid">
<?php foreach([['Full Name','fullname'],['Purok','purok'],['Contact','contact']] as [$l,$f]):?><div class="detail-item"><span class="detail-label"><?=e($l)?></span><span class="detail-value"><?=e($row[$f])?></span></div><?php endforeach;?>
</div></section><section class="form-section"><h3>Clearance Details</h3><div class="detail-grid">
<?php foreach([['Clearance Type','clearance_type'],['Purpose','purpose'],['Request Date','request_date'],['Status','status'],['Release Date','release_date'],['Processed By','processed_by'],['Remarks','remarks']] as [$l,$f]):?><div class="detail-item <?=in_array($f,['purpose','remarks'],true)?'full':''?>"><span class="detail-label"><?=e($l)?></span><span class="detail-value"><?php if($f==='status'):?><span class="status-pill <?=e(clearanceStatusClass($row[$f]))?>"><?=e($row[$f])?></span><?php else:?><?=e($row[$f]?:'—')?><?php endif;?></span></div><?php endforeach;?>
</div></section></div></main></div><?php require __DIR__.'/../includes/admin_footer.php';?>
