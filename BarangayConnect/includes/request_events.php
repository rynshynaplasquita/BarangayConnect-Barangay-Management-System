<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

function log_request_activity(?int $actorId, string $event, string $description, ?string $type = null, ?int $requestId = null): void {
    try {
        $st = db()->prepare('INSERT INTO request_activity(actor_user_id,event_type,description,request_type,request_id) VALUES(:actor,:event,:description,:type,:request_id)');
        $st->execute(['actor'=>$actorId, 'event'=>$event, 'description'=>$description, 'type'=>$type, 'request_id'=>$requestId]);
    } catch (Throwable $e) { error_log('BarangayConnect activity log: '.$e->getMessage()); }
}

function notify_user(int $userId, string $title, string $message): void {
    try {
        $st = db()->prepare('INSERT INTO notifications(user_id,title,message) VALUES(:uid,:title,:message)');
        $st->execute(['uid'=>$userId, 'title'=>function_exists('mb_substr')?mb_substr($title,0,120):substr($title,0,120), 'message'=>function_exists('mb_substr')?mb_substr($message,0,255):substr($message,0,255)]);
    } catch (Throwable $e) { error_log('BarangayConnect notification: '.$e->getMessage()); }
}

function request_reference(string $prefix, int $id): string {
    static $years = [];
    $key = $prefix.':'.$id;
    if (!isset($years[$key])) {
        $table = ['BL'=>'citizen_blotter_requests','CL'=>'clearance_requests'][$prefix] ?? null;
        if (!$table) throw new InvalidArgumentException('Unknown request prefix.');
        $st = db()->prepare("SELECT YEAR(created_at) FROM $table WHERE id=?"); $st->execute([$id]);
        $years[$key] = $st->fetchColumn() ?: date('Y');
    }
    return $prefix . '-' . $years[$key] . '-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
}

/** Send a plain-text request email using the server's configured PHP mail transport. */
function send_request_email(string $to, string $subject, string $message): bool {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !function_exists('mail')) return false;
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $host = preg_replace('/[^A-Za-z0-9.-]/', '', $host) ?: 'localhost';
    $headers = "From: Barangay Connect <no-reply@" . $host . ">\r\n" . "Content-Type: text/plain; charset=UTF-8\r\n";
    return @mail($to, '=?UTF-8?B?'.base64_encode($subject).'?=', $message, $headers);
}

require_once __DIR__.'/smtp_mailer.php';

function notify_admins(string $title,string $message): void {
 try { foreach(db()->query("SELECT id FROM users WHERE role='administrator' AND is_active=1")->fetchAll() as $u) notify_user((int)$u['id'],$title,$message); } catch(Throwable $e){error_log($e->getMessage());}
}
function notify_resident_accounts(int $residentId,string $title,string $message): void {
 if(!$residentId)return;try{$st=db()->prepare("SELECT id FROM users WHERE resident_id=? AND role='citizen' AND is_active=1");$st->execute([$residentId]);foreach($st->fetchAll() as $u)notify_user((int)$u['id'],$title,$message);}catch(Throwable $e){error_log($e->getMessage());}
}
