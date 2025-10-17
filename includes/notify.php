<?php
// Correct paths based on your folder structure
require __DIR__ . '/PHPMailer-master/phpmailer/PHPMailer.php';
require __DIR__ . '/PHPMailer-master/phpmailer/SMTP.php';
require __DIR__ . '/PHPMailer-master/phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendEmail($to, $subject, $body) {
    $mail = new PHPMailer(true);
    try {
        // Gmail SMTP settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'janhavi23gowda@gmail.com';   // your Gmail
        $mail->Password   = 'dlnw edwe yabr dzsk';        // your Gmail App Password
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        // Sender and recipient
        $mail->setFrom('janhavi23gowda@gmail.com', 'EchoBambooCraft'); // must match your Gmail
        $mail->addAddress($to);

        // Email content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email Error: {$mail->ErrorInfo}");
        return false;
    }
}
