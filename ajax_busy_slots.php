<?php
require "db.php";

$room = (int)$_GET['room'];
$day  = $_GET['day']; // Y-m-d

$stmt = $conn->prepare("
    SELECT start_time,end_time 
    FROM bookings
    WHERE room_id=?
      AND status IN('pending','approved')
      AND DATE(start_time)=?
");
$stmt->bind_param("is",$room,$day);
$stmt->execute();
$res = $stmt->get_result();

$busy=[];
while($r=$res->fetch_assoc()){
    $busy[]=[
        'from'=>date('H:i',strtotime($r['start_time'])),
        'to'=>date('H:i',strtotime($r['end_time']))
    ];
}
echo json_encode($busy);
