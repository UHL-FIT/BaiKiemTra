<?php
require_once __DIR__ . '/../config/auth.php';
require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'pages/my_requests.php');
    exit;
}

$payment_id = isset($_POST['payment_id']) ? (int)$_POST['payment_id'] : 0;
$action     = trim($_POST['action'] ?? '');
$student_id = (int)current_user_id();
$back       = BASE_URL . 'pages/checkout.php?id=' . $payment_id;

if (!verify_csrf()) {
    set_flash('error', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
    header('Location: ' . $back);
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    'SELECT p.id, p.status, p.request_id, rr.status AS request_status
     FROM payments p JOIN rental_requests rr ON rr.id = p.request_id
     WHERE p.id = ? AND p.student_id = ?'
);
mysqli_stmt_bind_param($stmt, 'ii', $payment_id, $student_id);
mysqli_stmt_execute($stmt);
$payment = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$payment) {
    set_flash('error', 'Không tìm thấy phiếu thanh toán.');
    header('Location: ' . BASE_URL . 'pages/my_requests.php');
    exit;
}

// Khách báo đã chuyển khoản -> chờ nhân viên đối soát
if ($action === 'mark_paid') {
    if ($payment['status'] !== 'awaiting_payment' || $payment['request_status'] !== 'pending') {
        set_flash('error', 'Phiếu thanh toán này không còn ở trạng thái chờ thanh toán.');
    } else {
        $stmtU = mysqli_prepare(
            $conn,
            "UPDATE payments SET status = 'pending_confirm', paid_at = NOW() WHERE id = ? AND status = 'awaiting_payment'"
        );
        mysqli_stmt_bind_param($stmtU, 'i', $payment_id);
        mysqli_stmt_execute($stmtU);
        mysqli_stmt_close($stmtU);
        set_flash('success', 'Đã ghi nhận! Nhân viên PhòngTrọ sẽ xác minh giao dịch và giữ tiền an toàn cho bạn.');
    }
    header('Location: ' . $back);
    exit;
}

// Khách tự hủy yêu cầu khi chủ trọ chưa xác nhận -> hủy / hoàn tiền tự động
if ($action === 'cancel') {
    if ($payment['request_status'] !== 'pending') {
        set_flash('error', 'Yêu cầu đã được chủ trọ xử lý, không thể hủy.');
        header('Location: ' . $back);
        exit;
    }
    mysqli_begin_transaction($conn);
    try {
        $rid = (int)$payment['request_id'];
        $stmtR = mysqli_prepare($conn, "UPDATE rental_requests SET status = 'cancelled' WHERE id = ? AND status = 'pending'");
        mysqli_stmt_bind_param($stmtR, 'i', $rid);
        mysqli_stmt_execute($stmtR);
        mysqli_stmt_close($stmtR);
        $new = payment_close_for_request($conn, $rid);
        mysqli_commit($conn);
        set_flash('success', $new === 'refunded'
            ? 'Đã hủy yêu cầu. Số tiền bạn đã thanh toán được hoàn lại tự động.'
            : 'Đã hủy yêu cầu thuê phòng.');
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        set_flash('error', 'Không thể hủy yêu cầu, vui lòng thử lại.');
    }
    header('Location: ' . BASE_URL . 'pages/my_requests.php');
    exit;
}

set_flash('error', 'Thao tác không hợp lệ.');
header('Location: ' . $back);
exit;
