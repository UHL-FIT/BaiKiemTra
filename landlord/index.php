<?php
require_once __DIR__ . '/../config/auth.php';
require_role('landlord');

$landlord_id = current_user_id();

// Thống kê phòng trọ của chủ trọ hiện tại
$roomStats = ['total' => 0, 'available' => 0, 'rented' => 0, 'revenue' => 0];
$stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total,
            SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available,
            SUM(CASE WHEN status = 'rented' THEN 1 ELSE 0 END) AS rented,
            COALESCE(SUM(CASE WHEN status = 'rented' THEN price ELSE 0 END), 0) AS revenue
     FROM rooms
     WHERE owner_id = ?"
);
mysqli_stmt_bind_param($stmt, 'i', $landlord_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($row = mysqli_fetch_assoc($res)) {
    $roomStats['total']     = (int)($row['total'] ?? 0);
    $roomStats['available'] = (int)($row['available'] ?? 0);
    $roomStats['rented']    = (int)($row['rented'] ?? 0);
    $roomStats['revenue']   = (int)($row['revenue'] ?? 0);
}
mysqli_stmt_close($stmt);

// Đếm số người thuê
$tenantCount = 0;
$stmtT = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM tenants WHERE landlord_id = ? AND room_id IS NOT NULL');
mysqli_stmt_bind_param($stmtT, 'i', $landlord_id);
mysqli_stmt_execute($stmtT);
$resT = mysqli_stmt_get_result($stmtT);
if ($rowT = mysqli_fetch_assoc($resT)) {
    $tenantCount = (int)($rowT['total'] ?? 0);
}
mysqli_stmt_close($stmtT);

// Lấy 5 phòng mới nhất
$recentRooms = [];
$stmtR = mysqli_prepare(
    $conn,
    'SELECT id, room_code, address, price, status, image, max_people,
      (SELECT COUNT(*) FROM tenants WHERE room_id = rooms.id) AS tenant_count
      FROM rooms WHERE owner_id = ? ORDER BY id DESC LIMIT 5'
);
mysqli_stmt_bind_param($stmtR, 'i', $landlord_id);
mysqli_stmt_execute($stmtR);
$resR = mysqli_stmt_get_result($stmtR);
while ($r = mysqli_fetch_assoc($resR)) {
    $recentRooms[] = $r;
}
mysqli_stmt_close($stmtR);

// Lấy 5 người thuê mới nhất
$recentTenants = [];
$stmtRT = mysqli_prepare(
    $conn,
    'SELECT t.id, t.full_name, t.phone, t.created_at, r.room_code
     FROM tenants t
     LEFT JOIN rooms r ON t.room_id = r.id
     WHERE t.landlord_id = ?
     ORDER BY t.id DESC
     LIMIT 5'
);
mysqli_stmt_bind_param($stmtRT, 'i', $landlord_id);
mysqli_stmt_execute($stmtRT);
$resRT = mysqli_stmt_get_result($stmtRT);
while ($rt = mysqli_fetch_assoc($resRT)) {
    $recentTenants[] = $rt;
}
mysqli_stmt_close($stmtRT);

$flash = get_flash();
$page_title = 'Bảng điều khiển chủ trọ — PhòngTrọ';
$page_css   = ['landlord.css'];
$is_landlord_layout = true;

include __DIR__ . '/../components/header.php';
?>

<div class="landlord-shell">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>

  <main class="landlord-main">
    <div class="page-topbar">
      <div>
        <h1>Xin chào, <?= e(current_user()['full_name']) ?>!</h1>
        <p>Theo dõi nhanh tình trạng phòng trọ và danh sách người đang thuê của bạn.</p>
      </div>
      <div class="topbar-actions">
        <a class="btn btn-outline" href="<?= BASE_URL ?>landlord/requests/list.php">Yêu cầu thuê</a>
        <a class="btn btn-outline" href="<?= BASE_URL ?>landlord/payments/list.php">Thanh toán</a>
        <a class="btn btn-outline" href="<?= BASE_URL ?>landlord/tenants/add.php">+ Thêm người thuê</a>
        <a class="btn btn-orange" href="<?= BASE_URL ?>landlord/rooms/add.php">+ Đăng phòng mới</a>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <section class="kpi-grid">
      <div class="kpi-card">
        <div>
          <div class="kpi-label">Tổng số phòng</div>
          <div class="kpi-value"><?= $roomStats['total'] ?></div>
          <div class="kpi-sub">Đang quản lý</div>
        </div>
        <div class="kpi-icon">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/></svg>
        </div>
      </div>

      <div class="kpi-card">
        <div>
          <div class="kpi-label">Phòng còn trống</div>
          <div class="kpi-value"><?= $roomStats['available'] ?></div>
          <div class="kpi-sub">Sẵn sàng cho thuê</div>
        </div>
        <div class="kpi-icon green">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </div>
      </div>

      <div class="kpi-card">
        <div>
          <div class="kpi-label">Người đang thuê</div>
          <div class="kpi-value"><?= $tenantCount ?></div>
          <div class="kpi-sub"><?= $roomStats['rented'] ?> phòng đã thuê</div>
        </div>
        <div class="kpi-icon orange">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
      </div>

      <div class="kpi-card">
        <div>
          <div class="kpi-label">Doanh thu dự kiến</div>
          <div class="kpi-value" style="font-size: 21px;"><?= e(format_price($roomStats['revenue'])) ?></div>
          <div class="kpi-sub">Mỗi tháng (phòng đã thuê)</div>
        </div>
        <div class="kpi-icon purple">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M14.5 9.5c-.5-.6-1.4-1-2.5-1-1.7 0-3 .9-3 2s1.3 1.8 3 2 3 .9 3 2-1.3 2-3 2c-1.1 0-2-.4-2.6-1"/><path d="M12 6.5v11"/></svg>
        </div>
      </div>
    </section>

    <div class="dashboard-grid">
      <section class="panel">
        <div class="panel-header">
          <h2>Phòng gần đây</h2>
          <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>landlord/rooms/list.php">Quản lý tất cả</a>
        </div>

        <?php if (empty($recentRooms)): ?>
          <div class="empty-state">
            <h3>Bạn chưa đăng phòng nào</h3>
            <p>Hãy thêm phòng đầu tiên để sinh viên có thể tìm thấy và liên hệ thuê phòng.</p>
            <a class="btn" href="<?= BASE_URL ?>landlord/rooms/add.php">Đăng phòng ngay</a>
          </div>
        <?php else: ?>
          <div class="mini-list">
            <?php foreach ($recentRooms as $r): ?>
              <div class="mini-item recent-room">
                <?php if ($r['image']): ?>
                  <a href="<?= BASE_URL ?>pages/room_detail.php?id=<?= (int)$r['id'] ?>"><img class="room-thumb" src="<?= e(room_image_url($r['image'])) ?>" alt="Phòng <?= e($r['room_code']) ?>"></a>
                <?php endif; ?>
                <div>
                  <strong>Phòng <?= e($r['room_code']) ?> · <?= e(format_price($r['price'])) ?></strong>
                  <span><?= e($r['address']) ?></span>
                  <span><?= (int)$r['tenant_count'] ?> / <?= (int)($r['max_people'] ?? 1) ?> người ở</span>
                </div>
                <div class="action-group">
                  <span class="badge <?= $r['status'] === 'available' ? 'badge-available' : 'badge-rented' ?>">
                    <?= $r['status'] === 'available' ? 'Còn trống' : 'Đã thuê' ?>
                  </span>
                  <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>landlord/rooms/edit.php?id=<?= (int)$r['id'] ?>">Sửa</a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <section class="panel">
        <div class="panel-header">
          <h2>Người thuê gần đây</h2>
          <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>landlord/tenants/list.php">Xem tất cả</a>
        </div>

        <?php if (empty($recentTenants)): ?>
          <div class="empty-state">
            <h3>Chưa có người thuê</h3>
            <p>Lưu thông tin người thuê để dễ dàng liên hệ và theo dõi theo từng phòng.</p>
            <a class="btn btn-outline" href="<?= BASE_URL ?>landlord/tenants/add.php">Thêm người thuê</a>
          </div>
        <?php else: ?>
          <div class="mini-list">
            <?php foreach ($recentTenants as $t): ?>
              <div class="mini-item">
                <div>
                  <strong><?= e($t['full_name']) ?></strong>
                  <span>
                    <?= !empty($t['room_code']) ? 'Phòng ' . e($t['room_code']) : 'Chưa gán phòng' ?>
                    <?= !empty($t['phone']) ? ' · ' . e($t['phone']) : '' ?>
                  </span>
                </div>
                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>landlord/tenants/edit.php?id=<?= (int)$t['id'] ?>">Chi tiết</a>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../components/footer.php'; ?>
