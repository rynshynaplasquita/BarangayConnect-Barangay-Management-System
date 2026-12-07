<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
$pdo=db();$id=(int)($_GET['id']??0);$st=$pdo->prepare("SELECT * FROM blotter_records WHERE id=:id");$st->execute(['id'=>$id]);$row=$st->fetch();
if(!$row){header('Location:index.php');exit;}
// Read linked citizen details without overwriting official records.
$link=$pdo->prepare("SELECT b.*, r.email AS resident_email, r.contact AS resident_contact, r.purok AS resident_purok FROM citizen_blotter_requests b JOIN residents r ON r.id=b.resident_id WHERE b.official_blotter_id=? ORDER BY b.id LIMIT 1");
$link->execute([$id]); $linked=$link->fetch(); $people=[];
if($linked){
    $q=$pdo->prepare("SELECT p.*, r.purok AS resident_purok, r.contact AS resident_contact, r.email AS resident_email FROM citizen_blotter_people p LEFT JOIN residents r ON r.id=p.resident_id WHERE p.request_id=? ORDER BY p.id");
    $q->execute([$linked['id']]); $people=$q->fetchAll();
    if(!$people) $people=[['person_name'=>$linked['involved_name'] ?: $linked['persons_involved'],'contact'=>$linked['involved_contact'],'address'=>$linked['involved_address'],'email'=>$linked['involved_email'] ?: $linked['persons_involved_email'],'identity_notes'=>$linked['involved_identity_notes']]];
    foreach(['complainant_contact'=>'resident_contact','complainant_purok'=>'resident_purok','incident_location'=>'incident_location','incident_place'=>'incident_location','incident_time'=>'incident_time'] as $target=>$source) if(trim((string)($row[$target]??''))==='') $row[$target]=$linked[$source]??null;
    if(empty($row['complainant_address']) && !empty($row['complainant_purok'])) $row['complainant_address']=$row['complainant_purok'].', Barangay Agbanga';
}
function bc_record_value($value): string { return trim((string)$value)!=='' ? (string)$value : 'Not provided'; }

$basePath='../';$pageTitle='View Blotter';$pageHeading='Blotter Record Details';$activePage='blotter';$moduleCss='blotter.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php'; ?><main class="content-container">
<a class="back-link" href="index.php">← Back to Blotter Records</a>
<div class="module-header"><div class="module-title"><h2>Blotter #<?= e($row['id']) ?></h2><p>Complete case information and incident details.</p></div><div class="actions">
    <a class="secondary-btn" href="edit.php?id=<?= e($row['id']) ?>">✎ Edit</a>
    <button class="secondary-btn" type="button" onclick="window.print()">Print Record</button>
