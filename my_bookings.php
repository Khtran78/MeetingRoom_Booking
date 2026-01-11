<?php
session_start();
require_once __DIR__ . "/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? 'User';
$is_admin = $_SESSION['is_admin'] ?? 0;
$role = $_SESSION['role'] ?? 'user';
$start_time = $_GET['start_time'] ?? '';
$end_time   = $_GET['end_time'] ?? '';
$attendees  = isset($_GET['attendees']) ? (int)$_GET['attendees'] : 0;
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch đặt phòng</title>
    <!-- FullCalendar -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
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

        /* ===== LAYOUT ===== */

        #calendar {
            max-width: 1100px;
            margin: auto;
            background: #fff;
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, .1);
        }

        .calendar-card {
            max-width: 1200px;
            margin: auto;
            padding: 25px;
            background: rgba(255, 255, 255, .9);
            backdrop-filter: blur(12px);
            border-radius: 24px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, .15);
        }

        /* ===== HEADER ===== */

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
        /* ===== USER MENU ===== */
        .user-menu {
            position: relative;
            color: #2c3e50;;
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



        /* ===== FULLCALENDAR ===== */

        .fc-toolbar-title {
            font-size: 22px;
            font-weight: 700;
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

        fc-button {
            border-radius: 10px !important;
            background: #2563eb !important;
            border: none !important;
        }

        .fc-button:hover {
            background: #1d4ed8 !important;
        }

        .fc-timegrid-slot {
            height: 55px !important;
        }

        /* pill chung */
        .fc-event {
            border-radius: 12px !important;
            font-size: 13px;
            font-weight: 600;
            padding: 6px 8px !important;
            transition: .2s;
        }

        /* ===== DIỆT KHUNG XANH FULLCALENDAR ===== */
        /* Chỉ dọn viền xanh – KHÔNG động tới nền */
        .fc .fc-event:focus,
        .fc .fc-event:focus-visible {
            outline: none !important;
            box-shadow: none !important;
        }

        /* lớp wrapper ngoài cùng */
        .fc .fc-event {
            border: none !important;
            box-shadow: none !important;
        }

        /* lớp frame xanh ma */
        .fc .fc-event-main-frame {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
        }

        /* ngăn overlay xanh */
        .fc .fc-event::after {
            display: none !important;
        }

        .fc-timegrid-event {
            min-height: unset !important;
        }


        /* ===== MÀU EVENT ===== */

        .event-pending {
            background: linear-gradient(135deg, #fde047, #facc15) !important;
            border: 2px solid #f59e0b !important;
            color: #713f12 !important;
        }

        .event-approved {
            background: linear-gradient(135deg, #4ade80, #22c55e) !important;
            border: 2px solid #15803d !important;
            color: #052e16 !important;
        }

        .event-rejected {
            background: linear-gradient(135deg, #f87171, #ef4444) !important;
            border: 2px solid #b91c1c !important;
            color: #450a0a !important;
        }

        .event-canceled {
            background: linear-gradient(135deg, #a1a1aa, #71717a) !important;
            border: 2px solid #52525b !important;
            color: #1f1f23 !important;
        }

        /* ===== MODAL ===== */

        .modal {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .6);
            display: none;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(10px);
            z-index: 2000;
        }

        .modal-box {
            background: #fff;
            width: 400px;
            height: 200px;
            border-radius: 22px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .4);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .modal-box {
            position: relative;
            /* cho nút bám theo box */
            padding-top: 25px;
            /* chừa chỗ cho nút X */
        }

        /* nút X */
        .modal-close {
            position: absolute;
            top: 14px;
            right: 16px;

            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: none;
            background: #f1f5f9;
            color: #334155;
            font-size: 18px;
            cursor: pointer;

            display: flex;
            align-items: center;
            justify-content: center;

            transition: 0.2s;
        }

        .modal-close:hover {
            background: #ef4444;
            color: #fff;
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
    <br><br>
    <div class="calendar-card">
        <div id="calendar"></div>
    </div>

    <br>
    <div id="eventModal" class="modal" onclick="closeEventModal(event)">
        <div class="modal-box">
            <button class="modal-close" onclick="closeEventModal()">✕</button>

            <h3 id="m_title"></h3>
            <p id="m_info"></p>
            <div id="m_actions"></div>
        </div>
    </div>


    <script>
        const isAdmin = <?= $is_admin ?>;

        document.addEventListener('DOMContentLoaded', function() {
            const calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
                initialView: 'timeGridWeek',
                locale: 'vi',
                height: 'auto',

                allDaySlot: false,
                eventTimeFormat: {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                },

                slotMinTime: '08:00:00',
                slotMaxTime: '18:00:00',
                nowIndicator: true, // Hiện vạch đỏ giờ hiện tại
                dayMaxEvents: true, // Gộp event khi quá nhiều
                eventDisplay: 'block', // Event dạng card
                slotDuration: '00:30:00', // Mỗi ô 30 phút
                slotLabelInterval: '01:00', // Nhãn giờ cách nhau 1 tiếng

                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'timeGridDay,timeGridWeek,dayGridMonth,listWeek'
                },
                views: {
                    listWeek: {
                        buttonText: 'Danh sách tuần'
                    }
                },

                events: function(fetchInfo, successCallback, failureCallback) {
                    fetch('my_bookings_data.php')
                        .then(res => res.json())
                        .then(data => {
                            data.forEach(event => {
                                if (event.status === 'pending') {
                                    event.classNames = ['event-pending'];
                                } else if (event.status === 'approved') {
                                    event.classNames = ['event-approved'];
                                } else if (event.status === 'rejected') {
                                    event.classNames = ['event-rejected'];
                                } else if (event.status === 'canceled') {
                                    event.classNames = ['event-canceled'];
                                }
                            });

                            successCallback(data);
                        })

                        .catch(err => failureCallback(err));
                },

                eventClick: function(info) {
                    const e = info.event;

                    // Hiển thị thông tin cơ bản
                    m_title.innerText = e.title;
                    const statusMap = {
                        pending: "🟡 Đang chờ duyệt",
                        approved: "🟢 Đã duyệt",
                        rejected: "🔴 Bị từ chối",
                        canceled: "⚫ Đã hủy"
                    };
                    m_info.innerHTML = `
        🕒 ${e.start.toLocaleString()} – ${e.end.toLocaleString()}<br>
        👤 ${e.extendedProps.booked_by || ''}<br>
        ${statusMap[e.extendedProps.status] || e.extendedProps.status}
    `;

                    // Tạo nút hành động
                    let html = '';

                    // 1️⃣ Admin: duyệt/từ chối nếu pending
                    if (isAdmin && e.extendedProps.status === 'pending') {
                        html += `
            <button onclick="doApprove(${e.id})">Duyệt</button>
            <button onclick="doCancel(${e.id})">Từ chối</button>
        `;
                    }

                    // 2️⃣ User: hủy nếu pending và là người tạo
                    if (!isAdmin &&
                        e.extendedProps.status === 'pending' &&
                        e.extendedProps.user_id == <?= $user_id ?>) {
                        html += `
            <button onclick="doUserCancel(${e.id})"
                style="background:#fbbf24;color:#713f12;padding:8px 12px;border:none;border-radius:6px;cursor:pointer;">
                Hủy lịch
            </button>
        `;
                    }

                    m_actions.innerHTML = html;
                    eventModal.style.display = 'flex';
                },


                eventContent: function(arg) {
                    const event = arg.event;
                    let html = `<b>${event.title}</b>`;
                    if (event.extendedProps.booked_by) html += `<br>👤 ${event.extendedProps.booked_by}`;
                    if (event.extendedProps.status) {
                        const statusMap = {
                            pending: "🟡 Đang chờ duyệt",
                            approved: "🟢 Đã duyệt",
                            rejected: "🔴 Bị từ chối",
                            canceled: "⚫ Đã hủy"
                        };
                        html += `<br> ${statusMap[event.extendedProps.status] || event.extendedProps.status}`;
                    }

                    return {
                        html: html
                    };
                }
            });

            calendar.render();
        });

        function toggleUserMenu(event) {
            event.stopPropagation();

            const dropdown = document.getElementById('userDropdown');
            dropdown.style.display =
                dropdown.style.display === 'block' ? 'none' : 'block';
        }

        function doUserCancel(id) {
            if (!confirm("Bạn có chắc muốn hủy lịch này không?")) return;

            fetch(`cancel_booking.php?id=${id}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        eventModal.style.display = 'none';
                        calendar.refetchEvents(); // reload sự kiện mà không cần reload toàn trang
                    } else {
                        alert("Lỗi: " + data.message);
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert("Đã xảy ra lỗi khi hủy lịch.");
                });
        }


        document.addEventListener('click', function(event) {
            const userMenu = document.querySelector('.user-menu');
            const dropdown = document.getElementById('userDropdown');
            if (!userMenu.contains(event.target)) {
                dropdown.style.display = 'none';
            }
        });

        document.addEventListener('mouseover', e => {
            if (e.target.closest('.fc-event')) {
                e.target.closest('.fc-event').style.transform = 'scale(1.04)';
            }
        });
        document.addEventListener('mouseout', e => {
            if (e.target.closest('.fc-event')) {
                e.target.closest('.fc-event').style.transform = 'scale(1)';
            }
        });

        function closeEventModal(e) {
            if (e && e.target.closest('.modal-box')) return; // click trong box thì bỏ qua
            eventModal.style.display = 'none';
        }

        // ESC để đóng
        document.addEventListener('keydown', e => {
            if (e.key === "Escape") eventModal.style.display = 'none';
        });
    </script>
</body>

</html>