<?php
declare(strict_types=1);
require_once __DIR__.'/common.php';
require_once __DIR__.'/manual_schedule.php';
require_once __DIR__.'/../includes/request_events.php';
$pdo = db();
$caseMode=$caseMode??false; $returnPage=$caseMode?'cases.php':'requests.php';
date_default_timezone_set('Asia/Manila');

function bc_mail_feedback(array $mail): string {
    $prefix=$mail['failed'] ? ($mail['sent']?'Schedule email partially sent.':'Schedule email not sent.') : 'Schedule email sent.';
    return $prefix.' SMTP accepted '.$mail['sent'].' of '.$mail['total'].' recipient addresses. '.implode(' | ',$mail['errors']);
}
function bc_human_date(?string $value): string {
    return $value ? date('F j, Y g:i A', strtotime($value)) : 'Not scheduled';
}
function bc_notify_blotter_parties(PDO $pdo, array $req, array $people, string $subject, string $decision, string $when, string $remarks = '', string $resendRole = ''): array {
    if($decision==='Retry') $displayDecision=$req['status']; else $displayDecision=$decision;
    $reference = request_reference('BL', (int)$req['id']);
    $body = "Barangay Agbanga - Blotter Request Notice\n\nReference: {$reference}\nStatus: {$displayDecision}\nMediation schedule: {$when}\n";
    if ($remarks !== '') $body .= "\nRemarks: {$remarks}\n";
    $body .= "\nPlease arrive on time at the Barangay Agbanga office. If you cannot attend, contact the barangay office as soon as possible. This notice is not a finding of fault.\n\nBarangay Agbanga";
    $bisayaStatus = $displayDecision === 'Mediation Rescheduled' ? 'Giusab ang iskedyul sa husay' : 'Naeskedyul na ang husay';
    $body .= "\n\n--- BISAYA / CEBUANO ---\n\nPahibalo sa Barangay Agbanga bahin sa husay\nNumero sa reperensiya: {$reference}\nKahimtang: {$bisayaStatus}\nPetsa ug oras sa husay: {$when} (oras sa Pilipinas)\n";
    if ($remarks !== '') $body .= "\nPahimangno sa administrador (orihinal nga mensahe): {$remarks}\n";
    $body .= "\nPalihog pag-abot sa tukmang oras sa opisina sa Barangay Agbanga. Kung dili ka makatambong, palihog pahibalo dayon sa opisina sa barangay. Kini nga pahibalo wala magpasabot nga adunay napamatud-ang sala.\n\nBarangay Agbanga";
    if(!$people) $people=[['email'=>($req['involved_email']??'') ?: ($req['persons_involved_email']??''), 'resident_id'=>$req['involved_resident_id']??null]];
    $recipients = []; $missingRoles=[]; $round=(int)($req['hearing_round']??0)+1; if($decision==='Retry') $round=(int)$req['hearing_round'];
    $lookup=$pdo->prepare('SELECT email FROM residents WHERE id=?');
    $lookup->execute([$req['resident_id']]);
    $complainantEmail=trim((string)$lookup->fetchColumn());
    if(filter_var($complainantEmail,FILTER_VALIDATE_EMAIL)) $recipients[strtolower($complainantEmail)]='Complainant'; else $missingRoles[]='Complainant';
    foreach ($people as $i => $person) {
        $email=trim((string)($person['email']??''));
        if(!empty($person['resident_id'])) {
            $lookup->execute([$person['resident_id']]);
            $registered=trim((string)$lookup->fetchColumn());
            // Registered residents must receive notices at their own registered address.
            $email=$registered;
        }
        $label='Person involved #'.($i+1);
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)) { $missingRoles[]=$label.' (missing or invalid email)'; continue; }
        $key=strtolower($email);
        if(isset($recipients[$key])) { $missingRoles[]=$label.' (shared email; verify a separate address)'; continue; }
        $recipients[$key]='Person involved';
    }
    $missing=count($missingRoles);
    $sent = 0; $failed = $missing; $errors=$missing?['Recipient needs attention: '.implode(', ',$missingRoles).'.']:[];
    $log=$pdo->prepare('INSERT INTO blotter_email_log(request_id,hearing_round,recipient,recipient_role,result) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE recipient_role=VALUES(recipient_role),result=VALUES(result),updated_at=CURRENT_TIMESTAMP');
    if(!$missing) $pdo->prepare("DELETE FROM blotter_email_log WHERE request_id=? AND hearing_round=? AND recipient='(missing or invalid)'")->execute([$req['id'],$round]);
    if($missing) $log->execute([$req['id'],$round,'(missing or invalid)','Unreachable recipients','Missing email']);
    foreach ($recipients as $email => $role) {
        if ($role === 'Complainant') {
            $intro = "Dear Complainant,\n\nYour complaint has been accepted for official recording. The barangay has scheduled a mediation meeting to hear your concerns and help both parties seek an amicable resolution. Please bring any relevant documents.\n\nSa nagreklamo: Ang imong reklamo gidawat na alang sa opisyal nga pagrekord. Ang barangay nagtakda og husay aron madungog ang imong reklamo ug matabangan ang duha ka partido nga magkasinabot. Palihog pagdala sa mga dokumentong may kalabotan sa reklamo.";
            $roleSubject = 'Complainant - ';
        } elseif ($role === 'Person involved') {
            $intro = "Dear Person Involved,\n\nA complaint has been filed with Barangay Agbanga in which you are identified as a person involved. You are requested to attend mediation to hear the concerns and present your side. This notice does not establish guilt or liability.\n\nSa tawo nga nalambigit: Adunay reklamo nga gisumite sa Barangay Agbanga diin ikaw giila nga usa sa mga nalambigit. Gihangyo ka nga motambong sa husay aron madungog ang reklamo ug makapahayag ka sa imong bahin. Kini nga pahibalo wala magpasabot nga napamatud-an nga ikaw adunay sala.";
            $roleSubject = 'Person Involved - ';
        } else {
            $intro = "Dear recipients,\n\nThis address is registered for both parties. Please contact the barangay office to confirm your individual notices.\n\nKini nga email nakarehistro sa duha ka partido. Palihog pakigkontak sa opisina sa barangay aron makumpirma ang tagsa-tagsa ninyong pahibalo.";
            $roleSubject = '';
        }
        $personalBody = $intro."\n\n".($role==='Complainant' ? $body : str_replace(["\nRemarks: {$remarks}\n", "\nPahimangno sa administrador (orihinal nga mensahe): {$remarks}\n"],"\n",$body));
        $old=$pdo->prepare('SELECT result FROM blotter_email_log WHERE request_id=? AND hearing_round=? AND recipient=?');$old->execute([$req['id'],$round,$email]);
         $previous=$old->fetchColumn();
        if($resendRole!=='' && $role!==$resendRole){ if($previous==='Sent') $sent++; else $failed++; continue; }
        if($previous==='Sent' && $resendRole===''){ $log->execute([$req['id'],$round,$email,$role,'Sent']); $sent++; continue; }
        $ok=bc_send_email($email, $roleSubject.$subject.' '.$reference, $personalBody); $log->execute([$req['id'],$round,$email,$role,$ok?'Sent':'Failed']); if($ok)$sent++;else { $failed++; $errors[]=$role.': '.bc_mail_error(); }
    }
    return ['sent'=>$sent, 'failed'=>$failed, 'total'=>count($recipients)+$missing,'errors'=>array_unique($errors)];
}

