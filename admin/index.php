<?php
require_once __DIR__ . '/../config/auth.php';
require_role('admin');

$status_filter = trim($_GET['status'] ?? '');
$keyword       = trim($_GET['keyword'] ?? '');
$valid_status  = ['awaiting_payment', 'pending_confirm', 'held', 'released', 'refunded', 'cancelled'];
if (!in_array($status_filter, $valid_status, true)) {
    $status_filter = '';
}

// Thống kê dòng tiền trung gian
$stats = chat_fetch_one(
    $conn,
    "SELECT
        COALESCE(SUM(CASE WHEN status = 'held' THEN amount END), 0)            AS held_total,
        COALESCE(SUM(CASE WHEN status = 'pending_confirm' THEN 1 END), 0)      AS pending_count,
        COALESCE(SUM(CASE WHEN status = 'released' THEN fee_amount END), 0)    AS fee_total,
        COALESCE(SUM(CASE WHEN status = 'released' THEN payout_amount END), 0) AS payout_total,
        COALESCE(SUM(CASE WHEN status = 'refunded' THEN COALESCE((SELECT SUM(ps.amount) FROM payment_shares ps WHERE ps.payment_id = payments.id AND ps.reported_at IS NOT NULL), amount) END), 0)        AS refund_total
     FROM payments"
) ?? [];
$unread_support = chat_unread_total($conn, current_user());
$alerts = $conn->query("SELECT q.conversation_id,q.topic,u.full_name,m.body,m.created_at
    FROM support_queue q JOIN conversations c ON c.id=q.conversation_id AND c.type='support'
    JOIN users u ON u.id=c.user_one_id JOIN messages m ON m.id=q.message_id
    ORDER BY (q.topic='staff'), q.message_id DESC")->fetch_all(MYSQLI_ASSOC);

$sql = "SELECT p.*, rr.occupant_count, rr.status AS request_status,
               r.room_code, s.full_name AS student_name, s.email AS student_email,
               o.full_name AS owner_name
        FROM payments p
        JOIN rental_requests rr ON rr.id = p.request_id
        JOIN rooms r ON r.id = p.room_id
        JOIN users s ON s.id = p.student_id
        JOIN users o ON o.id = p.landlord_id
        WHERE 1=1";
$types = '';
$params = [];
if ($status_filter !== '') {
    $sql .= ' AND p.status = ?';
    $types .= 's';
    $params[] = $status_filter;
}
if (preg_match('/^(PT[A-F0-9]{8})N[0-9]{2}$/i', $keyword, $parts)) {
    $keyword = $parts[1];
}
if ($keyword !== '') {
    $sql .= ' AND (p.code LIKE ? OR r.room_code LIKE ? OR s.full_name LIKE ? OR o.full_name LIKE ?)';
    $like = '%' . $keyword . '%';
    $types .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}
$sql .= " ORDER BY (p.status = 'pending_confirm') DESC, p.id DESC LIMIT 200";

$payments = [];
$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) {
    $payments[] = $row;
}
mysqli_stmt_close($stmt);

$flash = get_flash();
$page_title = 'Quản trị thanh toán — PhòngTrọ';
$page_css   = ['home.css', 'landlord.css', 'payment.css'];
include __DIR__ . '/../components/header.php';
?>

<div class="section-header">
  <div>
    <h2>Quản trị thanh toán trung gian</h2>
    <p class="section-sub">Đối soát tiền khách chuyển vào, theo dõi tiền web đang giữ, giải ngân và hoàn tiền.</p>
  </div>
  <a class="btn btn-orange" href="<?= BASE_URL ?>pages/messages.php">
    Hỗ trợ khách hàng<?= $unread_support > 0 ? ' (' . $unread_support . ' tin mới)' : '' ?>
  </a>
</div>

<?php if ($flash): ?>
  <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div id="supportAlerts" aria-live="polite">
