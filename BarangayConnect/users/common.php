<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_admin('../index.php');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

function userStatusClass(int $active): string { return $active ? 'status-active' : 'status-inactive'; }
