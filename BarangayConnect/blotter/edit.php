<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
require_once __DIR__.'/manual_schedule.php';
$pdo=db();$id=(int)($_GET['id']??0);
$st=$pdo->prepare("SELECT * FROM blotter_records WHERE id=:id");$st->execute(['id'=>$id]);$row=$st->fetch();
if(!$row){header('Location:index.php');exit;}
$link=$pdo->prepare('SELECT id FROM citizen_blotter_requests WHERE official_blotter_id=:id');$link->execute(['id'=>$id]);if($link->fetch()){header('Location: cases.php?'.(in_array($row['status'],['Settled','Referred','Closed'],true)?'group=closed&':'').'record='.$id);exit;}
header('Location: manual_case.php?id='.$id);exit;
