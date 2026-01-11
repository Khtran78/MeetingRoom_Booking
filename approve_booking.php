<?php
session_start();
require "db.php";

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? 'User';
$is_admin  = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$role = $_SESSION['role'] ?? 'user';
$canApprove = ($role === 'admin' || !empty($_SESSION['can_approve']));

if (!isset($_SESSION['user_id']) || !$canApprove) {
   header("Location: index.php");
   exit;
}

// Lọc theo GET
$where = [];

if (!empty($_GET['room'])) {
   $room_id = (int)$_GET['room'];
   $where[] = "b.room_id = $room_id";
}

if (!empty($_GET['status'])) {
   $status = $conn->real_escape_string($_GET['status']);
   $where[] = "b.status = '$status'";
}

if (!empty($_GET['user'])) {
   $user = $conn->real_escape_string($_GET['user']);
   $where[] = "u.name LIKE '%$user%'";
}

$whereSql = count($where) ? "WHERE " . implode(" AND ", $where) : "";

// Truy vấn chính
$bookings = $conn->query("
SELECT b.*, r.name room, u.name user,
       ua.name approved_name,
       ur.name rejected_name,
       uc.name canceled_name
FROM bookings b
JOIN rooms r ON b.room_id = r.id
JOIN users u ON b.user_id = u.id
LEFT JOIN users ua ON b.approved_by = ua.id
LEFT JOIN users ur ON b.rejected_by = ur.id
LEFT JOIN users uc ON b.canceled_by = uc.id
$whereSql
ORDER BY b.start_time ASC

");
if (!$bookings) {
   die("SQL Error: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
   <title>Quản lý lịch đặt phòng</title>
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

      table {
         width: 100%;
         background: #fff;
         border-radius: 10px;
         border-collapse: collapse;
         overflow: hidden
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

      button {
         padding: 8px 14px;
         border: none;
         border-radius: 6px;
         color: #fff;
         cursor: pointer
      }

      .approve {
         background: #16a34a
      }

      .reject {
         background: #ef4444
      }

      .badge {
         padding: 6px 10px;
         border-radius: 999px;
         font-size: 13px;
         font-weight: bold
      }

      .pending {
         background: #facc15;
         color: #000
      }

      .approved {
         background: #22c55e;
         color: #fff
      }

      .rejected {
         background: #ef4444;
         color: #fff
      }

      .canceled {
         background: #64748b;
         color: #fff
      }

      .time-pill {
         display: inline-block;
         min-width: 140px;
         background: #fff;
         border: 1px solid #e2e8f0;
         border-left: 4px solid #6366f1;
         border-radius: 10px;
         padding: 8px 12px;
      }

      .time-top {
         font-size: 12px;
         color: #64748b;
      }

      .time-bottom {
         margin-top: 2px;
         font-size: 15px;
         font-weight: 600;
         color: #0f172a;
         display: flex;
         align-items: center;
         gap: 6px;
      }

      .toast {
         position: fixed;
         right: 24px;
         bottom: 24px;
         background: #0f172a;
         color: #fff;
         padding: 14px 20px;
         border-radius: 14px;
         box-shadow: 0 15px 40px rgba(0, 0, 0, .4);
         font-size: 14px;
         opacity: 0;
         transform: translateY(20px);
         transition: .4s;
         z-index: 3000;
      }

      .toast.show {
         opacity: 1;
         transform: translateY(0);
      }

      .toast.success {
         background: #16a34a;
      }

      .toast.error {
         background: #dc2626;
      }

      .modal {
         position: fixed;
         inset: 0;
         background: rgba(15, 23, 42, .55);
         display: none;
         align-items: center;
         justify-content: center;
         z-index: 5000;
      }

      .modal-box {
         background: #fff;
         padding: 24px 28px;
         border-radius: 18px;
         width: 360px;
         max-width: 90%;
         box-shadow: 0 25px 60px rgba(0, 0, 0, .45);
         text-align: center;
      }

      .modal-box h3 {
         margin-bottom: 8px;
         font-size: 18px;
         color: #0f172a;
      }

      .modal-box p {
         font-size: 14px;
         color: #334155;
      }

      .canceled {
         background: #64748b;
      }

      .canceled.admin {
         background: #dc2626;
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

            <!-- Duyệt lịch: Admin HOẶC user được cấp quyền -->
            <?php if ($canApprove): ?>
               <a href="approve_booking.php">
                  <i class="fa-solid fa-shield-halved"></i> Duyệt lịch
               </a>
            <?php endif; ?>
            <!-- Chỉ ADMIN -->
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

   <div class="container">
      <h2>📋 Quản lý lịch đặt phòng</h2>
      <br><br>
      <form method="get" style="margin-bottom:20px; display:flex; gap:12px; flex-wrap:wrap;">
         <select name="room" style="padding:6px 10px; border-radius:6px; border:1px solid #ccc;">
            <option value="">-- Chọn Phòng --</option>
            <?php
            $rooms = $conn->query("SELECT id, name FROM rooms ORDER BY name ASC");
            while ($r = $rooms->fetch_assoc()) {
               $selected = (isset($_GET['room']) && $_GET['room'] == $r['id']) ? 'selected' : '';
               echo "<option value='{$r['id']}' $selected>{$r['name']}</option>";
            }
            ?>
         </select>

         <select name="status" style="padding:6px 10px; border-radius:6px; border:1px solid #ccc;">
            <option value="">-- Chọn Trạng thái --</option>
            <?php
            $statuses = ['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối', 'canceled' => 'Hủy'];
            foreach ($statuses as $key => $val) {
               $selected = (isset($_GET['status']) && $_GET['status'] == $key) ? 'selected' : '';
               echo "<option value='$key' $selected>$val</option>";
            }
            ?>
         </select>

         <input type="text" name="user" placeholder="Tên người đặt" value="<?= htmlspecialchars($_GET['user'] ?? '') ?>"
            style="padding:6px 10px; border-radius:6px; border:1px solid #ccc;" />

         <button type="submit" style="background:#38496d; color:white;">🔍 Tìm kiếm</button>
         <a href="index.php" style="padding:6px 10px; border-radius:6px; border:1px solid #38496d; color:#38496d; text-decoration:none;">Xóa lọc</a>
      </form>

      <table>
         <tr>
            <th>Phòng</th>
            <th>Người đặt</th>
            <th>Tiêu đề</th>
            <th>Thời gian</th>
            <th>Trạng thái</th>
            <th>Người thao tác</th>
            <th>Thao tác</th>
         </tr>

         <?php while ($p = $bookings->fetch_assoc()): ?>
            <tr id="booking-<?= $p['id'] ?>">
               <td><?= htmlspecialchars($p['room']) ?></td>
               <td><?= htmlspecialchars($p['user']) ?></td>
               <td><?= htmlspecialchars($p['title']) ?></td>
               <td>
                  <?php
                  $day = date('d/m/Y', strtotime($p['start_time']));
                  $t1  = date('H:i', strtotime($p['start_time']));
                  $t2  = date('H:i', strtotime($p['end_time']));
                  ?>
                  <div class="time-top"><?= $day ?></div>
                  <div class="time-bottom">
                     <i class="fa-regular fa-clock"></i>
                     <?= $t1 ?> – <?= $t2 ?>
                  </div>
               </td>
               <td>
                  <?php
                  switch ($p['status']) {
                     case 'pending':
                        echo "<span class='badge pending'>Chờ duyệt</span>";
                        break;

                     case 'approved':
                        echo "<span class='badge approved'>Đã duyệt</span>";
                        break;

                     case 'rejected':
                        echo "<span class='badge rejected'>Từ chối</span>";
                        break;

                     case 'canceled':
                        echo "<span class='badge canceled'>Đã hủy</span>";
                        break;
                  }
                  ?>
               </td>
               <td>
<?php
if (!empty($p['approved_by'])) {
   echo htmlspecialchars($p['approved_name']);
} elseif (!empty($p['rejected_by'])) {
   echo htmlspecialchars($p['rejected_name']);
} elseif (!empty($p['canceled_by'])) {
   echo htmlspecialchars($p['canceled_name']);
} else {
   echo '—';
}
?>
</td>
               <td>
                  <?php if ($p['status'] == 'pending'): ?>
                     <button class="approve" onclick="handle(<?= $p['id'] ?>,'approve')">Duyệt</button>
                     <button class="reject" onclick="handle(<?= $p['id'] ?>,'reject')">Từ chối</button>
                  <?php elseif ($p['status'] == 'approved' && $role === 'admin'): ?>
   <button class="reject" onclick="handle(<?= $p['id'] ?>,'cancel')">Hủy lịch</button>
<?php else: ?>
   —
<?php endif; ?>
               </td>
            </tr>
         <?php endwhile; ?>

      </table>
   </div>
   <div id="toast" class="toast"></div>
   <div id="confirmModal" class="modal" style="display:none">
      <div class="modal-box">
         <h3>Xác nhận</h3>
         <p id="confirmText"></p>
         <div class="modal-actions" style="margin-top:20px; display:flex; justify-content:center; gap:12px;">
            <button class="reject" onclick="confirmCancel()">Hủy</button>
            <button class="approve" onclick="confirmOK()">OK</button>
         </div>
      </div>
   </div>

   <script>
      function toast(msg, ok = true) {
         const t = document.getElementById("toast");
         t.textContent = msg;
         t.className = "toast show " + (ok ? "success" : "error");
         setTimeout(() => t.classList.remove("show"), 3000);
      }

      function handle(id, type) {

         let text = "";
         if (type === "approve") text = "Bạn chắc chắn muốn DUYỆT booking này?";
         if (type === "reject") text = "Bạn chắc chắn muốn TỪ CHỐI booking này?";
         if (type === "cancel") text = "Bạn chắc chắn muốn HỦY LỊCH này?";

         showConfirm(text, () => {
            fetch("booking_action.php?id=" + id + "&type=" + type)
               .then(r => r.json())
               .then(d => {
   toast(d.message, d.success);
   if (d.success) location.reload();
});
         });
      }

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
   <script>
      let confirmCallback = null;

      function showConfirm(text, callback) {
         confirmCallback = callback;
         document.getElementById("confirmText").innerText = text;
         document.getElementById("confirmModal").style.display = "flex";
      }

      function confirmOK() {
         document.getElementById("confirmModal").style.display = "none";
         if (confirmCallback) confirmCallback();
      }

      function confirmCancel() {
         document.getElementById("confirmModal").style.display = "none";
         confirmCallback = null;
      }
   </script>
   <script>
      // Lấy id booking từ URL ?id=...
      const urlParams = new URLSearchParams(window.location.search);
      const highlightId = urlParams.get('id');

      if (highlightId) {
         const row = document.getElementById('booking-' + highlightId);
         if (row) {
            // Scroll tới row
            row.scrollIntoView({
               behavior: 'smooth',
               block: 'center'
            });

            // Highlight row bằng viền vàng
            row.style.transition = 'background 0.5s, border 0.5s';
            row.style.background = '#fff7c0'; // vàng nhạt
            row.style.border = '2px solid #facc15';

            // Sau 3 giây, trở về màu bình thường
            setTimeout(() => {
               row.style.background = '';
               row.style.border = '';
            }, 3000);
         }
      }
   </script>
</body>

</html>