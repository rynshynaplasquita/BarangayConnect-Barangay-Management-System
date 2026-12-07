<?php
require_once __DIR__.'/includes/portal_session.php';
$citizen=($_POST['portal']??'')==='citizen';bc_session($citizen?'citizen':'administrator');
require_once __DIR__.'/includes/auth.php';require_once __DIR__.'/includes/csrf.php';
if($citizen)requireCitizen('index.php');else require_admin();
if($_SERVER['REQUEST_METHOD']==='POST' && verify_csrf($_POST['csrf']??null)){
 db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([(int)$_SESSION['user_id']]);
}
header('Location: '.($citizen?'citizen/dashboard.php':'dashboard.php'));exit;
