<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
$pdo=db();$search=trim((string)($_GET['search']??''));$status=trim((string)($_GET['status']??'all'));
require_once __DIR__.'/../includes/request_events.php';
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['workflow_action'])){
 if(!verify_csrf($_POST['csrf']??null)){set_flash('Security validation failed. Please try again.','error');header('Location:index.php');exit;}
 $id=(int)($_POST['request_id']??0);$action=(string)$_POST['workflow_action'];$remarks=trim((string)($_POST['remarks']??''));
 $st=$pdo->prepare('SELECT cr.*,u.id AS citizen_user_id FROM clearance_requests cr LEFT JOIN users u ON u.resident_id=cr.resident_id WHERE cr.id=:id LIMIT 1');$st->execute(['id'=>$id]);$req=$st->fetch();
 if(!$req){set_flash('Clearance request was not found.','error');header('Location:index.php');exit;}
 if(!in_array($action,['approve','reject','more_info'],true) || ($action!=='approve' && $remarks==='')){set_flash('Please provide a reason when rejecting or requesting information.','error');header('Location:index.php');exit;}
 $newStatus=['approve'=>'Approved','reject'=>'Rejected','more_info'=>'Additional Information Required'][$action];
 $st=$pdo->prepare('UPDATE clearance_requests SET status=:status,remarks=:remarks,processed_by=:processor WHERE id=:id');$st->execute(['status'=>$newStatus,'remarks'=>$remarks!==''?$remarks:null,'processor'=>admin_name(),'id'=>$id]);
 $eventName=['approve'=>'clearanceApproved','reject'=>'clearanceRejected','more_info'=>'clearanceInfoRequested'][$action];
 log_request_activity((int)($_SESSION['user_id']??0),$eventName,'Clearance request '.$id.' was '.$newStatus.'.','clearance',$id);
 notify_resident_accounts((int)$req['resident_id'],'Clearance request updated','Your clearance request '.request_reference('CL',$id).' is now '.$newStatus.'.'.($remarks!==''?' Note: '.$remarks:''));
 set_flash('Clearance request '.$newStatus.'.','success');header('Location:index.php');exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete_id'])){
 if(!verify_csrf($_POST['csrf']??null)){header('Location:index.php?error=security');exit;}
 $pdo->prepare("DELETE FROM clearance_requests WHERE id=:id")->execute(['id'=>(int)$_POST['delete_id']]);
 set_flash('Clearance request deleted successfully.','success');
 header('Location:index.php');exit;
}
$sql="SELECT * FROM clearance_requests WHERE 1=1";$params=[];
if($search!==''){$sql.=" AND (fullname LIKE :q OR clearance_type LIKE :q2 OR purpose LIKE :q3)";$term="%$search%";$params=['q'=>$term,'q2'=>$term,'q3'=>$term];}
if($status!==''&&strtolower($status)!=='all'){$sql.=" AND status=:status";$params['status']=$status;}
$sql.=" ORDER BY id DESC";$st=$pdo->prepare($sql);$st->execute($params);$rows=$st->fetchAll();
$basePath='../';$pageTitle='Clearance & Certificate Requests';$pageHeading='Clearance & Certificate Requests';$activePage='clearance';$moduleCss='clearance.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php'; ?><main class="content-container">
<div class="module-header"><div class="module-title"><h2>Clearance & Certificate Requests</h2><p>Review citizen submissions and process their requests.</p></div><button class="primary-btn" id="openDocumentChooser" type="button">＋ Add Request</button><div id="adminDocumentChooser" class="request-modal-backdrop" hidden><section class="request-modal" role="dialog" aria-modal="true" aria-labelledby="documentChooserTitle"><button class="request-modal-close" type="button" aria-label="Close">×</button><p class="eyebrow">BARANGAYCONNECT</p><h2 id="documentChooserTitle">Create New Request</h2><p>Choose what you need to submit.</p><div class="request-choice-grid"><a class="request-choice" href="add.php?category=clearance"><span>▧</span><strong>Barangay Clearance</strong><small>Request a clearance for an official purpose.</small></a><a class="request-choice" href="add.php?category=certificate"><span>▤</span><strong>Barangay Certificate</strong><small>Choose from available barangay certificates.</small></a></div></section></div><style>#adminDocumentChooser {
  position: fixed;
  inset: 0;
  z-index: 1000;
  display: grid;
  place-items: center;
  padding: 18px;
  background: rgba(7, 26, 65, .58);
}
#adminDocumentChooser[hidden] { display: none !important; }
#adminDocumentChooser .request-modal {
  position: relative;
  width: min(660px, 100%);
  max-height: min(90vh, 760px);
  overflow-y: auto;
  padding: 30px;
  border-radius: 18px;
  background: #fff;
  color: #17264b;
  box-shadow: 0 24px 70px rgba(0,0,0,.25);
}
#adminDocumentChooser .request-modal-close {
  position: absolute;
  top: 14px;
  right: 14px;
  display: grid;
  place-items: center;
  width: 38px;
  height: 38px;
  border: 0;
  border-radius: 50%;
  background: #edf2fa;
  color: #24385f;
  font-size: 25px;
  line-height: 1;
  cursor: pointer;
}
#adminDocumentChooser .request-modal .eyebrow { color: #215ac0; font-size: 11px; font-weight: 800; letter-spacing: 1.2px; }
#adminDocumentChooser .request-modal h2 { margin: 0 0 10px; color: #17264b; font-size: 25px; }
#adminDocumentChooser .request-modal > p { color: #526381; font-size: 13px; line-height: 1.6; }
#adminDocumentChooser .request-choice-grid { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 14px; margin: 22px 0; }
#adminDocumentChooser .request-choice {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 21px;
  border: 1px solid #d5e0f1;
  border-radius: 14px;
  background: #fff;
  color: #17264b;
  text-decoration: none;
  transition: border-color .18s, transform .18s, box-shadow .18s;
}
#adminDocumentChooser .request-choice:hover { border-color: #2563eb; transform: translateY(-2px); box-shadow: 0 10px 24px rgba(37,99,235,.12); }
#adminDocumentChooser .request-choice > span { color: #1d5fd0; font-size: 28px; }
#adminDocumentChooser .request-choice strong { color: #17264b; font-size: 15px; }
#adminDocumentChooser .request-choice small { color: #526381; font-size: 12px; line-height: 1.6; }
#adminDocumentChooser .request-modal-note { padding: 12px 14px; border: 1px solid #f3dfac; border-radius: 9px; background: #fff5dc; color: #754c00; font-size: 12px; }
@media(max-width:600px){#adminDocumentChooser .request-choice-grid{grid-template-columns:1fr}}</style><script>(()=>{const m=document.getElementById('adminDocumentChooser'),b=document.getElementById('openDocumentChooser'),c=m.querySelector('button');function open(){m.hidden=false;c.focus()}function close(){m.hidden=true;b.focus()}b.addEventListener('click',open);c.addEventListener('click',close);m.addEventListener('click',e=>{if(e.target===m)close()});document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!m.hidden)close()});if(new URLSearchParams(location.search).has('choose'))open()})();</script></div>
<div class="toolbar"><form class="toolbar-left" method="get"><div class="search-box"><span>⌕</span><input name="search" value="<?= e($search) ?>" placeholder="Search resident, clearance, purpose..."></div><select class="filter-select" name="status" onchange="this.form.submit()"><option value="all">All statuses</option><?php foreach(['Pending','Additional Information Required','Approved','Released','Rejected'] as $s):?><option value="<?= e($s) ?>" <?= $status===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach;?></select><button class="secondary-btn" type="submit">Search</button></form></div>
<div class="table-card"><table class="data-table"><thead><tr><th>Reference</th><th>Resident</th><th>Document Type</th><th>Purpose</th><th>Request Date</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php if(!$rows):?><tr><td class="table-empty" colspan="7">No clearance requests found.</td></tr>
<?php else:foreach($rows as $row):?><tr>
<td><strong><?=e(request_reference('CL',(int)$row['id']))?></strong><div class="table-subtext">#<?=e($row['id'])?></div></td><td><strong><?=e($row['fullname'])?></strong><div class="table-subtext"><?=e($row['purok'])?> · <?=e($row['contact'])?></div></td><td><?=e($row['clearance_type'])?></td><td><?=e($row['purpose'])?></td><td><?=e(date('M d, Y',strtotime($row['request_date'])))?></td>
<td><span class="status-pill <?=e(clearanceStatusClass($row['status']))?>"><?=e($row['status'])?></span></td>
<td><div class="actions"><a class="icon-action view" href="view.php?id=<?=e($row['id'])?>" title="View">●</a><?php if(in_array($row['status'],['Pending','Additional Information Required'],true)): ?><button class="icon-action edit" type="button" onclick="document.getElementById('workflow-<?=e($row['id'])?>').hidden=false" title="Process">✓</button><?php endif; ?><a class="icon-action edit" href="edit.php?id=<?=e($row['id'])?>" title="Edit">✎</a><?php if(in_array($row['status'],['Approved','Released'],true)):?><a class="icon-action print" target="_blank" href="print.php?id=<?=e($row['id'])?>" title="Print">▤</a><?php endif;?><form method="post" onsubmit="return confirm('Delete this clearance request?');"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="delete_id" value="<?=e($row['id'])?>"><button class="icon-action delete" title="Delete" type="submit">×</button></form></div></td>
</tr>
<?php if(in_array($row['status'],['Pending','Additional Information Required'],true)): ?><tr><td colspan="7"><form id="workflow-<?=e($row['id'])?>" class="clearance-workflow" method="post" hidden><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="request_id" value="<?=e($row['id'])?>"><label>Decision note (required for rejection or more information)<input name="remarks" maxlength="2000" placeholder="Reason or additional information needed"></label><div><button name="workflow_action" value="approve" class="primary-btn" type="submit">Approve</button><button name="workflow_action" value="more_info" class="secondary-btn" type="submit">Request Information</button><button name="workflow_action" value="reject" class="danger-btn" type="submit" onclick="return confirm('Reject this clearance request?')">Reject</button></div></form></td></tr><?php endif; ?>
<?php endforeach;endif;?>
</tbody></table></div>
<style>.clearance-workflow{display:flex;flex-wrap:wrap;gap:12px;align-items:end;padding:12px;background:#f5f8ff;border-radius:10px}.clearance-workflow[hidden]{display:none}.clearance-workflow label{flex:1;min-width:230px;color:#425173;font-size:12px}.clearance-workflow input{display:block;width:100%;margin-top:5px;padding:9px;border:1px solid #d7e0f1;border-radius:7px}.clearance-workflow>div{display:flex;gap:7px;flex-wrap:wrap}.danger-btn{background:#b42318;color:white;border:0;border-radius:8px;padding:10px 13px;cursor:pointer}</style></main></div><?php require __DIR__.'/../includes/admin_footer.php';?>
