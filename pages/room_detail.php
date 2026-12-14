<?php
require_once __DIR__ . '/../config/auth.php';

$room_id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare('SELECT r.*, u.full_name AS owner_name, u.phone AS owner_phone, u.email AS owner_email,
    (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.id) AS tenant_count
    FROM rooms r JOIN users u ON r.owner_id = u.id WHERE r.id = ?');
$stmt->execute([$room_id]);
$room = $stmt->get_result()->fetch_assoc();
$page_title = ($room ? 'Phòng ' . $room['room_code'] : 'Không tìm thấy phòng') . ' — PhòngTrọ';
$page_css = ['home.css', 'detail.css', 'occupants.css'];
$auth_user = current_user();
$isStudent = ($auth_user['role'] ?? '') === 'student';
$flash = get_flash();
if (!$room) {
    http_response_code(404);
}
include __DIR__ . '/../components/header.php';
?>
<nav class="breadcrumb" aria-label="Đường dẫn">
  <a href="home.php">Tìm phòng</a><span>/</span>
  <span><?= $room ? 'Phòng ' . e($room['room_code']) : 'Không tìm thấy phòng' ?></span>
</nav>
<?php if ($flash): ?>
  <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php if (!$room): ?>
  <div class="empty-state">
    <h3>Phòng trọ không tồn tại hoặc đã bị gỡ</h3>
    <a href="home.php" class="btn">Tìm phòng khác</a>
  </div>
<?php else:
    $photos = array_values(room_photos($conn, $room));
    $labels = [];
    $hasDemoDetails = false;
    foreach ($photos as $i => $path) {
        $label = $i ? 'Ảnh ' . ($i + 1) : 'Tổng quan';
        if (preg_match('~^uploads/rooms/sample_([a-z0-9]+)_(bed|feature|bath)\.jpg$~', $path, $match)) {
            $hasDemoDetails = true;
            $label = match ($match[2]) {
                'bed' => $match[1] === 'hl301' ? 'Gác lửng' : 'Khu ngủ',
                'bath' => 'Phòng tắm',
                'feature' => match ($match[1]) {
                    'p102', 'hl304' => 'Góc bếp',
                    'hn302', 'hl306' => 'Ban công',
                    'hn309' => 'Góc đọc sách',
                    'hl310' => 'Sân nhỏ',
                    default => 'Góc học tập',
                },
            };
        }
        $labels[] = $label;
    }
    $slots = room_slots($room);
    $available = $room['status'] === 'available' && $slots > 0;
    $isOwner = (int)current_user_id() === (int)$room['owner_id'];
    $count = max(1, min((int)($_GET['people'] ?? 1), $slots));
    $calc = payment_calc($room['price']);
    $latest = null;
    if ($isStudent) {
        $stmt = $conn->prepare("SELECT rr.status, rr.occupant_count, p.id AS payment_id, p.status AS pay_status
            FROM rental_requests rr LEFT JOIN payments p ON p.request_id = rr.id
            WHERE rr.room_id = ? AND rr.student_id = ? ORDER BY (rr.status = 'pending') DESC, rr.id DESC LIMIT 1");
        $stmt->execute([$room_id, current_user_id()]);
        $latest = $stmt->get_result()->fetch_assoc();
    }
    $pending = ($latest['status'] ?? '') === 'pending';
?>
  <div class="detail-layout">
    <article class="detail-main">
      <div class="gallery">
        <span class="photo-empty"><?= icon('camera',36) ?>Chưa có ảnh phòng</span>
        <?php if ($photos): ?>
          <button type="button" class="main-photo" id="zoomPhoto" aria-label="Phóng to ảnh phòng">
            <img src="<?= e(room_image_url($photos[0])) ?>" alt="Phòng <?= e($room['room_code']) ?>" onerror="this.hidden=true" onload="this.hidden=false">
            <span class="photo-count"><?= icon('camera',17) ?> <span id="photoIndex">1</span> / <?= count($photos) ?></span>
          </button>
        <?php endif; ?>
        <span class="availability <?= $available ? 'open' : '' ?>"><?= $available ? 'Còn trống' : 'Đã thuê' ?></span>
        <button class="save-room" type="button" aria-pressed="false" aria-label="Lưu phòng" data-save="<?= $room_id ?>"><?= icon('heart') ?></button>
      </div>
      <?php if (count($photos) > 1): ?>
        <div class="thumbnails" role="group" aria-label="Ảnh chi tiết phòng">
          <?php foreach ($photos as $index => $photo): ?>
            <button type="button" aria-pressed="<?= $index ? 'false' : 'true' ?>" aria-label="Xem ảnh <?= $index+1 ?> — <?= e($labels[$index]) ?>">
              <img src="<?= e(room_image_url($photo)) ?>" alt="<?= e($labels[$index]) ?>">
              <span><?= e($labels[$index]) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if ($hasDemoDetails): ?>
        <p class="gallery-note">Ảnh chi tiết do AI tạo để minh họa. Nội thất thực tế có thể khác.</p>
      <?php endif; ?>
      <?php if ($photos): ?>
        <dialog id="lightbox" aria-label="Ảnh phòng <?= e($room['room_code']) ?>">
          <span id="photoCaption" aria-live="polite"></span>
          <img alt="Ảnh toàn cảnh phòng <?= e($room['room_code']) ?>">
          <button type="button" aria-label="Đóng ảnh" id="closePhoto"><?= icon('close') ?></button>
          <?php if (count($photos) > 1): ?>
            <button type="button" aria-label="Ảnh trước" id="prevPhoto"><?= icon('arrow') ?></button>
            <button type="button" aria-label="Ảnh sau" id="nextPhoto"><?= icon('arrow') ?></button>
          <?php endif; ?>
        </dialog>
      <?php endif; ?>

      <div class="room-heading">
        <h1>Phòng <?= e($room['room_code']) ?></h1>
        <div class="mobile-rent">
          <strong><?= e(format_price($room['price'])) ?> / tháng</strong>
          <?php if ($available && (!$auth_user || $isStudent)): ?>
            <a href="#booking">Xem chi phí <?= icon('arrow',16) ?></a>
          <?php endif; ?>
        </div>
        <p class="location"><?= icon('pin',19) ?><?= e($room['address']) ?></p>
      </div>
      <div class="specs">
        <?php if ($room['area']): ?><span><?= icon('area') ?><?= e(format_area($room['area'])) ?> m²</span><?php endif; ?>
        <span><?= icon('users') ?><?= $room['max_people'] ? 'Tối đa '.(int)$room['max_people'].' người' : 'Liên hệ về sức chứa' ?></span>
        <span><?= icon('wallet') ?>Cọc 1 tháng</span>
      </div>
      <section class="description">
        <h2>Mô tả phòng trọ</h2>
        <p><?= e(room_description($room)) ?></p>
        <?php if (preg_match('~^uploads/rooms/sample_(hl|hn)3[0-9]{2}\.jpg$~', $room['image'] ?? '')): ?>
          <small class="form-hint">Tin mẫu dùng để trải nghiệm đặt phòng. Hình ảnh minh họa được tạo bằng AI.</small>
        <?php endif; ?>
      </section>
      <div class="landlord-contact">
        <span class="nav-avatar"><?= e(first_initial($room['owner_name'])) ?></span>
        <div>
          <h2><?= e($room['owner_name']) ?></h2>
          <p>Chủ trọ · Đăng ngày <?= e(date('d/m/Y', strtotime($room['created_at']))) ?></p>
        </div>
        <?php if (!$isOwner && ($auth_user['role'] ?? '') !== 'admin'): ?>
          <a class="btn btn-outline" href="messages.php?with=<?= (int)$room['owner_id'] ?>&amp;room=<?= $room_id ?>"><?= icon('message',18) ?> Nhắn chủ trọ</a>
        <?php endif; ?>
        <div class="contact-links">
          <?php if ($room['owner_phone']): ?>
            <a href="tel:<?= e($room['owner_phone']) ?>"><?= e($room['owner_phone']) ?></a>
            <button type="button" id="copyPhone" aria-label="Sao chép số điện thoại" data-phone="<?= e($room['owner_phone']) ?>"><?= icon('copy',16) ?></button>
          <?php endif; ?>
          <a href="mailto:<?= e($room['owner_email']) ?>"><?= e($room['owner_email']) ?></a>
        </div>
      </div>
    </article>

    <aside class="booking" id="booking">
      <div class="booking-price"><?= e(format_price($room['price'])) ?><span> / tháng</span></div>
      <?php if ($isOwner): ?>
        <p class="section-sub">Cập nhật giá, mô tả chi tiết hoặc thêm hình ảnh cho phòng này.</p>
        <a href="<?= BASE_URL ?>landlord/rooms/edit.php?id=<?= $room_id ?>" class="btn btn-block">Chỉnh sửa phòng</a>
      <?php elseif ($pending || (!$available && ($latest['status'] ?? '') === 'approved')): ?>
        <h2><?= $pending ? 'Đang chờ duyệt' : 'Đã được duyệt' ?> · <?= (int)$latest['occupant_count'] ?> người</h2>
        <p class="section-sub"><?= e(payment_status_info($latest['pay_status'])[0]) ?></p>
        <a class="btn btn-block" href="<?= $latest['payment_id'] ? 'checkout.php?id='.(int)$latest['payment_id'] : 'my_requests.php' ?>"><?= $latest['pay_status'] === 'awaiting_payment' ? 'Tiếp tục thanh toán' : 'Xem chi tiết' ?></a>
      <?php elseif (!$available): ?>
        <h2>Phòng đã có người thuê</h2>
        <a class="btn btn-block" href="home.php?status=available#rooms">Tìm phòng còn trống</a>
      <?php elseif (!$auth_user || $isStudent): ?>
        <form id="bookingForm" method="<?= $isStudent ? 'post' : 'get' ?>" action="<?= $isStudent ? 'request_send.php' : 'login.php' ?>" data-monthly="<?= (int)$room['price'] ?>" data-total="<?= (int)$calc['amount'] ?>">
          <?php if ($isStudent): ?>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="monthly_price" value="<?= (int)$room['price'] ?>">
          <?php endif; ?>
          <input type="hidden" name="room_id" value="<?= $room_id ?>">
          <?php
            $monthly = (int)$room['price'];
            $total = $calc['amount'];
            $show_names = $isStudent;
            include __DIR__ . '/../components/occupants.php';
          ?>
          <?php if ($isStudent): ?>
            <div class="form-group">
              <label for="message">Lời nhắn cho chủ trọ (tùy chọn)</label>
              <textarea id="message" name="message" maxlength="500" rows="2" placeholder="Ngày bạn dự định chuyển vào…"></textarea>
            </div>
          <?php endif; ?>
          <button class="btn btn-block" type="submit"><?= $isStudent ? 'Đặt thuê và thanh toán' : 'Đăng nhập để đặt thuê' ?> <?= icon('arrow',18) ?></button>
          <p class="hold-info"><?= icon('shield',19) ?>PhòngTrọ giữ tiền đến khi chủ trọ duyệt. Nếu bị từ chối, bạn được hoàn lại phần đã chuyển.</p>
        </form>
      <?php else: ?>
        <p class="section-sub">Chức năng đặt thuê dành cho tài khoản sinh viên.</p>
      <?php endif; ?>
    </aside>
  </div>

  <?php
    $stmt = $conn->prepare("SELECT r.*,
        (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.id) AS tenant_count,
        (SELECT COUNT(*) FROM room_photos ph WHERE ph.room_id = r.id) AS extra_photos
        FROM rooms r WHERE r.id <> ? ORDER BY (r.status = 'available') DESC, r.id DESC LIMIT 3");
    $stmt->execute([$room_id]);
    $related = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  ?>
  <?php if ($related): ?>
    <section class="related-section">
      <div class="section-header"><h2>Phòng có thể bạn quan tâm</h2><a href="home.php#rooms">Xem tất cả</a></div>
      <div class="room-grid"><?php foreach ($related as $item) { include __DIR__ . '/../components/room_card.php'; } ?></div>
    </section>
  <?php endif; ?>
  <script src="<?= BASE_URL ?>js/occupants.js" defer></script>
  <script src="<?= BASE_URL ?>js/room.js" defer></script>
<?php endif; ?>
<?php include __DIR__ . '/../components/footer.php'; ?>
