<?php
ob_clean();
ini_set('display_errors', 0);
error_reporting(0);
header("Content-Type: application/json; charset=UTF-8");
session_start();

require __DIR__ . "/db.php";
require __DIR__ . "/Mail/BookingMailer.php";

try {

    // 1️⃣ Kiểm tra đăng nhập
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("Chưa đăng nhập");
    }

    $user_id = $_SESSION['user_id'];
    $is_admin = ($_SESSION['role'] ?? '') === 'admin';

    // 2️⃣ Lấy booking_id
    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) {
        throw new Exception("Booking không hợp lệ");
    }

    // 3️⃣ Lấy booking từ DB
    $stmt = $conn->prepare("
        SELECT b.id, b.user_id, b.status,
               b.title, b.attendees_count,
               b.start_time, b.end_time,
               u.email, u.name,
               r.name AS room_name
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN rooms r ON b.room_id = r.id
        WHERE b.id = ?
    ");
    if (!$stmt) throw new Exception("Prepare query thất bại");

    $stmt->bind_param("i", $id);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();

    if (!$booking) throw new Exception("Không tìm thấy booking");

    // 4️⃣ Kiểm tra quyền: admin hủy tất cả, user chỉ hủy của chính mình
    if (!$is_admin && $booking['user_id'] != $user_id) {
        throw new Exception("Bạn không có quyền hủy booking này");
    }

    // 5️⃣ Cập nhật trạng thái booking
    $up = $conn->prepare("
        UPDATE bookings
        SET status='canceled',
            approved_by = NULL,
            approved_at = NULL,
            updated_at = NOW()
        WHERE id = ?
    ");
    if (!$up) throw new Exception("Prepare update thất bại");

    $up->bind_param("i", $id);
    $up->execute();

    // 6️⃣ Gửi mail thông báo (không làm crash)
    try {
        if (!empty($booking['email'])) {
            $mailer = new BookingMailer(['noreply.system.bookingroom@gmail.com']);
            $mailer->notify('canceled', $booking['email'], $booking['name'], $booking);
        }
    } catch (Throwable $mailErr) {
        error_log("MAIL ERROR: " . $mailErr->getMessage());
    }

    // 7️⃣ Trả JSON thành công
    echo json_encode([
        "success" => true,
        "message" => "Đã hủy booking"
    ]);
    exit;

} catch (Throwable $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
    exit;
}
