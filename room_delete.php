<?php
session_start();
require "db.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin'){
   header("Location: login.php");
   exit;
}

$id = (int)($_GET['id'] ?? 0);
if($id <= 0){
   header("Location: rooms.php");
   exit;
}

/* Soft delete */
$stmt = $conn->prepare("UPDATE rooms SET deleted_at = NOW() WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

header("Location: rooms.php");
exit;
