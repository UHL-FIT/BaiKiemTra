<?php
require_once __DIR__ . '/../config/auth.php';

$room_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$room    = null;

if ($room_id > 0) {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT r.*, u.full_name AS owner_name, u.phone AS owner_phone, u.email AS owner_email
         FROM rooms r
         JOIN users u ON r.owner_id = u.id
         WHERE r.id = ?"
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $room_id);
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $room = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);
    }
}

$page_title = $room
    ? ('Phòng ' . $room['room_code'] . ' — PhòngTrọ')
    : 'Không tìm thấy phòng — PhòngTrọ';
$page_css = ['home.css', 'payment.css'];

// Lấy phòng gợi ý khác
$related_rooms = [];
if ($room) {
    $stmtRel = mysqli_prepare(
        $conn,
        "SELECT r.*, u.full_name AS owner_name
         FROM rooms r
         JOIN users u ON r.owner_id = u.id
         WHERE r.id != ?
         ORDER BY (r.status = 'available') DESC, r.id DESC
         LIMIT 3"
    );
    if ($stmtRel) {
        mysqli_stmt_bind_param($stmtRel, 'i', $room_id);
        mysqli_stmt_execute($stmtRel);
        $resRel = mysqli_stmt_get_result($stmtRel);
        while ($row = mysqli_fetch_assoc($resRel)) {
            $related_rooms[] = $row;
        }
        mysqli_stmt_close($stmtRel);
    }
}

// Lấy trạng thái yêu cầu gần nhất của sinh viên hiện tại đối với phòng này
$auth_user             = current_user();
$has_pending_request   = false;
$latest_request_status = '';
$latest_payment        = null;
if ($room && $auth_user && $auth_user['role'] === 'student') {
    $student_id = (int)current_user_id();
    $stmtReq = mysqli_prepare(
        $conn,
        "SELECT rr.status, p.id AS pay_id, p.status AS pay_status
         FROM rental_requests rr
         LEFT JOIN payments p ON p.request_id = rr.id
         WHERE rr.room_id = ? AND rr.student_id = ?
         ORDER BY (rr.status = 'pending') DESC, rr.id DESC
         LIMIT 1"
    );
    if ($stmtReq) {
        mysqli_stmt_bind_param($stmtReq, 'ii', $room_id, $student_id);
        mysqli_stmt_execute($stmtReq);
        $resReq = mysqli_stmt_get_result($stmtReq);
        if ($req_row = mysqli_fetch_assoc($resReq)) {
            $latest_request_status = $req_row['status'];
            $has_pending_request   = ($latest_request_status === 'pending');
            $latest_payment        = $req_row['pay_id'] ? $req_row : null;
        }
        mysqli_stmt_close($stmtReq);
    }
}
$pay_calc = $room ? payment_calc((int)$room['price']) : null;

$flash = get_flash();

include __DIR__ . '/../components/header.php';
?>

<nav class="breadcrumb" aria-label="Đường dẫn">
  <a href="<?= BASE_URL ?>pages/home.php">Trang chủ</a>
  <span>/</span>
  <?php if ($room): ?>
    <span>Phòng <?= e($room['room_code']) ?></span>
  <?php else: ?>
    <span>Không tìm thấy phòng</span>
  <?php endif; ?>
</nav>

<?php if ($flash): ?>
  <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<?php if (!$room): ?>
  <div class="empty-state">
    <div class="empty-state-icon">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    </div>
    <h3>Phòng trọ không tồn tại hoặc đã bị gỡ</h3>
    <p>Tin đăng này có thể đã được chủ trọ xóa hoặc đường dẫn không chính xác.</p>
    <a class="btn" href="<?= BASE_URL ?>pages/home.php">Quay lại trang chủ</a>
  </div>
