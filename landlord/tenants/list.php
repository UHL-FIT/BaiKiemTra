<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('landlord');

$landlord_id = current_user_id();
$keyword     = trim($_GET['keyword'] ?? '');
$room_filter = trim($_GET['room_id'] ?? '');

// Danh sách phòng của chủ trọ để lọc
$myRooms = [];
$stmtR   = mysqli_prepare($conn, 'SELECT id, room_code FROM rooms WHERE owner_id = ? ORDER BY room_code ASC');
mysqli_stmt_bind_param($stmtR, 'i', $landlord_id);
mysqli_stmt_execute($stmtR);
$resR = mysqli_stmt_get_result($stmtR);
while ($r = mysqli_fetch_assoc($resR)) {
    $myRooms[] = $r;
}
mysqli_stmt_close($stmtR);

$sql = "SELECT t.*, r.room_code, r.address AS room_address
        FROM tenants t
        LEFT JOIN rooms r ON t.room_id = r.id
        WHERE t.landlord_id = ?";
$types  = 'i';
$params = [$landlord_id];

if ($keyword !== '') {
    $sql     .= ' AND (t.full_name LIKE ? OR t.phone LIKE ? OR t.email LIKE ? OR t.id_card LIKE ?)';
    $like     = '%' . $keyword . '%';
    $types   .= 'ssss';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($room_filter === 'unassigned') {
    $sql .= ' AND t.room_id IS NULL';
} elseif ($room_filter !== '' && ctype_digit($room_filter)) {
    $sql     .= ' AND t.room_id = ?';
    $types   .= 'i';
    $params[] = (int)$room_filter;
}

$sql .= ' ORDER BY t.id DESC';

$tenants = [];
$stmt    = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $tenants[] = $row;
    }
    mysqli_stmt_close($stmt);
}

$flash = get_flash();
$page_title = 'Quản lý người thuê — PhòngTrọ';
$page_css   = ['landlord.css'];
$is_landlord_layout = true;

include __DIR__ . '/../../components/header.php';
?>

<div class="landlord-shell">
  <?php include __DIR__ . '/../../components/sidebar.php'; ?>

  <main class="landlord-main">
    <div class="page-topbar">
      <div>
        <h1>Danh sách người thuê</h1>
        <p>Lưu trữ thông tin liên hệ, CCCD và phòng đang thuê của từng khách trọ.</p>
      </div>
      <div class="topbar-actions">
        <a class="btn btn-orange" href="add.php">+ Thêm người thuê</a>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <form class="toolbar" method="get" action="list.php">
      <input class="toolbar-input" type="text" name="keyword" placeholder="Tìm theo họ tên, SĐT, email hoặc CCCD..." value="<?= e($keyword) ?>">
      <select class="toolbar-select" name="room_id">
        <option value="">Tất cả phòng</option>
        <option value="unassigned" <?= $room_filter === 'unassigned' ? 'selected' : '' ?>>Chưa gán phòng</option>
        <?php foreach ($myRooms as $r): ?>
          <option value="<?= (int)$r['id'] ?>" <?= $room_filter === (string)$r['id'] ? 'selected' : '' ?>>
            Phòng <?= e($r['room_code']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button class="btn" type="submit">Lọc</button>
      <?php if ($keyword !== '' || $room_filter !== ''): ?>
        <a class="btn btn-outline" href="list.php">Xóa lọc</a>
      <?php endif; ?>
    </form>

    <?php if (empty($tenants)): ?>
      <div class="empty-state">
        <div class="empty-state-icon">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </div>
        <h3>Chưa có người thuê nào phù hợp</h3>
        <p>Hãy thêm hồ sơ người thuê để quản lý hợp đồng, số điện thoại và phòng ở.</p>
        <a class="btn btn-orange" href="add.php">+ Thêm người thuê</a>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Người thuê</th>
              <th>Liên hệ</th>
              <th>CCCD / CMND</th>
              <th>Phòng đang ở</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tenants as $t): ?>
              <tr>
                <td>
                  <div class="room-cell">
                    <span class="avatar-dot"><?= e(first_initial($t['full_name'])) ?></span>
                    <div>
                      <div class="cell-title"><?= e($t['full_name']) ?></div>
                      <div class="cell-sub">Thêm ngày <?= e(date('d/m/Y', strtotime($t['created_at']))) ?></div>
                    </div>
                  </div>
                </td>
                <td>
                  <div class="cell-title">
                    <?php if (!empty($t['phone'])): ?>
                      <a href="tel:<?= e($t['phone']) ?>" style="text-decoration:none;"><?= e($t['phone']) ?></a>
                    <?php else: ?>
                      <span class="cell-sub">Chưa có SĐT</span>
                    <?php endif; ?>
                  </div>
                  <div class="cell-sub"><?= !empty($t['email']) ? e($t['email']) : 'Chưa có email' ?></div>
                </td>
                <td><?= !empty($t['id_card']) ? e($t['id_card']) : '<span class="cell-sub">Chưa cập nhật</span>' ?></td>
                <td>
                  <?php if (!empty($t['room_code'])): ?>
                    <span class="badge badge-blue">Phòng <?= e($t['room_code']) ?></span>
                  <?php else: ?>
                    <span class="badge badge-muted">Chưa gán phòng</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="action-group">
                    <a class="btn btn-sm" href="edit.php?id=<?= (int)$t['id'] ?>">Sửa</a>
                    <a class="btn btn-soft-danger btn-sm" href="delete.php?id=<?= (int)$t['id'] ?>">Xóa</a>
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
