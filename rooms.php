<?php
session_start();
require "db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$user_name = $_SESSION['name'] ?? 'Admin';
$role = $_SESSION['role'] ?? 'user';

/* ADD */
if (isset($_POST['add'])) {
    $stmt = $conn->prepare("INSERT INTO rooms(name,capacity,location) VALUES(?,?,?)");
    $stmt->bind_param("sis", $_POST['name'], $_POST['capacity'], $_POST['location']);
    $stmt->execute();
    header("Location: rooms.php");
    exit;
}

/* UPDATE */
if (isset($_POST['save'])) {
    $stmt = $conn->prepare("UPDATE rooms SET name=?,capacity=?,location=?,status=?,updated_at=NOW() WHERE id=?");
    $stmt->bind_param("sissi", $_POST['name'], $_POST['capacity'], $_POST['location'], $_POST['status'], $_POST['id']);
    $stmt->execute();
    header("Location: rooms.php");
    exit;
}

/* DELETE */
if (isset($_GET['del'])) {
    $conn->query("UPDATE rooms SET deleted_at=NOW() WHERE id=" . (int)$_GET['del']);
    header("Location: rooms.php");
    exit;
}

$rooms = $conn->query("SELECT * FROM rooms WHERE deleted_at IS NULL ORDER BY id ASC");
?>


<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <title>Quản lý phòng họp</title>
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

        .container {
            max-width: 1500px;
            margin: 30px auto;
            padding: 0 20px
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
            margin-bottom: 15px
        }

        .card {
            background: white;
            border-radius: 14px;
            padding: 18px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, .08);
            margin-bottom: 20px;
        }

        input,
        select,
        button {
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #ddd;
            outline: none;
        }

        button {
            cursor: pointer
        }

        .btn-add {
            background: #27ae60;
            color: white;
            border: none
        }

        .btn-filter {
            background: #3498db;
            color: white;
            border: none
        }

        .btn-edit {
            background: #f39c12;
            color: white;
            border: none
        }

        .btn-del {
            background: #e74c3c;
            color: white;
            border: none
        }

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            color: white;
        }

        .ok {
            background: #2ecc71
        }

        .maintain {
            background: #f39c12
        }

        table {
            width: 100%;
            background: #fff;
            border-radius: 10px;
            border-collapse: collapse;
            overflow: hidden
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: left
        }

        th {
            background: #38496d;
            color: #fff
        }
        .action-group{
   display:flex;
   gap:8px;
}

.action-group a button{
   border:none;
   padding:7px 14px;
   border-radius:10px;
   font-size:13px;
   font-weight:600;
   cursor:pointer;
   transition:.2s;
}


.action-group{
   display:flex;
   gap:8px;
}

.action-group a button{
   border:none;
   padding:7px 14px;
   border-radius:10px;
   font-size:13px;
   font-weight:600;
   cursor:pointer;
   transition:.2s;
}

.btn-insert{ background:#2563eb; color:white; }
.btn-edit{ background:#f59e0b; color:white; }
.btn-del{ background:#dc2626; color:white; }

.btn-insert:hover{ background:#1d4ed8; }
.btn-edit:hover{ background:#d97706; }
.btn-del:hover{ background:#b91c1c; }

.btn-insert{
   margin-bottom:16px;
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
        <h2>🏢 Quản lý phòng họp</h2><br>
        <a href="room_insert.php">
   <button class="btn-insert">➕ Thêm phòng mới</button>
</a>
        <table>
            <tr>
                <th>Phòng</th>
                <th>Sức chứa</th>
                <th>Vị trí</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>

            <?php while ($r = $rooms->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($r['name']) ?></td>
                    <td><?= $r['capacity'] ?> người</td>
                    <td><?= htmlspecialchars($r['location']) ?></td>
                    <td>
                        <?php if ($r['status'] == "available"): ?>
                            <span class="badge ok">Hoạt động</span>
                        <?php else: ?>
                            <span class="badge maintain">Bảo trì</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-group">
                            <a href="room_edit.php?id=<?= $r['id'] ?>">
                                <button class="btn-edit">Sửa</button>
                            </a>

                            <a href="room_delete.php?id=<?= $r['id'] ?>" 
                                onclick="return confirm('Xóa phòng này?')">
                                <button class="btn-del">Xóa</button>
                            </a>
                        </div>
                    </td>

                </tr>
            <?php endwhile; ?>
        </table>
    </div>
    <script>
        function toggleUserMenu(e) {
            e.stopPropagation();
            const dropdown = document.getElementById("userDropdown");
            dropdown.style.display = dropdown.style.display === "block" ? "none" : "block";
        }

        document.addEventListener("click", function() {
            const dropdown = document.getElementById("userDropdown");
            if (dropdown) dropdown.style.display = "none";
        });
    </script>
</body>

</html>