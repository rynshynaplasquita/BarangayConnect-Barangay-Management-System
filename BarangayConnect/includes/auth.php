<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    require_once __DIR__.'/portal_session.php'; bc_session(str_contains(str_replace('\\','/',$_SERVER['SCRIPT_NAME']??''),'/citizen/')?'citizen':'administrator');
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/flash.php';

function require_admin(string $loginPath = 'index.php'): void {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . $loginPath);
        exit;
    }
    if (($_SESSION['role'] ?? '') !== 'administrator') {
        header('Location: ' . (str_contains($loginPath, '../') ? '../citizen/dashboard.php' : 'citizen/dashboard.php'));
        exit;
    }
}

function requireCitizen(string $loginPath = '../index.php'): void {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . $loginPath);
        exit;
    }
    if (($_SESSION['role'] ?? '') !== 'citizen') {
        header('Location: ' . (str_contains($loginPath, '../') ? '../dashboard.php' : 'dashboard.php'));
        exit;
    }
}

function currentUser(): array {
    static $user = null;
    if (is_array($user)) return $user;
    if (!isset($_SESSION['user_id'])) return [];

    try {
        $st = db()->prepare(
            'SELECT u.id, u.username, u.role, u.full_name, u.is_active, u.resident_id,
                    r.first_name, r.middle_name, r.last_name, r.suffix, r.purok, r.contact
             FROM users u
             LEFT JOIN residents r ON r.id = u.resident_id
             WHERE u.id = :id LIMIT 1'
        );
        $st->execute(['id' => (int)$_SESSION['user_id']]);
        $user = $st->fetch() ?: [];
    } catch (Throwable $e) {
        $user = [];
    }
    return $user;
}

function e(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function admin_name(): string {
    return (string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Administrator');
}

function admin_initials(): string {
    $name = trim(admin_name());
    $parts = preg_split('/\s+/', $name) ?: [];
    if (!$parts) return 'BA';
    $initials = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) $initials .= strtoupper(substr($parts[count($parts)-1], 0, 1));
    return $initials ?: 'BA';
}
