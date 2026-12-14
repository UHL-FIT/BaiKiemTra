<?php

// Tin cũ chưa ghi sức chứa chỉ nhận đặt cho một người.
function room_slots(array $room): int {
    return max(0, (int)($room['max_people'] ?? 1) - (int)($room['tenant_count'] ?? 0));
}

function room_photos(mysqli $conn, array $room): array {
    $photos = empty($room['image']) ? [] : [0 => $room['image']];
    $stmt = $conn->prepare('SELECT id, image FROM room_photos WHERE room_id = ? ORDER BY id');
    $stmt->execute([$room['id']]);
    foreach ($stmt->get_result() as $photo) {
        $photos[(int)$photo['id']] = $photo['image'];
    }
    return $photos;
}

function room_description(array $room): string {
    $text = trim((string)$room['description']);
    if ($text !== '') {
        return $text;
    }
    $text = 'Phòng ' . $room['room_code'] . ' tại ' . $room['address'];
    if ($room['area']) {
        $text .= ', diện tích ' . format_area($room['area']) . ' m²';
    }
    if ($room['max_people']) {
        $text .= ', tối đa ' . (int)$room['max_people'] . ' người';
    }
    return $text . '. Liên hệ chủ trọ để biết thêm về nội thất và tiện ích.';
}

// Gọi trong giao dịch để các lần đặt, duyệt và thêm người thuê cùng khóa theo phòng.
function lock_room(mysqli $conn, int $roomId): ?array {
    $stmt = $conn->prepare('SELECT * FROM rooms WHERE id = ? FOR UPDATE');
    $stmt->execute([$roomId]);
    $room = $stmt->get_result()->fetch_assoc();
    if (!$room) {
        return null;
    }
    $stmt = $conn->prepare('SELECT id FROM tenants WHERE room_id = ? FOR UPDATE');
    $stmt->execute([$roomId]);
    $room['tenant_count'] = $stmt->get_result()->num_rows;
    return $room;
}

function check_booking_capacity(?array $room, int $count): void {
    if (!$room || $room['status'] !== 'available') {
        throw new DomainException('Phòng hiện không còn trống.');
    }
    if ($count < 1 || $count > room_slots($room)) {
        throw new DomainException('Số người ở không hợp lệ. Phòng hiện còn ' . room_slots($room) . ' chỗ.');
    }
}

// Áp dụng cùng giới hạn cho thao tác nhập người thuê thủ công.
function check_tenant_room(mysqli $conn, int $roomId, int $ownerId): void {
    $room = lock_room($conn, $roomId);
    if (!$room || (int)$room['owner_id'] !== $ownerId || room_slots($room) < 1) {
        throw new DomainException('Phòng không hợp lệ hoặc đã đủ người. Hãy kiểm tra lại sức chứa.');
    }
    if (room_slots($room) === 1) {
        $conn->prepare("UPDATE rooms SET status = 'rented' WHERE id = ?")->execute([$roomId]);
    }
}
