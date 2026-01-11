<?php
require_once "db.php";
session_start();

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email'] ?? '');

    if ($email === "") {
        $message = "Vui lòng nhập email.";
    } else {
        $sql = "SELECT id, name FROM users WHERE email = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user) {
            // Tạo token reset
            $token = bin2hex(random_bytes(16));
            $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

            // Lưu token vào bảng password_resets
            $sql = "INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "iss", $user['id'], $token, $expires);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // Gửi email (giả sử server có mail() hoạt động)
            $reset_link = "http://yourdomain.com/reset_password.php?token=$token";
            $subject = "Đặt lại mật khẩu";
            $body = "Chào {$user['name']},\n\nNhấn vào link sau để đặt lại mật khẩu: $reset_link\nLink sẽ hết hạn sau 1 giờ.";
            $headers = "From: noreply@yourdomain.com";

            mail($email, $subject, $body, $headers);

            $message = "Một link đặt lại mật khẩu đã được gửi vào email của bạn.";
        } else {
            $message = "Email không tồn tại trong hệ thống.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Quên mật khẩu</title>
<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    min-height: 100vh;
    margin: 0;

    background-image: url("assets/images/meetingroom-1.jpg");
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;

    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 18px;
}

body::before {
    content: "";
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.4);
    z-index: -1;
}

body>* {
    position: relative;
    z-index: 1;
}

.login-box {
    width: 500px;
    height: auto;
    background: linear-gradient(135deg, #ffffffff, #eca7adff);
    padding: 30px;
    padding-top: 40px;
    border-radius: 15px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
}

.login-box h2 {
    text-align: center;
    margin-bottom: 20px;
    color: #2c3e50;
}

.form-group {
    margin-bottom: 15px;
}

.form-group input {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 16px;
}

.form-group input:focus {
    outline: none;
    border-color: #3498db;
}

.btn {
    width: 100%;
    padding: 10px;
    background: #3498db;
    border: none;
    color: white;
    font-size: 17px;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.3s;
}

.btn:hover {
    background: #2980b9;
}

.error {
    background: #fbeaea;
    color: #e74c3c;
    padding: 10px;
    border-radius: 6px;
    margin-bottom: 15px;
    font-size: 14px;
    text-align: center;
}

.success {
    background: #e6f7e6;
    color: #27ae60;
    padding: 10px;
    border-radius: 6px;
    margin-bottom: 15px;
    font-size: 14px;
    text-align: center;
}

.register-link {
    text-align: center;
    margin-top: 15px;
    font-size: 14px;
}

.register-link a {
    color: #3498db;
    text-decoration: none;
}

.register-link a:hover {
    text-decoration: underline;
}
</style>
</head>
<body>

<div class="login-box">
    <h2>Quên mật khẩu</h2>

    <?php if ($message): ?>
        <div class="<?= strpos($message,'đã được gửi')!==false?'success':'error' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <input type="email" name="email" placeholder="Nhập email của bạn" required>
        </div>
        <button type="submit" class="btn">Gửi link đặt lại</button>
    </form>

    <div class="register-link">
        Quay lại <a href="login.php">Đăng nhập</a>
    </div>
</div>

</body>
</html>
