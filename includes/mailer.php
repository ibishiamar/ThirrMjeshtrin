<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../PHPMailer-7.5.3/src/Exception.php';
require __DIR__ . '/../PHPMailer-7.5.3/src/PHPMailer.php';
require __DIR__ . '/../PHPMailer-7.5.3/src/SMTP.php';
require_once __DIR__ . '/email_template.php';

function dergoEmail($marrsi, $subjekti, $permbajtja, $emriMarrsit = '') {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = defined('SMTP_USERNAME') ? SMTP_USERNAME : 'neexcodee@gmail.com';
        $mail->Password   = getenv('THIRRMJESHTRIN_SMTP_PASSWORD') ?: (defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '');
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom('neexcodee@gmail.com', 'ThirrMjeshtrin');
        $mail->addAddress($marrsi, $emriMarrsit);
        $mail->addReplyTo('neexcodee@gmail.com', 'ThirrMjeshtrin');

        $mail->isHTML(true);
        $mail->Subject = $subjekti;
        $mail->Body    = $permbajtja;
        $mail->AltBody = strip_tags($permbajtja);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('PHPMailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}
