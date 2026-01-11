<?php
session_start();
require "db.php";

if (!isset($_SESSION['user_id'])) {
   header("Location: login.php");
   exit;
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? 'User';
$role = $_SESSION['role'] ?? 'user';

// Lấy thông tin người dùng
$u = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();

// Xử lý cập nhật thông tin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
   $new_name  = trim($_POST['name']);
   $new_email = trim($_POST['email']);

   if ($new_name === '' || $new_email === '') {
      $error = "Tên và email không được để trống!";
   } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
      $error = "Email không hợp lệ!";
   } else {
      $stmt = $conn->prepare("UPDATE users SET name=?, email=? WHERE id=?");
      $stmt->bind_param("ssi", $new_name, $new_email, $user_id);
      if ($stmt->execute()) {
         $_SESSION['name'] = $new_name; // cập nhật session
         $success = "Cập nhật thông tin thành công!";
         $u['name'] = $new_name;
         $u['email'] = $new_email;
      } else {
         $error = "Có lỗi xảy ra, vui lòng thử lại!";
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
   <title>Trang cá nhân</title>
   <style>
      * {
         margin: 0;
         padding: 0;
         box-sizing: border-box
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

      .card {
         max-width: 700px;
         margin: 40px auto;
         background: #fff;
         padding: 25px;
         border-radius: 18px;
         box-shadow: 0 15px 40px rgba(0, 0, 0, .15)
      }

      h2 {
         color: #0f172a
      }

      .row {
         margin-bottom: 14px
      }

      label {
         font-weight: 600
      }

      input {
         width: 100%;
         padding: 10px;
         border-radius: 10px;
         border: 1px solid #ddd
      }

      button {
         background: #2563eb;
         color: white;
         border: none;
         padding: 10px 18px;
         border-radius: 12px;
         cursor: pointer
      }
   </style>
</head>

<body>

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
      <h2>👤 Hồ sơ của bạn</h2>

      <?php if (!empty($error)): ?>
         <div style="color:red;margin-bottom:15px"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <?php if (!empty($success)): ?>
         <div style="color:green;margin-bottom:15px"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <form method="post" action="profile.php">
         <div class="row">
            <label>Họ tên</label>
            <input type="text" name="name" value="<?= htmlspecialchars($u['name']) ?>" required>
         </div>

         <div class="row">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($u['email']) ?>" required>
         </div>

         <div class="row" style="display:flex;gap:10px">
            <button type="submit" name="update_profile">Cập nhật thông tin</button>
            <button type="button" onclick="window.location.href='index.php'" style="background:#aaa">Hủy</button>
         </div>
      </form>
   </div>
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
</script>
</body>

</html>