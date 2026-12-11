<?php
/**
 * Các hàm xử lý thanh toán giữ tiền trung gian (escrow).
 *
 * Vòng đời một khoản thanh toán:
 *   awaiting_payment  -> Khách chưa chuyển khoản
 *   pending_confirm   -> Khách báo đã chuyển, chờ nhân viên đối soát
 *   held              -> Web đã nhận & đang GIỮ tiền (chủ trọ chưa nhận)
 *   released          -> Chủ trọ chấp nhận cho thuê -> web giải ngân (đã trừ phí 5%)
 *   refunded          -> Chủ trọ từ chối / khách hủy -> tự động hoàn tiền cho khách
 *   cancelled         -> Hủy khi khách chưa chuyển tiền
 */

function payment_calc(int $monthly_price): array {
    $amount = $monthly_price * RENT_PAYMENT_MONTHS;
    $fee    = (int)round($amount * PLATFORM_FEE_RATE);
    return [
        'amount' => $amount,
        'fee'    => $fee,
        'payout' => $amount - $fee,
    ];
}

function payment_fee_percent(): string {
    return rtrim(rtrim(number_format(PLATFORM_FEE_RATE * 100, 1, '.', ''), '0'), '.') . '%';
}

function payment_status_info(?string $status): array {
    $map = [
        'awaiting_payment' => ['Chờ thanh toán', 'badge-orange'],
        'pending_confirm'  => ['Đang xác minh', 'badge-blue'],
        'held'             => ['Web đang giữ tiền', 'badge-blue'],
        'released'         => ['Đã giải ngân', 'badge-available'],
        'refunded'         => ['Đã hoàn tiền', 'badge-muted'],
        'cancelled'        => ['Đã hủy', 'badge-muted'],
    ];
    return $map[$status ?? ''] ?? ['Chưa có', 'badge-muted'];
}

function payment_generate_code(mysqli $conn): string {
    for ($i = 0; $i < 10; $i++) {
        $code = 'PT' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = mysqli_prepare($conn, 'SELECT id FROM payments WHERE code = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $code);
        mysqli_stmt_execute($stmt);
        $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$exists) {
            return $code;
        }
    }
    return 'PT' . time();
}

/** Tạo phiếu thanh toán cho một yêu cầu thuê. Trả về id payment. */
function payment_create(mysqli $conn, int $request_id, int $student_id, int $landlord_id, int $room_id, int $monthly_price): int {
    $calc = payment_calc($monthly_price);
    $code = payment_generate_code($conn);
    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO payments (request_id, student_id, landlord_id, room_id, code, amount, fee_amount, payout_amount)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param(
        $stmt, 'iiiisiii',
        $request_id, $student_id, $landlord_id, $room_id, $code,
        $calc['amount'], $calc['fee'], $calc['payout']
    );
    mysqli_stmt_execute($stmt);
    $id = (int)mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $id;
}

/**
 * Đóng thanh toán khi yêu cầu bị từ chối / hủy:
 *  - Tiền đã vào web (held / pending_confirm) -> TỰ ĐỘNG hoàn tiền (refunded)
 *  - Chưa chuyển tiền (awaiting_payment)       -> hủy (cancelled)
 * Trả về trạng thái mới hoặc '' nếu không có gì thay đổi.
 */
function payment_close_for_request(mysqli $conn, int $request_id): string {
    $stmt = mysqli_prepare($conn, 'SELECT id, status FROM payments WHERE request_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $request_id);
    mysqli_stmt_execute($stmt);
    $p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$p) {
        return '';
    }

    if (in_array($p['status'], ['held', 'pending_confirm'], true)) {
        $stmtU = mysqli_prepare($conn, "UPDATE payments SET status = 'refunded', refunded_at = NOW() WHERE id = ?");
        $new = 'refunded';
    } elseif ($p['status'] === 'awaiting_payment') {
        $stmtU = mysqli_prepare($conn, "UPDATE payments SET status = 'cancelled' WHERE id = ?");
        $new = 'cancelled';
    } else {
        return '';
    }
    $pid = (int)$p['id'];
    mysqli_stmt_bind_param($stmtU, 'i', $pid);
    mysqli_stmt_execute($stmtU);
    mysqli_stmt_close($stmtU);
    return $new;
}

/** URL ảnh mã QR VietQR (minh họa) cho khoản thanh toán. */
function payment_qr_url(array $payment): string {
    return 'https://img.vietqr.io/image/' . rawurlencode(PLATFORM_BANK_ID) . '-' . rawurlencode(PLATFORM_BANK_ACCOUNT)
        . '-compact2.png?amount=' . (int)$payment['amount']
        . '&addInfo=' . rawurlencode($payment['code'])
        . '&accountName=' . rawurlencode(PLATFORM_ACCOUNT_NAME);
}