<?php if ($alerts): ?>
  <section class="support-alerts">
    <h3>Hỗ trợ chờ phản hồi (<?= count($alerts) ?>)</h3>
    <?php foreach ($alerts as $alert): ?>
      <div class="support-ticket">
        <div>
          <strong><?= e(SUPPORT_LABELS[$alert['topic']]) ?> · <?= e($alert['full_name']) ?></strong>
          <small><?= date('H:i d/m', strtotime($alert['created_at'])) ?></small>
          <p><?= e(mb_strimwidth($alert['body'],0,150,'…')) ?></p>
        </div>
        <?php if (preg_match('/\bPT[A-F0-9]{8}(?:N\d{2})?\b/i',$alert['body'],$code)): ?>
          <a href="?keyword=<?= e($code[0]) ?>">Tra phiếu <?= e($code[0]) ?></a>
        <?php endif; ?>
        <a class="btn btn-sm" href="<?= BASE_URL ?>pages/messages.php?c=<?= (int)$alert['conversation_id'] ?>">Trả lời</a>
      </div>
    <?php endforeach; ?>
  </section>
<?php endif; ?>
</div>
<script>
  // Chỉ cập nhật danh sách chờ, giữ nguyên các biểu mẫu đang nhập.
  setInterval(async () => {
    if (document.hidden) return;
    try {
      const page = await fetch(location.href, {cache:'no-store'});
      if (!page.ok || page.redirected) return;
      const html = new DOMParser().parseFromString(await page.text(),'text/html');
      const current = document.getElementById('supportAlerts');
      const next = html.getElementById('supportAlerts');
      if (next && next.innerHTML !== current.innerHTML) current.replaceChildren(...next.childNodes);
    } catch { /* Thử lại ở lần cập nhật sau. */ }
  }, 12000);
</script>
<section class="kpi-grid">
  <div class="kpi-card">
    <div>
      <div class="kpi-label">Chờ đối soát</div>
      <div class="kpi-value"><?= (int)$stats['pending_count'] ?></div>
      <div class="kpi-sub">Khách báo đã chuyển khoản</div>
    </div>
    <div class="kpi-icon orange"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg></div>
  </div>
  <div class="kpi-card">
    <div>
      <div class="kpi-label">Web đang giữ</div>
      <div class="kpi-value" style="font-size:21px;"><?= e(format_price($stats['held_total'])) ?></div>
      <div class="kpi-sub">Chờ chủ trọ xác nhận</div>
    </div>
    <div class="kpi-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></div>
  </div>
  <div class="kpi-card">
    <div>
      <div class="kpi-label">Phí nền tảng thu được</div>
      <div class="kpi-value" style="font-size:21px;"><?= e(format_price($stats['fee_total'])) ?></div>
      <div class="kpi-sub">Đã giải ngân <?= e(format_price($stats['payout_total'])) ?> cho chủ trọ</div>
    </div>
    <div class="kpi-icon green"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg></div>
  </div>
  <div class="kpi-card">
    <div>
      <div class="kpi-label">Đã hoàn tiền</div>
      <div class="kpi-value" style="font-size:21px;"><?= e(format_price($stats['refund_total'])) ?></div>
      <div class="kpi-sub">Tự động khi bị từ chối / hủy</div>
    </div>
    <div class="kpi-icon purple"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg></div>
  </div>
</section>

<form class="toolbar" method="get" action="index.php">
  <input class="toolbar-input" type="text" name="keyword" placeholder="Tìm mã giao dịch, mã phòng, tên khách hoặc chủ trọ..." value="<?= e($keyword) ?>">
  <select class="toolbar-select" name="status">
    <option value="">Tất cả trạng thái</option>
    <?php foreach ($valid_status as $st): ?>
      <option value="<?= e($st) ?>" <?= $status_filter === $st ? 'selected' : '' ?>><?= e(payment_status_info($st)[0]) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Lọc</button>
  <?php if ($keyword !== '' || $status_filter !== ''): ?>
    <a class="btn btn-outline" href="index.php">Xóa lọc</a>
  <?php endif; ?>
</form>

<?php if (empty($payments)): ?>
  <div class="empty-state">
    <h3>Chưa có giao dịch phù hợp</h3>
    <p>Khi sinh viên đặt thuê phòng, phiếu thanh toán sẽ xuất hiện tại đây.</p>
  </div>
