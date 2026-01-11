<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$mail = new PHPMailer(true);

try {
    
    // SMTP
    $mail->isSMTP();
    $mail->SMTPDebug = 2;
    $mail->Debugoutput = 'html';

    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'noreply.system.bookingroom@gmail.com';
    $mail->Password   = 'antacwoyutvcabjv'; // ❗ KHÔNG DẤU CÁCH
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $mail->CharSet = 'UTF-8';
    $mail->SMTPDebug = 0;

    // FROM
    $mail->setFrom(
        'noreply.system.bookingroom@gmail.com',
        'Meeting Room Booking System'
    );

    // TO
    $mail->addAddress('nguyenthikhanhtran78@gmail.com');

    // CONTENT
    $mail->isHTML(true);
    $mail->Subject = '✅ Test gửi mail thành công';
    $mail->Body = '
        <h2>🎉 PHPMailer hoạt động OK</h2>
        <p>Email này được gửi từ hệ thống đặt phòng họp.</p>
    ';

    $mail->send();
    echo '✅ Gửi mail thành công';
} catch (Exception $e) {
    echo "❌ Lỗi gửi mail: {$mail->ErrorInfo}";
}
