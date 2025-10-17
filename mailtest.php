<?php
require 'includes/PHPMailer-master/phpmailer/PHPMailer.php';
require 'includes/PHPMailer-master/phpmailer/SMTP.php';
require 'includes/PHPMailer-master/phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    //Server settings
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'janhavi23gowda@gmail.com'; // your Gmail
    $mail->Password   = 'dlnw edwe yabr dzsk';        // your Gmail App Password
    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;

    //Recipients
    $mail->setFrom('janhavi23gowda@gmail.com', 'EchoBambooCraft');
    $mail->addAddress('janhavi23gowda@gmail.com');  // test with your email

    //Content
    $mail->isHTML(true);
    $mail->Subject = 'Mail Test';
    $mail->Body    = 'This is a test email from PHPMailer setup.';

    $mail->send();
    echo 'Message has been sent successfully';
} catch (Exception $e) {
    echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
}
