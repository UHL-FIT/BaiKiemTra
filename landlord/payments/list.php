<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('landlord');

$landlord_id   = (int)current_user_id();
$status_filter = trim($_GET['status'] ?? '');
$valid_status  = ['awaiting_payment', 'pending_confirm', 'held', 'released', 'refunded', 'cancelled'];
if (!in_array($status_filter, $valid_status, true)) {
    $status_filter = '';
}

$stats = chat_fetch_one(
    $conn,
    "SELECT
        COALESCE(SUM(CASE WHEN status = 'held' THEN payout_amount END), 0)     AS held_payout,
        COALESCE(SUM(CASE WHEN status = 'released' THEN payout_amount END), 0) AS released_payout,
        COALESCE(SUM(CASE WHEN status = 'released' THEN fee_amount END), 0)    AS fee_total,
        COALESCE(SUM(CASE WHEN status = 'held' THEN 1 END), 0)                 AS held_count
     FROM payments
     WHERE landlord_id = ?",
    'i', [$landlord_id]
) ?? [];

$sql = "SELECT p.*, rr.occupant_count, r.room_code, r.address, s.full_name AS student_name, s.email AS student_email
        FROM payments p
        JOIN rental_requests rr ON rr.id = p.request_id
        JOIN rooms r ON r.id = p.room_id
        JOIN users s ON s.id = p.student_id
        WHERE p.landlord_id = ?";
$types  = 'i';
$params = [$landlord_id];

if ($status_filter !== '') {
    $sql .= ' AND p.status = ?';
    $types .= 's';
    $params[] = $status_filter;
}
$sql .= ' ORDER BY p.id DESC';

$payment_list = [];
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) {
    $payment_list[] = $row;
}
mysqli_stmt_close($stmt);

$page_title = 'Thanh toán & Giải ngân — PhòngTrọ';
$page_css   = ['landlord.css'];
$is_landlord_layout = true;
include __DIR__ . '/../../components/header.php';
?>

<div class="landlord-shell">
  <?php include __DIR__ . '/../../components/sidebar.php'; ?>

  <main class="landlord-main">
    <div class="page-topbar">
      <div>
        <h1>Thanh toán &amp; Giải ngân</h1>
        <p>Theo dõi tiền khách thanh toán đang được PhòngTrọ giữ trung gian và số tiền đã giải ngân (đã trừ phí <?= e(payment_fee_percent()) ?>).</p>
      </div>
      <div class="topbar-actions">
        <a class="btn btn-outline" href="<?= BASE_URL ?>landlord/requests/list.php">Yêu cầu thuê</a>
      </div>
    </div>

    <section class="kpi-grid">
      <div class="kpi-card">
        <div>
          <div class="kpi-label">Web đang giữ hộ</div>
          <div class="kpi-value" style="font-size:21px;"><?= e(format_price($stats['held_payout'])) ?></div>
          <div class="kpi-sub"><?= (int)$stats['held_count'] ?> giao dịch chờ bạn chấp nhận</div>
        </div>
        <div class="kpi-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></div>
      </div>

      <div class="kpi-card">
        <div>
          <div class="kpi-label">Đã giải ngân thực nhận</div>
          <div class="kpi-value" style="font-size:21px;"><?= e(format_price($stats['released_payout'])) ?></div>
          <div class="kpi-sub">Sau khi trừ phí nền tảng</div>
        </div>
        <div class="kpi-icon green"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
      </div>

      <div class="kpi-card">
        <div>
          <div class="kpi-label">Phí nền tảng (<?= e(payment_fee_percent()) ?>)</div>
          <div class="kpi-value" style="font-size:21px;"><?= e(format_price($stats['fee_total'])) ?></div>
          <div class="kpi-sub">Chỉ tính khi thuê thành công</div>
        </div>
        <div class="kpi-icon orange"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M14.5 9.5c-.5-.6-1.4-1-2.5-1-1.7 0-3 .9-3 2s1.3 1.8 3 2 3 .9 3 2-1.3 2-3 2c-1.1 0-2-.4-2.6-1"/><path d="M12 6.5v11"/></svg></div>
      </div>
    </section>

    <form class="toolbar" method="get" action="list.php">
      <select class="toolbar-select" name="status">
        <option value="">Tất cả trạng thái</option>
        <?php foreach ($valid_status as $st): ?>
          <option value="<?= e($st) ?>" <?= $status_filter === $st ? 'selected' : '' ?>><?= e(payment_status_info($st)[0]) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn" type="submit">Lọc</button>
      <?php if ($status_filter !== ''): ?>
        <a class="btn btn-outline" href="list.php">Xóa lọc</a>
      <?php endif; ?>
    </form>

    <?php if (empty($payment_list)): ?>
      <div class="empty-state">
        <h3>Chưa có giao dịch thanh toán nào</h3>
        <p>Khi sinh viên đặt thuê phòng của bạn, thông tin thanh toán và giải ngân sẽ hiển thị tại đây.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Mã GD</th>
              <th>Phòng</th>
              <th>Khách thuê</th>
              <th>Tổng phiếu</th>
              <th>Phí (<?= e(payment_fee_percent()) ?>)</th>
              <th>Bạn thực nhận</th>
              <th>Trạng thái</th>
              <th>Cập nhật</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($payment_list as $p): ?>
              <?php [$lbl, $badge] = payment_status_info($p['status']); ?>
              <tr>
                <td>
                  <strong><?= e($p['code']) ?></strong>
                  <div class="cell-sub"><?= e(date('d/m/Y H:i', strtotime($p['created_at']))) ?></div>
                </td>
                <td><a href="<?= BASE_URL ?>pages/room_detail.php?id=<?= (int)$p['room_id'] ?>">Phòng <?= e($p['room_code']) ?></a></td>
                <td>
                  <div class="cell-title"><?= e($p['student_name']) ?> · <?= (int)$p['occupant_count'] ?> người</div>
                  <div class="cell-sub"><?= e($p['student_email']) ?></div>
                </td>
                <td>
                  <?= e(format_price($p['amount'])) ?>
                  <?php if ($p['occupant_count'] > 1 && in_array($p['status'], ['awaiting_payment', 'refunded'], true)): ?>
                    <div class="cell-sub"><?= $p['status'] === 'refunded' ? 'Đã hoàn' : 'Đã báo' ?> <?= e(format_price(reported_amount(payment_shares($conn, $p['id'])))) ?></div>
                  <?php endif; ?>
                </td>
                <td class="cell-sub"><?= $p['status'] === 'released' ? e(format_price($p['fee_amount'])) : '—' ?></td>
                <td><strong><?= $p['status'] === 'released' ? e(format_price($p['payout_amount'])) : '—' ?></strong></td>
                <td><span class="badge <?= $badge ?>"><?= e($lbl) ?></span></td>
                <td style="white-space:nowrap;font-size:13px;color:var(--text-secondary);">
                  <?php
                    $ts = $p['released_at'] ?: ($p['refunded_at'] ?: ($p['held_at'] ?: $p['created_at']));
                    echo e(date('d/m/Y H:i', strtotime($ts)));
                  ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </main>
</div>

<?php include __DIR__ . '/../../components/footer.php'; ?>
