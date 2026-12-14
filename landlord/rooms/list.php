<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('landlord');

$landlord_id = current_user_id();

// Đổi nhanh trạng thái phòng qua POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_room_id'])) {
    if (verify_csrf()) {
        $toggle_id   = (int)$_POST['toggle_room_id'];
        $next_status = ($_POST['next_status'] ?? '') === 'rented' ? 'rented' : 'available';

        // Kiểm tra phòng và số người đang thuê trước khi mở trống
        $stmtChk = mysqli_prepare(
            $conn,
            'SELECT r.room_code, r.max_people,
                    (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.id) AS tenant_count
             FROM rooms r
             WHERE r.id = ? AND r.owner_id = ?'
        );
        mysqli_stmt_bind_param($stmtChk, 'ii', $toggle_id, $landlord_id);
        mysqli_stmt_execute($stmtChk);
        $resChk   = mysqli_stmt_get_result($stmtChk);
        $room_chk = mysqli_fetch_assoc($resChk);
        mysqli_stmt_close($stmtChk);

        if (!$room_chk) {
            set_flash('error', 'Không tìm thấy phòng cần cập nhật.');
        } elseif (
            $next_status === 'available'
            && !empty($room_chk['max_people'])
            && (int)$room_chk['tenant_count'] >= (int)$room_chk['max_people']
        ) {
            set_flash(
                'error',
                'Phòng ' . $room_chk['room_code'] . ' đã đủ số người tối đa ('
                . (int)$room_chk['tenant_count'] . '/' . (int)$room_chk['max_people']
                . ' người). Vui lòng xóa hoặc chuyển bớt người thuê trước khi mở trống.'
            );
        } else {
            $stmtUpd = mysqli_prepare($conn, 'UPDATE rooms SET status = ? WHERE id = ? AND owner_id = ?');
            mysqli_stmt_bind_param($stmtUpd, 'sii', $next_status, $toggle_id, $landlord_id);
            mysqli_stmt_execute($stmtUpd);
            mysqli_stmt_close($stmtUpd);
            set_flash('success', 'Đã cập nhật trạng thái phòng ' . $room_chk['room_code'] . '.');
        }
    } else {
        set_flash('error', 'Phiên làm việc hết hạn, vui lòng thử lại.');
    }
    header('Location: list.php');
    exit;
}

$keyword = trim($_GET['keyword'] ?? '');
$status  = trim($_GET['status'] ?? '');
if (!in_array($status, ['available', 'rented'], true)) {
    $status = '';
}

$sql = "SELECT r.*, (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.id) AS tenant_count
        FROM rooms r
        WHERE r.owner_id = ?";
$types  = 'i';
$params = [$landlord_id];

if ($keyword !== '') {
    $sql     .= ' AND (r.room_code LIKE ? OR r.address LIKE ?)';
    $like     = '%' . $keyword . '%';
    $types   .= 'ss';
    $params[] = $like;
    $params[] = $like;
}

if ($status !== '') {
    $sql     .= ' AND r.status = ?';
    $types   .= 's';
    $params[] = $status;
}

$sql .= ' ORDER BY r.id DESC';

$rooms = [];
$stmt  = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $rooms[] = $row;
    }
    mysqli_stmt_close($stmt);
}

$flash = get_flash();
$page_title = 'Quản lý phòng trọ — PhòngTrọ';
$page_css   = ['landlord.css'];
$is_landlord_layout = true;

include __DIR__ . '/../../components/header.php';
?>

<div class="landlord-shell">
  <?php include __DIR__ . '/../../components/sidebar.php'; ?>

  <main class="landlord-main">
    <div class="page-topbar">
      <div>
        <h1>Danh sách phòng trọ</h1>
        <p>Quản lý toàn bộ phòng cho thuê, giá phòng và trạng thái còn trống.</p>
      </div>
      <div class="topbar-actions">
        <a class="btn btn-orange" href="add.php">+ Đăng phòng mới</a>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <form class="toolbar" method="get" action="list.php">
      <input class="toolbar-input" type="text" name="keyword" placeholder="Tìm theo mã phòng hoặc địa chỉ..." value="<?= e($keyword) ?>">
      <select class="toolbar-select" name="status">
        <option value="">Tất cả trạng thái</option>
        <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Còn trống</option>
        <option value="rented" <?= $status === 'rented' ? 'selected' : '' ?>>Đã thuê</option>
      </select>
      <button class="btn" type="submit">Lọc</button>
      <?php if ($keyword !== '' || $status !== ''): ?>
        <a class="btn btn-outline" href="list.php">Xóa lọc</a>
      <?php endif; ?>
    </form>

    <?php if (empty($rooms)): ?>
      <div class="empty-state">
        <div class="empty-state-icon">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/></svg>
        </div>
        <h3>Chưa có phòng nào phù hợp</h3>
        <p>Hãy thêm phòng mới hoặc thay đổi điều kiện lọc để xem danh sách phòng.</p>
        <a class="btn btn-orange" href="add.php">+ Đăng phòng mới</a>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Phòng</th>
              <th>Giá thuê</th>
              <th>Thông số</th>
              <th>Người thuê</th>
              <th>Trạng thái</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rooms as $room): ?>
              <?php
                $imgUrl = room_image_url($room['image'] ?? '');
                $isAvail = ($room['status'] === 'available');
              ?>
              <tr>
                <td>
                  <div class="room-cell">
                    <?php if ($imgUrl !== ''): ?>
                      <img class="room-thumb" src="<?= e($imgUrl) ?>" alt="Phòng <?= e($room['room_code']) ?>">
                    <?php else: ?>
                      <div class="room-thumb-placeholder"><?= e($room['room_code']) ?></div>
                    <?php endif; ?>
                    <div>
                      <div class="cell-title">Phòng <?= e($room['room_code']) ?></div>
                      <div class="cell-sub"><?= e($room['address']) ?></div>
                      <div class="cell-sub"><?= e(mb_strimwidth(room_description($room), 0, 68, '…')) ?></div>
                    </div>
                  </div>
                </td>
                <td><strong><?= e(format_price($room['price'])) ?></strong>/tháng</td>
                <td>
                  <div class="cell-title"><?= !empty($room['area']) ? e(format_area($room['area'])) . ' m²' : '—' ?></div>
                  <div class="cell-sub">Tối đa <?= !empty($room['max_people']) ? (int)$room['max_people'] . ' người' : '—' ?></div>
                </td>
                <td><?= (int)$room['tenant_count'] ?> / <?= (int)($room['max_people'] ?? 1) ?> người</td>
                <td>
                  <span class="badge <?= $isAvail ? 'badge-available' : 'badge-rented' ?>">
                    <?= $isAvail ? 'Còn trống' : 'Đã thuê' ?>
                  </span>
                </td>
                <td>
                  <div class="action-group">
                    <form method="post" action="list.php" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="toggle_room_id" value="<?= (int)$room['id'] ?>">
                      <input type="hidden" name="next_status" value="<?= $isAvail ? 'rented' : 'available' ?>">
                      <button type="submit" class="btn btn-outline btn-sm" title="Đổi trạng thái">
                        <?= $isAvail ? 'Đặt đã thuê' : 'Mở trống' ?>
                      </button>
                    </form>
                    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>pages/room_detail.php?id=<?= (int)$room['id'] ?>">Xem</a>
                    <a class="btn btn-sm" href="edit.php?id=<?= (int)$room['id'] ?>">Sửa</a>
                    <a class="btn btn-soft-danger btn-sm" href="delete.php?id=<?= (int)$room['id'] ?>">Xóa</a>
                  </div>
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
