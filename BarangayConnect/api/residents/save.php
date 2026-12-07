<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/portal_session.php'; bc_session('administrator');
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

function jsonResponse(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'administrator') {
    jsonResponse(['success' => false, 'message' => 'Unauthorized.'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$required = ['first_name', 'last_name', 'birthdate', 'gender', 'civil_status', 'purok', 'contact', 'occupation', 'religion', 'nationality'];
foreach ($required as $key) {
    if (trim((string)($input[$key] ?? '')) === '') {
        jsonResponse(['success' => false, 'message' => 'Please complete all required fields.'], 422);
    }
}

// Names may contain Unicode letters, spaces, apostrophes, and hyphens only.
$namePattern = "/^[\\p{L}]+(?:[ \\-'’][\\p{L}]+)*$/u";
foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $key => $label) {
    $value = trim((string)$input[$key]);
    if (!preg_match($namePattern, $value)) {
        jsonResponse(['success' => false, 'message' => $label . ' may contain letters, spaces, hyphens, and apostrophes only.'], 422);
    }
}
$middleName = trim((string)($input['middle_name'] ?? ''));
if ($middleName !== '' && !preg_match($namePattern, $middleName)) {
    jsonResponse(['success' => false, 'message' => 'Middle name may contain letters, spaces, hyphens, and apostrophes only.'], 422);
}

$gender = trim((string)$input['gender']);
if (!in_array($gender, ['Male', 'Female'], true)) {
    jsonResponse(['success' => false, 'message' => 'Please select Male or Female for sex.'], 422);
}
$civilStatus = trim((string)$input['civil_status']);
if (!in_array($civilStatus, ['Single', 'Married', 'Widowed', 'Divorced', 'Separated'], true)) {
    jsonResponse(['success' => false, 'message' => 'Please select a valid civil status.'], 422);
}
$purok = trim((string)$input['purok']);
if (!in_array($purok, ['Purok 1', 'Purok 2', 'Purok 3', 'Purok 4', 'Purok 5', 'Purok 6', 'Purok 7'], true)) {
    jsonResponse(['success' => false, 'message' => 'Please select a valid purok.'], 422);
}

$birth = (string)$input['birthdate'];
$dt = DateTime::createFromFormat('Y-m-d', $birth);
if (!$dt || $dt->format('Y-m-d') !== $birth || $dt > new DateTime('today')) {
    jsonResponse(['success' => false, 'message' => 'Please enter a valid birthdate.'], 422);
}
$age = (new DateTime('today'))->diff($dt)->y;
if ($age > 120) {
    jsonResponse(['success' => false, 'message' => 'Please enter a valid birthdate.'], 422);
}

$contact = trim((string)$input['contact']);
if (!preg_match('/^09[0-9]{9}$/', $contact)) {
    jsonResponse(['success' => false, 'message' => 'Contact number must start with 09 and contain exactly 11 digits.'], 422);
}

// The form accepts a Gmail username or a full Gmail address, then stores the full address.
$emailInput = trim((string)($input['email'] ?? ''));
$email = '';
if ($emailInput !== '') {
    if (preg_match('/^[A-Za-z0-9._%+\-]+$/', $emailInput)) {
        $email = $emailInput . '@gmail.com';
    } elseif (preg_match('/^[A-Za-z0-9._%+\-]+@gmail\.com$/i', $emailInput)) {
        $parts = explode('@', $emailInput);
        $email = $parts[0] . '@gmail.com';
    } else {
        jsonResponse(['success' => false, 'message' => 'Enter a Gmail username only, or a valid @gmail.com address.'], 422);
    }
    if (strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'message' => 'Please enter a valid Gmail address.'], 422);
    }
}

$religion = trim((string)($input['religion'] ?? ''));
$allowedReligions = ['Roman Catholic', 'Christian', 'Iglesia ni Cristo', 'Islam', 'Seventh-day Adventist', "Jehovah's Witnesses", 'Baptist', 'Born Again Christian', 'United Church of Christ in the Philippines', 'Other'];
if ($religion === 'Other') {
    $religion = trim((string)($input['religion_other'] ?? ''));
    if ($religion === '') {
        jsonResponse(['success' => false, 'message' => 'Please type the resident’s religion.'], 422);
    }
} elseif (!in_array($religion, $allowedReligions, true)) {
    jsonResponse(['success' => false, 'message' => 'Please select a religion or choose Other and type it.'], 422);
}

$data = [
    'first_name' => trim((string)$input['first_name']),
    'middle_name' => $middleName,
    'last_name' => trim((string)$input['last_name']),
    'suffix' => trim((string)($input['suffix'] ?? '')),
    'birthdate' => $birth,
    'age' => $age,
    'gender' => $gender,
    'civil_status' => $civilStatus,
    'purok' => $purok,
    'contact' => $contact,
    'email' => $email,
    'occupation' => trim((string)$input['occupation']),
    'religion' => $religion,
    'nationality' => trim((string)$input['nationality'])
];

try {
    $pdo = db();
    $id = (int)($input['id'] ?? 0);
    if ($id > 0) {
        $data['id'] = $id;
        $sql = "UPDATE residents SET first_name=:first_name,middle_name=:middle_name,last_name=:last_name,suffix=:suffix,birthdate=:birthdate,age=:age,gender=:gender,civil_status=:civil_status,purok=:purok,contact=:contact,email=:email,occupation=:occupation,religion=:religion,nationality=:nationality WHERE id=:id";
        $st = $pdo->prepare($sql);
        $st->execute($data);
        $action = 'updated';
    } else {
        $sql = "INSERT INTO residents (first_name,middle_name,last_name,suffix,birthdate,age,gender,civil_status,purok,contact,email,occupation,religion,nationality) VALUES (:first_name,:middle_name,:last_name,:suffix,:birthdate,:age,:gender,:civil_status,:purok,:contact,:email,:occupation,:religion,:nationality)";
        $st = $pdo->prepare($sql);
        $st->execute($data);
        $id = (int)$pdo->lastInsertId();
        $action = 'added';
    }
    $fullName = trim(preg_replace('/\s+/', ' ', $data['first_name'] . ' ' . $data['middle_name'] . ' ' . $data['last_name'] . ' ' . $data['suffix']));
    jsonResponse(['success' => true, 'message' => "Resident {$action} successfully.", 'id' => $id, 'fullName' => $fullName, 'purok' => $data['purok'], 'action' => $action, 'timestamp' => date('c')]);
} catch (Throwable $e) {
    error_log('Resident save error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Unable to save resident record. Please check the server error log.'], 500);
}
