<?php
session_start();
require_once __DIR__ . "/db.php";

/* HÀM LẤY BOOKING CỦA PHÒNG */
function getRoomBookings($conn, $room_id, $start, $end)
{
    $stmt = $conn->prepare("
        SELECT b.id, b.user_id, b.status, b.start_time, b.end_time, u.name AS booked_by
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        WHERE b.room_id = ?
          AND b.status IN ('pending','approved')
          AND b.start_time < ?
          AND b.end_time > ?
    ");
    $start = date('Y-m-d H:i:s', strtotime($start));
    $end   = date('Y-m-d H:i:s', strtotime($end));
    $stmt->bind_param("iss", $room_id, $end, $start);
    $stmt->execute();
    $bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    return $bookings;
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? 'User';
$is_admin  = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$role = $_SESSION['role'] ?? 'user';
$start_time = $_GET['start_time'] ?? '';
$end_time   = $_GET['end_time'] ?? '';
$attendees = isset($_GET['attendees']) && (int)$_GET['attendees'] > 0
    ? (int)$_GET['attendees']
    : 1;


/* LẤY DANH SÁCH PHÒNG */
$mainRoom = $conn->query("
    SELECT id, name, capacity
    FROM rooms
    WHERE capacity >= $attendees
    ORDER BY capacity ASC
    LIMIT 1
")->fetch_assoc();

if (!$mainRoom) {
    echo "<p style='padding:20px'>❌ Không có phòng nào đủ $attendees người</p>";
    exit;
}
// Kiểm tra phòng chính có bận không
$mainBookings = getRoomBookings($conn, $mainRoom['id'], $start_time, $end_time);
$mainIsBusy = count($mainBookings) > 0;

// Nếu phòng chính bận → tìm phòng gợi ý
$suggestRoom = null;
if ($mainIsBusy) {
    $stmt = $conn->prepare("
        SELECT id, name, capacity
        FROM rooms
        WHERE capacity > ?
        ORDER BY capacity ASC
        LIMIT 1
    ");
    $stmt->bind_param("i", $mainRoom['capacity']);
    $stmt->execute();
    $suggestRoom = $stmt->get_result()->fetch_assoc();
}

// Danh sách phòng sẽ hiển thị
$displayRooms = [$mainRoom];
if ($suggestRoom) $displayRooms[] = $suggestRoom;
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/material_blue.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/rangePlugin.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <title>Đặt phòng họp</title>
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

        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px
        }

        .search-bar {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            background: #fff;
            padding: 15px;
            border-radius: 10px
        }

        .search-bar input,
        .search-bar button {
            padding: 12px;
            font-size: 15px
        }

        .search-bar button {
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 6px
        }

        .room-list {
            margin-top: 30px;
            background: #fff;
            border-radius: 12px
        }

        .room-row {
            display: flex;
            justify-content: space-between;
            padding: 18px;
            border-bottom: 1px solid #eee
        }

        .room-row.available {
            background: #ecfdf5
        }

        .room-row.busy {
            background: #fef2f2
        }

        .btn {
            padding: 10px 18px;
            border: none;
            border-radius: 6px;
            cursor: pointer
        }

        .btn-primary {
            background: #2563eb;
            color: #fff
        }

        .btn-warning {
            background: #facc15
        }

        .btn-danger {
            background: #ef4444;
            color: #fff
        }

        .btn-success {
            background: #16a34a;
            color: #fff
        }

        .btn-disabled {
            background: #cbd5e1
        }

        #bookingModal {
            position: fixed;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            background: rgba(15, 23, 42, .6);
            backdrop-filter: blur(6px);
            z-index: 999;
        }

        .modal-content {
            background: #fff;
            width: 100%;
            max-width: 520px;
            border-radius: 22px;
            padding: 28px 26px;
            animation: pop .25s ease;
            box-shadow: 0 25px 50px rgba(0, 0, 0, .25);
        }

        @keyframes pop {
            from {
                transform: scale(.9);
                opacity: 0
            }

            to {
                transform: scale(1);
                opacity: 1
            }
        }

        .modal-content h3 {
            margin: 0 0 15px;
            color: #0f172a;
        }

        .booking-summary {
            background: linear-gradient(135deg, #eff6ff, #f0fdfa);
            border-radius: 16px;
            padding: 16px;
            display: grid;
            gap: 8px;
            font-size: 15px;
        }

        .modal-content input[type=text] {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #c7d2fe;
            border-radius: 12px;
            outline: none;
            font-size: 15px;
            margin-top: 12px;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 18px;
        }

        #toastBox {
            position: fixed;
            top: 30px;
            right: 30px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .toast {
            min-width: 260px;
            background: white;
            padding: 14px 18px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, .2);
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn .3s ease;
        }

        .toast.success {
            border-left: 5px solid #22c55e;
        }

        .toast.error {
            border-left: 5px solid #ef4444;
        }

        .toast.info {
            border-left: 5px solid #3b82f6;
        }

        @keyframes slideIn {
            from {
                transform: translateX(40px);
                opacity: 0
            }

            to {
                transform: translateX(0);
                opacity: 1
            }
        }
    </style>
</head>

<body>
    <div id="toastBox"></div>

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

    <div class="container">
        <form class="search-bar" method="GET">
            <input type="text" id="startPicker" name="start_time"
                placeholder="Thời gian bắt đầu" required
                value="<?= htmlspecialchars($start_time) ?>">

            <input type="text" id="endPicker" name="end_time"
                placeholder="Thời gian kết thúc" required
                value="<?= htmlspecialchars($end_time) ?>">

            <input type="number" name="attendees" min="1" step="1"
                placeholder="Số người tham dự"
                value="<?= $attendees ?>">

            <button>Tìm phòng</button>
        </form>

        <?php if ($start_time && $end_time): ?>
            <div class="room-list">
                <?php foreach ($displayRooms as $room): ?>
                    <?php
                    $bookings = getRoomBookings($conn, $room['id'], $start_time, $end_time);

                    $approved = null;    // booking đã duyệt
                    $pending = null;     // booking đang chờ người khác
                    $pendingOfMe = null; // booking pending của chính mình

                    foreach ($bookings as $b) {
                        if ($b['status'] === 'approved') $approved = $b;
                        if ($b['status'] === 'pending') {
                            if ($b['user_id'] == $user_id) $pendingOfMe = $b;
                            else $pending = $b;
                        }
                    }
                    $isBooked = ($approved || $pending);
                    $isFit    = $room['capacity'] >= $attendees;

                    ?>

                    <div class="room-row <?= ($isBooked) ? 'busy' : 'available' ?>">
                        <div>
                            <h3><?= htmlspecialchars($room['name']) ?></h3>
                            <p>👥 <?= $room['capacity'] ?> người</p>

                            <?php if ($is_admin && ($pending || $approved)): ?>
                                <?php $b = $pending ?? $approved; ?>
                                <p>
                                    👤 <?= htmlspecialchars($b['booked_by']) ?><br>
                                    🕘 <?= date('d/m/Y H:i', strtotime($b['start_time'])) ?>
                                    – <?= date('H:i', strtotime($b['end_time'])) ?><br>
                                    <b><?= $b['status'] == 'pending' ? '🟡 Đang chờ duyệt' : '🟢 Đã duyệt' ?></b>
                                </p>

                            <?php elseif ($pendingOfMe): ?>
                                <p>🟡 Bạn đang chờ duyệt</p>

                            <?php elseif ($pending || $approved): ?>
                                <p>🔴 Đã có người đặt</p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <?php
                            $myPending  = $pendingOfMe;
                            $myApproved = ($approved && $approved['user_id'] == $user_id) ? $approved : null;
                            ?>

                            <?php if ($is_admin && $pending): ?>
                                <a href="approve_booking.php?id=<?= $pending['id'] ?>" class="btn btn-primary" style="margin-right:5px;">Trang duyệt</a>
                                <button class="btn btn-success" onclick="approveBooking(<?= $pending['id'] ?>)">Duyệt</button>
                                <button class="btn btn-danger" onclick="rejectBooking(<?= $pending['id'] ?>)">Từ chối</button>

                            <?php elseif ($is_admin && $myApproved): ?>
                                <span class="btn btn-success">Đã duyệt</span>
                                <button class="btn btn-danger" onclick="cancelBooking(<?= $myApproved['id'] ?>)">Hủy</button>

                            <?php elseif ($myPending): ?>
                                <span class="btn btn-warning">Đang chờ duyệt</span>
                                <button class="btn btn-danger" onclick="cancelBooking(<?= $myPending['id'] ?>)">Hủy</button>

                            <?php elseif ($isBooked): ?>
                                <button class="btn btn-disabled">Đã có người đặt</button>

                            <?php elseif (!$isFit): ?>
                                <button class="btn btn-disabled">Không đủ chỗ (<?= $room['capacity'] ?> người)</button>

                            <?php else: ?>
                                <button class="btn btn-primary"
                                    onclick="openBookingModal(
                        <?= $room['id'] ?>,
                        '<?= htmlspecialchars($room['name'], ENT_QUOTES) ?>',
                        '<?= $start_time ?>',
                        '<?= $end_time ?>',
                        <?= $attendees ?>
                    )">Đặt phòng</button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

            </div>
        <?php endif; ?>


    </div>

    <!-- MODAL -->
    <div id="bookingModal">
        <div class="modal-content">
            <h3>📌 Xác nhận đặt phòng</h3>

            <form id="bookingForm">
                <input type="hidden" name="room_id" id="room_id">
                <input type="hidden" name="start_time" id="start_time_m">
                <input type="hidden" name="end_time" id="end_time_m">
                <input type="hidden" name="attendees" id="attendees_m">

                <div class="booking-summary">
                    <p>🏢 <b>Phòng:</b> <span id="room_name"></span></p>
                    <p>⏰ <b>Thời gian:</b> <span id="time_range"></span></p>
                    <p>👥 <b>Số người:</b> <span id="att_text"></span></p>
                </div>


                <input type="text" name="title" placeholder="Tiêu đề cuộc họp" required>

                <div class="modal-actions">
                    <button type="button" onclick="closeModal()" class="btn btn-disabled">Hủy</button>
                    <button class="btn btn-primary">Xác nhận</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('bookingModal');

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

        function openBookingModal(id, name, s, e, a) {
            room_id.value = id;
            start_time_m.value = s;
            end_time_m.value = e;
            attendees_m.value = a;
            room_name.innerText = name;
            att_text.innerText = a + " người";
            time_range.innerText = formatRange(s, e);
            modal.style.display = 'flex';
        }

        function closeModal() {
            modal.style.display = 'none';
        }

        bookingForm.onsubmit = function(e) {
            e.preventDefault();

            fetch('booking_create.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: new FormData(bookingForm)
                })
                .then(res => res.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        closeModal();
                        location.reload();
                    }
                })
                .catch(err => {
                    alert("Lỗi gửi booking!");
                    console.error(err);
                });
        };


        function approveBooking(id) {
            if (!confirm('Duyệt booking này?')) return;
            fetch('admin_approve.php?id=' + id)
                .then(r => r.json())
                .then(d => {
                    showToast(d.message, d.success ? 'success' : 'error');
                    if (d.success) setTimeout(() => location.reload(), 1200);
                });
        }


        function cancelBooking(id) {
            if (!confirm('Hủy booking này?')) return;

            fetch('cancel_booking.php?id=' + id)
                .then(r => r.json())
                .then(d => {
                    showToast(d.message, d.success ? 'success' : 'error');
                    if (d.success) setTimeout(() => location.reload(), 1200);
                })
                .catch(() => showToast("Lỗi kết nối server", "error"));
        }

        function rejectBooking(id) {
            if (!confirm('Từ chối booking này?')) return;

            fetch('admin_reject.php?id=' + id)
                .then(r => r.json())
                .then(d => {
                    showToast(d.message, d.success ? 'success' : 'error');
                    if (d.success) setTimeout(() => location.reload(), 1200);
                })
                .catch(() => showToast("Lỗi kết nối server", "error"));
        }



        function formatRange(s, e) {
            const S = new Date(s.replace(" ", "T"));
            const E = new Date(e.replace(" ", "T"));

            return S.toLocaleDateString('vi-VN', {
                    weekday: 'long',
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric'
                }) +
                ' · ' + S.toLocaleTimeString('vi-VN', {
                    hour: '2-digit',
                    minute: '2-digit'
                }) +
                ' – ' + E.toLocaleTimeString('vi-VN', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
        }

        document.querySelector('[name="attendees"]').addEventListener('input', function() {
            if (this.value < 1) this.value = 1;
        });

        function showToast(msg, type = 'info') {
            const box = document.getElementById("toastBox");
            const div = document.createElement("div");
            div.className = "toast " + type;
            div.innerHTML = msg;
            box.appendChild(div);
            setTimeout(() => div.remove(), 3500);
        }
    </script>
    <script>
        const officeConfig = {
            enableTime: true,
            time_24hr: true,
            minuteIncrement: 30,

            // LƯU NGẦM – gửi server
            dateFormat: "Y-m-d H:i",

            // HIỂN THỊ CHO NGƯỜI DÙNG
            altInput: true,
            altFormat: "d/m/Y H:i",

            minDate: "today",
            disable: [d => d.getDay() === 0 || d.getDay() === 6],
            locale: {
                firstDayOfWeek: 1
            },
            minTime: "08:00",
            maxTime: "17:00",
            defaultHour: 8,
            defaultMinute: 0,
        };

        flatpickr("#startPicker", officeConfig);
        flatpickr("#endPicker", officeConfig);
    </script>

</body>

</html>