<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = intval($_GET['id'] ?? 0);
$value  = intval($_GET['value'] ?? 0);

// Không cho sửa chính mình
if ($userId === $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'Không thể tự chỉnh quyền']);
    exit;
}

$stmt = $conn->prepare("UPDATE users SET can_approve=? WHERE id=?");
$stmt->bind_param("ii", $value, $userId);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'DB error']);
}