<?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Mã GD</th>
          <th>Phòng</th>
          <th>Khách thuê</th>
          <th>Chủ trọ</th>
          <th>Số tiền</th>
          <th>Trạng thái</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
          <?php
            [$lbl, $badge] = payment_status_info($p['status']);
            $shares = $p['occupant_count'] > 1 ? payment_shares($conn, $p['id']) : [];
          ?>
          <tr>
            <td>
              <a href="<?= BASE_URL ?>pages/checkout.php?id=<?= (int)$p['id'] ?>"><strong><?= e($p['code']) ?></strong></a>
              <?php if ($shares): ?>
                <details>
                  <summary><?= (int)$p['occupant_count'] ?> người</summary>
                  <?php foreach ($shares as $no => $part): ?>
                    <div class="cell-sub"><?= e(share_code($p['code'], $no)) ?> · <?= e($part['full_name']) ?> · <?= e(format_price($part['amount'])) ?> · <?= $part['reported_at'] ? 'Đã báo' : 'Chưa báo' ?></div>
                  <?php endforeach; ?>
                </details>
              <?php endif; ?>
              <div class="cell-sub"><?= e(date('d/m/Y H:i', strtotime($p['created_at']))) ?></div>
            </td>
            <td><a href="<?= BASE_URL ?>pages/room_detail.php?id=<?= (int)$p['room_id'] ?>">Phòng <?= e($p['room_code']) ?></a></td>
            <td>
              <div class="cell-title"><?= e($p['student_name']) ?></div>
              <div class="cell-sub"><?= e($p['student_email']) ?></div>
            </td>
            <td><?= e($p['owner_name']) ?></td>
            <td style="white-space:nowrap;">
              <strong><?= e(format_price($p['amount'])) ?></strong>
              <div class="cell-sub"><?php if ($p['status'] === 'refunded'): ?>
                Đã hoàn <?= e(format_price($shares ? reported_amount($shares) : $p['amount'])) ?>
              <?php elseif ($shares && $p['status'] === 'awaiting_payment'): ?>
                Đã báo <?= e(format_price(reported_amount($shares))) ?>
              <?php else: ?>
                Phí <?= e(format_price($p['fee_amount'])) ?> · Chủ nhận <?= e(format_price($p['payout_amount'])) ?>
              <?php endif; ?></div>
            </td>
            <td>
              <span class="badge <?= $badge ?>"><?= e($lbl) ?></span>
              <?php if ($p['paid_at'] && $p['status'] === 'pending_confirm'): ?>
                <div class="cell-sub">Báo CK: <?= e(date('H:i d/m', strtotime($p['paid_at']))) ?></div>
              <?php endif; ?>
            </td>
            <td>
              <?php if (($p['status'] === 'pending_confirm' || (!$shares && $p['status'] === 'awaiting_payment')) && $p['request_status'] === 'pending'): ?>
                <div class="action-group">
                  <form method="post" action="payment_action.php">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                    <input type="hidden" name="action" value="confirm">
                    <button class="btn btn-sm" type="submit" onclick="return confirm('Xác nhận đã nhận <?= e(format_price($p['amount'])) ?> với nội dung <?= e($p['code']) ?>? Web sẽ giữ tiền này.');">Đã nhận tiền</button>
                  </form>
                  <?php if ($p['status'] === 'pending_confirm'): ?>
                    <form method="post" action="payment_action.php">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                      <input type="hidden" name="action" value="not_received">
                      <?php if ($shares): ?>
                        <select name="member_no" required aria-label="Phần chưa nhận">
                          <option value="">Chọn mã</option>
                          <?php foreach ($shares as $no => $part): ?>
                            <option value="<?= $no ?>"><?= e(share_code($p['code'], $no)) ?></option>
                          <?php endforeach; ?>
                        </select>
                      <?php endif; ?>
                      <button class="btn btn-soft-danger btn-sm" type="submit" onclick="return confirm('Không tìm thấy giao dịch? Phiếu sẽ quay về trạng thái Chờ thanh toán.');">Chưa nhận được</button>
                    </form>
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <span class="cell-sub">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../components/footer.php'; ?>
