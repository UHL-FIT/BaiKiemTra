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

// Kiểm tra yêu cầu có tồn tại, thuộc phòng của chủ trọ này và đang ở trạng thái 'pending'
$stmt = mysqli_prepare(
    $conn,
    "SELECT rr.id, rr.room_id, rr.student_id, rr.status,
            r.room_code, r.status AS room_status, r.max_people,
            u.full_name AS student_name, u.phone AS student_phone, u.email AS student_email
     FROM rental_requests rr
     JOIN rooms r ON rr.room_id = r.id
     JOIN users u ON rr.student_id = u.id
     WHERE rr.id = ? AND r.owner_id = ? AND rr.status = 'pending'"
);
mysqli_stmt_bind_param($stmt, 'ii', $request_id, $landlord_id);
mysqli_stmt_execute($stmt);
$res         = mysqli_stmt_get_result($stmt);
$request_row = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$request_row) {
    set_flash('error', 'Yêu cầu không tồn tại, không thuộc quyền quản lý hoặc đã được xử lý trước đó.');
    header('Location: list.php');
    exit;
}

$target_room_id = (int)$request_row['room_id'];
$room_code      = $request_row['room_code'];

// TRƯỜNG HỢP 1: Từ chối yêu cầu -> tự động hoàn tiền nếu khách đã thanh toán
if ($action === 'reject') {
    mysqli_begin_transaction($conn);
    try {
        $stmtReject = mysqli_prepare(
            $conn,
            "UPDATE rental_requests SET status = 'rejected' WHERE id = ? AND status = 'pending'"
        );
        mysqli_stmt_bind_param($stmtReject, 'i', $request_id);
        mysqli_stmt_execute($stmtReject);
        mysqli_stmt_close($stmtReject);

        $pay_result = payment_close_for_request($conn, $request_id);
        mysqli_commit($conn);

        set_flash('success', 'Đã từ chối yêu cầu thuê phòng ' . $room_code . '.'
            . ($pay_result === 'refunded' ? ' Tiền khách đã thanh toán được hoàn lại tự động.' : ''));
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        set_flash('error', 'Có lỗi xảy ra khi từ chối yêu cầu, vui lòng thử lại.');
    }
    header('Location: list.php');
    exit;
}

// TRƯỜNG HỢP 2: Xác nhận (Duyệt) yêu cầu -> Dùng TRANSACTION để đảm bảo toàn vẹn dữ liệu
if ($request_row['room_status'] !== 'available') {
    set_flash('error', 'Phòng ' . $room_code . ' đã ở trạng thái đã thuê, không thể duyệt thêm yêu cầu.');
    header('Location: list.php');
    exit;
}

mysqli_begin_transaction($conn);

