<?php
session_start();
require_once __DIR__ . "/db.php";

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'] ?? 0;
$is_admin = $_SESSION['is_admin'] ?? 0;

if (!$user_id) {
    echo json_encode([]);
    exit;
}

// Nếu admin, lấy tất cả booking; nếu không, chỉ lấy của user hiện tại
if ($is_admin) {
    $sql = "
        SELECT 
            b.id,
            r.name AS room_name,
            b.title,
            b.start_time,
            b.end_time,
            b.status,
            u.name AS booked_by,
            u.id AS user_id
        FROM bookings b
        JOIN rooms r ON r.id = b.room_id
        JOIN users u ON u.id = b.user_id
        ORDER BY b.start_time
    ";
    $stmt = $conn->prepare($sql);
} else {
    $sql = "
        SELECT 
            b.id,
            r.name AS room_name,
            b.title,
            b.start_time,
            b.end_time,
            b.status,
            u.name AS booked_by,
            u.id AS user_id
        FROM bookings b
        JOIN rooms r ON r.id = b.room_id
        JOIN users u ON u.id = b.user_id
        WHERE b.user_id = ?
        ORDER BY b.start_time
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$result = $stmt->get_result();

$events = [];

while ($row = $result->fetch_assoc()) {
    $events[] = [
        'id' => $row['id'],
        'title' => $row['room_name'] . ' - ' . $row['title'],
        'start' => date('c', strtotime($row['start_time'])), // ISO 8601
        'end'   => date('c', strtotime($row['end_time'])),
        'allDay' => false,
        'status' => strtolower($row['status']), // lowercase cho JS
        'booked_by' => $row['booked_by'],
        'user_id' => $row['user_id'] // cần để JS biết event này của ai
    ];
}

echo json_encode($events);
