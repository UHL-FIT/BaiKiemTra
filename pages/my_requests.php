<?php
require_once __DIR__ . '/../config/auth.php';
require_role('student');

$student_id = (int)current_user_id();

// Lấy danh sách yêu cầu của sinh viên hiện tại, JOIN sang bảng rooms và users (chủ trọ)
$sql = "SELECT rr.id, rr.room_id, rr.occupant_count, rr.message, rr.status, rr.created_at,
               r.room_code, r.address, r.price, r.image, r.owner_id,
               u.full_name AS owner_name, u.phone AS owner_phone, u.email AS owner_email,
               p.id AS pay_id, p.status AS pay_status, p.amount AS pay_amount
        FROM rental_requests rr
        JOIN rooms r ON rr.room_id = r.id
        JOIN users u ON r.owner_id = u.id
        LEFT JOIN payments p ON p.request_id = rr.id
        WHERE rr.student_id = ?
        ORDER BY rr.created_at DESC, rr.id DESC";

$my_requests = [];
$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $student_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($req_row = mysqli_fetch_assoc($res)) {
        $my_requests[] = $req_row;
    }
    mysqli_stmt_close($stmt);
}

$flash = get_flash();
$page_title = 'Yêu cầu thuê của tôi — PhòngTrọ';
$page_css   = ['home.css'];

include __DIR__ . '/../components/header.php';
?>

<div class="section-header">
  <div>
    <h2>Yêu cầu thuê phòng của tôi</h2>
    <p class="section-sub">Xem số người ở, các khoản đã báo chuyển và phản hồi từ chủ trọ.</p>
  </div>
  <a class="btn btn-outline" href="<?= BASE_URL ?>pages/home.php#rooms">+ Tìm thêm phòng khác</a>
</div>

<?php if ($flash): ?>
  <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<?php if (empty($my_requests)): ?>
  <div class="empty-state">
    <div class="empty-state-icon">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
    </div>
    <h3>Bạn chưa gửi yêu cầu thuê phòng nào</h3>
    <p>Hãy xem danh sách phòng còn trống và bấm gửi yêu cầu thuê ở trang chi tiết phòng để chủ trọ liên hệ lại với bạn.</p>
    <a class="btn" href="<?= BASE_URL ?>pages/home.php?status=available#rooms">Xem phòng còn trống</a>
  </div>
<?php else: ?>
  <div class="request-list">
    <?php foreach ($my_requests as $req_item):
        $status = $req_item['status'];
        [$badge_class, $badge_label] = match ($status) {
            'approved' => ['badge-available','Đã duyệt'],
            'rejected' => ['badge-danger','Bị từ chối'],
            'cancelled' => ['badge-muted','Đã hủy'],
            default => ['badge-orange','Chờ duyệt']
        };
        $shares = $req_item['occupant_count'] > 1 ? payment_shares($conn, $req_item['pay_id']) : [];
        $monthly = $req_item['pay_amount'] ? intdiv($req_item['pay_amount'], RENT_PAYMENT_MONTHS) : $req_item['price'];
        $payNow = $req_item['pay_status'] === 'awaiting_payment' && $status === 'pending';
        [$pay_label, $pay_badge] = payment_status_info($req_item['pay_status']);
    ?>
      <article class="request-card">
        <?php if ($req_item['image']): ?><img src="<?= e(room_image_url($req_item['image'])) ?>" alt="Phòng <?= e($req_item['room_code']) ?>"><?php endif; ?>
        <div class="request-text">
          <span class="badge <?= $badge_class ?>"><?= $badge_label ?></span>
          <span class="badge <?= $pay_badge ?>"><?= e($pay_label) ?></span>
          <h3><a href="room_detail.php?id=<?= (int)$req_item['room_id'] ?>">Phòng <?= e($req_item['room_code']) ?></a> · <?= (int)$req_item['occupant_count'] ?> người</h3>
          <p><?= e($req_item['address']) ?> · <?= e(format_price($monthly)) ?>/tháng</p>
          <p><?= e($req_item['owner_name']) ?> · <?= e(date('d/m/Y H:i', strtotime($req_item['created_at']))) ?></p>
          <?php if ($status === 'approved'): ?>
            <p><a href="tel:<?= e($req_item['owner_phone']) ?>"><?= e($req_item['owner_phone']) ?></a> <a href="mailto:<?= e($req_item['owner_email']) ?>"><?= e($req_item['owner_email']) ?></a></p>
          <?php endif; ?>
          <?php if ($req_item['message']): ?><p>“<?= e($req_item['message']) ?>”</p><?php endif; ?>
          <?php if ($req_item['pay_amount']): ?>
            <p><b>Tổng phiếu <?= e(format_price($req_item['pay_amount'])) ?></b>
              <?php if ($shares): ?> · <?= $req_item['pay_status'] === 'refunded' ? 'Đã hoàn' : 'Đã báo chuyển' ?> <?= e(format_price(reported_amount($shares))) ?><?php endif; ?>
            </p>
          <?php endif; ?>
        </div>
        <div class="request-actions">
          <?php if ($req_item['pay_id']): ?>
            <a class="btn btn-sm <?= $payNow ? '' : 'btn-outline' ?>" href="checkout.php?id=<?= (int)$req_item['pay_id'] ?>">
              <?= $payNow ? 'Thanh toán ngay' : 'Chi tiết thanh toán' ?>
            </a>
          <?php endif; ?>
          <a class="btn btn-outline btn-sm" href="messages.php?with=<?= (int)$req_item['owner_id'] ?>&amp;room=<?= (int)$req_item['room_id'] ?>">Nhắn chủ trọ</a>
          <?php if ($status === 'pending' && $req_item['pay_id']): ?>
            <form method="post" action="payment_action.php" onsubmit="return confirm('Hủy yêu cầu thuê của cả phòng? Các khoản đã báo chuyển sẽ được hoàn lại.');">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="payment_id" value="<?= (int)$req_item['pay_id'] ?>">
              <input type="hidden" name="action" value="cancel">
              <button class="btn btn-soft-danger btn-sm" type="submit">Hủy yêu cầu</button>
            </form>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php include __DIR__ . '/../components/footer.php'; ?>