</div></div>
<div class="form-card">
<section class="form-section"><h3>Record Information</h3><div class="detail-grid">
<div class="detail-item"><span class="detail-label">Record Type</span><span class="detail-value"><?= e($row['record_type']) ?></span></div>
<div class="detail-item"><span class="detail-label">Status</span><span class="detail-value"><span class="status-pill <?= e(blotterStatusClass($row['status'])) ?>"><?= e($row['status']) ?></span></span></div>
<div class="detail-item"><span class="detail-label">Incident Location</span><span class="detail-value"><?= e(bc_record_value($row['incident_location'])) ?></span></div>
<div class="detail-item"><span class="detail-label">Incident Date</span><span class="detail-value"><?= e(date('M d, Y', strtotime((string)$row['incident_date']))) ?></span></div>
<div class="detail-item"><span class="detail-label">Date Recorded</span><span class="detail-value"><?= e(date('M d, Y h:i A', strtotime((string)$row['created_at']))) ?></span></div>
</div></section>
<section class="form-section"><h3>Complainant</h3><div class="detail-grid">
<?php foreach([['Full Name','complainant'],['Contact','complainant_contact'],['Purok','complainant_purok'],['Address','complainant_address']] as [$l,$f]): ?><div class="detail-item"><span class="detail-label"><?= e($l) ?></span><span class="detail-value"><?= e(bc_record_value($row[$f])) ?></span></div><?php endforeach; ?>
<?php if($linked): ?><div class="detail-item"><span class="detail-label">Email</span><span class="detail-value"><?=e(bc_record_value($linked['resident_email']))?></span></div><?php endif; ?>
</div></section>
<section class="form-section"><h3>People Involved</h3>
<?php if($linked && $people): foreach($people as $i=>$person): ?>
<h4>Person <?= $i+1 ?></h4><div class="detail-grid">
<?php foreach(['Full Name'=>$person['person_name']??null,'Contact'=>($person['contact']??'') ?: ($person['resident_contact']??''),'Purok'=>$person['resident_purok']??null,'Address'=>($person['address']??'') ?: (!empty($person['resident_purok'])?$person['resident_purok'].', Barangay Agbanga':''),'Email'=>($person['email']??'') ?: ($person['resident_email']??''),'Identity Notes'=>$person['identity_notes']??null] as $label=>$value): ?>
<div class="detail-item"><span class="detail-label"><?=e($label)?></span><span class="detail-value" style="overflow-wrap:anywhere;white-space:pre-wrap"><?=e(bc_record_value($value))?></span></div><?php endforeach; ?></div>
<?php endforeach; else: ?><div class="detail-grid">
<?php foreach([['Full Name / Names of Person(s) Involved','respondent'],['Contact','respondent_contact'],['Purok','respondent_purok'],['Address','respondent_address']] as [$l,$f]): ?><div class="detail-item"><span class="detail-label"><?= e($l) ?></span><span class="detail-value"><?= e(bc_record_value($row[$f])) ?></span></div><?php endforeach; ?></div><?php endif; ?></section>
<section class="form-section"><h3>Incident Details</h3><div class="detail-grid">
<?php foreach([['Incident Type','incident_type'],['Incident Date','incident_date'],['Incident Time','incident_time'],['Incident Place','incident_place'],['Officer Assigned','officer_assigned'],['Description','incident_description'],['Action Taken','action_taken']] as [$l,$f]): ?><div class="detail-item <?= in_array($f,['incident_description','action_taken'],true)?'full':'' ?>"><span class="detail-label"><?= e($l) ?></span><span class="detail-value"><?= e(bc_record_value($row[$f])) ?></span></div><?php endforeach; ?>
</div></section>
<?php if(!$linked): ?><section class="form-section"><h3>Mediation Information</h3><p><?=!empty($row['manual_hearing_date'])?e(date('M d, Y h:i A',strtotime($row['manual_hearing_date']))):'Not scheduled'?></p></section><?php endif; ?>
<?php if($linked): ?><section class="form-section"><h3>Mediation Information</h3><div class="detail-grid">
<?php foreach(['Request Reference'=>'BL-'.date('Y',strtotime($linked['created_at'])).'-'.str_pad((string)$linked['id'],6,'0',STR_PAD_LEFT),'Schedule'=>!empty($linked['hearing_date'])?date('M d, Y h:i A',strtotime($linked['hearing_date'])):'Not scheduled','Mediation Status'=>$linked['hearing_status'],'Email Status'=>$linked['email_delivery_status'],'Remarks'=>$linked['remarks'],'Mediation Notes'=>$linked['hearing_notes']] as $label=>$value): ?><div class="detail-item"><span class="detail-label"><?=e($label)?></span><span class="detail-value" style="overflow-wrap:anywhere;white-space:pre-wrap"><?=e(bc_record_value($value))?></span></div><?php endforeach; ?></div></section><?php endif; ?>
</div></main></div>
<style>
@media print {
    .admin-sidebar, .admin-topbar, .back-link, .module-header .actions, .admin-footer { display: none !important; }
    .admin-main, .content-container, .form-card { margin: 0 !important; padding: 0 !important; width: 100% !important; box-shadow: none !important; }
    body { background: #fff !important; color: #000 !important; }
}
</style>
<?php require __DIR__.'/../includes/admin_footer.php'; ?>
