<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('PLATFORM_FEE_RATE', 0.05);
require_once __DIR__.'/../config/payment.php';
require_once __DIR__.'/../config/chat.php';

$cases = [
    ['Cách thanh toán đặt thuê phòng?', null, 'mô phỏng'],
    ['Web giữ tiền trung gian như thế nào?', null, 'chủ trọ'],
    ['Nếu chủ trọ từ chối có được hoàn tiền không?', null, 'đã báo chuyển'],
    ['Cách chia tiền khi ở ghép?', null, 'chia đều'],
    ['TIM PHONG', null, 'trang chủ'],
    ['phí 5%', null, '5%'],
    ['Gửi video', null, '200 MB'],
    ['Muốn gặp ADMIN', 'staff', 'quản trị viên'],
    ['QR bị lỗi', 'payment', 'quản trị viên'],
    ['da ck nhung chua xac nhan', 'payment', 'quản trị viên'],
    ['Tài khoản bị trừ tiền 2 lần', 'payment', 'quản trị viên'],
    ['Đã thanh toán nhưng chưa được hoàn tiền', 'refund', 'quản trị viên'],
    ['toi muon hoan coc', 'refund', 'quản trị viên'],
    ['chua nhan duoc tien hoan', 'refund', 'quản trị viên'],
    ['Xin chào', null, 'Chào bạn'],
    ['xyz', null, 'chưa hiểu'],
];
foreach ($cases as [$text,$expected,$part]) {
    [$topic,$reply] = support_reply($text);
    if ($topic !== $expected || !str_contains($reply,$part)) throw new RuntimeException($text);
}
echo count($cases)." trường hợp hỗ trợ đạt.\n";
