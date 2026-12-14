<?php
require_once __DIR__ . '/../config/auth.php';
require_login();

$auth_user  = current_user();
$payment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare(
    $conn,
    "SELECT p.*, rr.occupant_count, rr.status AS request_status, rr.message AS request_message,
            r.room_code, r.address, r.max_people, r.image, r.status AS room_status,
            (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.id) AS tenant_count,
            o.full_name AS owner_name
     FROM payments p
     JOIN rental_requests rr ON rr.id = p.request_id
     JOIN rooms r ON r.id = p.room_id
     JOIN users o ON o.id = p.landlord_id
     WHERE p.id = ?"
);
mysqli_stmt_bind_param($stmt, 'i', $payment_id);
mysqli_stmt_execute($stmt);
$payment = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// Chỉ sinh viên sở hữu phiếu hoặc nhân viên mới được xem
if (!$payment || ((int)$payment['student_id'] !== (int)$auth_user['id'] && $auth_user['role'] !== 'admin')) {
    set_flash('error', 'Không tìm thấy phiếu thanh toán.');
    header('Location: ' . BASE_URL . 'pages/my_requests.php');
    exit;
}

[$status_label, $status_badge] = payment_status_info($payment['status']);
$is_owner_student = (int)$payment['student_id'] === (int)$auth_user['id'];
$flash = get_flash();
$imgUrl = room_image_url($payment['image'] ?? '');

$shares = payment_shares($conn, $payment_id);
$reported = reported_amount($shares);
$unpaid = array_filter($shares, fn($part) => !$part['reported_at']);
$member = (int)($_GET['member'] ?? 0);
if (!isset($unpaid[$member])) {
    $member = array_key_first($unpaid);
}
$transfer = $shares && $member
    ? ['code' => share_code($payment['code'], $member), 'amount' => $shares[$member]['amount']]
    : $payment;
$monthly = intdiv((int)$payment['amount'], RENT_PAYMENT_MONTHS);
$steps = [
    ['awaiting_payment', 'Chuyển khoản'],
    ['pending_confirm',  'Xác minh'],
    ['held',             'Giữ tiền'],
    ['released',         'Giải ngân'],
];
$order = ['awaiting_payment' => 0, 'pending_confirm' => 1, 'held' => 2, 'released' => 3];
$current_step = $order[$payment['status']] ?? -1;

$page_title = 'Thanh toán ' . $payment['code'] . ' — PhòngTrọ';
$page_css   = ['home.css', 'payment.css', 'occupants.css'];
include __DIR__ . '/../components/header.php';
?>

<nav class="breadcrumb" aria-label="Đường dẫn">
  <a href="<?= BASE_URL ?>pages/home.php">Trang chủ</a>
  <span>/</span>
  <?php if ($is_owner_student): ?>
    <a href="<?= BASE_URL ?>pages/my_requests.php">Yêu cầu của tôi</a>
  <?php else: ?>
    <a href="<?= BASE_URL ?>admin/index.php">Quản trị</a>
  <?php endif; ?>
  <span>/</span>
  <span>Thanh toán <?= e($payment['code']) ?></span>
</nav>

<?php if ($flash): ?>
  <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div class="escrow-steps">
  <?php foreach ($steps as $i => [$key, $label]): ?>
    <div class="escrow-step <?= $current_step >= $i ? 'done' : '' ?> <?= $current_step === $i ? 'current' : '' ?>">
      <span class="escrow-step-dot"><?= $i + 1 ?></span>
      <span><?= e($label) ?></span>
    </div>
  <?php endforeach; ?>
</div>

