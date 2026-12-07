<?php
declare(strict_types=1);
require_once __DIR__.'/mail_config.php';

function bc_mail_error(): string { return $GLOBALS['bc_mail_error'] ?? ''; }
function bc_send_email(string $to, string $subject, string $body): bool {
    $GLOBALS['bc_mail_error'] = '';
    try {
        $to = trim($to);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Invalid recipient email address.');
        if (BC_SMTP_USERNAME === '' || BC_SMTP_PASSWORD === '') throw new RuntimeException('SMTP credentials missing.');
        if (!filter_var(BC_SMTP_FROM_EMAIL, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Invalid SMTP sender address.');
        $src = __DIR__.'/PHPMailer/src/';
        if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
            foreach (['Exception.php','SMTP.php','PHPMailer.php'] as $file) {
                if (!is_readable($src.$file)) throw new RuntimeException('PHPMailer is missing. Install PHPMailer in includes/PHPMailer/src before using this mailer.');
            }
            foreach (['Exception.php','SMTP.php','PHPMailer.php'] as $file) require_once $src.$file;
        }
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = BC_SMTP_HOST;
        $mail->Port = (int) BC_SMTP_PORT;
        $mail->SMTPSecure = BC_SMTP_ENCRYPTION === 'ssl' ? $mail::ENCRYPTION_SMTPS : $mail::ENCRYPTION_STARTTLS;
        $mail->SMTPAuth = true;
        $mail->Username = BC_SMTP_USERNAME;
        $mail->Password = str_replace(' ', '', BC_SMTP_PASSWORD);
        $mail->Timeout = 20;
        $ssl = ['verify_peer'=>true,'verify_peer_name'=>true,'allow_self_signed'=>false];
        foreach ([getenv('BC_SMTP_CA_FILE') ?: '', PHP_BINDIR.'/cacert.pem', 'C:/ipt/php/cacert.pem'] as $ca) {
            if ($ca !== '' && is_readable($ca) && is_file($ca)) { $ssl['cafile'] = $ca; break; }
        }
        $mail->SMTPOptions = ['ssl'=>$ssl];
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'quoted-printable';
        $mail->setFrom(BC_SMTP_FROM_EMAIL, BC_SMTP_FROM_NAME);
        $mail->addAddress($to);
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->send();
        error_log('BarangayConnect: SMTP accepted message '.$mail->getLastMessageID());
        return true;
    } catch (Throwable $e) {
        $GLOBALS['bc_mail_error'] = $e->getMessage();
        error_log('BarangayConnect SMTP error: '.$e->getMessage());
        return false;
    }
}
