<?php
require 'phpmailer/src/PHPMailer.php';
require 'phpmailer/src/SMTP.php';
require 'phpmailer/src/Exception.php';

$mail = new PHPMailer\PHPMailer\PHPMailer(true);
$mail->SMTPDebug = 2;
$mail->isSMTP();
$mail->Host = 'smtp.gmail.com';
$mail->SMTPAuth = true;
$mail->Username = 'your@gmail.com';
$mail->Password = 'your_app_password';
$mail->SMTPSecure = 'tls';
$mail->Port = 587;

$mail->setFrom('your@gmail.com','Test');
$mail->addAddress('your@gmail.com'); // নিজের Gmail এ পাঠান
$mail->isHTML(true);
$mail->Subject = "Test OTP";
$mail->Body = "This is a test email.";

try {
    $mail->send();
    echo "Mail sent!";
} catch(Exception $e) {
    echo "Error: ".$mail->ErrorInfo;
}
