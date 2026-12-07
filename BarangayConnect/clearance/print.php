<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
$pdo=db();$id=(int)($_GET['id']??0);$st=$pdo->prepare("SELECT * FROM clearance_requests WHERE id=:id");$st->execute(['id'=>$id]);$row=$st->fetch();
if(!$row||!in_array($row['status'],['Approved','Released'],true)){http_response_code(404);exit('Clearance is not available for printing.');}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Barangay Clearance #<?=e($row['id'])?></title><link rel="stylesheet" href="../css/clearance-print.css"></head><body>
<div class="print-sheet"><header><img src="../assets/logo.jpg" alt="Barangay Logo"><div><div class="small">REPUBLIC OF THE PHILIPPINES</div><div class="small">PROVINCE OF LEYTE</div><div class="small">MUNICIPALITY OF MATAG-OB</div><h1>BARANGAY AGBANGA</h1><div class="small">OFFICE OF THE BARANGAY CHAIRPERSON</div></div></header>
<hr><h2><?=e(strtoupper($row['clearance_type']))?></h2><p class="center">TO WHOM IT MAY CONCERN:</p><p>This is to certify that <strong><?=e($row['fullname'])?></strong>, a resident of <strong><?=e($row['purok'])?></strong>, Barangay Agbanga, has requested this document for the purpose of <strong><?=e($row['purpose'])?></strong>.</p><p>This certification is issued upon request and for whatever lawful purpose it may serve.</p>
<div class="details"><div><b>Date Requested</b><span><?=e(date('F d, Y',strtotime($row['request_date'])))?></span></div><div><b>Status</b><span><?=e($row['status'])?></span></div><div><b>Release Date</b><span><?=e($row['release_date']?date('F d, Y',strtotime($row['release_date'])):'—')?></span></div></div>
<div class="signature"><strong><?=e($row['processed_by']?:'Barangay Administrator')?></strong><span>Authorized Barangay Official</span></div>
<footer>Clearance Request No. <?=e($row['id'])?></footer></div><div class="print-actions"><button onclick="window.print()">Print</button><button onclick="window.close()">Close</button></div></body></html>
