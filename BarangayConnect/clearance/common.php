<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_admin('../index.php');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

function clearanceStatusClass(string $status): string {
    return 'status-' . strtolower(preg_replace('/[^a-z0-9]+/i','-',trim($status)));
}
