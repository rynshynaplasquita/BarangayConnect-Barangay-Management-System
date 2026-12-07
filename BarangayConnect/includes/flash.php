<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function set_flash(string $message, string $type = 'success'): void {
    $_SESSION['flash_notification'] = [
        'message' => $message,
        'type' => in_array($type, ['success', 'error', 'info'], true) ? $type : 'info',
    ];
}

function pull_flash(): ?array {
    $notice = $_SESSION['flash_notification'] ?? null;
    unset($_SESSION['flash_notification']);
    return is_array($notice) ? $notice : null;
}
