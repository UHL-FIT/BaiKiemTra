<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('landlord');

$landlord_id   = (int)current_user_id();
$keyword       = trim($_GET['keyword'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

if (!in_array($status_filter, ['pending', 'approved', 'rejected'], true)) {
    $status_filter = '';
}

$sql = "SELECT rr.id, rr.room_id, rr.message, rr.status, rr.created_at,
               r.room_code, r.address, r.price, r.status AS room_status,
               u.full_name AS student_name, u.phone AS student_phone, u.email AS student_email
        FROM rental_requests rr
        JOIN rooms r ON rr.room_id = r.id
        JOIN users u ON rr.student_id = u.id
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
        <p>Xem thông tin sinh viên đăng ký thuê và xác nhận hoặc từ chối yêu cầu.</p>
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
        <table class="table">
          <thead>
            <tr>
              <th>Sinh viên</th>
              <th>Phòng đăng ký</th>
              <th>Lời nhắn</th>
              <th>Ngày gửi</th>
              <th>Trạng thái</th>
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
                </td>
                <td>
                  <div class="cell-title">
                    <a href="<?= BASE_URL ?>pages/room_detail.php?id=<?= (int)$req_item['room_id'] ?>" style="text-decoration:none;color:inherit;">
                      Phòng <?= e($req_item['room_code']) ?>
                    </a>
                  </div>
                  <div class="cell-sub"><?= e(format_price($req_item['price'])) ?>/tháng</div>
                </td>
                <td style="max-width:240px;">
                  <?php if (!empty($req_item['message'])): ?>
                    <span style="color:var(--text-secondary);"><?= e($req_item['message']) ?></span>
                  <?php else: ?>
                    <span class="cell-sub" style="font-style:italic;">Không có lời nhắn</span>
                  <?php endif; ?>
                </td>
                <td style="white-space:nowrap;font-size:13px;color:var(--text-secondary);">
                  <?= e(date('d/m/Y H:i', strtotime($req_item['created_at']))) ?>
                </td>
                <td>
                  <span class="badge <?= $badge_class ?>"><?= $badge_label ?></span>
                </td>
                <td>
                  <?php if ($req_status === 'pending'): ?>
                    <div class="action-group">
                      <form method="post" action="handle.php" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="request_id" value="<?= (int)$req_item['id'] ?>">
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" class="btn btn-sm" onclick="return confirm('Xác nhận duyệt yêu cầu này? Phòng sẽ chuyển sang trạng thái Đã thuê và các yêu cầu chờ khác của phòng này sẽ bị từ chối.');">
                          Xác nhận
                        </button>
                      </form>
                      <form method="post" action="handle.php" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="request_id" value="<?= (int)$req_item['id'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <button type="submit" class="btn btn-soft-danger btn-sm" onclick="return confirm('Bạn có chắc muốn từ chối yêu cầu này?');">
                          Từ chối
                        </button>
                      </form>
                    </div>
                  <?php else: ?>
                    <span class="cell-sub">Đã xử lý</span>
                  <?php endif; ?>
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
