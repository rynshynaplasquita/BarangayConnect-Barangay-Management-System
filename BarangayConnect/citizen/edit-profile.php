<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/portal_session.php'; bc_session('citizen');
require_once __DIR__.'/../includes/auth.php';
requireCitizen();
require_once __DIR__.'/../includes/csrf.php';
$pdo=db();$user=currentUser();$resident=null;$error='';
if($user['resident_id']){$st=$pdo->prepare('SELECT * FROM residents WHERE id=:id');$st->execute(['id'=>$user['resident_id']]);$resident=$st->fetch();}
if($_SERVER['REQUEST_METHOD']==='POST' && $resident){
    if(!verify_csrf($_POST['csrf']??null))$error='Security token expired. Please try again.';
    else{
        $contact=trim((string)($_POST['contact']??''));$email=trim((string)($_POST['email']??''));$occupation=trim((string)($_POST['occupation']??''));
        if(!preg_match('/^[0-9]{11}$/',$contact))$error='Contact number must be 11 digits.';
        elseif($occupation==='')$error='Occupation is required.';
        else{try{$st=$pdo->prepare('UPDATE residents SET contact=:contact,email=:email,occupation=:occupation WHERE id=:id');$st->execute(['contact'=>$contact,'email'=>$email,'occupation'=>$occupation,'id'=>$resident['id']]);set_flash('Profile updated successfully.','success');header('Location: profile.php');exit;}catch(Throwable $e){$error='Unable to update your profile.';}}
    }
}
require_once __DIR__.'/../includes/citizen_shell.php';citizenHeader('Edit Profile','profile',[],'../');
?>
<main class="admin-content citizen-content"><div class="module-back"><a href="profile.php">←</a><div><h2>Edit Profile</h2><p>Update the contact information in your resident profile.</p></div></div>
<?php if($error):?><div class="form-alert"><?=e($error)?></div><?php endif;?>
<?php if(!$resident):?><div class="citizen-alert">No resident profile is linked to this account.</div><?php else:?><form method="POST" class="record-form citizen-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><section class="form-section"><div class="form-grid"><label><span>Contact Number *</span><input name="contact" value="<?=e($resident['contact'])?>" maxlength="11" required></label><label><span>Email Address</span><input type="email" name="email" value="<?=e($resident['email'])?>"></label><label><span>Occupation *</span><input name="occupation" value="<?=e($resident['occupation'])?>" required></label></div></section><div class="form-actions"><a class="cancel-button" href="profile.php">Cancel</a><button class="add-button" type="submit">Save Changes</button></div></form><?php endif;?></main><?php citizenFooter();?>
