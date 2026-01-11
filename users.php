<?php
session_start();
require "db.php";

// Kiểm tra admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: login.php");
  exit;
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? 'User';
$role      = $_SESSION['role'] ?? 'user';

// Lấy danh sách user
$users = $conn->query("SELECT * FROM users ORDER BY created_at ASC");
?>
<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quản lý người dùng</title>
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
      margin: 0;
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
      max-width: 1000px;
      margin: 40px auto;
      background: white;
      padding: 25px;
      border-radius: 18px;
      box-shadow: 0 15px 40px rgba(0, 0, 0, .15);
    }

    h2 {
      color: #0f172a;
      margin-bottom: 20px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 15px;
    }

    th,
    td {
      padding: 12px;
      text-align: left;
    }

    th {
      background: #e0e7ff;
      color: #1e3a8a;
    }

    tr:nth-child(even) {
      background: #f8fafc;
    }

    tr.admin-row {
      background: #fff1f2;
    }

    .badge {
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 12px;
      color: white;
    }

    .badge.admin {
      background: #dc2626;
    }

    .badge.user {
      background: #2563eb;
    }

    .btn-del {
      background: #ef4444;
      color: white;
      border: none;
      border-radius: 8px;
      padding: 6px 14px;
      cursor: pointer;
    }

    .btn-add {
      padding: 8px 16px;
      background: #16a34a;
      color: white;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      margin-bottom: 15px;
    }

    .btn-add:hover {
      background: #138a36;
    }

    .toast {
      position: fixed;
      right: 24px;
      bottom: 24px;
      background: #0f172a;
      color: #fff;
      padding: 14px 20px;
      border-radius: 14px;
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

    .switch {
      position: relative;
      display: inline-block;
      width: 50px;
      height: 28px;
    }

    .switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }

    .slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #ccc;
      transition: .4s;
      border-radius: 28px;
    }

    .slider:before {
      position: absolute;
      content: "";
      height: 22px;
      width: 22px;
      left: 3px;
      bottom: 3px;
      background-color: white;
      transition: .4s;
      border-radius: 50%;
    }

    input:checked+.slider {
      background-color: #16a34a;
    }

    input:checked+.slider:before {
      transform: translateX(22px);
    }

    .switch {
      position: relative;
      display: inline-block;
      width: 50px;
      height: 28px;
    }

    .switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }

    .slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #ccc;
      transition: 0.4s;
      border-radius: 28px;
    }

    .slider:before {
      position: absolute;
      content: "";
      height: 22px;
      width: 22px;
      left: 3px;
      bottom: 3px;
      background-color: white;
      transition: 0.4s;
      border-radius: 50%;
    }

    input:checked+.slider {
      background-color: #16a34a;
      /* màu xanh đẹp */
    }

    input:checked+.slider:before {
      transform: translateX(22px);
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
    <h2>👥 Danh sách người dùng</h2>
    <button class="btn-add" onclick="window.location.href='user_add.php'"><i class="fa-solid fa-plus"></i> Thêm người dùng</button>

    <table>
      <tr>
        <th>ID</th>
        <th>Họ tên</th>
        <th>Email</th>
        <th>Vai trò</th>
        <th>Ngày tạo</th>
        <th>Cho phép duyệt lịch</th>
        <th>Thao tác</th>
      </tr>

      <?php while ($u = $users->fetch_assoc()):
        $permissions = json_decode($u['permissions'] ?? '{}', true);
        $can_approve = $permissions['can_approve'] ?? false;
      ?>
        <tr class="<?= $u['role'] == 'admin' ? 'admin-row' : '' ?>" data-user-id="<?= $u['id'] ?>">
          <td><?= $u['id'] ?></td>
          <td><?= htmlspecialchars($u['name']) ?></td>
          <td><?= htmlspecialchars($u['email']) ?></td>
          <td><span class="badge <?= $u['role'] ?>"><?= strtoupper($u['role']) ?></span></td>
          <td><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
          <td>
            <?php if ($u['id'] != $_SESSION['user_id']): ?>
              <label class="switch">
                <input
                  type="checkbox"
                  <?= $u['can_approve'] ? 'checked' : '' ?>
                  onchange="toggleApprove(<?= $u['id'] ?>, this)"
                >
                <span class="slider"></span>
              </label>
            <?php else: ?>
              <i>(Bạn)</i>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($u['id'] != $_SESSION['user_id']): ?>
              <a href="user_delete.php?id=<?= $u['id'] ?>" onclick="return confirm('Xóa người dùng này?')">
                <button class="btn-del">Xóa</button>
              </a>
            <?php else: ?>
              <i>(Bạn)</i>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
    </table>
  </div>

  <div id="toast" class="toast"></div>

  <script>
    function toggleUserMenu(e) {
      e.stopPropagation();
      const dropdown = document.getElementById('userDropdown');
      dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    }
    document.addEventListener('click', () => {
      const dropdown = document.getElementById('userDropdown');
      if (dropdown) dropdown.style.display = 'none';
    });

    function toast(msg, success = true) {
      const t = document.getElementById('toast');
      t.textContent = msg;
      t.className = 'toast show ' + (success ? 'success' : 'error');
      setTimeout(() => t.classList.remove('show'), 3000);
    }

    // AJAX switch "cho phép duyệt lịch"
    function toggleApprove(userId, checkbox) {
      fetch('user_toggle_approve.php?id=' + userId + '&value=' + (checkbox.checked ? 1 : 0))
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            toast('Cập nhật quyền duyệt lịch thành công!');
          } else {
            toast(data.message, false);
            checkbox.checked = !checkbox.checked; // rollback
          }
        }).catch(err => {
          console.error(err);
          toast('Có lỗi xảy ra', false);
          checkbox.checked = !checkbox.checked;
        });
    }
  </script>

</body>

</html>