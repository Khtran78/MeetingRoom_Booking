<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

$conn = mysqli_connect("localhost", "root", "", "meetingroom_booking");

if (!$conn) {
    die("Kết nối database thất bại");
}
?>