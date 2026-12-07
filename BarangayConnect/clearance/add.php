<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
$pdo=db();$residents=$pdo->query("SELECT id,first_name,middle_name,last_name,suffix,purok,contact FROM residents ORDER BY last_name,first_name")->fetchAll();
require_once __DIR__.'/../includes/document_types.php';
$category=$_GET['category']??$_POST['request_category']??'';
if(!in_array($category,['clearance','certificate'],true)){header('Location:index.php?choose=1');exit;}
$allowedTypes=bc_document_types($category);$documentLabel=ucfirst($category);
$error='';
$data=['resident_id'=>'','fullname'=>'','purok'=>'','contact'=>'','clearance_type'=>'','purpose'=>'','request_date'=>date('Y-m-d'),'remarks'=>''];
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!verify_csrf($_POST['csrf']??null))$error='Security validation failed.';
 foreach($data as $k=>$v)$data[$k]=trim((string)($_POST[$k]??$v));
 $residentId=(int)$data['resident_id'];
 if($error){}
 elseif($residentId<1||bc_resolve_document($category,$_POST)===''||$data['purpose']===''||$data['request_date']==='')$error='Please complete all required fields.';
 
 else{
  $check=$pdo->prepare("SELECT first_name,middle_name,last_name,suffix,purok,contact FROM residents WHERE id=:id");$check->execute(['id'=>$residentId]);$r=$check->fetch();
  if(!$r)$error='Selected resident was not found.';
  elseif(!preg_match('/^09\d{9}$/',(string)$r['contact']))$error='Resident contact number must be a valid 11-digit Philippine mobile number.';
  else{ $data['fullname']=trim(implode(' ',array_filter([$r['first_name'],$r['middle_name'],$r['last_name'],$r['suffix']])));$data['purok']=$r['purok'];$data['contact']=$r['contact'];
   try{$data['clearance_type']=bc_resolve_document($category,$_POST);$sql="INSERT INTO clearance_requests(resident_id,fullname,purok,contact,clearance_type,purpose,request_date,status,remarks,processed_by) VALUES(:resident_id,:fullname,:purok,:contact,:clearance_type,:purpose,:request_date,'Pending',:remarks,:processed_by)";$pdo->prepare($sql)->execute($data+['processed_by'=>admin_name()]);set_flash('Document request created successfully.','success'); header('Location:index.php');exit;}catch(Throwable $e){$error='Unable to save the document request.';}
  }
 }
}
$basePath='../';$pageTitle='Add '.$documentLabel.' Request';$pageHeading=$pageTitle;$activePage='clearance';$moduleCss='clearance.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php';?><main class="content-container">
<a class="back-link" href="index.php">← Back to Requests</a>
<?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<form class="form-card" method="post"><input type="hidden" name="request_category" value="<?=e($category)?>"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<section class="form-section"><h3>Resident Information</h3><div class="form-grid">
<div class="form-group full"><label>Select Resident *</label><select id="residentSelect" name="resident_id" required><option value="">Select resident</option><?php foreach($residents as $r):$name=trim(implode(' ',array_filter([$r['first_name'],$r['middle_name'],$r['last_name'],$r['suffix']])));?><option value="<?=e($r['id'])?>" data-name="<?=e($name)?>" data-purok="<?=e($r['purok'])?>" data-contact="<?=e($r['contact'])?>" <?=((string)$data['resident_id']===(string)$r['id'])?'selected':''?>><?=e($name)?> — <?=e($r['purok'])?></option><?php endforeach;?></select></div>
<div class="form-group"><label>Purok</label><input id="purok" value="<?=e($data['purok'])?>" readonly></div>
<div class="form-group"><label>Contact</label><input id="contact" value="<?=e($data['contact'])?>" readonly></div>
</div></section>
<section class="form-section"><h3><?=e($documentLabel)?> Details</h3><div class="form-grid">
<div class="form-group"><label><?=e($documentLabel)?> Type *</label><select name="clearance_type" required><option value="">Select <?=e($category)?></option><?php foreach($allowedTypes as $v):?><option <?= $data['clearance_type']===$v?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></div>
<div class="form-group" id="otherDocument" hidden><label>Specify document *</label><input name="other_document" maxlength="75" value="<?=e($_POST['other_document']??'')?>"></div>
<div class="form-group"><label>Purpose *</label><input name="purpose" value="<?=e($data['purpose'])?>" placeholder="Enter purpose" required></div>
<div class="form-group"><label>Request Date *</label><input type="date" name="request_date" value="<?=e($data['request_date'])?>" required></div>
<div class="form-group full"><label>Remarks</label><textarea name="remarks" placeholder="Optional remarks"><?=e($data['remarks'])?></textarea></div>
</div></section>
<div class="form-actions"><a class="secondary-btn" href="index.php">Cancel</a><button class="primary-btn" type="submit">Save Request</button></div>
</form></main></div>
<script>
const rs=document.getElementById('residentSelect');rs?.addEventListener('change',()=>{const o=rs.options[rs.selectedIndex];document.getElementById('purok').value=o.dataset.purok||'';document.getElementById('contact').value=o.dataset.contact||'';});
</script>
<?php bc_other_script();require __DIR__.'/../includes/admin_footer.php';?>
