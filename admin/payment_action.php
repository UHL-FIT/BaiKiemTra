<?php
require_once __DIR__ . '/../config/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!verify_csrf()) {
    set_flash('error', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
    header('Location: index.php');
    exit;
}

$admin_id   = (int)current_user_id();
$payment_id = isset($_POST['payment_id']) ? (int)$_POST['payment_id'] : 0;
$action     = trim($_POST['action'] ?? '');

if ($payment_id <= 0 || !in_array($action, ['confirm', 'not_received'], true)) {
    set_flash('error', 'Thao tác không hợp lệ.');
    header('Location: index.php');
    exit;
}

$conn->begin_transaction();
try {
    $stmt = $conn->prepare('SELECT p.*, rr.status AS request_status, rr.occupant_count
        FROM payments p JOIN rental_requests rr ON rr.id = p.request_id
        WHERE p.id = ? FOR UPDATE');
    $stmt->execute([$payment_id]);
    $payment = $stmt->get_result()->fetch_assoc();
    if (!$payment || $payment['request_status'] !== 'pending') {
        throw new DomainException('Yêu cầu không tồn tại hoặc đã được xử lý.');
    }
    $group = $payment['occupant_count'] > 1;
    if ($action === 'confirm') {
        if (!in_array($payment['status'], ['awaiting_payment', 'pending_confirm'], true) ||
            ($group && ($payment['status'] !== 'pending_confirm' ||
             reported_amount(payment_shares($conn, $payment_id)) !== (int)$payment['amount']))) {
            throw new DomainException('Chưa thể xác nhận. Cần nhận đủ tiền của cả phòng.');
        }
        check_booking_capacity(lock_room($conn, $payment['room_id']), $payment['occupant_count']);
        $stmt = $conn->prepare("UPDATE payments SET status = 'held', held_at = NOW(), confirmed_by = ? WHERE id = ?");
        $stmt->execute([$admin_id, $payment_id]);
        $message = 'Đã xác nhận nhận đủ ' . format_price($payment['amount']) . ' (' . $payment['code'] . ').';
    } else {
        if ($payment['status'] !== 'pending_confirm') {
            throw new DomainException('Phiếu không ở trạng thái chờ đối soát.');
        }
        if ($group) {
            $number = filter_var($_POST['member_no'] ?? null, FILTER_VALIDATE_INT);
            $stmt = $conn->prepare('UPDATE payment_shares SET reported_at = NULL WHERE payment_id = ? AND member_no = ? AND reported_at IS NOT NULL');
            $stmt->execute([$payment_id, $number]);
            if ($stmt->affected_rows !== 1) {
                throw new DomainException('Hãy chọn phần thanh toán chưa nhận được.');
            }
        }
        $stmt = $conn->prepare("UPDATE payments SET status = 'awaiting_payment', paid_at = NULL WHERE id = ?");
        $stmt->execute([$payment_id]);
        $message = 'Đã chuyển khoản chưa nhận được về trạng thái chờ thanh toán.';
    }
    $conn->commit();
    set_flash('success', $message);
} catch (Throwable $e) {
    $conn->rollback();
    set_flash('error', $e instanceof DomainException ? $e->getMessage() : 'Không thể đối soát, hãy thử lại.');
}
header('Location: index.php');
exit;
