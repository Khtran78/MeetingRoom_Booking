<?php
session_start();
require "db.php";

// Chỉ admin mới được thêm user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$error = '';
$user_name = $_SESSION['name'] ?? 'User';
$role = $_SESSION['role'] ?? 'user';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Lấy dữ liệu POST
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
    $can_approve = isset($_POST['can_approve']) ? true : false;
    $permissions = json_encode(['can_approve' => $can_approve]);

    // Kiểm tra thông tin
    if (!$name || !$email || !$password) {
        $error = "Vui lòng điền đầy đủ thông tin";
    } else {
        // Kiểm tra email đã tồn tại
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = "Email này đã được sử dụng";
        } else {
            // Thêm user mới
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                "INSERT INTO users (name, email, password, role, permissions, created_at) VALUES (?,?,?,?,?,NOW())"
            );
            $stmt->bind_param("sssss", $name, $email, $hashed, $role, $permissions);
            if ($stmt->execute()) {
                $_SESSION['toast_success'] = "Đã tạo user '$name' thành công!";
                header("Location: users.php");
                exit;
            } else {
                $error = "Lỗi khi thêm user, vui lòng thử lại.";
            }
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <title>Thêm người dùng</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }

        .header {
            position: sticky;
            top: 0;
            left: 0;
            width: 100%;
            padding: 26px 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 999;
            background: #ffffff;
            box-shadow: 0 12px 45px rgba(0, 0, 0, .18);
        }

        .header h1 {
            font-size: 24px;
        }

        .header-right {
            display: flex;
            align-items: center;
            margin-left: auto;
        }

        .header-right.user {
            gap: 40px;
        }

        .header-right.admin {
            gap: 20px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 30px;
            font-weight: bold;
            min-width: 400px;
        }

        .logo i {
            color: #6c5ce7;
            filter: drop-shadow(0 0 6px rgba(108, 92, 231, .45));
        }

        .logo-text {
            font-size: 40px;
            font-weight: bold;
            background: linear-gradient(45deg, #3498db, #e84393);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 1px;
            text-shadow: 2px 2px 6px rgba(0, 0, 0, .35);
        }

        .logo .icon {
            font-size: 26px;
        }

        /* ===== MENU LINKS ===== */
        .header-links {
            display: flex;
            align-items: center;
            gap: inherit;
            white-space: nowrap;
        }

        .header-links a {
            color: #2c3e50;
            text-decoration: none;
            font-weight: 500;
            font-size: 17px;
            padding: 8px 14px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: .3s;
        }

        .header-links a:hover {
            background: rgba(108, 92, 231, .12);
        }

        /* ===== LOGIN BUTTON ===== */
        .login-btn {
            font-size: 15px;
            padding: 12px 22px;
            border-radius: 22px;
            background: linear-gradient(45deg, #00cec9, #0984e3);
            color: #fff !important;
            text-decoration: none;
            box-shadow: 0 10px 28px rgba(0, 0, 0, .25);
        }

        .user-menu {
            position: relative;
            color: #2c3e50;
            ;
        }

        .user-trigger {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 6px;
            transition: background 0.3s;
        }

        .user-trigger:hover {
            background: #f1f2f6;
            border-radius: 20px;
        }

        .dropdown {
            position: absolute;
            top: 110%;
            right: 0;
            background: #fff;
            min-width: 160px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, .2);
            overflow: hidden;
            display: none;
        }

        .dropdown a {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 15px;
            text-decoration: none;
            color: #333;
        }

        .dropdown a:hover {
            background: #f2f2f2;
        }

        fc-button {
            border-radius: 10px !important;
            background: #2563eb !important;
            border: none !important;
        }

        .card {
            max-width: 500px;
            margin: 60px auto;
            background: #fff;
            padding: 25px;
            border-radius: 18px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, .15);
        }

        h2 {
            margin-bottom: 20px;
        }

        input,
        select {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 8px;
            border: 1px solid #ccc;
        }

        .btn {
            padding: 10px 18px;
            border: none;
            border-radius: 8px;
            background: #16a34a;
            color: #fff;
            cursor: pointer;
        }

        .btn:hover {
            background: #138a36;
        }

        .error {
            color: #dc2626;
            margin-bottom: 10px;
        }

        
    </style>
</head>

<body>
    <?php if (!empty($_SESSION['login_success'])): ?>
        <div class="toast">
            <?= htmlspecialchars($_SESSION['login_success']) ?>
        </div>
        <?php unset($_SESSION['login_success']); ?>
    <?php endif; ?>

    <div class="header">
        <div class="logo">
            <i class="fa-solid fa-calendar-days"></i>
            <span class="logo-text" onclick="window.location.href='index.php'" style="cursor:pointer;">
                MeetingRoom
            </span>

        </div>

        <div class="header-right <?= $role === 'admin' ? 'admin' : 'user' ?>">
            <div class="header-links">
                <!-- USER -->
                <a href="booking.php" onclick="return requireLogin(event)">
                    <i class="fa-solid fa-calendar-check"></i> Đặt phòng
                </a>
                <a href="my_bookings.php" onclick="return requireLogin(event)">
                    <i class="fa-solid fa-list-check"></i> Lịch của tôi
                </a>
                <!-- ADMIN -->
                <?php if ($role === 'admin'): ?>
                    <a href="approve_booking.php"><i class="fa-solid fa-shield-halved"></i> Duyệt lịch</a>
                    <a href="rooms.php"><i class="fa-solid fa-door-open"></i> Phòng họp</a>
                    <a href="users.php"><i class="fa-solid fa-users"></i> Người dùng</a>
                    <a href="booking_logs.php"><i class="fa-solid fa-clipboard-list"></i> Logs</a>
                <?php endif; ?>
            </div>

            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="user-menu">
                    <div class="user-trigger" onclick="toggleUserMenu(event)">
                        <i class="fa-solid fa-user"></i>
                        <span><?= htmlspecialchars($user_name) ?></span>
                        <i class="fa-solid fa-caret-down"></i>
                    </div>
                    <div class="dropdown" id="userDropdown">
                        <a href="profile.php"><i class="fa-solid fa-user-gear"></i> Hồ sơ</a>
                        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="login-btn"><i class="fa-solid fa-right-to-bracket"></i> Đăng nhập</a>
            <?php endif; ?>

        </div>
    </div>
    <div class="card">
        <h2>➕ Thêm người dùng mới</h2>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="post">
            <input type="text" name="name" placeholder="Họ tên" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
            <input type="email" name="email" placeholder="Email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            <input type="password" name="password" placeholder="Mật khẩu" required>
            <select name="role">
                <option value="user" <?= (($_POST['role'] ?? '') === 'user') ? 'selected' : '' ?>>User</option>
                <option value="admin" <?= (($_POST['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Admin</option>
            </select>
            

            <button type="submit" class="btn">Tạo người dùng</button>
        </form>
    </div>
    <script>
        // User menu toggle
        const userMenu = document.querySelector('.user-menu');
        const dropdown = document.querySelector('.dropdown');

        userMenu.addEventListener('click', () => {
            dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
        });

        // Đóng dropdown khi click ngoài
        window.addEventListener('click', (e) => {
            if (!userMenu.contains(e.target)) {
                dropdown.style.display = 'none';
            }
        });
    </script>
</body>

</html>