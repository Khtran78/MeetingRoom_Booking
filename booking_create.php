<?php
ob_clean();
error_reporting(0);
ini_set('display_errors', 0);
header("Content-Type: application/json; charset=UTF-8");

session_start();
require "db.php";



// timezone chuẩn VN
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập']);
    exit;
}

// Lấy dữ liệu POST
$room_id = (int)($_POST['room_id'] ?? 0);
$title   = trim($_POST['title'] ?? '');
$start   = $_POST['start_time'] ?? '';
$end     = $_POST['end_time'] ?? '';
$count   = max(1, (int)($_POST['attendees'] ?? 1)); 
$is_admin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
$status = $is_admin ? 'approved' : 'pending';
$approved_by = $is_admin ? $_SESSION['user_id'] : null;
$approved_at = $is_admin ? date('Y-m-d H:i:s') : null;


// Check dữ liệu bắt buộc
if (!$room_id || !$title || !$start || !$end) {
    echo json_encode(['success'=>false,'message'=>'Thiếu dữ liệu bắt buộc']);
    exit;
}

// Chuyển sang timestamp
$start_ts = strtotime($start);
$end_ts   = strtotime($end);
$now_ts   = time();

// Kiểm tra thời gian bắt đầu trong quá khứ
if ($start_ts < $now_ts) {
    echo json_encode(['success'=>false,'message'=>'Không thể đặt lịch trong quá khứ!']);
    exit;
}

// Thời gian kết thúc > bắt đầu
if ($end_ts <= $start_ts) {
    echo json_encode(['success'=>false,'message'=>'Thời gian kết thúc phải sau thời gian bắt đầu!']);
    exit;
}

// Check ngày Thứ 2-6
$day = date('N', $start_ts); // 1-7
if ($day >= 6) {
    echo json_encode(['success'=>false,'message'=>'Chỉ được đặt từ Thứ 2 đến Thứ 6']);
    exit;
}

// Check giờ hành chính 08:00-17:00
$hour = (int)date('H', $start_ts);
if ($hour < 8 || $hour >= 17) {
    echo json_encode(['success'=>false,'message'=>'Chỉ được đặt trong giờ hành chính 08:00 – 17:00']);
    exit;
}

// Trạng thái: admin tự duyệt, user pending
$status = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? 'approved' : 'pending';

// Chuẩn hóa datetime format MySQL
$startFmt = date('Y-m-d H:i:s', $start_ts);
$endFmt   = date('Y-m-d H:i:s', $end_ts);

// --------------------
// Tái sử dụng booking đã hủy của chính user
// --------------------
$reuse = $conn->prepare("
    SELECT id FROM bookings
    WHERE room_id = ? AND user_id = ? AND status='canceled' 
      AND start_time=? AND end_time=?
");
$reuse->bind_param("iiss", $room_id, $_SESSION['user_id'], $startFmt, $endFmt);
$reuse->execute();
$reuse->store_result();

if ($reuse->num_rows > 0) {
    $reuse->bind_result($old_id);
    $reuse->fetch();

    // Cập nhật lại booking
    $up = $conn->prepare("
        UPDATE bookings
        SET title=?, attendees_count=?, status='pending', updated_at=NOW()
        WHERE id = ?
    ");
    $up->bind_param("sii", $title, $count, $old_id);
    $up->execute();

    // Gửi mail
    require "Mail/BookingMailer.php";
    $mailer = new BookingMailer(['noreply.system.bookingroom@gmail.com']);

    $info = $conn->prepare("
        SELECT b.title, r.name AS room_name, b.start_time, b.end_time, b.attendees_count
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        WHERE b.id = ?
    ");
    $info->bind_param("i", $old_id);
    $info->execute();
    $booking = $info->get_result()->fetch_assoc();

    $userName = $_SESSION['user_name'] ?? 'User';
    $userEmail = $_SESSION['user_email'] ?? '';

    // fallback email từ DB
    if (empty($userEmail)) {
        $uStmt = $conn->prepare("SELECT name,email FROM users WHERE id=?");
        $uStmt->bind_param("i", $_SESSION['user_id']);
        $uStmt->execute();
        $uStmt->bind_result($dbName,$dbEmail);
        if ($uStmt->fetch()) {
            $userName = $dbName ?: $userName;
            $userEmail = $dbEmail ?: $userEmail;
        }
        $uStmt->close();
    }

    if (!empty($userEmail)) $mailer->notify('pending',$userEmail,$userName,$booking);

    echo json_encode(['success'=>true,'message'=>'Đã đặt lại phòng (khôi phục lịch đã hủy)']);
    exit;
}

// --------------------
// Chặn trùng lịch
// --------------------
$check = $conn->prepare("
    SELECT id FROM bookings
    WHERE room_id=? AND status IN ('pending','approved')
      AND ? < end_time AND ? > start_time
");
$check->bind_param("iss", $room_id, $endFmt, $startFmt);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    echo json_encode(['success'=>false,'message'=>'⛔ Phòng đã có lịch trong thời gian này']);
    exit;
}


// Insert booking mới
$stmt = $conn->prepare("
    INSERT INTO bookings(room_id,user_id,title,attendees_count,start_time,end_time,status,approved_by,approved_at)
    VALUES(?,?,?,?,?,?,?,?,?)
");
$stmt->bind_param(
    "iisisssis", 
    $room_id, 
    $_SESSION['user_id'], 
    $title, 
    $count, 
    $startFmt, 
    $endFmt, 
    $status, 
    $approved_by, 
    $approved_at
);

if ($stmt->execute()) {
    require "Mail/BookingMailer.php";
    $mailer = new BookingMailer(['noreply.system.bookingroom@gmail.com']);

    $bid = $stmt->insert_id;

    $info = $conn->prepare("
        SELECT b.title, r.name AS room_name, b.start_time, b.end_time, b.attendees_count
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        WHERE b.id = ?
    ");
    $info->bind_param("i",$bid);
    $info->execute();
    $booking = $info->get_result()->fetch_assoc();

    $userName = $_SESSION['user_name'] ?? 'User';
    $userEmail = $_SESSION['user_email'] ?? '';

    // fallback email từ DB
    if (empty($userEmail)) {
        $uStmt = $conn->prepare("SELECT name,email FROM users WHERE id=?");
        $uStmt->bind_param("i", $_SESSION['user_id']);
        $uStmt->execute();
        $uStmt->bind_result($dbName,$dbEmail);
        if ($uStmt->fetch()) {
            $userName = $dbName ?: $userName;
            $userEmail = $dbEmail ?: $userEmail;
        }
        $uStmt->close();
    }

    if (!empty($userEmail)) $mailer->notify($status,$userEmail,$userName,$booking);

    echo json_encode(['success'=>true,'message'=>'Đặt phòng thành công']);
} else {
    echo json_encode(['success'=>false,'message'=>$stmt->error]);
}
