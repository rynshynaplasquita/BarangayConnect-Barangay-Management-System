<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
$pdo=db();$id=(int)($_GET['id']??0);$st=$pdo->prepare("SELECT id,username,role,full_name,is_active,resident_id FROM users WHERE id=:id");$st->execute(['id'=>$id]);$row=$st->fetch();if(!$row){header('Location:index.php');exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!verify_csrf($_POST['csrf']??null))$error='Security validation failed.';
 $full=trim((string)($_POST['full_name']??''));$role=trim((string)($_POST['role']??''));$active=(int)($_POST['is_active']??0);$residentId=(int)($_POST['resident_id']??0);
 if($full===''||!in_array($role,['administrator','citizen'],true)||!in_array($active,[0,1],true))$error='Please enter valid account information.';
 if(!$error && $role==='citizen' && $residentId<1)$error='Citizen accounts must be linked to a resident.';
 if(!$error && $role==='citizen'){ $check=$pdo->prepare('SELECT id FROM users WHERE resident_id=:resident_id AND role="citizen" AND id<>:id LIMIT 1');$check->execute(['resident_id'=>$residentId,'id'=>$id]);if($check->fetch())$error='This resident already has another citizen account.'; }
 if(!$error && $id===(int)$_SESSION['user_id'] && $active!==1)$error='You cannot deactivate your current account.';
 if(!$error){try{$pdo->prepare("UPDATE users SET full_name=:full_name,role=:role,resident_id=:resident_id,is_active=:is_active WHERE id=:id")->execute(['full_name'=>$full,'role'=>$role,'resident_id'=>$role==='citizen'?($residentId?:null):null,'is_active'=>$active,'id'=>$id]);set_flash('User account updated successfully.','success'); header('Location:index.php');exit;}catch(Throwable $e){$error='Unable to update user account.';}}
}
$basePath='../';$pageTitle='Edit User';$pageHeading='Edit User';$activePage='users';$moduleCss='users.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php';?><main class="content-container"><a class="back-link" href="index.php">← Back to User Management</a>
<?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<form class="form-card" method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<section class="form-section"><h3>Account Information</h3><div class="form-grid">
<div class="form-group"><label>Username</label><input value="<?=e($row['username'])?>" readonly></div>
<div class="form-group"><label>Full Name *</label><input name="full_name" value="<?=e($row['full_name'])?>" required></div>
<div class="form-group"><label>Linked Resident</label><select name="resident_id" id="residentSelect"><option value="">Not linked</option><?php $rs=$pdo->query("SELECT id,first_name,middle_name,last_name,suffix,purok FROM residents ORDER BY last_name,first_name")->fetchAll(); foreach($rs as $r): $rn=trim(preg_replace('/\s+/',' ',($r['first_name']??'').' '.($r['middle_name']??'').' '.($r['last_name']??'').' '.($r['suffix']??'')));?><option value="<?=e($r['id'])?>" <?=$row['resident_id']==$r['id']?'selected':''?>><?=e($rn)?> — <?=e($r['purok'])?></option><?php endforeach;?></select></div>
<div class="form-group"><label>Role *</label><select name="role"><?php foreach(['citizen','administrator'] as $r):?><option value="<?=e($r)?>" <?=$row['role']===$r?'selected':''?>><?=e(ucfirst($r))?></option><?php endforeach;?></select></div>
<div class="form-group"><label>Status *</label><select name="is_active"><option value="1" <?=$row['is_active']?'selected':''?>>Active</option><option value="0" <?=!$row['is_active']?'selected':''?>>Inactive</option></select></div>
</div></section>
<div class="form-actions"><a class="secondary-btn" href="index.php">Cancel</a><button class="primary-btn" type="submit">Save Changes</button></div>
</form></main></div><?php require __DIR__.'/../includes/admin_footer.php';?>
