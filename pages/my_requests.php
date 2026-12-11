<?php
require_once __DIR__ . '/../config/auth.php';
require_role('student');

$student_id = (int)current_user_id();

// Lấy danh sách yêu cầu của sinh viên hiện tại, JOIN sang bảng rooms và users (chủ trọ)
$sql = "SELECT rr.id, rr.room_id, rr.message, rr.status, rr.created_at,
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
    <p class="section-sub">Theo dõi phản hồi từ chủ trọ đối với các phòng bạn đã đăng ký quan tâm</p>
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
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Phòng trọ</th>
          <th>Giá thuê</th>
          <th>Chủ trọ &amp; Liên hệ</th>
          <th>Lời nhắn của bạn</th>
          <th>Ngày gửi</th>
          <th>Thanh toán</th>
          <th>Trạng thái</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($my_requests as $req_item): ?>
          <?php
            $status = $req_item['status'];
            if ($status === 'approved') {
                $badge_class = 'badge-available';
                $badge_label = 'Đã duyệt';
            } elseif ($status === 'rejected') {
                $badge_class = 'badge-danger';
                $badge_label = 'Bị từ chối';
            } elseif ($status === 'cancelled') {
                $badge_class = 'badge-muted';
                $badge_label = 'Đã hủy';
            } else {
                $badge_class = 'badge-orange';
                $badge_label = 'Chờ duyệt';
            }
          ?>
          <tr>
            <td>
              <div style="font-weight:700;color:var(--text);">
                <a href="<?= BASE_URL ?>pages/room_detail.php?id=<?= (int)$req_item['room_id'] ?>" style="text-decoration:none;color:inherit;">
                  Phòng <?= e($req_item['room_code']) ?>
                </a>
              </div>
              <div style="font-size:12.5px;color:var(--muted);max-width:240px;">
                <?= e($req_item['address']) ?>
              </div>
            </td>
            <td>
              <strong><?= e(format_price($req_item['price'])) ?></strong><span style="font-size:12.5px;color:var(--muted);">/tháng</span>
            </td>
            <td>
              <div style="font-weight:600;"><?= e($req_item['owner_name']) ?></div>
              <?php if ($status === 'approved'): ?>
                <div style="margin-top:4px;font-size:12.5px;color:var(--text-secondary);">
                  <?php if (!empty($req_item['owner_phone'])): ?>
                    <div>SĐT: <a href="tel:<?= e($req_item['owner_phone']) ?>" style="font-weight:600;text-decoration:none;"><?= e($req_item['owner_phone']) ?></a></div>
                  <?php else: ?>
                    <div>SĐT: Chưa cập nhật</div>
                  <?php endif; ?>
                  <div>Email: <a href="mailto:<?= e($req_item['owner_email']) ?>" style="text-decoration:none;"><?= e($req_item['owner_email']) ?></a></div>
                </div>
              <?php else: ?>
                <div style="font-size:12px;color:var(--muted);">Hiện thông tin khi được duyệt</div>
              <?php endif; ?>
            </td>
            <td style="max-width:250px;">
              <?php if (!empty($req_item['message'])): ?>
                <span style="color:var(--text-secondary);"><?= e($req_item['message']) ?></span>
              <?php else: ?>
                <span style="color:var(--muted);font-style:italic;">Không có lời nhắn</span>
              <?php endif; ?>
            </td>
            <td style="white-space:nowrap;color:var(--text-secondary);font-size:13px;">
              <?= e(date('d/m/Y H:i', strtotime($req_item['created_at']))) ?>
            </td>
            <td style="white-space:nowrap;">
              <?php [$pay_label, $pay_badge] = payment_status_info($req_item['pay_status']); ?>
              <span class="badge <?= $pay_badge ?>"><?= e($pay_label) ?></span>
              <?php if (!empty($req_item['pay_amount'])): ?>
                <div style="font-size:12.5px;color:var(--muted);margin-top:4px;"><?= e(format_price($req_item['pay_amount'])) ?></div>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge <?= $badge_class ?>"><?= $badge_label ?></span>
            </td>
            <td>
              <div style="display:flex;flex-direction:column;gap:6px;">
                <?php if (!empty($req_item['pay_id'])): ?>
                  <a class="btn btn-sm <?= $req_item['pay_status'] === 'awaiting_payment' && $status === 'pending' ? 'btn-orange' : 'btn-outline' ?>" href="<?= BASE_URL ?>pages/checkout.php?id=<?= (int)$req_item['pay_id'] ?>">
                    <?= $req_item['pay_status'] === 'awaiting_payment' && $status === 'pending' ? 'Thanh toán ngay' : 'Chi tiết thanh toán' ?>
                  </a>
                <?php endif; ?>
                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>pages/messages.php?with=<?= (int)$req_item['owner_id'] ?>&room=<?= (int)$req_item['room_id'] ?>">Nhắn chủ trọ</a>
                <?php if ($status === 'pending' && !empty($req_item['pay_id'])): ?>
                  <form method="post" action="<?= BASE_URL ?>pages/payment_action.php" onsubmit="return confirm('Hủy yêu cầu thuê này? Nếu đã thanh toán, tiền sẽ được hoàn lại tự động.');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="payment_id" value="<?= (int)$req_item['pay_id'] ?>">
                    <input type="hidden" name="action" value="cancel">
                    <button class="btn btn-soft-danger btn-sm" type="submit" style="width:100%;">Hủy yêu cầu</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../components/footer.php'; ?>
