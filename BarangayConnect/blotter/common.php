<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_admin('../index.php');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

function loadResidentOptions(PDO $pdo): array {
    return $pdo->query("SELECT id, first_name, middle_name, last_name, suffix, purok, contact FROM residents ORDER BY last_name, first_name")->fetchAll();
}
function residentFullName(array $r): string {
    return trim(implode(' ', array_filter([$r['first_name'] ?? '', $r['middle_name'] ?? '', $r['last_name'] ?? '', $r['suffix'] ?? ''])));
}
function validContact(string $value): bool {
    return $value === '' || preg_match('/^09\d{9}$/', $value) === 1;
}
function blotterStatusClass(string $status): string {
    return 'status-' . strtolower(preg_replace('/[^a-z0-9]+/i','-',trim($status)));
}

/** Incident types offered by the Add Blotter form, reused by filters and edit form. */
function blotterIncidentTypes(): array {
    return [
        'Noise Disturbance',
        'Physical Injury / Physical Assault',
        'Threats or Harassment',
        'Theft / Lost Property',
        'Property Damage',
        'Neighbor Dispute',
        'Domestic Dispute',
        'Public Disturbance',
        'Trespassing',
        'Animal-Related Complaint',
        'Road / Parking Dispute',
        'Other'
    ];
}
