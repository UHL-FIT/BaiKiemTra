<?php
function room_photos(mysqli $conn, array $room): array {
    $photos = empty($room['image']) ? [] : [0 => $room['image']];
    $stmt = $conn->prepare('SELECT id, image FROM room_photos WHERE room_id = ? ORDER BY id');
    $stmt->execute([$room['id']]);
    foreach ($stmt->get_result() as $photo) {
        $photos[(int)$photo['id']] = $photo['image'];
    }
    return $photos;
}

function photo_captions(mysqli $conn, int $roomId): array {
    $stmt = $conn->prepare('SELECT image,caption FROM photo_captions WHERE room_id=?');
    $stmt->execute([$roomId]);
    return array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'caption', 'image');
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

function lock_room(mysqli $conn, int $roomId): ?array {
    $stmt = $conn->prepare('SELECT * FROM rooms WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
    $stmt->execute([$roomId]);
    $room = $stmt->get_result()->fetch_assoc();
    return $room ?: null;
}
