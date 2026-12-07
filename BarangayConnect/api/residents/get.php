<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/portal_session.php'; bc_session('administrator');
if (!isset($_SESSION['user_id'])) { http_response_code(401); exit('Unauthorized'); }
require_once __DIR__ . '/../../includes/db.php';
function jsonResponse(array $data, int $status=200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}
$id=(int)($_GET['id']??0); if($id<1) jsonResponse(['success'=>false,'message'=>'Invalid resident ID.'],422);
try{$st=db()->prepare("SELECT * FROM residents WHERE id=:id LIMIT 1");$st->execute(['id'=>$id]);$r=$st->fetch(); if(!$r) jsonResponse(['success'=>false,'message'=>'Resident not found.'],404); jsonResponse(['success'=>true,'resident'=>$r]);}catch(Throwable $e){jsonResponse(['success'=>false,'message'=>'Unable to load resident.'],500);}
