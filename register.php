<?php
require_once "db.php";
session_start();

$error = "";
$success = "";
$errors = [];
$old = [
    'name'  => '',
    'email' => ''
];


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Lưu lại dữ liệu hợp lệ
    $old['name']  = $name;
    $old['email'] = $email;

    // Validate name
    if ($name === "") {
        $errors['name'] = "Vui lòng nhập họ tên";
    } elseif (!preg_match("/^[A-Za-zÀ-ỹ\s]+$/u", $name)) {
        $errors['name'] = "Họ tên chỉ được chứa chữ cái";
    }

    // Validate email
    if ($email === "") {
        $errors['email'] = "Vui lòng nhập email";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Email không hợp lệ";
    }

    // Validate password
    if ($password === "") {
        $errors['password'] = "Vui lòng nhập mật khẩu";
    } elseif (strlen($password) < 6) {
        $errors['password'] = "Mật khẩu phải ≥ 6 ký tự";
    } elseif (!preg_match("/[A-Z]/", $password)) {
        $errors['password'] = "Mật khẩu phải có chữ in hoa";
    } elseif (!preg_match("/\d/", $password)) {
        $errors['password'] = "Mật khẩu phải có số";
    } elseif (!preg_match("/[@$!%*?&]/", $password)) {
        $errors['password'] = "Mật khẩu phải có ký tự đặc biệt";
    }

    // Nếu KHÔNG có lỗi → insert DB
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (name, email, password, role)
                VALUES (?, ?, ?, 'user')";
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sss", $name, $email, $hashedPassword);

            if (mysqli_stmt_execute($stmt)) {
                header("Location: login.php?success=1");
                exit;
            } else {
                $errors['email'] = "Email đã tồn tại";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Đăng ký</title>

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
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.4);
            z-index: -1;
        }

        .register-box {
            width: 520px;
            background: linear-gradient(135deg, #ffffff, #eca7ad);
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
        }

        .register-box h2 {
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

        .btn {
            width: 100%;
            padding: 12px;
            background: #3498db;
            border: none;
            color: white;
            font-size: 17px;
            border-radius: 6px;
            cursor: pointer;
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
            text-align: center;
        }

        .success {
            background: #eafaf1;
            color: #27ae60;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            text-align: center;
        }

        .login-link {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
        }

        .login-link a {
            color: #3498db;
            text-decoration: none;
        }
        .form-error {
    background: #ffecec;
    color: #c0392b;
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 15px;
    font-size: 14px;
}

.form-error ul {
    margin: 0;
    padding-left: 18px;
}

    </style>
</head>

<body>

    <div class="register-box">
        <h2>Đăng ký tài khoản</h2>

        <?php if (!empty($errors)): ?>
    <div class="form-error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>


        <?php if ($success): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <input type="text" name="name"
                    value="<?= htmlspecialchars($old['name']) ?>"
                    placeholder="Họ tên">
            </div>


            <div class="form-group">
                <input type="email" name="email"
                    value="<?= htmlspecialchars($old['email']) ?>"
                    placeholder="Email">
            </div>


            <div class="form-group">
                <input type="password" name="password" placeholder="Mật khẩu">
            </div>


            <button type="submit" class="btn">Đăng ký</button>
        </form>

        <div class="login-link">
            Đã có tài khoản? <a href="login.php">Đăng nhập</a>
        </div>
    </div>

</body>

</html>