try {
    // Chỉ được chấp nhận khi web ĐANG GIỮ tiền khách đã thanh toán
    $stmtPay = mysqli_prepare($conn, 'SELECT id, status, payout_amount FROM payments WHERE request_id = ? FOR UPDATE');
    mysqli_stmt_bind_param($stmtPay, 'i', $request_id);
    mysqli_stmt_execute($stmtPay);
    $payRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtPay));
    mysqli_stmt_close($stmtPay);

    if (!$payRow || $payRow['status'] !== 'held') {
        mysqli_rollback($conn);
        set_flash('error', 'Khách chưa hoàn tất thanh toán (hoặc web chưa xác minh khoản tiền) nên chưa thể chấp nhận cho thuê phòng ' . $room_code . '.');
        header('Location: list.php');
        exit;
    }
    // Khóa và kiểm tra lại trạng thái + sức chứa phòng ngay trong transaction
    $stmtLock = mysqli_prepare(
        $conn,
        'SELECT status, max_people FROM rooms WHERE id = ? AND owner_id = ? FOR UPDATE'
    );
    mysqli_stmt_bind_param($stmtLock, 'ii', $target_room_id, $landlord_id);
    mysqli_stmt_execute($stmtLock);
    $resLock  = mysqli_stmt_get_result($stmtLock);
    $roomLock = mysqli_fetch_assoc($resLock);
    mysqli_stmt_close($stmtLock);

    if (!$roomLock || $roomLock['status'] !== 'available') {
        mysqli_rollback($conn);
        set_flash('error', 'Phòng ' . $room_code . ' hiện đã có người thuê, không thể duyệt yêu cầu này.');
        header('Location: list.php');
        exit;
    }

    // Kiểm tra số người đang ở trong phòng (bảng tenants) không vượt quá max_people
    $stmtCnt = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM tenants WHERE room_id = ?');
    mysqli_stmt_bind_param($stmtCnt, 'i', $target_room_id);
    mysqli_stmt_execute($stmtCnt);
    $resCnt  = mysqli_stmt_get_result($stmtCnt);
    $rowCnt  = mysqli_fetch_assoc($resCnt);
    mysqli_stmt_close($stmtCnt);

    $current_tenants = (int)($rowCnt['cnt'] ?? 0);
    $max_people      = !empty($roomLock['max_people']) ? (int)$roomLock['max_people'] : 0;

    if ($max_people > 0 && $current_tenants >= $max_people) {
        mysqli_rollback($conn);
        set_flash(
            'error',
            'Phòng ' . $room_code . ' đã đủ số người tối đa (' . $current_tenants . '/' . $max_people . ' người), không thể duyệt thêm.'
        );
        header('Location: list.php');
        exit;
    }

    // (a) Đặt yêu cầu được chọn thành 'approved'
    $stmtApprove = mysqli_prepare(
        $conn,
        "UPDATE rental_requests SET status = 'approved' WHERE id = ? AND status = 'pending'"
    );
    mysqli_stmt_bind_param($stmtApprove, 'i', $request_id);
    mysqli_stmt_execute($stmtApprove);
    mysqli_stmt_close($stmtApprove);

    // (b) Chuyển trạng thái phòng sang 'rented'
    $stmtRoom = mysqli_prepare(
        $conn,
        "UPDATE rooms SET status = 'rented' WHERE id = ? AND owner_id = ?"
    );
    mysqli_stmt_bind_param($stmtRoom, 'ii', $target_room_id, $landlord_id);
    mysqli_stmt_execute($stmtRoom);
    mysqli_stmt_close($stmtRoom);

    // (c) Tự động từ chối tất cả các yêu cầu 'pending' khác của CÙNG phòng đó + hoàn tiền cho họ
    $other_ids = [];
    $stmtOthers = mysqli_prepare(
        $conn,
        "SELECT id FROM rental_requests WHERE room_id = ? AND id != ? AND status = 'pending'"
    );
    mysqli_stmt_bind_param($stmtOthers, 'ii', $target_room_id, $request_id);
    mysqli_stmt_execute($stmtOthers);
    $resOthers = mysqli_stmt_get_result($stmtOthers);
    while ($o = mysqli_fetch_assoc($resOthers)) {
        $other_ids[] = (int)$o['id'];
    }
    mysqli_stmt_close($stmtOthers);

    $stmtRejectOthers = mysqli_prepare(
        $conn,
        "UPDATE rental_requests
         SET status = 'rejected'
         WHERE room_id = ? AND id != ? AND status = 'pending'"
    );
    mysqli_stmt_bind_param($stmtRejectOthers, 'ii', $target_room_id, $request_id);
    mysqli_stmt_execute($stmtRejectOthers);
    mysqli_stmt_close($stmtRejectOthers);

    foreach ($other_ids as $oid) {
        payment_close_for_request($conn, $oid);
    }

    // (c2) Giải ngân khoản tiền web đang giữ cho chủ trọ (đã trừ phí nền tảng)
    $pay_id = (int)$payRow['id'];
    $stmtRelease = mysqli_prepare(
        $conn,
        "UPDATE payments SET status = 'released', released_at = NOW() WHERE id = ? AND status = 'held'"
    );
    mysqli_stmt_bind_param($stmtRelease, 'i', $pay_id);
    mysqli_stmt_execute($stmtRelease);
    mysqli_stmt_close($stmtRelease);

    // (d) Tự động ghi sinh viên vào danh sách người thuê (tenants) của phòng nếu chưa có
    $student_email = $request_row['student_email'] ?? '';
    $stmtExistTenant = mysqli_prepare(
        $conn,
        'SELECT id FROM tenants WHERE landlord_id = ? AND room_id = ? AND email = ? LIMIT 1'
    );
    mysqli_stmt_bind_param($stmtExistTenant, 'iis', $landlord_id, $target_room_id, $student_email);
    mysqli_stmt_execute($stmtExistTenant);
    $resExistTenant = mysqli_stmt_get_result($stmtExistTenant);
    $already_tenant = mysqli_fetch_assoc($resExistTenant);
    mysqli_stmt_close($stmtExistTenant);

    if (!$already_tenant) {
        $student_name  = $request_row['student_name'];
        $student_phone = !empty($request_row['student_phone']) ? $request_row['student_phone'] : null;
        $stmtAddTenant = mysqli_prepare(
            $conn,
            'INSERT INTO tenants (landlord_id, room_id, full_name, phone, email) VALUES (?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param(
            $stmtAddTenant,
            'iisss',
            $landlord_id,
            $target_room_id,
            $student_name,
            $student_phone,
            $student_email
        );
        mysqli_stmt_execute($stmtAddTenant);
        mysqli_stmt_close($stmtAddTenant);
    }

    mysqli_commit($conn);
    set_flash('success', 'Đã chấp nhận cho thuê phòng ' . $room_code . '! PhòngTrọ đã giải ngân ' . format_price($payRow['payout_amount']) . ' cho bạn (đã trừ phí nền tảng ' . payment_fee_percent() . ').');
} catch (Throwable $e) {
    mysqli_rollback($conn);
    set_flash('error', 'Có lỗi xảy ra khi duyệt yêu cầu, vui lòng thử lại.');
}

header('Location: list.php');
exit;
