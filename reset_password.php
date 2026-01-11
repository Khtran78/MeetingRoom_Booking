<?php
require_once "db.php";
session_start();

$error = "";
$success = "";

$token = $_GET['token'] ?? '';

if (!$token) {
    die("Token không hợp lệ.");
}

// Kiểm tra token còn hiệu lực
$sql = "SELECT pr.user_id, pr.expires_at, u.email FROM password_resets pr 
        JOIN users u ON pr.user_id=u.id 
        WHERE pr.token=? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $token);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$reset = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$reset || strtotime($reset['expires_at']) < time()) {
    die("Token không hợp lệ hoặc đã hết hạn.");
}

// Xử lý form đặt mật khẩu mới
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm'] ?? '');

    if ($password === "" || $confirm === "") {
        $error = "Vui lòng nhập đầy đủ thông tin.";
    } elseif ($password !== $confirm) {
        $error = "Mật khẩu xác nhận không trùng khớp.";
    } else {
        // Hash mật khẩu trước khi lưu vào DB
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "UPDATE users SET password=? WHERE id=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "si", $hash, $reset['user_id']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Xóa token sau khi đổi mật khẩu
        $sql = "DELETE FROM password_resets WHERE token=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $token);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $success = "Mật khẩu đã được đặt lại thành công. <a href='login.php'>Đăng nhập ngay</a>";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Đặt lại mật khẩu</title>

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
        <h2>Đặt lại mật khẩu</h2>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?= $success ?></div>
        <?php else: ?>
        <form method="POST">
            <div class="form-group">
                <input type="password" name="password" placeholder="Mật khẩu mới" required>
            </div>

            <div class="form-group">
                <input type="password" name="confirm" placeholder="Xác nhận mật khẩu" required>
            </div>

            <button type="submit" class="btn">Đặt lại mật khẩu</button>
        </form>
        <div class="register-link">
            Quay lại <a href="login.php">Đăng nhập</a>
        </div>
        <?php endif; ?>
    </div>

</body>

</html>
