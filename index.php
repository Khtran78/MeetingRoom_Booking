<?php
session_start();

$role = $_SESSION['role'] ?? '';
$user_name = $_SESSION['name'] ?? 'User';
$canApprove = ($role === 'admin' || !empty($_SESSION['can_approve']));
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <title>Home Page</title>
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
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            padding: 30px 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 999;

            background: linear-gradient(to bottom,
                    rgba(0, 0, 0, .45),
                    rgba(0, 0, 0, .05));

            transition: .4s ease;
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

        .header.scrolled {
            background: #ffffff;
            box-shadow: 0 12px 45px rgba(0, 0, 0, .18);
        }

        .header.scrolled .header-links a,
        .header.scrolled .user-trigger {
            color: #2c3e50 !important;
        }

        .header.scrolled .logo i {
            color: #6c5ce7;
            filter: drop-shadow(0 0 6px rgba(108, 92, 231, .45));
        }

        .header-links a {
            font-size: 20px;
            padding: 12px 20px;
        }

        .header-links {
            display: flex;
            align-items: center;
            gap: inherit;
            white-space: nowrap;
            flex-wrap: nowrap;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .header-links::-webkit-scrollbar {
            display: none;
        }

        .header-links a {
            color: #fff;
            text-decoration: none;
            font-weight: 500;
            font-size: 17px;
            padding: 8px 12px;
            border-radius: 20px;
            transition: .3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .header-links a span,
        .header-links a {
            white-space: nowrap;
        }

        .header-links a:hover {
            background: rgba(255, 255, 255, 0.18);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 30px;
            font-weight: bold;
            color: #fff;
            min-width: 400px;
        }

        .logo-text {
            font-size: 40px;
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

        .login-btn {
            font-size: 15px;
            padding: 12px 20px;
            border-radius: 22px;
            background: linear-gradient(45deg, #00cec9, #0984e3);
            color: #fff !important;
            text-decoration: none;
            box-shadow: 0 10px 28px rgba(0, 0, 0, .25);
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

        .hero {
            position: relative;
            min-height: 90vh;
            background: linear-gradient(rgba(0, 0, 0, .55), rgba(0, 0, 0, .6)),
                url("assets/images/meetingroom-2.jpg") center/cover;
            display: flex;
            align-items: center;
            padding: 0 8%;
            color: #fff;
        }

        .hero::after {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 30% 40%, rgba(108, 92, 231, .35), transparent 55%),
                radial-gradient(circle at 70% 60%, rgba(52, 152, 219, .35), transparent 55%);
            pointer-events: none;
        }

        .hero-box {
            max-width: 620px;
        }

        .hero-box h1 {
            font-size: 48px;
            line-height: 1.2;
            margin-bottom: 20px;
        }

        .hero-box p {
            font-size: 18px;
            color: #eee;
            margin-bottom: 30px;
        }

        .hero-box a {
            background: #3498db;
            padding: 14px 28px;
            border-radius: 30px;
            color: #fff;
            text-decoration: none;
            font-size: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, .3);
        }

        .feature-panel {
            margin-top: -120px;
            padding: 0 8%;
        }

        .feature-box {
            background: rgba(255, 255, 255, .78);
            backdrop-filter: blur(18px);
            border-radius: 28px;
            padding: 60px 60px 45px;
            box-shadow: 0 40px 90px rgba(0, 0, 0, .25);
        }

        .feature-head {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 8px;
        }

        .feature-head i {
            font-size: 22px;
            color: #6c5ce7;
        }

        .feature-head b {
            display: inline;
            font-size: 20px;
            color: #6c5ce7;
        }

        .feature-title {
            font-size: 22px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 25px;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 32px;
        }

        .feature-item {
            display: flex;
            flex-direction: column;
            border-radius: 20px;
            min-height: 360px;
            background: #fff;
            box-shadow: 0 18px 55px rgba(0, 0, 0, .18);
            transition: .35s ease;
            color: #2c3e50;
            text-decoration: none;
        }

        .feature-item:visited {
            color: #2c3e50;
        }

        .feature-thumb {
            height: 300px;
            width: 100%;
            background-size: cover;
            background-position: center;
        }

        .feature-body {
            padding: 22px 22px 26px;
            text-align: center;
        }

        .feature-body b {
            font-size: 20px;
            margin-bottom: 6px;
        }

        .feature-body small {
            opacity: .7;
        }

        .feature-item:hover {
            transform: translateY(-8px);
            box-shadow: 0 30px 70px rgba(0, 0, 0, .28);
        }

        .page-section {
            margin-top: 100px;
            padding: 80px 1%;
            background: #f5f7fb;
        }

        .page-section.white {
            background: #fff;
        }

        .feature-item {
            position: relative;
            overflow: hidden;
        }

        .feature-item::before {
            content: "";
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            opacity: .12;
            transition: .4s;
            z-index: 0;
        }

        .feature-item:hover::before {
            opacity: .25;
        }

        .feature-item>* {
            position: relative;
            z-index: 1;
        }

        .feature-booking .feature-thumb {
            background-image: url("assets/images/booking.jpg")
        }

        .feature-my-bookings .feature-thumb {
            background-image: url("assets/images/my_bookings.jpg")
        }

        .feature-profile .feature-thumb {
            background-image: url("assets/images/profile.jpg")
        }

        .feature-approve-bookings .feature-thumb {
            background-image: url("assets/images/approve_bookings.jpg")
        }

        .feature-rooms .feature-thumb {
            background-image: url("assets/images/rooms.jpg")
        }

        .feature-users .feature-thumb {
            background-image: url("assets/images/users.jpg")
        }

        .feature-logs .feature-thumb {
            background-image: url("assets/images/logs.jpg")
        }
    </style>
    <script>
        const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
    </script>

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
                <?php if ($role === 'admin' || !empty($_SESSION['can_approve'])): ?>
                    <a href="approve_booking.php">
                        <i class="fa-solid fa-shield-halved"></i> Duyệt lịch
                    </a>
                <?php endif; ?>

                <?php if ($role === 'admin'): ?>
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


    <div class="hero">
        <div class="hero-box">
            <h1>Hệ thống đặt phòng họp thông minh</h1>
            <p>Quản lý – đặt lịch – duyệt phòng chỉ trong vài giây</p>
            <a href="booking.php" onclick="return requireLogin(event)">Đặt phòng ngay</a>
        </div>
    </div>

    <div class="page-section white">
        <div class="feature-panel">
            <div class="feature-box">
                <div class="feature-title">Chức năng của bạn</div>
                <div class="feature-grid">
                    <!-- USER -->
                    <a href="booking.php" class="feature-item feature-booking" onclick="return requireLogin(event)">
                        <div class="feature-thumb"></div>
                        <div class="feature-body">
                            <div class="feature-head">
                                <i class="fa-solid fa-calendar-check"></i>
                                <b>Đặt phòng</b>
                            </div>
                            <small>Tạo lịch họp mới</small>
                        </div>
                    </a>

                    <a href="my_bookings.php" class="feature-item feature-my-bookings" onclick="return requireLogin(event)">
                        <div class="feature-thumb"></div>
                        <div class="feature-body">
                            <div class="feature-head">
                                <i class="fa-solid fa-list-check"></i>
                                <b>Lịch của tôi</b>
                            </div>
                            <small>Quản lý lịch đã đặt</small>
                        </div>
                    </a>

                    <!-- ADMIN -->
                    <?php if ($canApprove): ?>
                        <a href="approve_booking.php" class="feature-item feature-approve-bookings">
                            <div class="feature-thumb"></div>
                            <div class="feature-body">
                                <div class="feature-head">
                                    <i class="fa-solid fa-shield-halved"></i>
                                    <b>Duyệt lịch</b>
                                </div>
                                <small>Quản lý booking</small>
                            </div>
                        </a>
                    <?php endif; ?>
                    <?php if ($role === 'admin'): ?>
                        <a href="rooms.php" class="feature-item feature-rooms">
                            <div class="feature-thumb"></div>
                            <div class="feature-body">
                                <div class="feature-head">
                                    <i class="fa-solid fa-door-open"></i>
                                    <b>Phòng họp</b>
                                </div>
                                <small>Danh sách phòng</small>
                            </div>
                        </a>

                        <a href="users.php" class="feature-item feature-users">
                            <div class="feature-thumb"></div>
                            <div class="feature-body">
                                <div class="feature-head">
                                    <i class="fa-solid fa-users"></i>
                                    <b>Người dùng</b>
                                </div>
                                <small>Quản lý tài khoản</small>
                            </div>
                        </a>

                        <a href="booking_logs.php" class="feature-item feature-logs">
                            <div class="feature-thumb"></div>
                            <div class="feature-body">
                                <div class="feature-head">
                                    <i class="fa-solid fa-clipboard-list"></i>
                                    <b>Logs</b>
                                </div>
                                <small>Nhật ký hệ thống</small>
                            </div>
                        </a>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
    <div id="loginModal" style="display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,0.45);
    z-index:9999;
    align-items:center;
    justify-content:center;">

        <div style="
        background:#fff;
        padding:25px 30px;
        border-radius:10px;
        width:360px;
        text-align:center;
        box-shadow:0 10px 30px rgba(0,0,0,.3);">

            <h3 style="margin-bottom:10px;color:#2c3e50">
                🔒 Yêu cầu đăng nhập
            </h3>
            <p style="margin-bottom:20px;color:#555">
                Bạn cần đăng nhập để sử dụng chức năng này
            </p>

            <div style="display:flex;gap:10px;justify-content:center">
                <a href="login.php"
                    style="padding:10px 16px;
               background:#3498db;
               color:#fff;
               border-radius:6px;
               text-decoration:none">
                    Đăng nhập
                </a>

                <button onclick="closeLoginModal()"
                    style="padding:10px 16px;
                border:none;
                background:#ccc;
                border-radius:6px;
                cursor:pointer">
                    Hủy
                </button>
            </div>
        </div>
    </div>

</body>
<script>
    function toggleUserMenu(event) {
        event.stopPropagation();

        const dropdown = document.getElementById('userDropdown');
        dropdown.style.display =
            dropdown.style.display === 'block' ? 'none' : 'block';
    }


    document.addEventListener('click', function(event) {
        const userMenu = document.querySelector('.user-menu');
        const dropdown = document.getElementById('userDropdown');
        if (!userMenu.contains(event.target)) {
            dropdown.style.display = 'none';
        }
    });

    function requireLogin(event) {
        if (!isLoggedIn) {
            event.preventDefault();
            document.getElementById('loginModal').style.display = 'flex';
            return false;
        }
        return true;
    }

    function closeLoginModal() {
        document.getElementById('loginModal').style.display = 'none';
    }

    window.addEventListener('scroll', () => {
        document.querySelector('.header')
            .classList.toggle('scrolled', window.scrollY > 40);
    });
</script>


</html>