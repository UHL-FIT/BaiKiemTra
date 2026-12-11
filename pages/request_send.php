<?php
require_once __DIR__ . '/../config/auth.php';
require_role('student');

// Chỉ cho phép gửi dữ liệu bằng phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'pages/home.php');
    exit;
}

$room_id    = isset($_POST['room_id']) ? (int)$_POST['room_id'] : 0;
$student_id = (int)current_user_id();
$message    = trim($_POST['message'] ?? '');

// Cắt lời nhắn tối đa 500 ký tự để tránh dữ liệu quá dài
if (function_exists('mb_substr')) {
    $message = mb_substr($message, 0, 500, 'UTF-8');
} else {
    $message = substr($message, 0, 500);
}

// Kiểm tra mã chống giả mạo form (CSRF)
if (!verify_csrf()) {
    set_flash('error', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
    header('Location: ' . BASE_URL . 'pages/room_detail.php?id=' . $room_id);
    exit;
}

if ($room_id <= 0) {
    set_flash('error', 'Phòng trọ không hợp lệ.');
    header('Location: ' . BASE_URL . 'pages/home.php');
    exit;
}

// 1. Truy vấn lại database để chắc chắn phòng tồn tại và còn trống
$stmtRoom = mysqli_prepare($conn, 'SELECT id, room_code, status, owner_id, price FROM rooms WHERE id = ?');
mysqli_stmt_bind_param($stmtRoom, 'i', $room_id);
mysqli_stmt_execute($stmtRoom);
$resRoom    = mysqli_stmt_get_result($stmtRoom);
$found_room = mysqli_fetch_assoc($resRoom);
mysqli_stmt_close($stmtRoom);

if (!$found_room) {
    set_flash('error', 'Phòng trọ không tồn tại hoặc đã bị gỡ.');
    header('Location: ' . BASE_URL . 'pages/home.php');
    exit;
}

if ($found_room['status'] !== 'available') {
    set_flash('error', 'Phòng này đã có người thuê, bạn không thể gửi yêu cầu.');
    header('Location: ' . BASE_URL . 'pages/room_detail.php?id=' . $room_id);
    exit;
}

// 2. Kiểm tra sinh viên đã có yêu cầu đang chờ duyệt (pending) cho phòng này chưa
$stmtCheck = mysqli_prepare(
    $conn,
    "SELECT id FROM rental_requests WHERE room_id = ? AND student_id = ? AND status = 'pending' LIMIT 1"
);
mysqli_stmt_bind_param($stmtCheck, 'ii', $room_id, $student_id);
mysqli_stmt_execute($stmtCheck);
$resCheck = mysqli_stmt_get_result($stmtCheck);
$existing_req = mysqli_fetch_assoc($resCheck);
mysqli_stmt_close($stmtCheck);

if ($existing_req) {
    set_flash('error', 'Bạn đã có một yêu cầu đang chờ chủ trọ duyệt cho phòng này.');
    header('Location: ' . BASE_URL . 'pages/room_detail.php?id=' . $room_id);
    exit;
}

// 3. Lưu yêu cầu thuê mới + tạo phiếu thanh toán giữ tiền trung gian (cùng 1 transaction)
$message_db = ($message !== '') ? $message : null;
mysqli_begin_transaction($conn);
try {
    $stmtInsert = mysqli_prepare(
        $conn,
        'INSERT INTO rental_requests (room_id, student_id, message) VALUES (?, ?, ?)'
    );
    mysqli_stmt_bind_param($stmtInsert, 'iis', $room_id, $student_id, $message_db);
    mysqli_stmt_execute($stmtInsert);
    $new_request_id = (int)mysqli_insert_id($conn);
    mysqli_stmt_close($stmtInsert);

    $payment_id = payment_create(
        $conn,
        $new_request_id,
        $student_id,
        (int)$found_room['owner_id'],
        $room_id,
        (int)$found_room['price']
    );
    mysqli_commit($conn);
} catch (Throwable $e) {
    mysqli_rollback($conn);
    set_flash('error', 'Không thể tạo yêu cầu thuê, vui lòng thử lại.');
    header('Location: ' . BASE_URL . 'pages/room_detail.php?id=' . $room_id);
    exit;
}

set_flash('success', 'Đã tạo yêu cầu thuê phòng ' . $found_room['room_code'] . '. Vui lòng thanh toán để chủ trọ có thể xác nhận — tiền sẽ được PhòngTrọ giữ an toàn cho đến khi chủ trọ đồng ý.');
header('Location: ' . BASE_URL . 'pages/checkout.php?id=' . $payment_id);
exit;
