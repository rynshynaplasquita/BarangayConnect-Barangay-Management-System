<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
require_once __DIR__.'/../includes/request_events.php';
$pdo=db();
$error='';
$residentId=(int)($_GET['resident_id']??$_POST['resident_id']??0);
$data=['username'=>'','full_name'=>'','role'=>'citizen','resident_id'=>$residentId];
$residents=$pdo->query("SELECT r.id,r.first_name,r.middle_name,r.last_name,r.suffix,r.purok FROM residents r ORDER BY r.last_name,r.first_name")->fetchAll();

function createResidentName(array $r): string {
    return trim(preg_replace('/\s+/',' ',($r['first_name']??'').' '.($r['middle_name']??'').' '.($r['last_name']??'').' '.($r['suffix']??'')));
}

if($residentId>0){
    $st=$pdo->prepare('SELECT id,first_name,middle_name,last_name,suffix FROM residents WHERE id=:id');$st->execute(['id'=>$residentId]);$linked=$st->fetch();
    if($linked && $data['full_name']==='')$data['full_name']=createResidentName($linked);
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verify_csrf($_POST['csrf']??null))$error='Security validation failed.';
    foreach(['username','full_name','role'] as $k)$data[$k]=trim((string)($_POST[$k]??$data[$k]));
    $data['resident_id']=(int)($_POST['resident_id']??0);$password=(string)($_POST['password']??'');
    if($data['username']===''||$data['full_name']===''||$password==='')$error='Username, full name, and password are required.';
    elseif(!preg_match('/^[A-Za-z0-9._-]{3,50}$/',$data['username']))$error='Username may contain letters, numbers, dot, underscore, and hyphen.';
    elseif(!in_array($data['role'],['administrator','citizen'],true))$error='Invalid role.';
    elseif($data['role']==='citizen' && $data['resident_id']<1)$error='Please select the resident who will use this citizen account.';
    elseif(strlen($password)<8)$error='Password must be at least 8 characters.';
    elseif($data['role']==='citizen' && $data['resident_id']>0){
        $check=$pdo->prepare('SELECT id FROM users WHERE resident_id=:resident_id AND role="citizen" LIMIT 1');$check->execute(['resident_id'=>$data['resident_id']]);
        if($check->fetch())$error='This resident already has a citizen account.';
    }
    if(!$error){
        try{
            $st=$pdo->prepare('INSERT INTO users(username,password_hash,role,full_name,resident_id,is_active) VALUES(:username,:password_hash,:role,:full_name,:resident_id,1)');
            $st->execute(['username'=>$data['username'],'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'role'=>$data['role'],'full_name'=>$data['full_name'],'resident_id'=>$data['role']==='citizen'?($data['resident_id']?:null):null]);
            log_request_activity((int)$_SESSION['user_id'],'accountCreated','Created '.$data['role'].' account #'.$pdo->lastInsertId());
            set_flash($data['role']==='citizen'?'Citizen account created successfully.':'User account created successfully.','success');
            header('Location:index.php');exit;
        }catch(Throwable $e){$error='Unable to create user. The username may already exist.';}
    }
}
$basePath='../';$pageTitle='Create User';$pageHeading='Create User';$activePage='users';$moduleCss='users.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php';?><main class="content-container"><a class="back-link" href="index.php">← Back to User Management</a>
<?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<form class="form-card" method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<section class="form-section"><h3>Account Information</h3><div class="form-grid">
<div class="form-group full"><label>Account Type *</label><select name="role" id="accountRole"><option value="citizen" <?=$data['role']==='citizen'?'selected':''?>>Citizen</option><option value="administrator" <?=$data['role']==='administrator'?'selected':''?>>Administrator</option></select></div>
<div class="form-group full" id="residentField"><label>Resident *</label><select name="resident_id" id="residentSelect"><option value="">Select resident to link</option><?php foreach($residents as $r):?><option value="<?=e($r['id'])?>" data-name="<?=e(createResidentName($r))?>" <?=$data['resident_id']==(int)$r['id']?'selected':''?>><?=e(createResidentName($r))?> — <?=e($r['purok'])?></option><?php endforeach;?></select><span class="form-help">Citizen accounts are linked to a resident record, like the old system's resident account flow.</span></div>
<div class="form-group"><label>Full Name *</label><input id="fullName" name="full_name" value="<?=e($data['full_name'])?>" required></div>
<div class="form-group"><label>Username *</label><input autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" name="username" value="<?=e($data['username'])?>" required></div>
<div class="form-group"><label>Password *</label><input autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" type="password" name="password" minlength="8" required><span class="form-help">Use at least 8 characters.</span></div>
</div></section>
<div class="form-actions"><a class="secondary-btn" href="index.php">Cancel</a><button class="primary-btn" type="submit">Create User</button></div>
</form></main></div>
<script>
const role=document.getElementById('accountRole'),field=document.getElementById('residentField'),select=document.getElementById('residentSelect'),full=document.getElementById('fullName');
function syncCitizenFields(){const citizen=role.value==='citizen';field.hidden=!citizen;select.required=citizen;if(citizen&&select.value){const o=select.options[select.selectedIndex];if(o?.dataset.name)full.value=o.dataset.name;}}
role.addEventListener('change',syncCitizenFields);select.addEventListener('change',syncCitizenFields);syncCitizenFields();
</script><?php require __DIR__.'/../includes/admin_footer.php';?>
