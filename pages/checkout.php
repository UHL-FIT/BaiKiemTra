<?php
require_once __DIR__ . '/../config/auth.php';
require_login();

$auth_user  = current_user();
$payment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare(
    $conn,
    "SELECT p.*, rr.status AS request_status, rr.message AS request_message,
            r.room_code, r.address, r.price, r.image, r.status AS room_status,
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

$steps = [
    ['awaiting_payment', 'Chuyển khoản'],
    ['pending_confirm',  'Web xác minh'],
    ['held',             'Web giữ tiền'],
    ['released',         'Giải ngân cho chủ'],
];
$order = ['awaiting_payment' => 0, 'pending_confirm' => 1, 'held' => 2, 'released' => 3];
$current_step = $order[$payment['status']] ?? -1;

$page_title = 'Thanh toán ' . $payment['code'] . ' — PhòngTrọ';
$page_css   = ['home.css', 'payment.css'];
include __DIR__ . '/../components/header.php';
?>

<nav class="breadcrumb" aria-label="Đường dẫn">
  <a href="<?= BASE_URL ?>pages/home.php">Trang chủ</a>
  <span>/</span>
  <a href="<?= BASE_URL ?>pages/my_requests.php">Yêu cầu của tôi</a>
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
        <h1>Thanh toán đặt thuê phòng <?= e($payment['room_code']) ?></h1>
        <p class="section-sub"><?= e($payment['address']) ?> · Chủ trọ: <?= e($payment['owner_name']) ?></p>
      </div>
      <span class="badge <?= $status_badge ?>"><?= e($status_label) ?></span>
    </div>

    <?php if ($payment['status'] === 'awaiting_payment'): ?>
      <div class="qr-block">
        <div class="qr-image">
          <img src="<?= e(payment_qr_url($payment)) ?>" alt="Mã QR chuyển khoản <?= e($payment['code']) ?>" loading="lazy"
               onerror="this.parentNode.classList.add('qr-offline');this.remove();">
          <span class="qr-offline-text">Không tải được mã QR (cần Internet). Vui lòng chuyển khoản theo thông tin bên cạnh.</span>
        </div>
        <div class="bank-info">
          <div class="bank-row"><span>Ngân hàng</span><strong><?= e(PLATFORM_BANK_NAME) ?></strong></div>
          <div class="bank-row"><span>Số tài khoản</span><strong class="copyable" data-copy="<?= e(PLATFORM_BANK_ACCOUNT) ?>"><?= e(PLATFORM_BANK_ACCOUNT) ?></strong></div>
          <div class="bank-row"><span>Chủ tài khoản</span><strong><?= e(PLATFORM_ACCOUNT_NAME) ?></strong></div>
          <div class="bank-row"><span>Số tiền</span><strong class="copyable amount" data-copy="<?= (int)$payment['amount'] ?>"><?= e(format_price($payment['amount'])) ?></strong></div>
          <div class="bank-row"><span>Nội dung CK</span><strong class="copyable code" data-copy="<?= e($payment['code']) ?>"><?= e($payment['code']) ?></strong></div>
          <p class="form-hint">Bấm vào thông tin để sao chép. Vui lòng ghi <strong>đúng nội dung chuyển khoản</strong> để hệ thống đối soát.</p>
        </div>
      </div>

      <?php if ($is_owner_student): ?>
        <div class="checkout-actions">
          <form method="post" action="<?= BASE_URL ?>pages/payment_action.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="payment_id" value="<?= (int)$payment['id'] ?>">
            <input type="hidden" name="action" value="mark_paid">
            <button class="btn btn-orange btn-lg" type="submit">Tôi đã chuyển khoản</button>
          </form>
          <form method="post" action="<?= BASE_URL ?>pages/payment_action.php" onsubmit="return confirm('Hủy yêu cầu thuê phòng này?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="payment_id" value="<?= (int)$payment['id'] ?>">
            <input type="hidden" name="action" value="cancel">
            <button class="btn btn-outline" type="submit">Hủy yêu cầu</button>
          </form>
        </div>
      <?php endif; ?>
      <div class="demo-note">
        <strong>Chế độ mô phỏng:</strong> Đây là trang thanh toán giả lập phục vụ demo. Sau khi bấm "Tôi đã chuyển khoản",
        nhân viên (tài khoản <code>admin@test.com</code>) sẽ xác nhận đã nhận tiền trong trang Quản trị.
      </div>

    <?php elseif ($payment['status'] === 'pending_confirm'): ?>
      <div class="status-panel info">
        <h3>Đang xác minh giao dịch</h3>
        <p>Bạn đã báo chuyển khoản lúc <?= e(date('H:i d/m/Y', strtotime($payment['paid_at']))) ?>. Nhân viên PhòngTrọ đang đối soát; khi xác nhận, tiền sẽ được web giữ an toàn và chủ trọ mới có thể chấp nhận yêu cầu.</p>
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
        <p>Yêu cầu không được chấp nhận hoặc đã bị hủy. Hệ thống đã tự động hoàn <?= e(format_price($payment['amount'])) ?> cho bạn lúc <?= e(date('H:i d/m/Y', strtotime($payment['refunded_at']))) ?>.</p>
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
    <div class="summary-row"><span>Giá thuê / tháng</span><strong><?= e(format_price($payment['price'])) ?></strong></div>
    <div class="summary-row"><span>Tiền cọc (1 tháng)</span><span><?= e(format_price($payment['amount'] / RENT_PAYMENT_MONTHS)) ?></span></div>
    <div class="summary-row"><span>Tiền nhà tháng đầu</span><span><?= e(format_price($payment['amount'] - $payment['amount'] / RENT_PAYMENT_MONTHS)) ?></span></div>
    <div class="summary-row total"><span>Tổng thanh toán</span><strong><?= e(format_price($payment['amount'])) ?></strong></div>
    <div class="summary-guarantee">
      <strong>🛡️ Bảo vệ người thuê</strong>
      <ul>
        <li>Tiền được PhòngTrọ giữ trung gian, chủ trọ chưa nhận ngay.</li>
        <li>Chỉ giải ngân khi chủ trọ xác nhận cho thuê.</li>
        <li>Bị từ chối → hoàn tiền 100% tự động.</li>
      </ul>
    </div>
    <a class="btn btn-outline btn-block" href="<?= BASE_URL ?>pages/messages.php?with=<?= (int)$payment['landlord_id'] ?>&room=<?= (int)$payment['room_id'] ?>">Nhắn tin với chủ trọ</a>
    <a class="btn btn-outline btn-block" href="<?= BASE_URL ?>pages/messages.php?support=1" style="margin-top:8px;">Cần hỗ trợ thanh toán?</a>
  </aside>
</div>

<script>
document.querySelectorAll('.copyable').forEach(function (el) {
  el.addEventListener('click', function () {
    var value = el.getAttribute('data-copy') || '';
    if (!navigator.clipboard || !value) return;
    navigator.clipboard.writeText(value).then(function () {
      el.classList.add('copied');
      setTimeout(function () { el.classList.remove('copied'); }, 1500);
    });
  });
});
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>
