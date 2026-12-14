<?php
require_once __DIR__ . '/../config/auth.php';
require_role('student');

$payment_id = (int)($_POST['payment_id'] ?? 0);
$action = $_POST['action'] ?? '';
$student_id = (int)current_user_id();
$back = BASE_URL . 'pages/checkout.php?id=' . $payment_id;
if (!verify_csrf() || !in_array($action, ['mark_paid', 'cancel', 'update_group'], true)) {
    set_flash('error', 'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.');
    header('Location: ' . BASE_URL . 'pages/my_requests.php');
    exit;
}

$conn->begin_transaction();
try {
    $stmt = $conn->prepare('SELECT room_id FROM payments WHERE id = ? AND student_id = ?');
    $stmt->execute([$payment_id, $student_id]);
    $roomId = $stmt->get_result()->fetch_column();
    if (!$roomId) {
        throw new DomainException('Không tìm thấy phiếu thanh toán.');
    }
    $room = lock_room($conn, $roomId);
    $stmt = $conn->prepare('SELECT p.*, rr.occupant_count, rr.status AS request_status
        FROM payments p JOIN rental_requests rr ON rr.id = p.request_id
        WHERE p.id = ? AND p.student_id = ? FOR UPDATE');
    $stmt->execute([$payment_id, $student_id]);
    $payment = $stmt->get_result()->fetch_assoc();
    if (!$payment || $payment['request_status'] !== 'pending') {
        throw new DomainException('Yêu cầu này đã được xử lý.');
    }

    if ($action === 'cancel') {
        $stmt = $conn->prepare("UPDATE rental_requests SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$payment['request_id']]);
        $new = payment_close_for_request($conn, $payment['request_id']);
        $message = $new === 'refunded' ? 'Đã hủy yêu cầu và hoàn lại các khoản đã báo chuyển.' : 'Đã hủy yêu cầu thuê phòng.';
        $back = BASE_URL . 'pages/my_requests.php';
    } elseif ($action === 'update_group') {
        if ($payment['status'] !== 'awaiting_payment' || reported_amount(payment_shares($conn, $payment_id, true)) > 0) {
            throw new DomainException('Đã có người báo chuyển tiền, không thể thay đổi nhóm.');
        }
        $count = (int)filter_var($_POST['occupant_count'] ?? 0, FILTER_VALIDATE_INT);
        check_booking_capacity($room, $count);
        $conn->prepare('DELETE FROM payment_shares WHERE payment_id = ?')->execute([$payment_id]);
        save_payment_shares($conn, $payment_id, $payment['amount'], $count, current_user()['full_name'], $_POST['roommates'] ?? []);
        $conn->prepare('UPDATE rental_requests SET occupant_count = ? WHERE id = ?')->execute([$count, $payment['request_id']]);
        $message = 'Đã cập nhật nhóm ' . $count . ' người. Hãy dùng thông tin thanh toán mới nhất.';
    } else {
        if (isset($_POST['expected_count']) && (int)$_POST['expected_count'] !== (int)$payment['occupant_count']) {
            throw new DomainException('Số người ở đã thay đổi. Hãy kiểm tra lại số tiền của bạn.');
        }
        if ($payment['status'] !== 'awaiting_payment') {
            throw new DomainException('Phiếu này không còn chờ thanh toán.');
        }
        check_booking_capacity($room, $payment['occupant_count']);
        $ready = true;
        if ($payment['occupant_count'] > 1) {
            $number = filter_var($_POST['member_no'] ?? null, FILTER_VALIDATE_INT);
            $stmt = $conn->prepare('UPDATE payment_shares SET reported_at = NOW()
                WHERE payment_id = ? AND member_no = ? AND reported_at IS NULL');
            $stmt->execute([$payment_id, $number]);
            if ($stmt->affected_rows !== 1) {
                throw new DomainException('Phần thanh toán không hợp lệ hoặc đã được ghi nhận.');
            }
            $ready = reported_amount(payment_shares($conn, $payment_id, true)) === (int)$payment['amount'];
        }
        if ($ready) {
            $stmt = $conn->prepare("UPDATE payments SET status = 'pending_confirm', paid_at = NOW() WHERE id = ?");
            $stmt->execute([$payment_id]);
        }
        $message = $ready ? 'Đã báo chuyển đủ tiền. Nhân viên sẽ xác minh giao dịch.' : 'Đã ghi nhận phần vừa chuyển. Hãy hoàn tất các phần còn lại.';
    }
    $conn->commit();
    set_flash('success', $message);
} catch (Throwable $e) {
    $conn->rollback();
    set_flash('error', $e instanceof DomainException ? $e->getMessage() : 'Không thể xử lý phiếu. Vui lòng thử lại.');
}
header('Location: ' . $back);
exit;
