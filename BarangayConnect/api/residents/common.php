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
