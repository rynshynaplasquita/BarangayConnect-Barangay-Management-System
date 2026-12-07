<?php
declare(strict_types=1);
$bcMailFile=getenv('BC_SMTP_CONFIG') ?: dirname(__DIR__,3).'/barangayconnect-mail.php';
$bcMail=[];
if (is_file($bcMailFile) && is_readable($bcMailFile)) {
    $loaded=require $bcMailFile;
    if (is_array($loaded)) $bcMail=$loaded;
}

define('BC_SMTP_HOST','smtp.gmail.com');
define('BC_SMTP_PORT',465);
define('BC_SMTP_USERNAME',getenv('BC_SMTP_USERNAME') ?: trim((string)($bcMail['username']??'')));
define('BC_SMTP_PASSWORD',getenv('BC_SMTP_PASSWORD') ?: trim((string)($bcMail['password']??'')));
define('BC_SMTP_FROM_EMAIL',BC_SMTP_USERNAME);
define('BC_SMTP_FROM_NAME','Barangay Agbanga');
define('BC_SMTP_ENCRYPTION','ssl');
