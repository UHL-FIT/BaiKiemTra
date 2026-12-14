<?php
require_once __DIR__ . '/../config/auth.php';
require_role('student');

$room_id = (int)($_POST['room_id'] ?? 0);
$student_id = (int)current_user_id();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $room_id < 1) {
    header('Location: ' . BASE_URL . 'pages/home.php');
    exit;
}
$back = BASE_URL . 'pages/room_detail.php?id=' . $room_id;
if (!verify_csrf()) {
    set_flash('error', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
    header('Location: ' . $back);
    exit;
}

$count = filter_var($_POST['occupant_count'] ?? 1, FILTER_VALIDATE_INT);
$message = is_string($_POST['message'] ?? null) ? mb_substr(trim($_POST['message']), 0, 500) : '';
$conn->begin_transaction();
try {
    $room = lock_room($conn, $room_id);
    check_booking_capacity($room, (int)$count);
    $stmt = $conn->prepare("SELECT id FROM rental_requests WHERE room_id = ? AND student_id = ? AND status = 'pending' LIMIT 1 FOR UPDATE");
    $stmt->execute([$room_id, $student_id]);
    if ($stmt->get_result()->num_rows) {
        throw new DomainException('Bạn đã có yêu cầu đang chờ duyệt cho phòng này.');
    }
    if (isset($_POST['monthly_price']) && (int)$_POST['monthly_price'] !== (int)$room['price']) {
        throw new DomainException('Giá phòng đã thay đổi. Hãy kiểm tra lại trước khi đặt thuê.');
    }

    $stmt = $conn->prepare('INSERT INTO rental_requests (room_id, student_id, message, occupant_count) VALUES (?, ?, ?, ?)');
    $stmt->execute([$room_id, $student_id, $message === '' ? null : $message, $count]);
    $payment_id = payment_create($conn, $conn->insert_id, $student_id, $room['owner_id'], $room_id, $room['price']);
    save_payment_shares($conn, $payment_id, payment_calc($room['price'])['amount'], $count,
        current_user()['full_name'], $_POST['roommates'] ?? []);
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    set_flash('error', $e instanceof DomainException ? $e->getMessage() : 'Không thể tạo yêu cầu thuê. Vui lòng thử lại.');
    header('Location: ' . $back);
    exit;
}

set_flash('success', 'Đã tạo yêu cầu thuê phòng ' . $room['room_code'] . ' cho ' . $count . ' người.');
header('Location: ' . BASE_URL . 'pages/checkout.php?id=' . $payment_id);
exit;
