<?php
require_once __DIR__ . '/auth.php';

function request_label(string $status): string {
    return match ($status) {
        'pending' => 'Chờ duyệt',
        'approved' => 'Đã xác nhận',
        'rejected' => 'Đã từ chối',
        default => 'Đã đóng',
    };
}

function close_waiting(mysqli $conn, int $roomId): void {
    $conn->prepare("UPDATE rental_requests SET status='rejected' WHERE room_id=? AND status='pending'")
         ->execute([$roomId]);
}

// Mọi thao tác làm thay đổi tình trạng phòng đều khóa phòng trước khi khóa yêu cầu.
function submit_request(mysqli $conn, int $roomId, int $studentId, string $message, int $price): void {
    $conn->begin_transaction();
    try {
        $room = lock_room($conn, $roomId);
        if (!$room || $room['status'] !== 'available') {
            throw new DomainException('Phòng này không còn trống.');
        }
        if ($price !== (int)$room['price']) {
            throw new DomainException('Giá thuê vừa thay đổi. Vui lòng kiểm tra lại trước khi gửi.');
        }
        $check = $conn->prepare("SELECT id FROM rental_requests WHERE room_id=? AND student_id=? AND status='pending' FOR UPDATE");
        $check->execute([$roomId, $studentId]);
        if ($check->get_result()->num_rows) {
            throw new DomainException('Bạn đã gửi yêu cầu và đang chờ chủ trọ phản hồi.');
        }
        $conn->prepare('INSERT INTO rental_requests (room_id, student_id, message) VALUES (?,?,?)')
             ->execute([$roomId, $studentId, $message !== '' ? $message : null]);
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

function decide_request(mysqli $conn, int $roomId, int $requestId, int $ownerId, string $action): void {
    if (!in_array($action, ['approve','reject'], true)) {
        throw new DomainException('Lựa chọn không hợp lệ.');
    }
    $conn->begin_transaction();
    try {
        $room = lock_room($conn, $roomId);
        if (!$room || (int)$room['owner_id'] !== $ownerId) {
            throw new DomainException('Bạn không có quyền xử lý yêu cầu này.');
        }
        $approve = $action === 'approve';
        if ($approve && $room['status'] !== 'available') {
            throw new DomainException('Phòng không còn trống. Hãy tải lại danh sách.');
        }
        $change = $conn->prepare("UPDATE rental_requests SET status=? WHERE id=? AND room_id=? AND status='pending'");
        $change->execute([$approve ? 'approved' : 'rejected', $requestId, $roomId]);
        if ($change->affected_rows !== 1) {
            throw new DomainException('Yêu cầu không tồn tại hoặc đã được xử lý.');
        }
        if ($approve) {
            $conn->prepare("UPDATE rooms SET status='rented' WHERE id=? AND owner_id=?")->execute([$roomId,$ownerId]);
            close_waiting($conn, $roomId);
        }
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}
