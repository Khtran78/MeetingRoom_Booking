<?php
session_start();
require "db.php";
require "Mail/BookingMailer.php";

header('Content-Type: application/json');

/* --- 1️⃣ Kiểm tra quyền duyệt --- */
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false, 'message'=>'Chưa đăng nhập']);
    exit;
}

$role = $_SESSION['role'] ?? 'user';
$canApprove = ($role === 'admin' || !empty($_SESSION['can_approve']));

if (!$canApprove) {
    echo json_encode(['success'=>false, 'message'=>'Bạn không có quyền duyệt lịch']);
    exit;
}


$approverId = $_SESSION['user_id'];

/* --- 2️⃣ Lấy input và kiểm tra hợp lệ --- */
$id = (int)($_GET['id'] ?? 0);
$action = $_GET['type'] ?? '';

$map = [
    'approve' => 'approved',
    'reject'  => 'rejected',
    'cancel'  => 'canceled'
];

if (!$id || !isset($map[$action])) {
    echo json_encode(['success'=>false, 'message'=>'Thao tác không hợp lệ']);
    exit;
}

/* --- 3️⃣ Lấy booking và kiểm tra tồn tại --- */
$booking = $conn->query("SELECT * FROM bookings WHERE id=$id")->fetch_assoc();
if (!$booking) {
    echo json_encode(['success'=>false, 'message'=>'Booking không tồn tại']);
    exit;
}

/* --- 4️⃣ Kiểm tra trạng thái & quyền --- */
// approve / reject
if (in_array($action, ['approve','reject'])) {
    if ($booking['status'] !== 'pending') {
        echo json_encode(['success'=>false, 'message'=>'Booking không còn ở trạng thái chờ']);
        exit;
    }
}

// cancel → CHỈ ADMIN
if ($action === 'cancel') {

    // USER hủy booking CHỜ DUYỆT của chính mình
    if ($booking['status'] === 'pending' && $role === 'user') {

        if ($booking['user_id'] != $_SESSION['user_id']) {
            echo json_encode(['success'=>false, 'message'=>'Không có quyền hủy booking này']);
            exit;
        }

    }
    // ADMIN hủy booking ĐÃ DUYỆT
    elseif ($booking['status'] === 'approved' && $role === 'admin') {
        // OK
    }
    else {
        echo json_encode(['success'=>false, 'message'=>'Không thể hủy booking này']);
        exit;
    }
}

/* --- 5️⃣ Check trùng lịch khi approve --- */
if ($action == 'approve') {
    $check = $conn->query("
        SELECT id FROM bookings
        WHERE room_id={$booking['room_id']}
          AND id<>$id AND status='approved'
          AND start_time<'{$booking['end_time']}'
          AND end_time>'{$booking['start_time']}'
    ");
    if ($check->num_rows > 0) {
        echo json_encode(['success'=>false, 'message'=>'Phòng đã có lịch trùng']);
        exit;
    }
}

/* --- 6️⃣ Cập nhật booking --- */
switch ($action) {

   case 'approve':
      $stmt = $conn->prepare("
         UPDATE bookings
         SET status='approved',
             approved_by=?,
             approved_at=NOW(),
             rejected_by=NULL,
             rejected_at=NULL,
             canceled_by=NULL,
             canceled_at=NULL
         WHERE id=?
      ");
      $stmt->bind_param("ii", $approverId, $id);
      break;

   case 'reject':
    $stmt = $conn->prepare("
        UPDATE bookings 
        SET status='rejected',
            rejected_by=?,
            rejected_at=NOW(),
            approved_by=NULL,
            approved_at=NULL
        WHERE id=?
    ");
    $stmt->bind_param("ii", $approverId, $id);
    break;


   case 'cancel':
      $stmt = $conn->prepare("
         UPDATE bookings
         SET status='canceled',
             canceled_by=?,
             canceled_at=NOW(),
             approved_by=NULL,
             approved_at=NULL,
             rejected_by=NULL,
             rejected_at=NULL
         WHERE id=?
      ");
      $stmt->bind_param("ii", $approverId, $id);
      break;
}
$stmt->execute();

/* --- 7️⃣ Ghi log --- */
$actorId   = $_SESSION['user_id'];
$actorRole = $_SESSION['role'] ?? 'user';

$logStmt = $conn->prepare("
   INSERT INTO booking_logs (booking_id, actor_id, actor_role, action, action_time)
   VALUES (?, ?, ?, ?, NOW())
");
$logStmt->bind_param("iiss", $id, $actorId, $actorRole, $action);
$logStmt->execute();


/* --- 8️⃣ Gửi mail thông báo --- */
$user = $conn->query("SELECT * FROM users WHERE id={$booking['user_id']}")->fetch_assoc();
if ($user) {
    $mailer = new BookingMailer();
    $mailer->notify($map[$action], $user['email'], $user['name'], $booking);
}

/* --- 9️⃣ Trả JSON cho AJAX --- */
echo json_encode([
    'success' => true,
    'message' => "Booking đã được {$map[$action]}, ghi log & gửi mail cho người đặt",
    'new_status' => $map[$action]
]);
exit;