<div class="checkout-layout">
  <section class="checkout-card">
    <div class="checkout-head">
      <div>
        <h1>Thanh toán phòng <?= e($payment['room_code']) ?></h1>
        <p class="section-sub"><?= e($payment['address']) ?> · Chủ trọ: <?= e($payment['owner_name']) ?></p>
      </div>
      <span class="badge <?= $status_badge ?>"><?= e($status_label) ?></span>
    </div>

    <?php if ($is_owner_student && $payment['status'] === 'awaiting_payment' && !$reported &&
        $payment['room_status'] === 'available' && room_slots($payment) > 0 &&
        (room_slots($payment) > 1 || $payment['occupant_count'] > 1)):
        $room = $payment;
        $slots = room_slots($room);
        $count = min($slots, (int)$payment['occupant_count']);
        $total = (int)$payment['amount'];
        $show_names = true;
    ?>
      <details class="edit-group">
        <summary>Thay đổi số người ở và chia tiền</summary>
        <form method="post" id="bookingForm" action="payment_action.php" data-monthly="<?= $monthly ?>" data-total="<?= $total ?>">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="payment_id" value="<?= $payment_id ?>">
          <input type="hidden" name="action" value="update_group">
          <?php include __DIR__ . '/../components/occupants.php'; ?>
          <p class="form-hint">Chỉ có thể điều chỉnh trước khi báo chuyển phần đầu tiên. Sau khi lưu, hãy gửi lại mã và số tiền mới cho các thành viên.</p>
          <button class="btn" type="submit">Cập nhật nhóm</button>
        </form>
      </details>
      <script src="<?= BASE_URL ?>js/occupants.js" defer></script>
    <?php endif; ?>

    <?php if ($shares): ?>
      <section class="share-panel">
        <h2><?= icon('users',20) ?> Nhóm <?= count($shares) ?> người</h2>
        <?php if ($payment['status'] === 'awaiting_payment'): ?>
          <p class="section-sub">Chọn từng người để xem mã chuyển khoản riêng. Người đứng tên báo chuyển từng phần để nhân viên kiểm tra khi nhóm đã trả đủ.</p>
          <progress value="<?= $reported ?>" max="<?= (int)$payment['amount'] ?>" aria-label="Số tiền đã báo chuyển"></progress>
          <div class="share-totals"><span>Đã báo <?= e(format_price($reported)) ?></span><b>Còn <?= e(format_price($payment['amount'] - $reported)) ?></b></div>
        <?php endif; ?>
        <?php foreach ($shares as $no => $part):
            $canSelect = $payment['status'] === 'awaiting_payment' && !$part['reported_at'];
            $code = share_code($payment['code'], $no);
        ?>
          <div class="share-row <?= $canSelect && $no === $member ? 'selected' : '' ?>">
            <div>
              <strong><?= e($part['full_name']) ?><?= $no === 1 ? ' (đại diện)' : '' ?></strong>
              <small><?= e($code) ?> · <?= e(format_price(split_amount($monthly, count($shares), $no))) ?>/tháng</small>
            </div>
            <b><?= e(format_price($part['amount'])) ?></b>
            <?php if ($canSelect): ?>
              <a href="?id=<?= $payment_id ?>&amp;member=<?= $no ?>#transfer" class="btn btn-sm <?= $no === $member ? '' : 'btn-outline' ?>">Xem mã</a>
            <?php else: ?>
              <span class="badge <?= $part['reported_at'] ? 'badge-available' : 'badge-muted' ?>"><?= !$part['reported_at'] ? 'Chưa chuyển' : match ($payment['status']) {
                  'refunded' => 'Đã hoàn', 'held', 'released' => 'Đã xác minh', default => 'Đã báo chuyển'
              } ?></span>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <?php if ($payment['status'] === 'awaiting_payment'): ?>
      <div id="transfer">
        <?php if ($shares): ?><h2>Phần của <?= e($shares[$member]['full_name']) ?></h2><?php endif; ?>
        <div class="demo-note"><strong>Thanh toán mô phỏng.</strong> Không chuyển tiền thật. Nhấn nút báo chuyển bên dưới để thử quy trình đối soát.</div>
        <div class="qr-block">
          <div class="qr-image">
            <img src="<?= e(payment_qr_url($transfer)) ?>" alt="QR minh họa <?= e($transfer['code']) ?>" loading="lazy"
                 onerror="this.parentNode.classList.add('qr-offline');this.remove();">
            <span class="qr-offline-text">Không tải được mã QR. Thông tin mô phỏng vẫn hiển thị đầy đủ bên cạnh.</span>
          </div>
          <div class="bank-info">
            <div class="bank-row"><span>Ngân hàng</span><strong><?= e(PLATFORM_BANK_NAME) ?></strong></div>
            <div class="bank-row"><span>Số tài khoản</span><button class="copyable" data-copy="<?= e(PLATFORM_BANK_ACCOUNT) ?>"><?= e(PLATFORM_BANK_ACCOUNT) ?></button></div>
            <div class="bank-row"><span>Chủ tài khoản</span><strong><?= e(PLATFORM_ACCOUNT_NAME) ?></strong></div>
            <div class="bank-row"><span>Số tiền</span><button class="copyable amount" data-copy="<?= (int)$transfer['amount'] ?>"><?= e(format_price($transfer['amount'])) ?></button></div>
            <div class="bank-row"><span>Nội dung</span><button class="copyable code" data-copy="<?= e($transfer['code']) ?>"><?= e($transfer['code']) ?></button></div>
            <button type="button" class="btn btn-outline btn-sm copyable" data-copy="<?= e('Mô phỏng · Không chuyển tiền thật | Phòng '.$payment['room_code'].' | '.PLATFORM_BANK_NAME.' '.PLATFORM_BANK_ACCOUNT.' '.PLATFORM_ACCOUNT_NAME.' | '.format_price($transfer['amount']).' | '.$transfer['code']) ?>"><?= icon('copy',16) ?> Sao chép thông tin</button>
            <span class="form-hint" id="copyResult" role="status"></span>
          </div>
        </div>
      </div>

      <?php if ($is_owner_student): ?>
        <div class="checkout-actions">
          <form method="post" action="payment_action.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="payment_id" value="<?= $payment_id ?>">
            <input type="hidden" name="action" value="mark_paid">
            <input type="hidden" name="expected_count" value="<?= (int)$payment['occupant_count'] ?>">
            <?php if ($shares): ?><input type="hidden" name="member_no" value="<?= (int)$member ?>"><?php endif; ?>
            <button class="btn btn-lg" type="submit"><?= $shares ? 'Báo đã chuyển '.e(format_price($transfer['amount'])) : 'Tôi đã chuyển khoản' ?></button>
          </form>
          <form method="post" action="payment_action.php" onsubmit="return confirm('Hủy yêu cầu của cả phòng và hoàn lại các khoản đã báo chuyển?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="payment_id" value="<?= $payment_id ?>">
            <input type="hidden" name="action" value="cancel">
            <button class="btn btn-outline" type="submit">Hủy yêu cầu</button>
          </form>
        </div>
      <?php endif; ?>

    <?php elseif ($payment['status'] === 'pending_confirm'): ?>
      <div class="status-panel info">
        <h3>Đang xác minh giao dịch</h3>
        <p>Bạn đã báo chuyển khoản lúc <?= e(date('H:i d/m/Y', strtotime($payment['paid_at']))) ?>. Nhân viên PhòngTrọ đang đối soát. Sau khi xác nhận đủ tiền, chủ trọ có thể duyệt yêu cầu.</p>
      </div>
    <?php elseif ($payment['status'] === 'held'): ?>
      <div class="status-panel info">
        <h3>PhòngTrọ đang giữ tiền của bạn</h3>
        <p>Tiền <strong>chưa được chuyển cho chủ trọ</strong>. Khi chủ trọ chấp nhận cho thuê, web mới giải ngân. Nếu chủ trọ từ chối, bạn sẽ được <strong>hoàn tiền 100% tự động</strong>.</p>
      </div>
    <?php elseif ($payment['status'] === 'released'): ?>
      <div class="status-panel success">
        <h3>Thuê phòng thành công 🎉</h3>
        <p>Chủ trọ đã chấp nhận cho thuê lúc <?= e(date('H:i d/m/Y', strtotime($payment['released_at']))) ?>. Phòng <?= e($payment['room_code']) ?> đã được xác nhận cho bạn.</p>
      </div>
    <?php elseif ($payment['status'] === 'refunded'): ?>
      <div class="status-panel muted">
        <h3>Đã hoàn tiền</h3>
        <p>Yêu cầu không được chấp nhận hoặc đã bị hủy. Hệ thống đã tự động hoàn <?= e(format_price($shares ? $reported : $payment['amount'])) ?> cho bạn lúc <?= e(date('H:i d/m/Y', strtotime($payment['refunded_at']))) ?>.</p>
      </div>
    <?php else: ?>
      <div class="status-panel muted">
        <h3>Phiếu thanh toán đã hủy</h3>
        <p>Yêu cầu thuê này đã bị hủy trước khi thanh toán, không phát sinh giao dịch.</p>
      </div>
    <?php endif; ?>
  </section>

  <aside class="checkout-summary">
    <?php if ($imgUrl !== ''): ?>
      <img class="summary-img" src="<?= e($imgUrl) ?>" alt="Ảnh phòng <?= e($payment['room_code']) ?>">
    <?php endif; ?>
    <h3>Chi tiết khoản thanh toán</h3>
    <div class="summary-row"><span>Số người ở</span><strong><?= (int)$payment['occupant_count'] ?> người</strong></div>
    <div class="summary-row"><span>Tiền cọc (1 tháng)</span><span><?= e(format_price($monthly)) ?></span></div>
    <div class="summary-row"><span>Tiền nhà tháng đầu</span><span><?= e(format_price($payment['amount'] - $monthly)) ?></span></div>
    <div class="summary-row total"><span>Tổng thanh toán</span><strong><?= e(format_price($payment['amount'])) ?></strong></div>
    <div class="summary-guarantee">
      <strong>Bảo vệ người thuê</strong>
      <ul>
        <li>Tiền được PhòngTrọ giữ trung gian, chủ trọ chưa nhận ngay.</li>
        <li>Chỉ giải ngân khi chủ trọ xác nhận cho thuê.</li>
        <li>Hoàn lại các khoản đã chuyển nếu bị từ chối.</li>
      </ul>
    </div>
    <?php if ($is_owner_student): ?>
    <a class="btn btn-outline btn-block" href="<?= BASE_URL ?>pages/messages.php?with=<?= (int)$payment['landlord_id'] ?>&room=<?= (int)$payment['room_id'] ?>">Nhắn tin với chủ trọ</a>
    <a class="btn btn-outline btn-block" href="<?= BASE_URL ?>pages/messages.php?support=1" style="margin-top:8px;">Cần hỗ trợ thanh toán?</a>
    <?php endif; ?>
  </aside>
</div>

<script>
document.querySelectorAll('.copyable').forEach(function (el) {
  el.addEventListener('click', function () {
    var value = el.getAttribute('data-copy') || '';
    var result = document.getElementById('copyResult');
    if (!navigator.clipboard) { result.textContent = value; return; }
    navigator.clipboard.writeText(value).then(function () {
      result.textContent = 'Đã sao chép';
      setTimeout(function () { result.textContent = ''; }, 1600);
    }).catch(function () { result.textContent = value; });
  });
});
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>
