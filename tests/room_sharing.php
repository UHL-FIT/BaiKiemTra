<?php
// php tests/room_sharing.php — phép thử thuần túy, không mở kết nối CSDL.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../config/payment.php';
require_once __DIR__ . '/../config/rooms.php';

function check_case(bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

$cases = 0;
foreach ([200000, 3200000, 5000000, 6000000, 6300000, 6400000, 2147483646] as $total) {
    for ($n = 1; $n <= 20; ++$n) {
        $amounts = [];
        for ($i = 1; $i <= $n; ++$i) {
            $amounts[] = split_amount($total, $n, $i);
        }
        check_case(array_sum($amounts) === $total, "Sai tổng $total khi chia $n người");
        check_case(max($amounts) - min($amounts) <= 1, "Lệch quá 1 đồng cho $n người");
        ++$cases;
    }
}
check_case(split_amount(5000000, 3, 3) === 1666666, 'Thứ tự nhận số dư không đúng');
check_case(share_code('PT12345678', 2) === 'PT12345678N02', 'Sai mã thành viên');
check_case(reported_amount([
    ['amount' => 2000000, 'reported_at' => '2026-12-14 12:00:00'],
    ['amount' => 2000000, 'reported_at' => null],
]) === 2000000, 'Không được cộng khoản chưa báo');
check_case(room_slots(['max_people' => null]) === 1, 'Tin cũ chưa ghi sức chứa');
check_case(room_slots(['max_people' => 2, 'tenant_count' => 3]) === 0, 'Số chỗ không được âm');

$room = ['status' => 'available', 'max_people' => 3, 'tenant_count' => 1];
check_booking_capacity($room, 2);
foreach ([[$room, 0], [$room, 3], [array_replace($room, ['status' => 'rented']), 1], [null, 1]] as [$item, $number]) {
    try {
        check_booking_capacity($item, $number);
        throw new RuntimeException('Đã bỏ qua giới hạn phòng');
    } catch (DomainException $expected) {
        // Chỉ chấp nhận ngoại lệ nghiệp vụ.
    }
}
echo "OK — $cases tổ hợp số tiền, mã thành viên, tiến độ và sức chứa.\n";
