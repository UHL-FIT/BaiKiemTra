<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('landlord');

$landlord_id   = (int)current_user_id();
$keyword       = trim($_GET['keyword'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

if (!in_array($status_filter, ['pending', 'approved', 'rejected', 'cancelled'], true)) {
    $status_filter = '';
}

$sql = "SELECT rr.id, rr.room_id, rr.occupant_count, rr.student_id, rr.message, rr.status, rr.created_at,
               r.room_code, r.address, r.price, r.status AS room_status,
               u.full_name AS student_name, u.phone AS student_phone, u.email AS student_email,
               p.id AS pay_id, p.status AS pay_status, p.amount AS pay_amount, p.payout_amount AS pay_payout, p.code AS pay_code
        FROM rental_requests rr
        JOIN rooms r ON rr.room_id = r.id
        JOIN users u ON rr.student_id = u.id
        LEFT JOIN payments p ON p.request_id = rr.id
        WHERE r.owner_id = ?";
$types  = 'i';
$params = [$landlord_id];

if ($keyword !== '') {
    $sql     .= ' AND (r.room_code LIKE ? OR u.full_name LIKE ? OR u.phone LIKE ? OR u.email LIKE ?)';
    $like     = '%' . $keyword . '%';
    $types   .= 'ssss';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($status_filter !== '') {
    $sql     .= ' AND rr.status = ?';
    $types   .= 's';
    $params[] = $status_filter;
}

// Ưu tiên yêu cầu 'pending' lên đầu, sau đó sắp xếp mới nhất trước
$sql .= " ORDER BY (rr.status = 'pending') DESC, rr.created_at DESC, rr.id DESC";

$request_list = [];
$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($req_row = mysqli_fetch_assoc($res)) {
        $request_list[] = $req_row;
    }
    mysqli_stmt_close($stmt);
}

$flash = get_flash();
$page_title = 'Yêu cầu thuê phòng — PhòngTrọ';
$page_css   = ['landlord.css'];
$is_landlord_layout = true;

include __DIR__ . '/../../components/header.php';
?>

<div class="landlord-shell">
  <?php include __DIR__ . '/../../components/sidebar.php'; ?>

  <main class="landlord-main">
    <div class="page-topbar">
      <div>
        <h1>Yêu cầu thuê phòng</h1>
        <p>Duyệt khi đã nhận đủ tiền. Phí nền tảng là <?= e(payment_fee_percent()) ?>, khách được hoàn tiền nếu bạn từ chối.</p>
      </div>
      <div class="topbar-actions">
        <a class="btn btn-outline" href="<?= BASE_URL ?>landlord/rooms/list.php">Danh sách phòng</a>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <form class="toolbar" method="get" action="list.php">
      <input class="toolbar-input" type="text" name="keyword" placeholder="Tìm theo mã phòng, tên, SĐT hoặc email sinh viên..." value="<?= e($keyword) ?>">
      <select class="toolbar-select" name="status">
        <option value="">Tất cả trạng thái</option>
        <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
        <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Đã duyệt</option>
        <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Đã từ chối</option>
        <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Khách đã hủy</option>
      </select>
      <button class="btn" type="submit">Lọc</button>
      <?php if ($keyword !== '' || $status_filter !== ''): ?>
        <a class="btn btn-outline" href="list.php">Xóa lọc</a>
      <?php endif; ?>
    </form>

    <?php if (empty($request_list)): ?>
      <div class="empty-state">
        <div class="empty-state-icon">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
        </div>
        <h3>Chưa có yêu cầu thuê phòng nào phù hợp</h3>
        <p>Khi sinh viên bấm gửi yêu cầu thuê trên trang chi tiết phòng của bạn, thông tin sẽ hiển thị tại đây.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table request-table">
          <thead>
            <tr>
              <th>Sinh viên</th>
              <th>Phòng đăng ký</th>
              <th>Thanh toán</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($request_list as $req_item): ?>
              <?php
                $req_status = $req_item['status'];
                if ($req_status === 'approved') {
                    $badge_class = 'badge-available';
                    $badge_label = 'Đã duyệt';
                } elseif ($req_status === 'rejected') {
                    $badge_class = 'badge-danger';
                    $badge_label = 'Đã từ chối';
                } elseif ($req_status === 'cancelled') {
                    $badge_class = 'badge-muted';
                    $badge_label = 'Khách đã hủy';
                } else {
                    $badge_class = 'badge-orange';
                    $badge_label = 'Chờ duyệt';
                }
              ?>
              <tr>
                <td>
                  <div class="room-cell">
                    <span class="avatar-dot"><?= e(first_initial($req_item['student_name'])) ?></span>
                    <div>
                      <div class="cell-title"><?= e($req_item['student_name']) ?></div>
                      <div class="cell-sub">
                        <?php if (!empty($req_item['student_phone'])): ?>
                          <a href="tel:<?= e($req_item['student_phone']) ?>" style="text-decoration:none;"><?= e($req_item['student_phone']) ?></a> ·
                        <?php else: ?>
                          Chưa có SĐT ·
                        <?php endif; ?>
                        <a href="mailto:<?= e($req_item['student_email']) ?>" style="text-decoration:none;"><?= e($req_item['student_email']) ?></a>
                      </div>
                    </div>
                  </div>
                  <div class="cell-sub">Gửi lúc <?= e(date('H:i · d/m/Y', strtotime($req_item['created_at']))) ?></div>
                  <?php if (!empty($req_item['message'])): ?>
                    <details><summary>Lời nhắn</summary><div class="cell-sub"><?= e($req_item['message']) ?></div></details>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="cell-title">
                    <a href="<?= BASE_URL ?>pages/room_detail.php?id=<?= (int)$req_item['room_id'] ?>" style="text-decoration:none;color:inherit;">
                      Phòng <?= e($req_item['room_code']) ?>
                    </a>
                  </div>
                  <div class="cell-sub"><?= e(format_price($req_item['pay_amount'] ? $req_item['pay_amount'] / RENT_PAYMENT_MONTHS : $req_item['price'])) ?>/tháng</div>
                  <?php if ($req_item['occupant_count'] > 1): ?>
                    <details>
                      <summary><?= (int)$req_item['occupant_count'] ?> người</summary>
                      <?php foreach (payment_shares($conn, $req_item['pay_id']) as $person): ?>
                        <div class="cell-sub"><?= e($person['full_name']) ?> · <?= e(format_price($person['amount'])) ?></div>
                      <?php endforeach; ?>
                    </details>
                  <?php else: ?><div class="cell-sub">1 người</div><?php endif; ?>
                </td>
                <td>
                  <?php [$pay_label, $pay_badge] = payment_status_info($req_item['pay_status']); ?>
                  <span class="badge <?= $pay_badge ?>"><?= e($pay_label) ?></span>
                  <?php if (!empty($req_item['pay_amount'])): ?>
                    <div class="cell-sub" style="margin-top:4px;">
                      Tổng phiếu <?= e(format_price($req_item['pay_amount'])) ?><br>
                      <?php if ($req_status === 'pending' || $req_status === 'approved'): ?>
                        <?= $req_status === 'approved' ? 'Đã nhận' : 'Nhận khi duyệt' ?> <strong><?= e(format_price($req_item['pay_payout'])) ?></strong>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="request-status"><span class="badge <?= $badge_class ?>"><?= $badge_label ?></span></div>
                  <?php $can_approve = ($req_item['pay_status'] === 'held'); ?>
                  <?php if ($req_status === 'pending'): ?>
                    <div class="action-group">
                      <form method="post" action="handle.php" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="request_id" value="<?= (int)$req_item['id'] ?>">
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" class="btn btn-sm" <?= $can_approve ? '' : 'disabled title="Chờ khách thanh toán và web xác minh tiền"' ?> onclick="return confirm('Chấp nhận cho thuê? Phòng sẽ chuyển sang Đã thuê, web giải ngân tiền cho bạn và các yêu cầu khác của phòng này sẽ bị từ chối (hoàn tiền tự động).');">
                          Chấp nhận
                        </button>
                      </form>
                      <form method="post" action="handle.php" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="request_id" value="<?= (int)$req_item['id'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <button type="submit" class="btn btn-soft-danger btn-sm" onclick="return confirm('Bạn có chắc muốn từ chối yêu cầu này? Nếu khách đã thanh toán, tiền sẽ được hoàn lại tự động.');">
                          Từ chối
                        </button>
                      </form>
                    </div>
                    <?php if (!$can_approve): ?>
                      <div class="cell-sub" style="margin-top:6px;">Chờ khách thanh toán</div>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="cell-sub">Đã xử lý</span>
                  <?php endif; ?>
                  <a class="btn btn-outline btn-sm" style="margin-top:6px;" href="<?= BASE_URL ?>pages/messages.php?with=<?= (int)$req_item['student_id'] ?>&room=<?= (int)$req_item['room_id'] ?>">Nhắn tin</a>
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
