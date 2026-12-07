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
$error = '';
$communityResidents = [];
if (!empty($user['resident_id'])) {
    $st = $pdo->prepare('SELECT * FROM residents WHERE id=:id LIMIT 1');
    $st->execute(['id'=>(int)$user['resident_id']]);
    $resident = $st->fetch() ?: null;
}
try {
    $communityResidents = $pdo->query("SELECT id,first_name,middle_name,last_name,suffix,purok FROM residents WHERE id <> ".(int)($resident['id']??0)." ORDER BY last_name,first_name")->fetchAll();
} catch (Throwable $e) { error_log('Resident options: '.$e->getMessage()); }

$editId=(int)($_GET['edit']??0);
$edit=null;
if($editId){
 $q=$pdo->prepare("SELECT * FROM citizen_blotter_requests WHERE id=? AND user_id=? AND resident_id=? AND status='Additional Information Required' AND official_blotter_id IS NULL");
 $q->execute([$editId,$user['id'],$resident['id']??0]); $edit=$q->fetch();
 if(!$edit){set_flash('This request cannot be updated.','error');header('Location: my-requests.php?type=blotter');exit;}
}
function bc_person_name($v){return preg_replace('/[^\p{L}\p{N}]+/u','',function_exists('mb_strtolower')?mb_strtolower(trim((string)$v),'UTF-8'):strtolower(trim((string)$v)));}
$selfNames=$resident?array_map('bc_person_name',[implode(' ',array_filter([$resident['first_name'],$resident['middle_name'],$resident['last_name'],$resident['suffix']])), $resident['first_name'].' '.$resident['last_name'], $user['full_name']??'']):[];
$incidentTypes = ['Noise Disturbance','Physical Injury / Physical Assault','Threats or Harassment','Theft / Lost Property','Property Damage','Neighbor Dispute','Domestic Dispute','Public Disturbance','Trespassing','Animal-Related Complaint','Road / Parking Dispute','Other'];
$peopleInput = $_POST['people'] ?? [[
    'residency'=>'', 'identity'=>'known', 'resident_id'=>'', 'name'=>'',
    'contact'=>'', 'address'=>'', 'email'=>'', 'notes'=>''
]];
if (!is_array($peopleInput) || !$peopleInput) $peopleInput = [['residency'=>'','identity'=>'known','resident_id'=>'','name'=>'','contact'=>'','address'=>'','email'=>'','notes'=>'']];
if($edit && $_SERVER['REQUEST_METHOD']!=='POST'){
 foreach(['incident_date','incident_time','incident_location','description'] as $k) $_POST[$k]=$edit[$k];
 $_POST['incident_type']=in_array($edit['incident_type'],$incidentTypes,true)?$edit['incident_type']:'Other';
 $_POST['incident_type_other']=$_POST['incident_type']==='Other'?$edit['incident_type']:'';
 $q=$pdo->prepare('SELECT residency,identity_status AS identity,resident_id,person_name AS name,contact,address,email,identity_notes AS notes FROM citizen_blotter_people WHERE request_id=?');$q->execute([$editId]);$peopleInput=$q->fetchAll()?:$peopleInput;
}
$tokenKey = 'blotter_submission_token'.($editId?'_'.$editId:'');
if (empty($_SESSION[$tokenKey])) $_SESSION[$tokenKey] = bin2hex(random_bytes(32));
$submissionToken = $_SESSION[$tokenKey];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Your security token expired. Refresh the page and try again.';
    } elseif (!$resident) {
        $error = 'Your account is not linked to a resident record. Contact the administrator.';
    } else {
        $type = trim((string)($_POST['incident_type'] ?? ''));
        $otherType = trim((string)($_POST['incident_type_other'] ?? ''));
        if ($type === 'Other') $type = $otherType;
        $date = trim((string)($_POST['incident_date'] ?? ''));
        $time = trim((string)($_POST['incident_time'] ?? ''));
        $location = trim((string)($_POST['incident_location'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $token = (string)($_POST['submission_token'] ?? '');
        try {
            if (!hash_equals($submissionToken, $token)) {
                // A completed POST token is never accepted again.
                $error = 'This report has already been submitted or the form expired. Open a new report form.';
            } elseif (!in_array($_POST['incident_type'] ?? '', $incidentTypes, true) || $type === '' || $date === '' || $location === '' || $description === '') {
                $error = 'Please complete all required incident fields.';
            } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4)) || $date > date('Y-m-d')) {
                $error = 'Enter a valid incident date that is not in the future.';
            } elseif (strlen($location)>255 || strlen($description)>10000 || count($peopleInput)>20) {
                $error = 'Please check the field lengths. You may add up to 20 people involved.';
            } else {
                $cleanPeople = []; $seenIds=[]; $seenNames=[];
                foreach ($peopleInput as $person) {
                    if (!is_array($person)) continue;
                    $p = [
                        'residency'=>trim((string)($person['residency']??'')),
                        'identity'=>trim((string)($person['identity']??'known')),
                        'resident_id'=>(int)($person['resident_id']??0),
                        'name'=>trim((string)($person['name']??'')),
                        'contact'=>trim((string)($person['contact']??'')),
                        'address'=>trim((string)($person['address']??'')),
                        'email'=>trim((string)($person['email']??'')),
                        'notes'=>trim((string)($person['notes']??''))
                    ];
                    if ($p['resident_id']===(int)$resident['id']) throw new RuntimeException('Invalid person involved: You cannot add yourself as a person involved because you are already the complainant.');
                    if ($p['residency']==='' && $p['identity']==='known' && $p['name']==='' && $p['resident_id']===0) continue;
                    if (!in_array($p['residency'],['yes','no','unsure'],true) || !in_array($p['identity'],['known','partial','unknown'],true)) throw new RuntimeException('Please complete the identity and residency choices for each person involved.');
                    if ($p['residency']==='yes' && $p['identity']==='known' && $p['resident_id']<1) throw new RuntimeException('Select each known Barangay Agbanga resident from the list.');
                    if ($p['residency']!=='yes' && $p['identity']==='known' && $p['name']==='') throw new RuntimeException('Enter the name of each known non-resident, or choose a different identity option.');
                    if ($p['email']!=='' && !filter_var($p['email'],FILTER_VALIDATE_EMAIL)) throw new RuntimeException('One of the email addresses is invalid.');
                    if (strlen($p['name'])>255 || strlen($p['contact'])>30 || strlen($p['address'])>255 || strlen($p['email'])>120 || strlen($p['notes'])>2000) throw new RuntimeException('One or more person details are too long.');
                    if ($p['residency']==='yes' && $p['identity']==='known') {
                        $lookup=$pdo->prepare('SELECT id,first_name,middle_name,last_name,suffix,purok,email,contact FROM residents WHERE id=:id LIMIT 1');
                        $lookup->execute(['id'=>$p['resident_id']]); $rr=$lookup->fetch();
                        if (!$rr) throw new RuntimeException('A selected resident could not be found. Please reload the form.');
                        $p['name']=trim(implode(' ',array_filter([$rr['first_name'],$rr['middle_name'],$rr['last_name'],$rr['suffix']])));
                        $p['address']=$p['address'] ?: ('Purok '.$rr['purok'].', Barangay Agbanga');
                        $p['contact']=$p['contact'] ?: (string)$rr['contact'];
                        $p['email']=$p['email'] ?: (string)$rr['email'];
                    } else { $p['resident_id']=0; }
                    $nameKey=bc_person_name($p['name']);
                    if(!$p['resident_id'] && $nameKey!=='' && in_array($nameKey,$selfNames,true)) throw new RuntimeException('Invalid person involved: You cannot add yourself as a person involved because you are already the complainant.');
                    if(($p['resident_id'] && isset($seenIds[$p['resident_id']])) || ($nameKey!=='' && isset($seenNames[$nameKey]))) throw new RuntimeException('The same person cannot be added twice.');
                    if($p['resident_id']) $seenIds[$p['resident_id']]=true;
                    if($nameKey!=='') $seenNames[$nameKey]=true;
                    $cleanPeople[]=$p;
                }
                if (!$cleanPeople) throw new RuntimeException('Add at least one person involved, or select “I do not know the person’s identity.”');
                $pdo->beginTransaction();
                // Database uniqueness is the final protection against browser back/refresh double posts.
                $dupe=$pdo->prepare('SELECT id FROM citizen_blotter_requests WHERE submission_token=:token LIMIT 1');
                $dupe->execute(['token'=>$token]);
                if ($dupe->fetch()) {
                    $pdo->rollBack();
                    unset($_SESSION[$tokenKey]);
                    header('Location: my-requests.php?type=blotter'); exit;
                }
                $summary=[];
                foreach ($cleanPeople as $p) $summary[] = ($p['name'] ?: 'Unidentified person').' ['.($p['residency']==='yes'?'Agbanga resident':($p['residency']==='no'?'Non-resident':'Residency unknown')).']';
                if($edit){
                    $q=$pdo->prepare("SELECT * FROM citizen_blotter_requests WHERE id=? AND user_id=? AND status='Additional Information Required' AND official_blotter_id IS NULL FOR UPDATE");$q->execute([$editId,$user['id']]);$old=$q->fetch();if(!$old)throw new RuntimeException('This request is no longer editable.');
                    $q=$pdo->prepare('SELECT * FROM citizen_blotter_people WHERE request_id=?');$q->execute([$editId]);
                    $pdo->prepare('INSERT INTO blotter_revision_history(request_id,snapshot) VALUES(?,?)')->execute([$editId,json_encode(['request'=>$old,'people'=>$q->fetchAll()],JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE)]);
                    $pdo->prepare("UPDATE citizen_blotter_requests SET incident_type=?,incident_date=?,incident_time=?,incident_location=?,persons_involved=?,description=?,status='Submitted',processed_at=NULL WHERE id=?")->execute([$type,$date,$time?:null,$location,implode("\n",$summary),$description,$editId]);
                    $pdo->prepare('DELETE FROM citizen_blotter_people WHERE request_id=?')->execute([$editId]);$requestId=$editId;
                } else {
                $ins=$pdo->prepare("INSERT INTO citizen_blotter_requests (resident_id,user_id,incident_type,incident_date,incident_time,incident_location,persons_involved,description,status,submission_token) VALUES (:rid,:uid,:type,:date,:time,:location,:people,:description,'Submitted',:token)");
                $ins->execute(['rid'=>(int)$resident['id'],'uid'=>(int)$user['id'],'type'=>$type,'date'=>$date,'time'=>$time!==''?$time:null,'location'=>$location,'people'=>implode("\n",$summary),'description'=>$description,'token'=>$token]);
                $requestId=(int)$pdo->lastInsertId(); }
                $personIns=$pdo->prepare("INSERT INTO citizen_blotter_people (request_id,resident_id,residency,identity_status,person_name,contact,address,email,identity_notes) VALUES (:request_id,:resident_id,:residency,:identity,:name,:contact,:address,:email,:notes)");
                foreach ($cleanPeople as $p) $personIns->execute([
                    'request_id'=>$requestId,'resident_id'=>$p['resident_id']?:null,'residency'=>$p['residency'],'identity'=>$p['identity'],
                    'name'=>$p['name']?:null,'contact'=>$p['contact']?:null,'address'=>$p['address']?:null,'email'=>$p['email']?:null,'notes'=>$p['notes']?:null
                ]);
                if(!$edit) notify_admins('New blotter request','A citizen submitted '.request_reference('BL',$requestId).'.');
                if($edit) notify_admins('Blotter request resubmitted','Updated information for BL-'.date('Y',strtotime($edit['created_at'])).'-'.str_pad((string)$editId,6,'0',STR_PAD_LEFT).'.');
                log_request_activity((int)$user['id'],$edit?'blotterResubmitted':'blotterSubmitted','A citizen submitted a blotter report.','blotter',$requestId);
                $pdo->commit();
                unset($_SESSION[$tokenKey]);
                set_flash('Your incident report was submitted successfully. Reference: '.request_reference('BL',$requestId),'success');
                header('Location: my-requests.php?type=blotter'); exit;
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Blotter request submit: '.$e->getMessage());
            $error = $e instanceof RuntimeException ? $e->getMessage() : 'The report could not be saved. Please run the included database adjustment script and try again.';
        }
    }
}
$fullName=$resident?trim(implode(' ',array_filter([$resident['first_name'],$resident['middle_name'],$resident['last_name'],$resident['suffix']]))):'';
require_once __DIR__.'/../includes/citizen_shell.php';
citizenHeader('Request Blotter','requests',[],'../');
?>
<main class="admin-content citizen-content">
<div class="module-back"><a href="my-requests.php" aria-label="Back to my requests">←</a><div><h2>Submit Incident Report</h2><p>Provide accurate incident details for barangay personnel to review.</p></div></div>
<div class="citizen-alert"><strong>Important:</strong> This is a request for review, not yet an official blotter record. Do not use this portal for emergencies.</div>
<?php if($error):?><div class="form-alert" role="alert"><?=e($error)?></div><?php endif;?>
<?php if(!$resident):?><div class="citizen-alert">Your account is not linked to a resident profile. Contact the administrator.</div><?php else:?>
<?php if($edit):?><div class="citizen-alert"><strong>Additional information required:</strong> <?=e($edit['remarks'])?></div><?php endif;?>
<form method="post" class="record-form citizen-form" id="citizenBlotterForm" autocomplete="on">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<input type="hidden" name="submission_token" value="<?=e($submissionToken)?>">
<section class="form-section"><div class="section-title"><span>01</span><div><h3>Complainant Information</h3><p>Your registered resident details are filled in automatically.</p></div></div>
<div class="form-grid">
<label><span>Complainant Name</span><input value="<?=e($fullName)?>" readonly></label>
<label><span>Contact Number</span><input value="<?=e((string)$resident['contact'])?>" readonly></label>
<label><span>Purok</span><input value="<?=e((string)$resident['purok'])?>" readonly></label>
</div></section>
<section class="form-section"><div class="section-title"><span>02</span><div><h3>People Involved</h3><p>Add everyone involved. You may submit even if you do not know a person's complete identity.</p></div></div>
<div id="peopleContainer">
<?php foreach($peopleInput as $i=>$p): if(!is_array($p)) continue;?>
<div class="person-card" data-person-card>
<div class="person-card-heading"><strong>Person <span data-person-number><?=($i+1)?></span></strong><button type="button" class="remove-person" data-remove-person <?=count($peopleInput)<=1?'disabled':''?>>Remove</button></div>
<div class="form-grid">
<label><span>Is this person a Barangay Agbanga resident? *</span><select name="people[<?=$i?>][residency]" data-residency required><option value="">Select</option><option value="yes" <?=($p['residency']??'')==='yes'?'selected':''?>>Yes</option><option value="no" <?=($p['residency']??'')==='no'?'selected':''?>>No</option><option value="unsure" <?=($p['residency']??'')==='unsure'?'selected':''?>>Not sure</option></select></label>
<label><span>Do you know this person's identity? *</span><select name="people[<?=$i?>][identity]" data-identity required><option value="known" <?=($p['identity']??'known')==='known'?'selected':''?>>Yes, I know the name</option><option value="partial" <?=($p['identity']??'')==='partial'?'selected':''?>>I only know some details</option><option value="unknown" <?=($p['identity']??'')==='unknown'?'selected':''?>>I do not know</option></select></label>
<label class="full" data-resident-wrap <?=($p['residency']??'')==='yes'&&($p['identity']??'known')==='known'?'':'hidden'?>><span>Filter by purok</span><select data-purok-filter><option value="">All puroks</option><?php foreach(array_unique(array_column($communityResidents,'purok')) as $filterPurok): if(trim((string)$filterPurok)==='') continue; ?><option value="<?=e($filterPurok)?>"><?=e($filterPurok)?></option><?php endforeach;?></select><span>Select resident *</span><select name="people[<?=$i?>][resident_id]" data-resident><option value="">Choose a resident</option><?php foreach($communityResidents as $cr):$n=trim(implode(' ',array_filter([$cr['first_name'],$cr['middle_name'],$cr['last_name'],$cr['suffix']])));?><option data-purok="<?=e($cr['purok'])?>" value="<?=e($cr['id'])?>" <?=((string)($p['resident_id']??'')===(string)$cr['id'])?'selected':''?>><?=e($n)?> — <?=e($cr['purok'])?></option><?php endforeach;?></select></label>
<div class="full" data-manual-wrap <?=((($p['residency']??'')!=='yes'&&($p['residency']??'')!=='') || ($p['identity']??'known')!=='known')?'':'hidden'?>><div class="form-grid">
<label><span>Name (if known) *</span><input name="people[<?=$i?>][name]" data-name maxlength="255" value="<?=e($p['name']??'')?>"></label>
<label><span>Contact (optional)</span><input name="people[<?=$i?>][contact]" maxlength="30" value="<?=e($p['contact']??'')?>"></label>
<label class="full"><span>Address / Location (optional)</span><input name="people[<?=$i?>][address]" maxlength="255" value="<?=e($p['address']??'')?>"></label>
<label class="full"><span>Email (optional)</span><input type="email" name="people[<?=$i?>][email]" maxlength="120" value="<?=e($p['email']??'')?>"></label>
</div></div>
<label class="full"><span>Other details (optional)</span><textarea name="people[<?=$i?>][notes]" rows="2" maxlength="2000" placeholder="Nickname, appearance, known location, or other helpful details."><?=e($p['notes']??'')?></textarea></label>
<div class="citizen-alert full" data-person-help hidden>You can continue without a name, email, or address. Barangay personnel will assess the available information.</div>
</div></div>
<?php endforeach;?>
</div>
<button type="button" class="secondary-btn" id="addPerson">+ Add Another Person</button>
</section>
<section class="form-section"><div class="section-title"><span>03</span><div><h3>Incident Details</h3><p>Provide accurate information about what happened.</p></div></div>
<div class="form-grid">
<label><span>Incident Type *</span><select name="incident_type" id="incident_type" required><option value="">Select incident type</option><?php foreach($incidentTypes as $t):?><option value="<?=e($t)?>" <?=($_POST['incident_type']??'')===$t?'selected':''?>><?=e($t)?></option><?php endforeach;?></select></label>
<label id="otherIncidentGroup" <?=($_POST['incident_type']??'')==='Other'?'':'hidden'?>><span>Specify Incident Type *</span><input name="incident_type_other" id="incident_type_other" value="<?=e($_POST['incident_type_other']??'')?>"></label>
<label><span>Incident Date *</span><input type="date" name="incident_date" max="<?=e(date('Y-m-d'))?>" required value="<?=e($_POST['incident_date']??date('Y-m-d'))?>"></label>
<label><span>Incident Time</span><input type="time" name="incident_time" value="<?=e($_POST['incident_time']??'')?>"></label>
<label class="full"><span>Specific Incident Place *</span><input name="incident_location" maxlength="255" required value="<?=e($_POST['incident_location']??'')?>" placeholder="Street, purok, or nearby landmark"></label>
<label class="full"><span>Description of What Happened *</span><textarea name="description" rows="5" maxlength="10000" required><?=e($_POST['description']??'')?></textarea></label>
</div></section>
<div class="form-actions"><a class="cancel-button" href="my-requests.php">Cancel</a><button class="add-button" type="submit" id="submitReport"><?=$edit?'Resubmit Information':'Submit Report'?></button></div>
</form>
<?php endif;?>
</main>
<template id="personTemplate">
<div class="person-card" data-person-card>
<div class="person-card-heading"><strong>Person <span data-person-number></span></strong><button type="button" class="remove-person" data-remove-person>Remove</button></div>
<div class="form-grid">
<label><span>Is this person a Barangay Agbanga resident? *</span><select data-field="residency" required><option value="">Select</option><option value="yes">Yes</option><option value="no">No</option><option value="unsure">Not sure</option></select></label>
<label><span>Do you know this person's identity? *</span><select data-field="identity" required><option value="known">Yes, I know the name</option><option value="partial">I only know some details</option><option value="unknown">I do not know</option></select></label>
<label class="full" data-resident-wrap hidden><span>Filter by purok</span><select data-purok-filter><option value="">All puroks</option><?php foreach(array_unique(array_column($communityResidents,'purok')) as $filterPurok): if(trim((string)$filterPurok)==='') continue; ?><option value="<?=e($filterPurok)?>"><?=e($filterPurok)?></option><?php endforeach;?></select><span>Select resident *</span><select data-field="resident_id"><option value="">Choose a resident</option><?php foreach($communityResidents as $cr):$n=trim(implode(' ',array_filter([$cr['first_name'],$cr['middle_name'],$cr['last_name'],$cr['suffix']])));?><option data-purok="<?=e($cr['purok'])?>" value="<?=e($cr['id'])?>"><?=e($n)?> — <?=e($cr['purok'])?></option><?php endforeach;?></select></label>
<div class="full" data-manual-wrap hidden><div class="form-grid"><label><span>Name (if known) *</span><input data-field="name" maxlength="255"></label><label><span>Contact (optional)</span><input data-field="contact" maxlength="30"></label><label class="full"><span>Address (optional)</span><input data-field="address" maxlength="255"></label><label class="full"><span>Email (optional)</span><input data-field="email" type="email" maxlength="120"></label></div></div>
<label class="full"><span>Other details (optional)</span><textarea data-field="notes" rows="2" maxlength="2000"></textarea></label>
<div class="citizen-alert full" data-person-help hidden>You can continue without a name, email, or address. Barangay personnel will assess the available information.</div>
</div></div>
</template>
<style>
.person-card{border:1px solid #dce5f3;border-radius:13px;padding:18px;margin:0 0 14px;background:#fbfcff}.person-card-heading{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;color:#18315f}.remove-person{border:1px solid #f0c9c9;background:#fff5f5;color:#a52a2a;border-radius:7px;padding:7px 11px;cursor:pointer}.remove-person:disabled{opacity:.4;cursor:not-allowed}#addPerson{margin-top:4px}
</style>
<script>
(() => {
 const container=document.getElementById('peopleContainer'), tpl=document.getElementById('personTemplate'), add=document.getElementById('addPerson'), form=document.getElementById('citizenBlotterForm');
 if(!container||!tpl||!add||!form)return;
 function renumber(){
  [...container.querySelectorAll('[data-person-card]')].forEach((card,i)=>{
   card.querySelector('[data-person-number]').textContent=i+1;
   card.querySelector('[data-remove-person]').disabled=container.querySelectorAll('[data-person-card]').length===1;
   card.querySelectorAll('input,select,textarea').forEach(el=>{if(el.dataset.field)el.name=`people[${i}][${el.dataset.field}]`;else if(el.name.startsWith('people['))el.name=el.name.replace(/^people\[\d+\]/,`people[${i}]`);});
  });
 }
 function sync(card){
  const residency=card.querySelector('[data-residency],select[data-field="residency"]');
  const identity=card.querySelector('[data-identity],select[data-field="identity"]');
  const local=residency?.value==='yes', known=identity?.value==='known';
  const rw=card.querySelector('[data-resident-wrap]'), mw=card.querySelector('[data-manual-wrap]');
  if(rw)rw.hidden=!(local&&known); if(mw)mw.hidden=!(!!residency?.value&&(!local||!known));
  const rs=card.querySelector('[data-resident]')||card.querySelector('[data-field="resident_id"]');
  const ni=card.querySelector('[data-name]')||card.querySelector('[data-field="name"]');
  const pf=card.querySelector('[data-purok-filter]'); if(pf)pf.disabled=!(local&&known);
  if(rs){rs.required=local&&known;rs.disabled=!(local&&known);} if(ni)ni.required=!!residency?.value&&!local&&known; if(mw)mw.querySelectorAll('input,textarea').forEach(el=>el.disabled=mw.hidden);
  const help=card.querySelector('[data-person-help]');if(help)help.hidden=known;
 }
 container.addEventListener('change',e=>{if(e.target.matches('[data-purok-filter]')){const rs=e.target.closest('[data-person-card]').querySelector('[data-resident],[data-field="resident_id"]');for(const opt of rs.options){const hide=!!opt.value&&!!e.target.value&&opt.dataset.purok!==e.target.value;opt.hidden=hide;opt.disabled=hide;}if(rs.selectedOptions[0]?.disabled)rs.value='';} if(e.target.matches('[data-residency],[data-identity],[data-field="residency"],[data-field="identity"]'))sync(e.target.closest('[data-person-card]'));});
 container.addEventListener('click',e=>{const b=e.target.closest('[data-remove-person]');if(b&&!b.disabled){b.closest('[data-person-card]').remove();renumber();}});
 add.addEventListener('click',()=>{if(container.querySelectorAll('[data-person-card]').length>=20){alert('You can add up to 20 people.');return;}const node=tpl.content.cloneNode(true);container.appendChild(node);renumber();sync(container.lastElementChild);});
 container.querySelectorAll('[data-person-card]').forEach(sync);renumber();
 const incident=document.getElementById('incident_type'),other=document.getElementById('otherIncidentGroup'),otherInput=document.getElementById('incident_type_other');
 function syncOther(){if(other)other.hidden=incident.value!=='Other';if(otherInput)otherInput.required=incident.value==='Other';}
 incident?.addEventListener('change',syncOther);syncOther();
 form.addEventListener('submit',e=>{const own=<?=json_encode($selfNames,JSON_HEX_TAG|JSON_HEX_AMP)?>, ids=new Set(),names=new Set();const norm=v=>v.trim().toLowerCase().replace(/[^\p{L}\p{N}]+/gu,'');for(const c of container.querySelectorAll('[data-person-card]')){const r=c.querySelector('[data-resident],[data-field="resident_id"]'), n=c.querySelector('[data-name],[data-field="name"]');const id=r&&!r.closest('[hidden]')?r.value:'', name=n&&!n.closest('[hidden]')?norm(n.value):'';if(name&&own.includes(name)){e.preventDefault();alert('Invalid person involved: You cannot add yourself as a person involved because you are already the complainant.');return;}if((id&&ids.has(id))||(name&&names.has(name))){e.preventDefault();alert('The same person cannot be added twice.');return;}if(id)ids.add(id);if(name)names.add(name);}const b=document.getElementById('submitReport');if(b){b.disabled=true;b.textContent='Submitting…';}});
})();
</script>
<?php citizenFooter(); ?>
