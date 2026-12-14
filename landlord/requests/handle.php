<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('landlord');

// Chỉ cho phép gửi dữ liệu bằng phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: list.php');
    exit;
}

if (!verify_csrf()) {
    set_flash('error', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
    header('Location: list.php');
    exit;
}

$landlord_id = (int)current_user_id();
$request_id  = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
$action      = trim($_POST['action'] ?? '');

if ($request_id <= 0 || !in_array($action, ['approve', 'reject'], true)) {
    set_flash('error', 'Thao tác xử lý yêu cầu không hợp lệ.');
    header('Location: list.php');
    exit;
}

$conn->begin_transaction();
try {
    $stmt = $conn->prepare('SELECT room_id FROM rental_requests WHERE id = ?');
    $stmt->execute([$request_id]);
    $room = lock_room($conn, (int)$stmt->get_result()->fetch_column());
    if (!$room || (int)$room['owner_id'] !== $landlord_id) {
        throw new DomainException('Bạn không có quyền xử lý yêu cầu này.');
    }
    $stmt = $conn->prepare("SELECT rr.*, u.full_name, u.phone, u.email
        FROM rental_requests rr JOIN users u ON rr.student_id = u.id
        WHERE rr.id = ? AND rr.room_id = ? AND rr.status = 'pending' FOR UPDATE");
    $stmt->execute([$request_id, $room['id']]);
    $request = $stmt->get_result()->fetch_assoc();
    if (!$request) {
        throw new DomainException('Yêu cầu không tồn tại hoặc đã được xử lý.');
    }

    if ($action === 'reject') {
        $conn->prepare("UPDATE rental_requests SET status = 'rejected' WHERE id = ?")->execute([$request_id]);
        $result = payment_close_for_request($conn, $request_id);
        $message = 'Đã từ chối yêu cầu thuê phòng ' . $room['room_code'] . '.'
            . ($result === 'refunded' ? ' Các khoản đã báo chuyển được hoàn lại.' : '');
    } else {
        $count = (int)$request['occupant_count'];
        check_booking_capacity($room, $count);
        $stmt = $conn->prepare('SELECT * FROM payments WHERE request_id = ? FOR UPDATE');
        $stmt->execute([$request_id]);
        $payment = $stmt->get_result()->fetch_assoc();
        if (!$payment || $payment['status'] !== 'held') {
            throw new DomainException('Chỉ có thể duyệt khi PhòngTrọ đã xác nhận nhận đủ tiền.');
        }
        $shares = payment_shares($conn, $payment['id'], true);
        if ($count > 1 && (count($shares) !== $count || reported_amount($shares) !== (int)$payment['amount'])) {
            throw new DomainException('Thông tin thanh toán của nhóm chưa đầy đủ.');
        }

        $stmt = $conn->prepare('SELECT id FROM tenants WHERE room_id = ? AND email = ? FOR UPDATE');
        $stmt->execute([$room['id'], $request['email']]);
        if ($stmt->get_result()->num_rows) {
            throw new DomainException('Người đứng tên đã có trong danh sách người thuê phòng này.');
        }
        $add = $conn->prepare('INSERT INTO tenants (landlord_id, room_id, full_name, phone, email) VALUES (?, ?, ?, ?, ?)');
        $add->execute([$landlord_id, $room['id'], $request['full_name'], $request['phone'], $request['email']]);
        for ($i = 2; $i <= $count; $i++) {
            $add->execute([$landlord_id, $room['id'], $shares[$i]['full_name'], null, null]);
        }
        $conn->prepare("UPDATE rental_requests SET status = 'approved' WHERE id = ?")->execute([$request_id]);
        $conn->prepare("UPDATE rooms SET status = 'rented' WHERE id = ?")->execute([$room['id']]);
        $conn->prepare("UPDATE payments SET status = 'released', released_at = NOW() WHERE id = ?")->execute([$payment['id']]);

        // Mỗi phòng chỉ có một nhóm được duyệt. Hoàn cả các khoản mới chuyển một phần.
        $others = $conn->prepare("SELECT id FROM rental_requests WHERE room_id = ? AND status = 'pending' FOR UPDATE");
        $others->execute([$room['id']]);
        foreach ($others->get_result() as $other) {
            payment_close_for_request($conn, $other['id']);
        }
        $conn->prepare("UPDATE rental_requests SET status = 'rejected' WHERE room_id = ? AND status = 'pending'")->execute([$room['id']]);
        $message = 'Đã duyệt ' . $count . ' người thuê phòng ' . $room['room_code'] . '. Bạn nhận ' . format_price($payment['payout_amount']) . ' sau phí.';
    }
    $conn->commit();
    set_flash('success', $message);
} catch (Throwable $e) {
    $conn->rollback();
    set_flash('error', $e instanceof DomainException ? $e->getMessage() : 'Không thể xử lý yêu cầu. Vui lòng thử lại.');
}
header('Location: list.php');
exit;
