<?php
session_start();
require "db.php";
if($_SESSION['role']!='admin') exit;

$list = $conn->query("
SELECT b.*, r.name room, u.name user
FROM bookings b
JOIN rooms r ON b.room_id=r.id
JOIN users u ON b.user_id=u.id
WHERE b.status IN ('approved','rejected','canceled')
ORDER BY b.created_at DESC
");
?>
<h2>📜 Lịch sử duyệt</h2>
<table border=1 width=100%>
<tr><th>Phòng</th><th>Người đặt</th><th>Tiêu đề</th><th>Thời gian</th><th>Trạng thái</th></tr>
<?php while($r=$list->fetch_assoc()): ?>
<tr>
<td><?= $r['room'] ?></td>
<td><?= $r['user'] ?></td>
<td><?= $r['title'] ?></td>
<td><?= $r['start_time'] ?> → <?= $r['end_time'] ?></td>
<td>
<?= $r['status']=='approved'?'✅ Đã duyệt':($r['status']=='rejected'?'❌ Từ chối':'🚫 Đã hủy') ?>
</td>
</tr>
<?php endwhile ?>
</table>
