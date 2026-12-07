<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/portal_session.php'; bc_session('administrator');
require_once __DIR__ . '/../../includes/auth.php';
function jsonResponse(array $data, int $status=200): never { http_response_code($status); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data); exit; }
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'administrator') jsonResponse(['success'=>false,'message'=>'Unauthorized.'],401);
if($_SERVER['REQUEST_METHOD']!=='POST') jsonResponse(['success'=>false,'message'=>'Invalid request.'],405);
$input=json_decode(file_get_contents('php://input'),true) ?? $_POST; $id=(int)($input['id']??0); if($id<1) jsonResponse(['success'=>false,'message'=>'Invalid resident ID.'],422);
try{$pdo=db();$st=$pdo->prepare("SELECT CONCAT_WS(' ',first_name,middle_name,last_name,suffix) AS full_name FROM residents WHERE id=:id");$st->execute(['id'=>$id]);$resident=$st->fetch();if(!$resident)jsonResponse(['success'=>false,'message'=>'Resident not found.'],404);$pdo->prepare("DELETE FROM residents WHERE id=:id")->execute(['id'=>$id]);jsonResponse(['success'=>true,'message'=>'Resident deleted successfully.']);}catch(Throwable $e){jsonResponse(['success'=>false,'message'=>'Unable to delete resident.'],500);}
