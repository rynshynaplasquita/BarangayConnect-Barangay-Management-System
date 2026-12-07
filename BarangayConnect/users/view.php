<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
$pdo=db();$id=(int)($_GET['id']??0);$st=$pdo->prepare("SELECT u.id,u.username,u.role,u.full_name,u.is_active,u.resident_id,u.created_at,r.purok FROM users u LEFT JOIN residents r ON r.id=u.resident_id WHERE u.id=:id LIMIT 1");$st->execute(['id'=>$id]);$row=$st->fetch();if(!$row){header('Location:index.php');exit;}
$basePath='../';$pageTitle='View User';$pageHeading='User Details';$activePage='users';$moduleCss='users.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php';?><main class="content-container"><a class="back-link" href="index.php">← Back to User Management</a>
<div class="form-card user-profile-card"><div class="user-avatar-large">♟</div><h2><?=e($row['full_name'])?></h2><p><?=e($row['username'])?></p><div class="detail-grid">
<?php foreach([['Role',ucfirst($row['role'])],['Status',$row['is_active']?'Active':'Inactive'],['Created',date('M d, Y h:i A',strtotime($row['created_at']))],['Linked Resident',$row['resident_id'] ? ('Resident #'.$row['resident_id'].' · '.($row['purok']??'')) : 'Not linked']] as [$l,$v]):?><div class="detail-item"><span class="detail-label"><?=e($l)?></span><span class="detail-value"><?=e($v)?></span></div><?php endforeach;?>
</div><div class="form-actions"><a class="secondary-btn" href="index.php">Back</a><a class="primary-btn" href="edit.php?id=<?=e($row['id'])?>">Edit User</a></div></div>
</main></div><?php require __DIR__.'/../includes/admin_footer.php';?>
