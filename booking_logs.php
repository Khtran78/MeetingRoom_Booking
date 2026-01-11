<?php
session_start();
require "db.php";

// Chỉ admin mới được truy cập
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? 'User';
$is_admin  = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$role = $_SESSION['role'] ?? 'user';
// Lấy logs
$logs = $conn->query("
    SELECT l.*,
       b.title AS booking_title,
       u.name  AS actor_name
    FROM booking_logs l
    LEFT JOIN bookings b ON l.booking_id = b.id
    LEFT JOIN users u ON l.actor_id = u.id
    ORDER BY l.action_time ASC
");
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📋 Lịch sử hành động Booking</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial;
            background: #f5f5f5;
            margin: 0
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

        h2 {
            margin-bottom: 20px;
            color: #0f172a;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 10px;
            overflow: hidden;
        }

        th,
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #38496d;
            color: #fff;
        }

        tr:hover {
            background: #f1f5f9;
        }

        .badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: bold;
            color: #fff;
        }

        .approved {
            background: #22c55e;
        }

        .rejected {
            background: #ef4444;
        }

        .canceled {
            background: #64748b;
        }

        .pending {
            background: #facc15;
            color: #000;
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px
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
    <div class="container">
        <h2>📋 Lịch sử hành động Booking</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Booking</th>
                    <th>Người thao tác</th>
                    <th>Action</th>
                    <th>Thời gian</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $logs->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['booking_title'] ?? '—') ?></td>
                        <td>
                            <?php
                            if ($row['actor_name']) {
                                echo htmlspecialchars($row['actor_name']);
                                echo " <small>(" . $row['actor_role'] . ")</small>";
                            } else {
                                echo "<i>Người dùng đã bị xóa</i>";
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            $action = $row['action'];
                            $class = match ($action) {
                                'approved' => 'approved',
                                'rejected' => 'rejected',
                                'canceled' => 'canceled',
                                default => 'pending',
                            };
                            ?>
                            <span class="badge <?= $class ?>"><?= ucfirst($action) ?></span>
                        </td>
                        <td><?= $row['action_time'] ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <script>
        function toggleUserMenu(event) {
            event.stopPropagation();
            const dropdown = document.getElementById('userDropdown');
            dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
        }

        window.onclick = function() {
            const dropdown = document.getElementById('userDropdown');
            if (dropdown) {
                dropdown.style.display = 'none';
            }
        }
    </script>
</body>

</html>