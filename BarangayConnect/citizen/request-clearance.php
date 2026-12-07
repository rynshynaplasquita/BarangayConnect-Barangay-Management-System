<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/portal_session.php'; bc_session('citizen');
require_once __DIR__ . '/../includes/auth.php';
requireCitizen();
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/request_events.php';
$pdo = db();
$user = currentUser();
$resident = null;
if ($user['resident_id']) {
    $st = $pdo->prepare('SELECT * FROM residents WHERE id=:id');
    $st->execute(['id'=>$user['resident_id']]);
    $resident = $st->fetch();
}
$error=''; $success='';
$category = (($_GET['category'] ?? $_POST['request_category'] ?? 'clearance') === 'certificate') ? 'certificate' : 'clearance';
require_once __DIR__.'/../includes/document_types.php';
$allowedTypes = bc_document_types($category);
if ($_SERVER['REQUEST_METHOD']==='POST' && $resident) {
    if (!verify_csrf($_POST['csrf']??null)) {
        $error='Security token expired. Please try again.';
    } else {
        $type=bc_resolve_document($category,$_POST);
        $purpose=trim((string)($_POST['purpose']??''));
        $requestDate=trim((string)($_POST['request_date']??date('Y-m-d')));
        if($type===''||$purpose==='') {
            $error='Please select a valid '.($category === 'certificate' ? 'certificate' : 'clearance').' type and enter the purpose.';
        } else {
            try {
                $fullname=trim(preg_replace('/\s+/',' ',$resident['first_name'].' '.($resident['middle_name']??'').' '.$resident['last_name'].' '.($resident['suffix']??'')));
                $st=$pdo->prepare("INSERT INTO clearance_requests(resident_id,fullname,purok,contact,clearance_type,purpose,request_date,status) VALUES(:resident_id,:fullname,:purok,:contact,:type,:purpose,:request_date,'Pending')");
                $st->execute(['resident_id'=>$resident['id'],'fullname'=>$fullname,'purok'=>$resident['purok'],'contact'=>$resident['contact'],'type'=>$type,'purpose'=>$purpose,'request_date'=>$requestDate]);
                $requestId=(int)$pdo->lastInsertId();
                log_request_activity((int)$user['id'],$category.'Submitted','A citizen submitted a '.$category.' request.',$category,$requestId);
                notify_admins('New document request','A citizen submitted a '.$category.' request '.request_reference('CL',$requestId));
                set_flash('Your '.($category === 'certificate' ? 'certificate' : 'clearance').' request has been submitted successfully. Reference: '.request_reference('CL',$requestId),'success'); header('Location: my-requests.php?type=clearance'); exit;
            } catch(Throwable $e) { $error='Unable to submit your request. Please try again.'; }
        }
    }
}
$csrf=csrf_token();
require_once __DIR__.'/../includes/citizen_shell.php';
citizenHeader($category === 'certificate' ? 'Request Certificate' : 'Request Clearance','request',['css/clearance.css'],'../');
$residentName = $resident ? trim(preg_replace('/\s+/',' ',$resident['first_name'].' '.($resident['middle_name']??'').' '.$resident['last_name'].' '.($resident['suffix']??''))) : '';
?>
<main class="admin-content citizen-content">
<div class="module-back"><a href="dashboard.php">←</a><div><h2><?= $category === 'certificate' ? 'Request Barangay Certificate' : 'Request Barangay Clearance' ?></h2><p>Submit your barangay document request.</p></div></div>
<?php if($error): ?><div class="form-alert"><?=e($error)?></div><?php endif; ?>

<?php if(!$resident): ?>
<div class="citizen-alert">No resident profile is linked to this account. Contact the administrator to link your account.</div>
<?php else: ?>
<form method="POST" class="record-form citizen-form"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="request_category" value="<?=e($category)?>">
<section class="form-section"><div class="section-title"><span>01</span><div><h3>Resident Information</h3><p>Your linked resident details are used for this request.</p></div></div><div class="details-grid">
<?=detailItem('Full Name',$residentName,true)?><?=detailItem('Purok',$resident['purok'])?><?=detailItem('Contact',$resident['contact'])?>
</div></section>
<section class="form-section"><div class="section-title"><span>02</span><div><h3><?= $category === 'certificate' ? 'Certificate Details' : 'Clearance Details' ?></h3><p>Choose the document and explain why you need it.</p></div></div><div class="form-grid">
<label><span><?= $category === 'certificate' ? 'Certificate Type *' : 'Clearance Type *' ?></span><select name="clearance_type" required><option value="">Select <?= $category === 'certificate' ? 'certificate' : 'clearance' ?></option><?php foreach ($allowedTypes as $option): ?><option value="<?=e($option)?>" <?=($_POST['clearance_type'] ?? '') === $option ? 'selected' : ''?>><?=e($option)?></option><?php endforeach; ?></select></label>
<label id="otherDocument" hidden><span>Specify document *</span><input name="other_document" maxlength="75" value="<?=e($_POST['other_document']??'')?>"></label>
<label><span>Purpose *</span><input name="purpose" required placeholder="Employment, school, business, etc."></label>
<label><span>Request Date *</span><input type="date" name="request_date" value="<?=e(date('Y-m-d'))?>" required></label>
</div></section>
<div class="form-actions"><a class="cancel-button" href="dashboard.php">Cancel</a><button class="add-button" type="submit">Submit Request</button></div></form>
<?php endif; ?>
</main>
<?php function detailItem($label,$value,$full=false){return '<div class="detail-box'.($full?' full':'').'"><span>'.e($label).'</span><strong>'.e($value?:'Not provided').'</strong></div>';} bc_other_script();citizenFooter(); ?>
