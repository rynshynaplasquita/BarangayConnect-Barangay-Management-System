<?php
function manual_lock(PDO $pdo): void {
 if ((int)$pdo->query("SELECT GET_LOCK('agbanganew_mediation_schedule',10)")->fetchColumn()!==1) throw new RuntimeException('Scheduling is busy. Try again.');
}
function manual_unlock(PDO $pdo): void { $pdo->query("SELECT RELEASE_LOCK('agbanganew_mediation_schedule')"); }
function manual_check(PDO $pdo,string $input,int $id=0): string {
 $tz=new DateTimeZone('Asia/Manila'); $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$input,$tz);
 if (!$d || $d->format('Y-m-d\TH:i')!==$input || $d<=new DateTimeImmutable('now',$tz) || !in_array($d->format('H:i'),['08:00','09:00','10:00','11:00','13:00','14:00','15:00','16:00'],true)) throw new RuntimeException('Choose a future one-hour mediation slot (8–11 AM or 1–4 PM).');
 $date=$d->format('Y-m-d H:i:s');
 $q=$pdo->prepare("SELECT id FROM citizen_blotter_requests WHERE status IN ('Mediation Scheduled','Mediation Rescheduled') AND hearing_date>DATE_SUB(?,INTERVAL 1 HOUR) AND hearing_date<DATE_ADD(?,INTERVAL 1 HOUR)"); $q->execute([$date,$date]); if($q->fetchColumn()) throw new RuntimeException('This slot is already booked.');
 manual_check_conflict($pdo,$date,$id); return $date;
}
function manual_check_conflict(PDO $pdo,string $date,int $id=0): void {
 $q=$pdo->prepare("SELECT id FROM blotter_records WHERE id<>? AND status IN ('Mediation Scheduled','Mediation Rescheduled') AND manual_hearing_date>DATE_SUB(?,INTERVAL 1 HOUR) AND manual_hearing_date<DATE_ADD(?,INTERVAL 1 HOUR)"); $q->execute([$id,$date,$date]); if($q->fetchColumn()) throw new RuntimeException('This slot is already booked by a walk-in case.');
}
