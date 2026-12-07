<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
$pdo=db();$id=(int)($_GET['id']??0);$st=$pdo->prepare("SELECT id,username,full_name FROM users WHERE id=:id");$st->execute(['id'=>$id]);$row=$st->fetch();if(!$row){header('Location:index.php');exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!verify_csrf($_POST['csrf']??null)) {
  $error='Security validation failed. Refresh the page and try again.';
 } else {
  $password=(string)($_POST['password']??'');$confirm=(string)($_POST['confirm_password']??'');
  if(strlen($password)<8)$error='Password must be at least 8 characters.';
  elseif($password!==$confirm)$error='Passwords do not match.';
  else{try{$pdo->prepare("UPDATE users SET password_hash=:password_hash WHERE id=:id")->execute(['password_hash'=>password_hash($password,PASSWORD_DEFAULT),'id'=>$id]);set_flash('User password reset successfully.','success'); header('Location:index.php');exit;}catch(Throwable $e){$error='Unable to reset the password.';}}
 }
}
$basePath='../';$pageTitle='Reset Password';$pageHeading='Reset User Password';$activePage='users';$moduleCss='users.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php';?><main class="content-container"><a class="back-link" href="index.php">← Back to User Management</a>
<?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<form class="form-card narrow-card" method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<section class="form-section"><h3>Reset Password</h3><p class="user-reset-note">Change the password for <strong><?=e($row['full_name'])?></strong> (<?=e($row['username'])?>).</p>
<div class="form-grid"><div class="form-group"><label>New Password *</label><input type="password" name="password" minlength="8" required></div><div class="form-group"><label>Confirm Password *</label><input type="password" name="confirm_password" minlength="8" required></div></div></section>
<div class="form-actions"><a class="secondary-btn" href="index.php">Cancel</a><button class="primary-btn" type="submit">Reset Password</button></div>
</form></main></div><?php require __DIR__.'/../includes/admin_footer.php';?>
