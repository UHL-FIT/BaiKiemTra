<?php
require_once __DIR__ . '/../config/requests.php';
require_role('student');
require_post();
$id = positive_id($_POST['room_id'] ?? null);
try {
    $note = input_text($_POST, 'message');
    if (mb_strlen($note) > 500) throw new DomainException('Lời nhắn tối đa 500 ký tự.');
    submit_request($conn, $id, current_user_id(), $note, positive_id($_POST['monthly_price'] ?? null));
    set_flash('success', 'Đã gửi yêu cầu thuê phòng. Bạn có thể xem phản hồi tại đây.');
    redirect('pages/my_requests.php');
} catch (Throwable $e) {
    flash_error($e);
    redirect('pages/room_detail.php?id=' . $id);
}
