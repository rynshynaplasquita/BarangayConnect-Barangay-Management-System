<?php
declare(strict_types=1);
require_once __DIR__.'/common.php';
$pdo=db();$type=(string)($_GET['type']??'');$from=(string)($_GET['from']??'');$to=(string)($_GET['to']??'');
if(!in_array($type,['resident','blotter','clearance'],true)){http_response_code(400);exit('Invalid report type.');}
foreach(['from'=>$from,'to'=>$to] as $key=>$value){if($value!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)||strtotime($value)===false)){http_response_code(400);exit('Invalid date filter.');}}
if($from!==''&&$to!==''&&$from>$to){http_response_code(400);exit('The start date must be before the end date.');}
$map=[
 'resident'=>['filename'=>'resident-report.csv','sql'=>"SELECT id,first_name,middle_name,last_name,suffix,birthdate,gender,civil_status,purok,contact,email,occupation,created_at FROM residents WHERE 1=1",'date'=>'created_at'],
 'blotter'=>['filename'=>'blotter-report.csv','sql'=>"SELECT id,complainant,respondent,incident_type,incident_date,incident_time,incident_location,incident_description,status,officer_assigned,created_at FROM blotter_records WHERE 1=1",'date'=>'incident_date'],
 'clearance'=>['filename'=>'clearance-report.csv','sql'=>"SELECT id,fullname,purok,contact,clearance_type,purpose,request_date,status,remarks,processed_by,created_at FROM clearance_requests WHERE 1=1",'date'=>'request_date']
];$cfg=$map[$type];$params=[];if($from!==''){$cfg['sql'].=' AND '.$cfg['date'].' >= :from_date';$params['from_date']=$from;}if($to!==''){$cfg['sql'].=' AND '.$cfg['date'].' <= :to_date';$params['to_date']=$to;}$cfg['sql'].=' ORDER BY id DESC';$st=$pdo->prepare($cfg['sql']);$st->execute($params);
header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="'.$cfg['filename'].'"');$out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");$first=true;while($row=$st->fetch(PDO::FETCH_ASSOC)){if($first){fputcsv($out,array_keys($row));$first=false;}fputcsv($out,array_values($row));}if($first)fputcsv($out,['No records found']);fclose($out);exit;
