<?php
require_once __DIR__ . '/../../config/requests.php';
require_role('landlord');
require_post();
try {
    $action = input_text($_POST,'action');
    decide_request($conn, positive_id($_POST['room_id'] ?? null), positive_id($_POST['request_id'] ?? null), current_user_id(), $action);
    set_flash('success', $action === 'approve' ? 'Đã xác nhận yêu cầu và cập nhật phòng sang trạng thái đã thuê.' : 'Đã từ chối yêu cầu.');
} catch (Throwable $e) {
    flash_error($e);
}
redirect('landlord/requests/list.php');
