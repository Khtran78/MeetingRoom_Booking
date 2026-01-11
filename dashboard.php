<?php
require_once __DIR__ . "/auth.php";

$user_name = $_SESSION['name'] ?? 'User';
$role = $_SESSION['role'] ?? 'user';

?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <title>Trang chủ - Đặt phòng họp</title>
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

        .toast {
            position: fixed;
            top: 20px;
            right: 20px;

            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: #fff;
            padding: 15px 25px;
            border-radius: 8px;

            font-size: 16px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);

            z-index: 9999;
            animation: fadeOut 2s forwards;
        }

        @keyframes fadeOut {
            0% {
                opacity: 1;
                transform: translateY(0);
            }

            70% {
                opacity: 1;
            }

            100% {
                opacity: 0;
                transform: translateY(-10px);
            }
        }


        .header {
            background: #2c3e50;
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 24px;
        }

        .user-menu {
            position: relative;
            color: #fff;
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
            background: rgba(255, 255, 255, 0.15);
        }

        .dropdown {
            position: absolute;
            top: 110%;
            right: 0;

            background: #fff;
            min-width: 160px;
            border-radius: 8px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);

            display: none;
            overflow: hidden;
            z-index: 1000;
        }

        .dropdown a {
            display: flex;
            align-items: center;
            gap: 8px;

            padding: 12px 15px;
            text-decoration: none;
            color: #333;
            font-size: 14px;
        }

        .dropdown a:hover {
            background: #f2f2f2;
        }

        .container {
            position: relative;

            max-width: 1800px;
            height: 760px;
            padding: 80px 50px;

            background-image: url("assets/images/meetingroom-2.jpg");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        .container::before {
            content: "";
            position: absolute;
            inset: 0;

            background: rgba(104, 105, 112, 0.45);
            z-index: 0;
        }

        .container>* {
            position: relative;
            z-index: 1;
        }


        .welcome {
            background: rgba(255, 255, 255, 0.92);
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .menu {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .menu-item {
            background: rgba(255, 255, 255, 0.92);
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            text-align: center;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .menu-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
        }

        .menu-item a {
            text-decoration: none;
            color: #2c3e50;
        }

        .menu-item h3 {
            margin-bottom: 10px;
            color: #3498db;
        }

        .menu-item p {
            color: #7f8c8d;
            font-size: 14px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 22px;
            font-weight: bold;
            color: #fff;
        }

        .logo-text {
            font-size: 32px;
            font-weight: bold;
            background-clip: text;
            background: linear-gradient(45deg, #3498db, #e84393);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 1px;
            text-shadow:
                2px 2px 6px rgba(0, 0, 0, 0.35);
        }

        .logo .icon {
            font-size: 26px;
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
            <span class="logo-text">MeetingRoom</span>
        </div>

        <div class="user-menu">
            <div class="user-trigger" onclick="toggleUserMenu()">
                <i class="fa-solid fa-user"></i>
                <span><?= htmlspecialchars($user_name) ?></span>
                <i class="fa-solid fa-caret-down"></i>
            </div>

            <div class="dropdown" id="userDropdown">
                <a href="logout.php">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Đăng xuất
                </a>
            </div>
        </div>

    </div>

    <div class="container">

        <div class="welcome">
            <h2>Chào mừng đến hệ thống đặt phòng họp!</h2>
            <p>Chọn chức năng bên dưới để bắt đầu</p>
        </div>

        <div class="menu">

            <div class="menu-item">
                <a href="booking.php">
                    <h3>Đặt phòng</h3>
                    <p>Đặt phòng họp cho cuộc họp của bạn</p>
                </a>
            </div>

            <div class="menu-item">
                <a href="my_bookings.php">
                    <h3>Lịch đặt của tôi</h3>
                    <p>Xem và quản lý các đặt phòng</p>
                </a>
            </div>

            <div class="menu-item">
                <a href="rooms.php">
                    <h3>Phòng họp</h3>
                    <p>Xem danh sách các phòng họp</p>
                </a>
            </div>

            <div class="menu-item">
                <a href="profile.php">
                    <h3>Hồ sơ</h3>
                    <p>Cập nhật thông tin tài khoản</p>
                </a>
            </div>

            <?php if ($_SESSION['role'] === 'admin'): ?>
                <div class="menu-item">
                    <a href="users.php">
                        <h3>Quản lý người dùng</h3>
                        <p>Dành cho quản trị viên</p>
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </div>

</body>
<script>
    function toggleUserMenu() {
        const dropdown = document.getElementById('userDropdown');
        if (dropdown.style.display === 'block') {
            dropdown.style.display = 'none';
        } else {
            dropdown.style.display = 'block';
        }
    }

    document.addEventListener('click', function(event) {
        const userMenu = document.querySelector('.user-menu');
        const dropdown = document.getElementById('userDropdown');
        if (!userMenu.contains(event.target)) {
            dropdown.style.display = 'none';
        }
    });
</script>

</html>