<?php else: ?>
  <?php
    $imgUrl = room_image_url($room['image'] ?? '');
    $isAvailable = ($room['status'] === 'available');
    $isOwner = is_logged_in() && (int)current_user_id() === (int)$room['owner_id'];
  ?>
  <div class="detail-layout">
    <div class="detail-card">
      <div class="detail-gallery">
        <?php if ($imgUrl !== ''): ?>
          <img src="<?= e($imgUrl) ?>" alt="Ảnh phòng <?= e($room['room_code']) ?>">
        <?php else: ?>
          <div class="card-img-placeholder">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>
            <span>Chủ trọ chưa tải ảnh cho phòng <?= e($room['room_code']) ?></span>
          </div>
        <?php endif; ?>
        <span class="card-code-pill">#<?= e($room['room_code']) ?></span>
        <span class="badge <?= $isAvailable ? 'badge-available' : 'badge-rented' ?> card-badge">
          <?= $isAvailable ? 'Còn trống' : 'Đã thuê' ?>
        </span>
      </div>

      <div class="detail-content">
        <div class="detail-top">
          <div>
            <h1>Phòng <?= e($room['room_code']) ?></h1>
          </div>
          <div class="detail-price">
            <?= e(format_price($room['price'])) ?> <span>/ tháng</span>
          </div>
        </div>

        <p class="detail-address">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
          <span><?= e($room['address']) ?></span>
        </p>

        <div class="spec-grid">
          <div class="spec-item">
            <span class="spec-label">Mã phòng</span>
            <span class="spec-value"><?= e($room['room_code']) ?></span>
          </div>
          <div class="spec-item">
            <span class="spec-label">Diện tích</span>
            <span class="spec-value"><?= !empty($room['area']) ? e(format_area($room['area'])) . ' m²' : 'Đang cập nhật' ?></span>
          </div>
          <div class="spec-item">
            <span class="spec-label">Số người tối đa</span>
            <span class="spec-value"><?= !empty($room['max_people']) ? (int)$room['max_people'] . ' người' : 'Linh hoạt' ?></span>
          </div>
          <div class="spec-item">
            <span class="spec-label">Trạng thái</span>
            <span class="spec-value"><?= $isAvailable ? 'Đang trống' : 'Đã có người thuê' ?></span>
          </div>
        </div>

        <div class="detail-section">
          <h2>Mô tả chi tiết phòng trọ</h2>
          <p class="detail-desc">
            <?= !empty($room['description']) ? e($room['description']) : 'Chủ trọ chưa thêm mô tả chi tiết cho phòng này. Vui lòng liên hệ trực tiếp để biết thêm thông tin về nội thất và chi phí điện nước.' ?>
          </p>
        </div>
      </div>
    </div>

    <aside class="contact-card">
      <div class="contact-card-head">
        <div class="contact-avatar"><?= e(first_initial($room['owner_name'])) ?></div>
        <div>
          <h3><?= e($room['owner_name']) ?></h3>
          <span class="contact-role">Chủ trọ · Đăng ngày <?= e(date('d/m/Y', strtotime($room['created_at']))) ?></span>
        </div>
      </div>

      <div class="contact-info-list">
        <div class="contact-info-row">
          <span>Số điện thoại</span>
          <strong><?= !empty($room['owner_phone']) ? e($room['owner_phone']) : 'Chưa cập nhật' ?></strong>
        </div>
        <div class="contact-info-row">
          <span>Email liên hệ</span>
          <strong><?= e($room['owner_email']) ?></strong>
        </div>
      </div>

      <div class="contact-actions">
        <?php if (!empty($room['owner_phone'])): ?>
          <a class="btn btn-orange btn-block" href="tel:<?= e($room['owner_phone']) ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            Gọi ngay <?= e($room['owner_phone']) ?>
          </a>
          <button type="button" class="btn btn-outline btn-block" id="copyPhoneBtn" data-phone="<?= e($room['owner_phone']) ?>">
            Sao chép số điện thoại
          </button>
        <?php endif; ?>
        <a class="btn btn-outline btn-block" href="mailto:<?= e($room['owner_email']) ?>?subject=<?= rawurlencode('Hỏi thuê phòng ' . $room['room_code']) ?>">
          Gửi email cho chủ trọ
        </a>
        <?php if (!$isOwner && (!$auth_user || $auth_user['role'] !== 'admin')): ?>
          <a class="btn btn-block" href="<?= BASE_URL ?>pages/messages.php?with=<?= (int)$room['owner_id'] ?>&room=<?= (int)$room['id'] ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            Nhắn tin với chủ trọ
          </a>
        <?php endif; ?>
        <?php if ($isOwner): ?>
          <a class="btn btn-block" href="<?= BASE_URL ?>landlord/rooms/edit.php?id=<?= (int)$room['id'] ?>">
            Chỉnh sửa thông tin phòng
          </a>
        <?php endif; ?>
      </div>

      <?php if (!$auth_user): ?>
        <div class="detail-section" style="margin-top:20px;">
          <h3 style="font-size:16px;margin-bottom:8px;">Đặt thuê phòng</h3>
          <p class="section-sub" style="margin-bottom:12px;">Đăng nhập bằng tài khoản sinh viên để đặt thuê và thanh toán an toàn qua PhòngTrọ.</p>
          <a class="btn btn-block" href="<?= BASE_URL ?>pages/login.php">Đăng nhập để đặt thuê</a>
        </div>
      <?php elseif ($auth_user['role'] === 'student'): ?>
        <div class="detail-section" style="margin-top:20px;">
          <h3 style="font-size:16px;margin-bottom:10px;">Đặt thuê &amp; thanh toán giữ hộ</h3>
          <?php if (!$isAvailable): ?>
            <?php if ($latest_request_status === 'approved'): ?>
              <div class="alert alert-success" style="margin-bottom:0;">Chủ trọ đã chấp nhận cho bạn thuê phòng này!</div>
            <?php else: ?>
              <div class="alert alert-info" style="margin-bottom:0;">Phòng đã có người thuê.</div>
            <?php endif; ?>
          <?php elseif ($has_pending_request): ?>
            <?php if ($latest_payment && $latest_payment['pay_status'] === 'awaiting_payment'): ?>
              <div class="alert alert-info" style="margin-bottom:12px;">Bạn đã tạo yêu cầu nhưng chưa thanh toán. Chủ trọ chỉ có thể chấp nhận sau khi bạn thanh toán.</div>
              <a class="btn btn-orange btn-block" href="<?= BASE_URL ?>pages/checkout.php?id=<?= (int)$latest_payment['pay_id'] ?>">Thanh toán ngay</a>
            <?php else: ?>
              <div class="alert alert-info" style="margin-bottom:12px;">Bạn đã thanh toán, PhòngTrọ đang giữ tiền và chờ chủ trọ xác nhận.</div>
              <?php if ($latest_payment): ?>
                <a class="btn btn-outline btn-block" href="<?= BASE_URL ?>pages/checkout.php?id=<?= (int)$latest_payment['pay_id'] ?>">Xem trạng thái thanh toán</a>
              <?php endif; ?>
            <?php endif; ?>
          <?php else: ?>
            <?php if ($latest_request_status === 'rejected'): ?>
              <div class="alert alert-error" style="margin-bottom:14px;">Yêu cầu trước đây của bạn đã bị từ chối (tiền đã được hoàn nếu bạn đã thanh toán). Bạn có thể đặt thuê lại bên dưới.</div>
            <?php endif; ?>
            <div class="pay-breakdown">
              <div><span>Tiền cọc (1 tháng)</span><strong><?= e(format_price($room['price'])) ?></strong></div>
              <div><span>Tiền nhà tháng đầu</span><strong><?= e(format_price($pay_calc['amount'] - $room['price'])) ?></strong></div>
              <div class="total"><span>Thanh toán trước</span><strong><?= e(format_price($pay_calc['amount'])) ?></strong></div>
              <p>🛡️ PhòngTrọ giữ tiền trung gian. Chủ trọ chỉ nhận tiền khi chấp nhận cho thuê; bị từ chối sẽ được hoàn tiền tự động.</p>
            </div>
            <form method="post" action="<?= BASE_URL ?>pages/request_send.php">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="room_id" value="<?= (int)$room['id'] ?>">
              <div class="form-group">
                <label for="req_message">Lời nhắn gửi chủ trọ (tùy chọn)</label>
                <textarea id="req_message" name="message" maxlength="500" placeholder="VD: Em là sinh viên năm 2, muốn dọn vào đầu tháng sau ạ..."></textarea>
                <span class="form-hint">Tối đa 500 ký tự.</span>
              </div>
              <button class="btn btn-orange btn-block" type="submit">Đặt thuê &amp; thanh toán</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="safety-note">
        <strong>Lưu ý cho sinh viên:</strong> Hãy đến xem phòng trực tiếp, kiểm tra đồng hồ điện nước và đọc kỹ hợp đồng trước khi đặt cọc.
      </div>
    </aside>
  </div>

  <?php if (!empty($related_rooms)): ?>
    <section class="related-section">
      <div class="section-header">
        <div>
          <h2>Phòng khác có thể bạn quan tâm</h2>
          <p class="section-sub">Gợi ý thêm các phòng trọ đang được đăng trên hệ thống</p>
        </div>
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>pages/home.php#rooms">Xem tất cả</a>
      </div>

      <div class="room-grid">
        <?php foreach ($related_rooms as $rel): ?>
          <?php
            $relImg = room_image_url($rel['image'] ?? '');
            $relAvail = ($rel['status'] === 'available');
          ?>
          <article class="card">
            <a class="card-img" href="room_detail.php?id=<?= (int)$rel['id'] ?>">
              <?php if ($relImg !== ''): ?>
                <img src="<?= e($relImg) ?>" alt="Ảnh phòng <?= e($rel['room_code']) ?>">
              <?php else: ?>
                <div class="card-img-placeholder">
                  <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>
                  <span>Phòng <?= e($rel['room_code']) ?></span>
                </div>
              <?php endif; ?>
              <span class="card-code-pill">#<?= e($rel['room_code']) ?></span>
              <span class="badge <?= $relAvail ? 'badge-available' : 'badge-rented' ?> card-badge">
                <?= $relAvail ? 'Còn trống' : 'Đã thuê' ?>
              </span>
            </a>
            <div class="card-body">
              <div class="card-title-row">
                <h3><a href="room_detail.php?id=<?= (int)$rel['id'] ?>">Phòng <?= e($rel['room_code']) ?></a></h3>
                <p class="price"><?= e(format_price($rel['price'])) ?> <span>/ tháng</span></p>
              </div>
              <p class="address">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                <span><?= e($rel['address']) ?></span>
              </p>
              <div class="card-meta">
                <?php if (!empty($rel['area'])): ?>
                  <span class="meta-chip"><?= e(format_area($rel['area'])) ?> m²</span>
                <?php endif; ?>
                <?php if (!empty($rel['max_people'])): ?>
                  <span class="meta-chip">Tối đa <?= (int)$rel['max_people'] ?> người</span>
                <?php endif; ?>
              </div>
            </div>
            <div class="card-footer">
              <span class="landlord-info">
                <span class="avatar-dot"><?= e(first_initial($rel['owner_name'])) ?></span>
                <span><?= e($rel['owner_name']) ?></span>
              </span>
              <a class="btn btn-sm btn-outline" href="room_detail.php?id=<?= (int)$rel['id'] ?>">Xem chi tiết</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <script>
  (function () {
    var btn = document.getElementById('copyPhoneBtn');
    if (!btn) return;
    btn.addEventListener('click', function () {
      var phone = btn.getAttribute('data-phone') || '';
      if (navigator.clipboard && phone) {
        navigator.clipboard.writeText(phone).then(function () {
          var oldText = btn.textContent;
          btn.textContent = 'Đã sao chép: ' + phone;
          setTimeout(function () { btn.textContent = oldText; }, 2200);
        });
      }
    });
  })();
  </script>
<?php endif; ?>

<?php include __DIR__ . '/../components/footer.php'; ?>
