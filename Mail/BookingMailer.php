<?php
// ...existing code...
require __DIR__ . '/mailer.php'; // Gọi sendMail()

if (!function_exists('sendMail')) {
    throw new Exception("The required function 'sendMail' is not defined in mailer.php.");
}

class BookingMailer
{
    private array $adminEmails;

    public function __construct(array $adminEmails = [])
    {
        $this->adminEmails = $adminEmails;
    }

    /**
     * Gửi mail thông báo booking theo trạng thái
     *
     * @param string $status 'pending', 'approved', 'rejected', 'canceled'
     * @param string $userEmail Email người dùng
     * @param string $userName Tên người dùng
     * @param array $booking Thông tin booking: title, room_name, start_time, end_time, attendees_count
     * @return bool true nếu tất cả mail gửi thành công, false nếu có lỗi
     */
    public function notify(string $status, string $userEmail, string $userName, array $booking): bool
    {
        $title   = $booking['title'] ?? '';
        $room    = $booking['room_name'] ?? '';
        $start   = $booking['start_time'] ?? '';
        $end     = $booking['end_time'] ?? '';
        $count   = $booking['attendees_count'] ?? 0;

        $startTime = strtotime($start);
        $endTime   = strtotime($end);

        // Map thứ tiếng Việt
        $days = [
            'Sunday'    => 'Chủ nhật',
            'Monday'    => 'Thứ 2',
            'Tuesday'   => 'Thứ 3',
            'Wednesday' => 'Thứ 4',
            'Thursday'  => 'Thứ 5',
            'Friday'    => 'Thứ 6',
            'Saturday'  => 'Thứ 7',
        ];

        $dayName = $days[date('l', $startTime)] ?? '';
        $timeRange = $dayName . ', ' .
            date('d/m/Y H:i', $startTime) .
            ' – ' .
            date('H:i', $endTime);

        switch ($status) {
            case 'pending':
                $subject = "Xác nhận yêu cầu đặt phòng – Đang chờ duyệt";
                $body = "
                Xin chào <b>{$userName}</b>,<br><br>

                Yêu cầu đặt phòng của bạn đã được hệ thống ghi nhận và đang <b>chờ quản trị viên phê duyệt</b>.<br><br>

                <b>Tiêu đề:</b> {$title}<br>
                <b>Phòng:</b> {$room}<br>
                <b>Thời gian:</b> {$timeRange}<br>
                <b>Số người tham dự:</b> {$count}<br>
                <b>Trạng thái:</b> <b>ĐANG CHỜ DUYỆT</b><br><br>

                Bạn sẽ nhận được email ngay khi yêu cầu được xử lý.<br><br>

                Trân trọng,<br>
                <b>Hệ thống quản lý phòng họp</b>
                ";
                break;
            case 'approved':
                $subject = "Booking đã được duyệt – {$room}";
                $body = "
                Xin chào <b>{$userName}</b>,<br><br>

                Yêu cầu đặt phòng của bạn đã được <b>phê duyệt thành công</b>.<br><br>

                <b>Tiêu đề:</b> {$title}<br>
                <b>Phòng:</b> {$room}<br>
                <b>Thời gian:</b> {$timeRange}<br>
                <b>Số người tham dự:</b> {$count}<br>
                <b>Trạng thái:</b> <b>ĐÃ DUYỆT</b><br><br>

                Chúc bạn có một buổi họp hiệu quả.<br><br>

                Trân trọng,<br>
                <b>Hệ thống quản lý phòng họp</b>
                ";

                break;
            case 'rejected':
                $subject = "Booking bị từ chối – {$room}";
                $body = "
                Xin chào <b>{$userName}</b>,<br><br>

                Rất tiếc, yêu cầu đặt phòng của bạn đã bị <b>từ chối</b>.<br><br>

                <b>Tiêu đề:</b> {$title}<br>
                <b>Phòng:</b> {$room}<br>
                <b>Thời gian:</b> {$timeRange}<br>
                <b>Số người tham dự:</b> {$count}<br>
                <b>Trạng thái:</b> <b>BỊ TỪ CHỐI</b><br><br>

                Bạn có thể đặt lại phòng ở khung giờ khác nếu cần.<br><br>

                Trân trọng,<br>
                <b>Hệ thống quản lý phòng họp</b>
                ";

                break;
            case 'canceled':
                $subject = "Booking đã bị hủy – {$room}";
                $body = "
                Xin chào <b>{$userName}</b>,<br><br>

                Yêu cầu đặt phòng của bạn đã được <b>hủy thành công</b>.<br><br>

                <b>Tiêu đề:</b> {$title}<br>
                <b>Phòng:</b> {$room}<br>
                <b>Thời gian:</b> {$timeRange}<br>
                <b>Số người tham dự:</b> {$count}<br>
                <b>Trạng thái:</b> <b>ĐÃ HỦY</b><br><br>

                Hẹn gặp lại bạn trong những lần đặt phòng tiếp theo.<br><br>

                Trân trọng,<br>
                <b>Hệ thống quản lý phòng họp</b>
                ";

                break;
            default:
                error_log("BookingMailer: unknown status '{$status}'");
                return false;
        }

        $ok = true;

        // validate user email
        $userEmail = trim((string)$userEmail);
        if (!filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
            error_log("BookingMailer: invalid user email: {$userEmail}");
            return false;
        }

        // Gửi mail cho user và kiểm tra kết quả
        $userSent = sendMail($userEmail, $subject, $body);
        if (!$userSent) {
            error_log("BookingMailer: failed to send to user {$userEmail}");
            $ok = false;
        }

        // Gửi mail cho admin nếu có
        if (!empty($this->adminEmails)) {
            $adminSubject = "Booking #{$title} trạng thái: " . ucfirst($status);
            $adminBody = "Booking của <b>{$userName}</b> có trạng thái <b>{$status}</b>:<br>
                          <b>Tiêu đề:</b> {$title}<br>
                          <b>Phòng:</b> {$room}<br>
                          <b>Thời gian:</b> {$timeRange}<br>
                          <b>Số người tham dự:</b> {$count}";
            foreach ($this->adminEmails as $adminEmail) {
                $adminEmail = trim((string)$adminEmail);
                if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                    error_log("BookingMailer: invalid admin email: {$adminEmail}");
                    $ok = false;
                    continue;
                }
                $adminSent = sendMail($adminEmail, $adminSubject, $adminBody);
                if (!$adminSent) {
                    error_log("BookingMailer: failed to send to admin {$adminEmail}");
                    $ok = false;
                }
            }
        }

        return $ok;
    }
}
// ...existing code...
