<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
require_once __DIR__.'/../includes/request_events.php';
$pdo=db();$id=(int)($_GET['id']??0);$st=$pdo->prepare("SELECT * FROM clearance_requests WHERE id=:id");$st->execute(['id'=>$id]);$row=$st->fetch();if(!$row){header('Location:index.php');exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!verify_csrf($_POST['csrf']??null))$error='Security validation failed.';
 $status=trim((string)($_POST['status']??''));$remarks=trim((string)($_POST['remarks']??''));$release=trim((string)($_POST['release_date']??''));
 if(!$error&&!in_array($status,['Pending','Approved','Released','Rejected'],true))$error='Invalid status.';
 if(!$error&&$status==='Rejected'&&$remarks==='')$error='A rejection reason is required.';
 if(!$error&&$status==='Released'&&$release==='')$error='Release date is required when the request is released.';
 if(!$error){
  try{$pdo->prepare("UPDATE clearance_requests SET status=:status,remarks=:remarks,release_date=:release,processed_by=:processed_by WHERE id=:id")->execute(['status'=>$status,'remarks'=>$remarks,'release'=>$status==='Released'?$release:null,'processed_by'=>admin_name(),'id'=>$id]);log_request_activity((int)$_SESSION['user_id'],'documentStatusChanged','Document status: '.$status,'clearance',$id);notify_resident_accounts((int)$row['resident_id'],'Document request updated','Your request '.request_reference('CL',$id).' is now '.$status.'. '.($remarks?:'').($release?' Release date: '.$release:''));set_flash('Clearance request updated successfully.','success'); header('Location:index.php');exit;}catch(Throwable $e){$error='Unable to update the clearance request.';}
 }
}
$basePath='../';$pageTitle='Update Clearance';$pageHeading='Update Clearance Request';$activePage='clearance';$moduleCss='clearance.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php';?><main class="content-container"><a class="back-link" href="index.php">← Back to Clearance Requests</a>
<?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<form class="form-card" method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<section class="form-section"><h3>Request Information</h3><div class="detail-grid">
<?php foreach([['Resident','fullname'],['Purok','purok'],['Contact','contact'],['Clearance Type','clearance_type'],['Purpose','purpose'],['Request Date','request_date']] as [$l,$f]):?><div class="detail-item <?= $f==='purpose'?'full':'' ?>"><span class="detail-label"><?=e($l)?></span><span class="detail-value"><?=e($row[$f])?></span></div><?php endforeach;?>
</div></section>
<section class="form-section"><h3>Process Request</h3><div class="form-grid">
<div class="form-group"><label>Status *</label><select name="status" id="status" required><?php foreach(['Pending','Approved','Released','Rejected'] as $s):?><option <?= $row['status']===$s?'selected':''?>><?=e($s)?></option><?php endforeach;?></select></div>
<div class="form-group"><label>Release Date</label><input type="date" id="releaseDate" name="release_date" value="<?=e($row['release_date']??'')?>"></div>
<div class="form-group full"><label>Remarks</label><textarea name="remarks"><?=e($row['remarks']??'')?></textarea></div>
</div></section>
<div class="form-actions"><a class="secondary-btn" href="index.php">Cancel</a><button class="primary-btn" type="submit">Update Request</button></div>
</form></main></div>
<script>
const statusEl=document.getElementById('status'),releaseEl=document.getElementById('releaseDate');
function toggleRelease(){const on=statusEl.value==='Released';releaseEl.readOnly=!on;if(on&&!releaseEl.value)releaseEl.value=new Date().toISOString().slice(0,10);}
statusEl.addEventListener('change',toggleRelease);toggleRelease();
</script><?php require __DIR__.'/../includes/admin_footer.php';?>
