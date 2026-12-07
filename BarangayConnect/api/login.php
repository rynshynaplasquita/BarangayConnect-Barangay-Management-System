<?php
declare(strict_types=1);

require_once __DIR__.'/../includes/portal_session.php'; bc_session('login');
header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

function setLoginNotification(string $message, string $type = 'error'): void {
    $_SESSION['login_notification'] = [
        'message' => $message,
        'type' => $type,
    ];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$csrf = $_POST['csrf'] ?? null;

if (!verify_csrf($csrf)) {
    setLoginNotification('Login failed. Security token expired. Please try again.');
    header('Location: ../index.php');
    exit;
}

if ($username === '' || $password === '') {
    setLoginNotification('Login failed. Username and password are required.');
    header('Location: ../index.php');
    exit;
}

/*
 * Three-second server-side validation delay.
 * The browser has already changed the button to "VALIDATING..." before
 * the normal form submission, so the login process remains synchronous.
 */
sleep(3);

try {
    $stmt = db()->prepare(
        'SELECT id, username, password_hash, role, full_name, is_active
         FROM users
         WHERE username = :username
         LIMIT 1'
    );
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();

    if (!$user || (int)$user['is_active'] !== 1) {
        setLoginNotification('Login failed. Account not found or inactive.');
        header('Location: ../index.php');
        exit;
    }

    if (!password_verify($password, $user['password_hash'])) {
        setLoginNotification('Incorrect password.', 'error');
        header('Location: ../index.php');
        exit;
    }

    $destination = $user['role']==='citizen' ? 'citizen/dashboard.php' : 'dashboard.php';
    session_write_close();
    bc_session($user['role']);
    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];

    $_SESSION['flash_notification'] = ['message'=>'Login successful. Welcome, '.$user['full_name'].'!','type'=>'success'];
    session_write_close();
    header('Location: ../'.$destination, true, 303);
    exit;
} catch (Throwable $e) {
    setLoginNotification('Login failed. Unable to connect to the database.');
    header('Location: ../index.php');
    exit;
}