function bc_lock_schedule(PDO $pdo): void {
 $q=$pdo->query("SELECT GET_LOCK('agbanganew_mediation_schedule',10)");if((int)$q->fetchColumn()!==1)throw new RuntimeException('Scheduling is busy. Please try again.');
}
function bc_check_schedule(PDO $pdo,string $date,int $id): void {
 $stamp=strtotime($date); if(!$stamp || $stamp<=time() || !in_array(date('H:i:s',$stamp),['08:00:00','09:00:00','10:00:00','11:00:00','13:00:00','14:00:00','15:00:00','16:00:00'],true)) throw new RuntimeException('Choose an available one-hour mediation slot.');
 $q=$pdo->prepare("SELECT id FROM citizen_blotter_requests WHERE id<>? AND hearing_date>DATE_SUB(?, INTERVAL 1 HOUR) AND hearing_date<DATE_ADD(?, INTERVAL 1 HOUR) AND status IN ('Mediation Scheduled','Mediation Rescheduled') LIMIT 1");$date=date('Y-m-d H:i:00',strtotime($date));$q->execute([$id,$date,$date]);if($q->fetchColumn())throw new RuntimeException('This mediation date and time is already booked. Choose another time.');
 manual_check_conflict($pdo,$date);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST'  && isset($_POST['request_action'])) {
    if (!verify_csrf($_POST['csrf'] ?? null)) { set_flash('Security validation failed. Please try again.','error'); header('Location: '.$returnPage); exit; }
    $id = (int)($_POST['request_id'] ?? 0);
    $action = (string)$_POST['request_action'];
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    try {
        if ($action === 'review' && !$caseMode) {
            $hearingInput = trim((string)($_POST['hearing_date'] ?? ''));
            $hearingDate = $hearingInput !== '' ? str_replace('T',' ',$hearingInput).(strlen($hearingInput)===16?':00':'') : '';
            if (!in_array($_POST['decision'] ?? '', ['approve','reject','more_info'], true)) throw new RuntimeException('Choose a valid review decision.');
            $decision = (string)$_POST['decision'];
            if($decision!=='approve') $hearingDate='';
            if ($decision === 'approve' && ($hearingDate === '' || strtotime($hearingDate) <= time())) throw new RuntimeException('Choose a future date and time for the first Mediation.');
            if ($decision !== 'approve' && $remarks === '') throw new RuntimeException('Remarks are required when rejecting or requesting more information.');
            bc_lock_schedule($pdo); $pdo->beginTransaction();
            $st=$pdo->prepare("SELECT b.*,r.first_name,r.middle_name,r.last_name,r.suffix,r.purok,r.contact,r.email AS complainant_email,u.id AS citizen_user_id FROM citizen_blotter_requests b JOIN residents r ON r.id=b.resident_id JOIN users u ON u.id=b.user_id WHERE b.id=:id FOR UPDATE");
            $st->execute(['id'=>$id]); $req=$st->fetch();
            if (!$req) throw new RuntimeException('Blotter request not found.');
            if (!empty($req['official_blotter_id']) || $req['status']!=='Submitted') throw new RuntimeException('This request has already been reviewed.');
            $peopleSt=$pdo->prepare('SELECT * FROM citizen_blotter_people WHERE request_id=:id ORDER BY id'); $peopleSt->execute(['id'=>$id]); $people=$peopleSt->fetchAll();
            if ($decision === 'approve') {
                bc_check_schedule($pdo,$hearingDate,$id);
                $names=[]; foreach($people as $p) $names[]=$p['person_name'] ?: 'Unidentified person';
                $peopleText=$names ? implode('; ',$names) : (string)($req['persons_involved'] ?: 'Not identified');
                $complainant=trim(implode(' ',array_filter([$req['first_name'],$req['middle_name'],$req['last_name'],$req['suffix']])));
                $ins=$pdo->prepare("INSERT INTO blotter_records(record_type,incident_location,complainant,complainant_contact,complainant_purok,complainant_address,respondent,respondent_contact,respondent_address,incident_type,incident_date,incident_time,incident_place,incident_description,action_taken,officer_assigned,status) VALUES('Citizen Report',:loc,:complainant,:contact,:purok,:complainant_address,:people,:respondent_contact,:respondent_address,:type,:date,:time,:place,:description,:action,:officer,'Mediation Scheduled')");
                $ins->execute(['loc'=>function_exists('mb_substr')?mb_substr($req['incident_location'],0,120):substr($req['incident_location'],0,120),'complainant'=>$complainant,'contact'=>$req['contact'],'purok'=>$req['purok'],'complainant_address'=>$req['purok'].', Barangay Agbanga','respondent_contact'=>count($people)===1?($people[0]['contact']??null):null,'respondent_address'=>count($people)===1?($people[0]['address']??null):null,'people'=>function_exists('mb_substr')?mb_substr($peopleText,0,255):substr($peopleText,0,255),'type'=>$req['incident_type'],'date'=>$req['incident_date'],'time'=>$req['incident_time'],'place'=>$req['incident_location'],'description'=>$req['description'],'action'=>$remarks ?: 'Accepted from citizen-submitted report.','officer'=>admin_name()]);
                $officialId=(int)$pdo->lastInsertId();
                $up=$pdo->prepare("UPDATE citizen_blotter_requests SET status='Mediation Scheduled',remarks=:remarks,processed_by=:processor,processed_at=NOW(),official_blotter_id=:official,hearing_date=:hearing,hearing_round=1,hearing_status='Scheduled',email_delivery_status='Sending',email_delivery_at=NULL WHERE id=:id");
                $up->execute(['remarks'=>$remarks ?: 'Your report was accepted for official recording.','processor'=>admin_name(),'official'=>$officialId,'hearing'=>$hearingDate,'id'=>$id]);
                $pdo->prepare("INSERT INTO blotter_hearing_history(request_id,hearing_round,hearing_date,hearing_status,notes) VALUES(:id,1,:date,'Scheduled',:notes)")->execute(['id'=>$id,'date'=>$hearingDate,'notes'=>$remarks ?: null]);
                $newStatus='Mediation Scheduled';
            } else {
                $newStatus=$decision==='reject'?'Rejected':'Additional Information Required';
                $up=$pdo->prepare('UPDATE citizen_blotter_requests SET status=:status,remarks=:remarks,processed_by=:processor,processed_at=NOW() WHERE id=:id');
                $up->execute(['status'=>$newStatus,'remarks'=>$remarks,'processor'=>admin_name(),'id'=>$id]);
            }
            notify_user((int)$req['citizen_user_id'],'Blotter request '.$newStatus,'Your report '.('BL-'.date('Y',strtotime($req['created_at'])).'-'.str_pad((string)$id,6,'0',STR_PAD_LEFT)).' status is '.$newStatus.'. '.($decision==='approve'?bc_human_date($hearingDate):$remarks));
            log_request_activity((int)($_SESSION['user_id']??0),'blotterStatusChanged','Citizen blotter request '.$id.' was '.$newStatus.'.','blotter',$id);
            if($decision==='approve') foreach($people as $p) if(!empty($p['resident_id']) && (int)$p['resident_id']!==(int)$req['resident_id']) notify_resident_accounts((int)$p['resident_id'],'Mediation notice','Please contact the barangay office regarding mediation on '.bc_human_date($hearingDate).'.');
            $pdo->commit();
            if ($decision === 'approve') {
                $mail=bc_notify_blotter_parties($pdo,$req,$people,'Mediation Schedule Notice','Mediation Scheduled',bc_human_date($hearingDate),$remarks);
                $mailStatus=$mail['sent']>0 ? ($mail['failed']>0?'Partially sent':'Sent') : 'Not sent';
                $pdo->prepare('UPDATE citizen_blotter_requests SET email_delivery_status=:s,email_delivery_at=IF(:sent>0,NOW(),NULL) WHERE id=:id')->execute(['s'=>$mailStatus,'sent'=>$mail['sent'],'id'=>$id]);
                set_flash('Request approved and official record created. Mediation scheduled for '.bc_human_date($hearingDate).'. '.bc_mail_feedback($mail),$mail['failed']?'info':'success');
            } else {
                $body="Your blotter request ".('BL-'.date('Y',strtotime($req['created_at'])).'-'.str_pad((string)$id,6,'0',STR_PAD_LEFT))." was reviewed.\nStatus: {$newStatus}\nDate: ".date('F j, Y g:i A')."\nRemarks: {$remarks}";
                $body .= "\n\n--- BISAYA / CEBUANO ---\nNasusi na ang imong reklamo.\nNumero sa reperensiya: ".('BL-'.date('Y',strtotime($req['created_at'])).'-'.str_pad((string)$id,6,'0',STR_PAD_LEFT))."\nKahimtang: ".($newStatus==='Rejected'?'Wala madawat ang reklamo':'Kinahanglan pa og dugang impormasyon')."\nPahimangno sa administrador (orihinal): {$remarks}";
                $email=trim((string)($req['complainant_email']??'')); $sent=$email!==''?bc_send_email($email,'Barangay Agbanga - Blotter request update',$body):false;
                set_flash('Request status updated to '.$newStatus.'. '.($sent?'Complainant email accepted by SMTP.':'Complainant email was not sent; verify SMTP settings and registered email.'),'success');
            }
        } elseif ($action === 'hearing_result' && $caseMode) {
            $complainantAttended=(string)($_POST['complainant_attended']??'');
            $peopleAttended=(string)($_POST['people_attended']??'');
            $nextInput=trim((string)($_POST['next_hearing_date']??''));
            $notes=trim((string)($_POST['hearing_notes']??''));
            if (!in_array($complainantAttended,['yes','no'],true) || !in_array($peopleAttended,['all','some','none'],true)) throw new RuntimeException('Record attendance for both sides.');
            $bothAttended=$complainantAttended==='yes' && $peopleAttended==='all';
             $outcome=(string)($_POST['outcome']??'');
            if(!in_array($outcome,['Ongoing','Settled','Referred','Closed','Mediation Rescheduled'],true)) throw new RuntimeException('Choose an outcome.');
            if(!$bothAttended && $outcome==='Settled') throw new RuntimeException('Record a verified settlement separately.');
            if(in_array($outcome,['Settled','Referred','Closed'],true) && $notes==='') throw new RuntimeException('Outcome notes are required.');
            $reschedule=$outcome==='Mediation Rescheduled';
            if ($reschedule) {
                $nextDate=$nextInput!==''?str_replace('T',' ',$nextInput).(strlen($nextInput)===16?':00':''):'';
                if ($nextDate==='' || strtotime($nextDate)<=time()) throw new RuntimeException('Set a future date for the next Mediation.');
            }
            bc_lock_schedule($pdo); $pdo->beginTransaction();
            $st=$pdo->prepare("SELECT b.*,r.email AS complainant_email,u.id AS citizen_user_id FROM citizen_blotter_requests b JOIN residents r ON r.id=b.resident_id JOIN users u ON u.id=b.user_id WHERE b.id=:id FOR UPDATE"); $st->execute(['id'=>$id]); $req=$st->fetch();
            if (!$req || !in_array($req['status'],['Mediation Scheduled','Mediation Rescheduled'],true)) throw new RuntimeException('This request does not have an active Mediation schedule.');
            $peopleSt=$pdo->prepare('SELECT * FROM citizen_blotter_people WHERE request_id=:id ORDER BY id');$peopleSt->execute(['id'=>$id]);$people=$peopleSt->fetchAll();
            $round=(int)($req['hearing_round']??1);
            if(strtotime($req['hearing_date'])>time()) throw new RuntimeException('Attendance can only be recorded after the scheduled time.');
            if (!$reschedule) {
                $pdo->prepare("UPDATE citizen_blotter_requests SET status=:outcome,hearing_status='Completed',hearing_notes=:notes,complainant_attended=:ca,people_attendance=:pa WHERE id=:id")->execute(['outcome'=>$outcome,'ca'=>$complainantAttended==='yes'?1:0,'pa'=>$peopleAttended,'notes'=>$notes,'id'=>$id]);
                $pdo->prepare("UPDATE blotter_hearing_history SET hearing_status='Completed',complainant_attended=:ca,people_attendance=:pa,notes=:notes WHERE request_id=:id AND hearing_round=:round")->execute(['ca'=>$complainantAttended==='yes'?1:0,'pa'=>$peopleAttended,'notes'=>$notes,'id'=>$id,'round'=>$round]);
                $finalStatus=$outcome; $scheduleText='The scheduled Mediation was completed. No further hearing date is currently scheduled.';
            } else {
                bc_check_schedule($pdo,$nextDate,$id);
                $pdo->prepare("UPDATE citizen_blotter_requests SET status='Mediation Rescheduled',hearing_status='Rescheduled',hearing_date=:date,hearing_round=:round,hearing_notes=:notes,complainant_attended=:ca,people_attendance=:pa,email_delivery_status='Sending',email_delivery_at=NULL WHERE id=:id")->execute(['date'=>$nextDate,'round'=>$round+1,'notes'=>$notes,'ca'=>$complainantAttended==='yes'?1:0,'pa'=>$peopleAttended,'id'=>$id]);
                $pdo->prepare("UPDATE blotter_hearing_history SET hearing_status='Rescheduled',complainant_attended=:ca,people_attendance=:pa,notes=:notes WHERE request_id=:id AND hearing_round=:round")->execute(['ca'=>$complainantAttended==='yes'?1:0,'pa'=>$peopleAttended,'notes'=>$notes,'id'=>$id,'round'=>$round]);
                $pdo->prepare("INSERT INTO blotter_hearing_history(request_id,hearing_round,hearing_date,hearing_status,notes) VALUES(:id,:round,:date,'Scheduled',:notes)")->execute(['id'=>$id,'round'=>$round+1,'date'=>$nextDate,'notes'=>'Additional hearing scheduled by administrator.']);
                $finalStatus='Mediation Rescheduled'; $scheduleText=bc_human_date($nextDate);
            }
            $pdo->prepare('UPDATE blotter_records SET status=:s,action_taken=:n WHERE id=:id')->execute(['s'=>$finalStatus,'n'=>$notes,'id'=>$req['official_blotter_id']]);
            notify_user((int)$req['citizen_user_id'],'Mediation update - '.$finalStatus,'Your report '.('BL-'.date('Y',strtotime($req['created_at'])).'-'.str_pad((string)$id,6,'0',STR_PAD_LEFT)).' status: '.$finalStatus.'. '.$scheduleText);
            if($reschedule) foreach($people as $p) if(!empty($p['resident_id']) && (int)$p['resident_id']!==(int)$req['resident_id']) notify_resident_accounts((int)$p['resident_id'],'Mediation rescheduled','Please contact the barangay office regarding mediation on '.bc_human_date($nextDate).'.');
            log_request_activity((int)$_SESSION['user_id'],'mediationAttendance','Attendance recorded; status: '.$finalStatus,'blotter',$id);
            $pdo->commit();
            if ($reschedule) {
                $mail=bc_notify_blotter_parties($pdo,$req,$people,'Rescheduled Mediation Notice',$finalStatus,bc_human_date($nextDate),$notes);
                $mailStatus=$mail['sent']>0?($mail['failed']>0?'Partially sent':'Sent'):'Not sent';
                $pdo->prepare('UPDATE citizen_blotter_requests SET email_delivery_status=:s,email_delivery_at=IF(:sent>0,NOW(),NULL) WHERE id=:id')->execute(['s'=>$mailStatus,'sent'=>$mail['sent'],'id'=>$id]);
                set_flash('Attendance saved. New Mediation date: '.bc_human_date($nextDate).'. '.bc_mail_feedback($mail),$mail['failed']?'info':'success');
            } else set_flash('Attendance saved. Case outcome updated.','success');
        } elseif($action==='correct_person_email' && $caseMode) {
            $email=trim((string)($_POST['person_email']??''));
            $personId=(int)($_POST['person_id']??0);
            if(($_POST['verified_email']??'')!=='1' || strlen($email)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Verify and enter a valid recipient email.');
            bc_lock_schedule($pdo); $pdo->beginTransaction();
            $st=$pdo->prepare("SELECT p.id FROM citizen_blotter_people p JOIN citizen_blotter_requests b ON b.id=p.request_id WHERE p.id=? AND p.request_id=? AND p.resident_id IS NULL AND b.official_blotter_id IS NOT NULL AND b.status IN ('Mediation Scheduled','Mediation Rescheduled') FOR UPDATE");
            $st->execute([$personId,$id]); if(!$st->fetchColumn()) throw new RuntimeException('Recipient cannot be edited for this case.');
            $pdo->prepare('UPDATE citizen_blotter_people SET email=? WHERE id=? AND request_id=?')->execute([$email,$personId,$id]);
            log_request_activity((int)$_SESSION['user_id'],'blotterRecipientCorrected','Verified recipient email corrected; person ID '.$personId,'blotter',$id);
            $pdo->commit(); set_flash('Recipient email saved. Open the case and retry unsent emails.','success');
        } elseif($action==='retry' || ($caseMode && in_array($action,['resend_complainant','resend_people'],true))) {
            $resendRole=$action==='resend_complainant'?'Complainant':($action==='resend_people'?'Person involved':'');
            if($resendRole!=='' && ($_POST['confirm_resend']??'')!=='1') throw new RuntimeException('Confirm that you want to resend the notice.');
            bc_lock_schedule($pdo);
            $st=$pdo->prepare('SELECT b.*,r.email AS complainant_email FROM citizen_blotter_requests b JOIN residents r ON r.id=b.resident_id WHERE b.id=? AND b.official_blotter_id IS NOT NULL');$st->execute([$id]);$req=$st->fetch();if(!$req || !in_array($req['status'],['Mediation Scheduled','Mediation Rescheduled'],true))throw new RuntimeException('No active schedule.');
            $st=$pdo->prepare('SELECT * FROM citizen_blotter_people WHERE request_id=?');$st->execute([$id]);$mail=bc_notify_blotter_parties($pdo,$req,$st->fetchAll(),'Mediation Schedule Notice','Retry',bc_human_date($req['hearing_date']), (string)(($req['hearing_notes']??'') ?: ($req['remarks']??'')), $resendRole);
            $pdo->prepare('UPDATE citizen_blotter_requests SET email_delivery_status=?,email_delivery_at=IF(? > 0,NOW(),NULL) WHERE id=?')->execute([$mail['sent']?($mail['failed']?'Partially sent':'Sent'):'Not sent',$mail['sent'],$id]);set_flash(bc_mail_feedback($mail),$mail['failed']?'info':'success');
        } elseif($caseMode && $action==='outcome') {
            $outcome=$_POST['outcome']??''; if(!in_array($outcome,['Settled','Referred','Closed','Mediation Rescheduled'],true)||$remarks==='')throw new RuntimeException('Choose an outcome and enter notes.');
            bc_lock_schedule($pdo); $pdo->beginTransaction();$st=$pdo->prepare('SELECT b.*,r.email AS complainant_email FROM citizen_blotter_requests b JOIN residents r ON r.id=b.resident_id WHERE b.id=? FOR UPDATE');$st->execute([$id]);$req=$st->fetch();if(!$req||!$req['official_blotter_id']||!in_array($req['status'],['Ongoing','Mediation Completed'],true))throw new RuntimeException('Case is not ongoing.');
            if($outcome==='Mediation Rescheduled'){ $date=str_replace('T',' ', $_POST['next_hearing_date']??'');if(strtotime($date)<=time())throw new RuntimeException('Choose a future schedule.');bc_check_schedule($pdo,$date,$id);$pdo->prepare("UPDATE citizen_blotter_requests SET hearing_date=?,hearing_round=hearing_round+1,hearing_status='Scheduled',email_delivery_status='Sending',email_delivery_at=NULL,complainant_attended=NULL,people_attendance=NULL WHERE id=?")->execute([$date,$id]);$pdo->prepare("INSERT INTO blotter_hearing_history(request_id,hearing_round,hearing_date,notes) VALUES(?,?,?,?)")->execute([$id,$req['hearing_round']+1,$date,$remarks]);}
            $pdo->prepare('UPDATE citizen_blotter_requests SET status=?,hearing_notes=? WHERE id=?')->execute([$outcome,$remarks,$id]);$pdo->prepare('UPDATE blotter_records SET status=?,action_taken=? WHERE id=?')->execute([$outcome,$remarks,$req['official_blotter_id']]);notify_user((int)$req['user_id'],'Blotter request '.$outcome,'Your report '.('BL-'.date('Y',strtotime($req['created_at'])).'-'.str_pad((string)$id,6,'0',STR_PAD_LEFT)).' status is '.$outcome.($outcome==='Mediation Rescheduled'?' - '.bc_human_date($date):' - '.$remarks));log_request_activity((int)$_SESSION['user_id'],'blotterOutcome','Case outcome: '.$outcome,'blotter',$id);
            if($outcome==='Mediation Rescheduled'){ $ps=$pdo->prepare('SELECT resident_id FROM citizen_blotter_people WHERE request_id=?');$ps->execute([$id]);foreach($ps->fetchAll() as $person) if(!empty($person['resident_id'])) notify_resident_accounts((int)$person['resident_id'],'Mediation rescheduled','Please contact the barangay office regarding mediation on '.bc_human_date($date).'.'); }
            $pdo->commit();
            if($outcome==='Mediation Rescheduled'){ $st=$pdo->prepare('SELECT * FROM citizen_blotter_people WHERE request_id=?');$st->execute([$id]);$mail=bc_notify_blotter_parties($pdo,$req,$st->fetchAll(),'Mediation Schedule Notice',$outcome,bc_human_date($date));$pdo->prepare('UPDATE citizen_blotter_requests SET email_delivery_status=?,email_delivery_at=IF(? > 0,NOW(),NULL) WHERE id=?')->execute([$mail['sent']?($mail['failed']?'Partially sent':'Sent'):'Not sent',$mail['sent'],$id]);set_flash('Case updated. '.bc_mail_feedback($mail),$mail['failed']?'info':'success');}else set_flash('Case updated.');
        } else {
            throw new RuntimeException('Invalid request action.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Blotter request processing: '.$e->getMessage());
        set_flash($e instanceof RuntimeException ? $e->getMessage() : 'Could not update this request. Confirm that the latest database adjustment SQL has been run.','error');
    }
    $pdo->query("SELECT RELEASE_LOCK('agbanganew_mediation_schedule')");
    header('Location: '.$returnPage); exit;
}

$filter=trim((string)($_GET['status']??'all'));
$completed=$caseMode && (($_GET['group']??'')==='closed');
$sql="SELECT b.*,r.first_name,r.middle_name,r.last_name,r.suffix,r.purok,r.contact,r.email AS complainant_email, (SELECT br.action_taken FROM blotter_records br WHERE br.id=b.official_blotter_id) AS official_action_taken FROM citizen_blotter_requests b JOIN residents r ON r.id=b.resident_id";
$params=[];
$sql.=$caseMode?" WHERE b.official_blotter_id IS NOT NULL AND b.status ".($completed?'IN':'NOT IN')." ('Settled','Referred','Closed')":" WHERE b.official_blotter_id IS NULL AND b.status IN ('Submitted','Additional Information Required','Rejected')";
if($caseMode && isset($_GET['record'])){$sql.=' AND b.official_blotter_id=:record';$params['record']=(int)$_GET['record'];}
if($filter!=='all'){$sql.=' AND b.status=:status';$params['status']=$filter;}
$sql.=' ORDER BY (b.official_blotter_id IS NULL AND b.status IN (\'Submitted\',\'Additional Information Required\')) DESC,b.id DESC';$st=$pdo->prepare($sql);$st->execute($params);$rows=$st->fetchAll();
$personQuery=$pdo->prepare('SELECT p.*, CASE WHEN p.resident_id IS NOT NULL THEN r.email ELSE p.email END AS notice_email FROM citizen_blotter_people p LEFT JOIN residents r ON r.id=p.resident_id WHERE p.request_id=:id ORDER BY p.id');
$historyQuery=$pdo->prepare('SELECT * FROM blotter_hearing_history WHERE request_id=:id ORDER BY hearing_round DESC');
$basePath='../';$pageTitle=$pageHeading=$caseMode?'Case Management':'Blotter Requests';$activePage='blotter';$moduleCss='blotter.css';
require __DIR__.'/../includes/admin_header.php';require __DIR__.'/../includes/admin_sidebar.php';
?>
<div class="admin-main"><?php require __DIR__.'/../includes/admin_topbar.php'; ?>
<main class="content-container blotter-requests-page">
  <header class="module-header"><div class="module-title"><h2><?= $caseMode?'Official Case Management':'Blotter Requests' ?></h2><p><?= $caseMode?'Manage hearing attendance and outcomes.':'Review new complaints and track submitted requests. Manage accepted cases in Blotter Records.' ?></p></div><a class="secondary-btn" href="index.php">Official Blotter Records</a></header>
  <?php if($caseMode): ?><nav class="br-tabs"><a class="br-secondary" href="cases.php">Active cases</a> <a class="br-secondary" href="cases.php?group=closed">Completed cases</a></nav><?php endif; ?><div class="toolbar"><form class="toolbar-left" method="get"><?php if($completed):?><input type="hidden" name="group" value="closed"><?php endif;?><?php if($caseMode && isset($_GET['record'])):?><input type="hidden" name="record" value="<?=e((int)$_GET['record'])?>"><?php endif;?><label for="status-filter" style="font-size:12px;font-weight:700">Status</label><select class="filter-select" id="status-filter" name="status" onchange="this.form.submit()"><option value="all">All statuses</option><?php foreach($caseMode?($completed?['Settled','Referred','Closed']:['Mediation Scheduled','Mediation Rescheduled','Ongoing']):['Submitted','Additional Information Required','Rejected'] as $v):?><option value="<?=e($v)?>" <?=$filter===$v?'selected':''?>><?=e($v)?></option><?php endforeach;?></select><button class="secondary-btn" type="submit">Filter</button></form><span class="br-count"><?=count($rows)?> <?= $caseMode ? (count($rows)===1?'case':'cases') : (count($rows)===1?'request':'requests') ?></span></div>
  <?php if(!$rows): ?><section class="br-empty">No blotter requests found.</section><?php else: ?>
  <section class="br-list">
  <?php foreach($rows as $r): $id=(int)$r['id'];$name=trim(implode(' ',array_filter([$r['first_name'],$r['middle_name'],$r['last_name'],$r['suffix']])));$personQuery->execute(['id'=>$id]);$persons=$personQuery->fetchAll();$historyQuery->execute(['id'=>$id]);$history=$historyQuery->fetchAll(); ?>
    <article class="br-card" id="request-<?=e(request_reference('BL',$id))?>">
      <div class="br-card-head"><div><div class="br-ref"><?=e(request_reference('BL',$id))?></div><h3><?=e($name)?></h3><p><?=e($r['purok'])?> · Submitted <?=e(date('M d, Y',strtotime($r['created_at'])))?></p></div><div class="br-badges"><span class="br-status <?=e(blotterStatusClass($r['status']))?>"><?=e($r['status'])?></span></div></div>
      <div class="br-summary"><div><small>Incident</small><strong><?=e($r['incident_type'])?></strong></div><div><small>Incident date</small><strong><?=e(date('M d, Y',strtotime($r['incident_date'])))?></strong></div><div><small>People involved</small><strong><?=count($persons) ?: 'Not listed'?></strong></div><div><small>Mediation schedule</small><strong><?=e(bc_human_date($r['hearing_date']??null))?></strong></div></div>
      <details class="br-details"><summary><?= $caseMode ? 'Manage case' : 'Review details / decision' ?></summary><div class="br-detail-body">
        <section><h4>Incident description</h4><p><?=nl2br(e($r['description']))?></p><p><b>Location:</b> <?=e($r['incident_location'])?></p><p><b>Complainant email:</b> <?=e($r['complainant_email']?:'Not registered')?></p></section>
        <section><h4>People involved</h4><?php if($persons):foreach($persons as $p): ?><div class="br-person"><b><?=e($p['person_name']?:'Unidentified person')?></b><span><?=e(ucfirst((string)$p['residency']))?> resident · <?=e(ucfirst((string)$p['identity_status']))?> identity</span><span>Contact: <?=e($p['contact']?:'Not provided')?> · Email: <?=e($p['notice_email']?:'Not provided')?></span><span>Address: <?=e($p['address']?:'Not provided')?></span><?php if($caseMode && in_array($r['status'],['Mediation Scheduled','Mediation Rescheduled'],true)): ?><?php if(!empty($p['resident_id'])): ?><span>To correct this email, update the verified resident's email in <a href="../residents.php">Residents</a>, then retry the notice.</span><?php else: ?><form method="post" class="br-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="request_id" value="<?=$id?>"><input type="hidden" name="person_id" value="<?=e($p['id'])?>"><label>Verified recipient email<input type="email" name="person_email" maxlength="120" required value="<?=e($p['notice_email']??'')?>"></label><label><input type="checkbox" name="verified_email" value="1" required> I verified that this email belongs to this person.</label><button class="br-secondary" name="request_action" value="correct_person_email">Save recipient email</button></form><?php endif; ?><?php endif; ?><?php if($p['identity_notes']): ?><span>Other details: <?=e($p['identity_notes'])?></span><?php endif; ?></div><?php endforeach; else: ?><p><?=e($r['persons_involved']?:'No details provided')?></p><?php endif; ?></section>
        <section><h4>Review information</h4><?php if($caseMode): ?><p><b>Action Taken:</b> <?=nl2br(e($r['official_action_taken']?:'No action recorded'))?></p><?php endif; ?><p><b>Remarks:</b> <?=nl2br(e($r['remarks']?:'No remarks yet'))?></p><p><b>Processed:</b> <?=e(bc_human_date($r['processed_at']??null))?></p><p><b>Official record:</b> <?=!empty($r['official_blotter_id'])?'#'.e($r['official_blotter_id']):'Not created'?></p><p><b>Notification email status:</b> <?=e($r['email_delivery_status']??'Not sent')?></p></section>
        <?php if(!$caseMode && empty($r['official_blotter_id']) && in_array($r['status'],['Submitted','Additional Information Required'],true)): ?>
        <form method="post" class="br-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="request_id" value="<?=$id?>"><h4>Review this request</h4><label>Decision<select name="decision" required><option value="approve">Approve and schedule Mediation</option><option value="more_info">Request more information</option><option value="reject">Decline request</option></select></label><label>Mediation date and time <input type="datetime-local" name="hearing_date" min="<?=e(date('Y-m-d\TH:i',time()))?>"></label><label>Remarks / instructions<textarea name="remarks" rows="3" placeholder="Optional for approval; required for declining or more information."></textarea></label><button class="br-primary" name="request_action" value="review">Save decision</button></form>
        <?php elseif(!$caseMode && !empty($r['official_blotter_id'])): ?><section><h4>Official case</h4><a class="br-primary" href="cases.php?<?=in_array($r['status'],['Settled','Referred','Closed'],true)?'group=closed&amp;':''?>record=<?=e($r['official_blotter_id'])?>">Open case</a></section><?php elseif($caseMode && in_array($r['status'],['Mediation Scheduled','Mediation Rescheduled'],true)): ?>
        <form method="post" class="br-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="request_id" value="<?=$id?>"><h4>Record Mediation attendance</h4><p class="br-hint">Current schedule: <?=e(bc_human_date($r['hearing_date']??null))?></p><label>Did the complainant attend?<select name="complainant_attended" required><option value="">Choose</option><option value="yes">Yes</option><option value="no">No</option></select></label><label>Did the people involved attend?<select name="people_attended" required><option value="">Choose</option><option value="all">All attended</option><option value="some">Some did not attend</option><option value="none">None attended</option></select></label><label>Notes<textarea name="hearing_notes" rows="2"></textarea></label><label>Case outcome<select name="outcome" required><option value="">Choose outcome</option><?php foreach(['Ongoing','Mediation Rescheduled','Settled','Referred','Closed'] as $o): ?><option><?=e($o)?></option><?php endforeach;?></select></label><label>Next Mediation date and time (required for rescheduling)<input type="datetime-local" name="next_hearing_date" min="<?=e(date('Y-m-d\TH:i',time()))?>"></label><button class="br-primary" name="request_action" value="hearing_result">Save attendance</button></form>
        <?php endif; ?>
        <?php if(!empty($r['official_blotter_id'])): $mailSt=$pdo->prepare('SELECT * FROM blotter_email_log WHERE request_id=? ORDER BY hearing_round DESC,recipient');$mailSt->execute([$id]); ?><section><h4>Email delivery history</h4><?php foreach($mailSt->fetchAll() as $m): ?><p>Round <?=e($m['hearing_round'])?> · <?=e($m['recipient_role'])?> · <?=e($m['recipient'])?> · <?=e($m['result'])?></p><?php endforeach; ?><?php if(in_array($r['status'],['Mediation Scheduled','Mediation Rescheduled'],true)): ?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="request_id" value="<?=$id?>"><button class="br-secondary" name="request_action" value="retry"> <?=($r['email_delivery_status']??'')==='Sent'?'Check email status':'Send / retry unsent emails'?> </button></form><?php if($caseMode): ?><form method="post" class="br-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="request_id" value="<?=$id?>"><label><input type="checkbox" name="confirm_resend" value="1" required> I confirm sending another actual notice to the selected party.</label><button class="br-secondary" name="request_action" value="resend_complainant">Resend complainant email</button><button class="br-secondary" name="request_action" value="resend_people">Resend people involved emails</button></form><?php endif; ?><?php endif;?></section><?php if($caseMode && in_array($r['status'],['Ongoing','Mediation Completed'],true)): ?><form method="post" class="br-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="request_id" value="<?=$id?>"><label>Outcome<select name="outcome"><?php foreach(['Settled','Referred','Closed','Mediation Rescheduled'] as $o): ?><option><?=e($o)?></option><?php endforeach;?></select></label><label>Notes<textarea name="remarks" required></textarea></label><label>Next hearing (if rescheduling)<input type="datetime-local" name="next_hearing_date"></label><button class="br-primary" name="request_action" value="outcome">Save outcome</button></form><?php endif; endif;?>
        <?php if($history): ?><section><h4>Mediation schedule history</h4><ol class="br-history"><?php foreach($history as $h): ?><li><b>Round <?=e($h['hearing_round'])?>:</b> <?=e(bc_human_date($h['hearing_date']))?> · <?=e($h['hearing_status'])?><?php if($h['notes']): ?><small><?=e($h['notes'])?></small><?php endif; ?></li><?php endforeach; ?></ol></section><?php endif; ?>
      </div></details>
    </article>
  <?php endforeach; ?>
  </section><?php endif; ?>
<?php $booked=$pdo->query("SELECT DATE_FORMAT(hearing_date,'%Y-%m-%dT%H:%i') FROM citizen_blotter_requests WHERE status IN ('Mediation Scheduled','Mediation Rescheduled') AND hearing_date>DATE_SUB(NOW(), INTERVAL 1 HOUR) ORDER BY hearing_date")->fetchAll(PDO::FETCH_COLUMN); $booked=array_merge($booked,$pdo->query("SELECT DATE_FORMAT(manual_hearing_date,'%Y-%m-%dT%H:%i') FROM blotter_records WHERE status IN ('Mediation Scheduled','Mediation Rescheduled') AND manual_hearing_date IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN)); ?>
<script>(()=>{const booked=<?=json_encode($booked,JSON_HEX_TAG)?>;const slots=['08:00','09:00','10:00','11:00','13:00','14:00','15:00','16:00'];document.querySelectorAll('input[type=datetime-local]').forEach(input=>{const day=document.createElement('input');day.type='date';day.min=<?=json_encode(date('Y-m-d'))?>;day.setAttribute('aria-label','Mediation date');const slot=document.createElement('select');slot.setAttribute('aria-label','Available mediation time');input.after(day,slot);input.type='hidden';const refresh=()=>{slot.replaceChildren(new Option('Choose available time',''));for(const t of slots){const v=day.value+'T'+t;const ms=new Date(v+'+08:00').getTime();const blocked=booked.some(b=>Math.abs(new Date(b+'+08:00').getTime()-ms)<3600000)||ms<=Date.now();const opt=new Option(t+(blocked?' — unavailable':''),t);opt.disabled=blocked;slot.add(opt);}input.value='';};day.addEventListener('change',refresh);slot.addEventListener('change',()=>{input.value=day.value&&slot.value?day.value+'T'+slot.value:'';});refresh();const decision=input.form?.querySelector('select[name=decision]');if(decision && input.name==='hearing_date'){const sync=()=>{const on=decision.value==='approve';day.disabled=slot.disabled=input.disabled=!on;day.required=slot.required=on;if(!on){day.value='';refresh();}const remarks=input.form.querySelector('textarea[name=remarks]');if(remarks)remarks.required=!on;};decision.addEventListener('change',sync);sync();}});})();</script>
</main></div>
<?php require __DIR__.'/../includes/admin_footer.php'; ?>
