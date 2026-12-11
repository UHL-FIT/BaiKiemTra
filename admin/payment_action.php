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

$stmt = mysqli_prepare(
    $conn,
    "SELECT p.id, p.code, p.amount, p.status, rr.status AS request_status
     FROM payments p
     JOIN rental_requests rr ON rr.id = p.request_id
     WHERE p.id = ?"
);
mysqli_stmt_bind_param($stmt, 'i', $payment_id);
mysqli_stmt_execute($stmt);
$payment = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$payment) {
    set_flash('error', 'Không tìm thấy giao dịch.');
    header('Location: index.php');
    exit;
}

if ($payment['request_status'] !== 'pending') {
    set_flash('error', 'Yêu cầu thuê gắn với giao dịch này không còn ở trạng thái chờ duyệt.');
    header('Location: index.php');
    exit;
}

if ($action === 'confirm') {
    if (!in_array($payment['status'], ['awaiting_payment', 'pending_confirm'], true)) {
        set_flash('error', 'Giao dịch này không thể xác nhận giữ tiền.');
        header('Location: index.php');
        exit;
    }
    $stmtU = mysqli_prepare(
        $conn,
        "UPDATE payments
         SET status = 'held', held_at = NOW(), confirmed_by = ?
         WHERE id = ? AND status IN ('awaiting_payment', 'pending_confirm')"
    );
    mysqli_stmt_bind_param($stmtU, 'ii', $admin_id, $payment_id);
    mysqli_stmt_execute($stmtU);
    mysqli_stmt_close($stmtU);
    set_flash('success', 'Đã xác nhận nhận ' . format_price($payment['amount']) . ' (' . $payment['code'] . '). Tiền đang được web giữ trung gian.');
} else {
    if ($payment['status'] !== 'pending_confirm') {
        set_flash('error', 'Giao dịch không ở trạng thái chờ đối soát.');
        header('Location: index.php');
        exit;
    }
    $stmtU = mysqli_prepare(
        $conn,
        "UPDATE payments
         SET status = 'awaiting_payment', paid_at = NULL
         WHERE id = ? AND status = 'pending_confirm'"
    );
    mysqli_stmt_bind_param($stmtU, 'i', $payment_id);
    mysqli_stmt_execute($stmtU);
    mysqli_stmt_close($stmtU);
    set_flash('success', 'Đã chuyển giao dịch ' . $payment['code'] . ' về trạng thái Chờ thanh toán.');
}

header('Location: index.php');
exit;
