<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
$pdo=db();$search=trim((string)($_GET['search']??''));$role=trim((string)($_GET['role']??'all'));
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['delete_id'])){
 if(!verify_csrf($_POST['csrf']??null)){header('Location:index.php?error=security');exit;}
 $id=(int)$_POST['delete_id'];
 if($id===(int)$_SESSION['user_id']){header('Location:index.php?error=self');exit;}
 $pdo->prepare("DELETE FROM users WHERE id=:id")->execute(['id'=>$id]);set_flash('User account deleted successfully.','success');header('Location:index.php');exit;
}
$sql="SELECT u.id,u.username,u.role,u.full_name,u.is_active,u.resident_id,u.created_at,r.purok, CONCAT_WS(' ',r.first_name,r.middle_name,r.last_name,r.suffix) AS resident_name FROM users u LEFT JOIN residents r ON r.id=u.resident_id WHERE 1=1";$params=[];
if($search!==''){$sql.=" AND (username LIKE :q OR full_name LIKE :q2)";$term="%$search%";$params=['q'=>$term,'q2'=>$term];}
if($role!=='all'&&in_array($role,['administrator','citizen'],true)){$sql.=" AND role=:role";$params['role']=$role;}
$sql.=" ORDER BY id DESC";$st=$pdo->prepare($sql);$st->execute($params);$rows=$st->fetchAll();
$basePath='../';$pageTitle='User Management';$pageHeading='User Management';$activePage='users';$moduleCss='users.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php';?><main class="content-container">
<?php if(($_GET['error']??'')==='self'):?><div class="alert error">You cannot delete the account currently being used.</div><?php endif;?>
<?php if(($_GET['error']??'')==='security'):?><div class="alert error">Security validation failed.</div><?php endif;?>
<div class="module-header"><div class="module-title"><h2>User Management</h2><p>Manage accounts, roles, passwords, and active status.</p></div><a class="primary-btn" href="create.php">＋ Create User</a></div>
<div class="toolbar"><form class="toolbar-left" method="get"><div class="search-box"><span>⌕</span><input name="search" value="<?=e($search)?>" placeholder="Search username or full name..."></div><select class="filter-select" name="role" onchange="this.form.submit()"><option value="all">All Roles</option><option value="administrator" <?=$role==='administrator'?'selected':''?>>Administrator</option><option value="citizen" <?=$role==='citizen'?'selected':''?>>Citizen</option></select><button class="secondary-btn" type="submit">Search</button></form></div>
<div class="table-card"><table class="data-table"><thead><tr><th>ID</th><th>Full Name</th><th>Username</th><th>Role</th><th>Linked Resident</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead><tbody>
<?php if(!$rows):?><tr><td class="table-empty" colspan="8">No user accounts found.</td></tr><?php else:foreach($rows as $row):?><tr>
<td><?=e($row['id'])?></td><td><strong><?=e($row['full_name'])?></strong></td><td><?=e($row['username'])?></td><td><span class="role-badge"><?=e(ucfirst($row['role']))?></span></td><td><?=e($row['resident_name'] ?: '—')?></td><td><span class="status-pill <?=e(userStatusClass((int)$row['is_active']))?>"><?=((int)$row['is_active'])?'Active':'Inactive'?></span></td><td><?=e(date('M d, Y',strtotime($row['created_at'])))?></td>
<td><div class="actions"><a class="icon-action view" href="view.php?id=<?=e($row['id'])?>" title="View">●</a><a class="icon-action edit" href="edit.php?id=<?=e($row['id'])?>" title="Edit">✎</a><a class="icon-action key" href="reset-password.php?id=<?=e($row['id'])?>" title="Reset Password">⌁</a><?php if((int)$row['id']!==(int)$_SESSION['user_id']):?><form method="post" onsubmit="return confirm('Delete this user account?');"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="delete_id" value="<?=e($row['id'])?>"><button class="icon-action delete" type="submit" title="Delete">×</button></form><?php endif;?></div></td>
</tr><?php endforeach;endif;?>
</tbody></table></div>
</main></div><?php require __DIR__.'/../includes/admin_footer.php';?>
