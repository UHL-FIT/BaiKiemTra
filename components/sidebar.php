<?php
$sidebar_user = current_user();
$sidebar_uri  = $_SERVER['REQUEST_URI'] ?? '';
$sidebar_is_dashboard  = strpos($sidebar_uri, '/landlord/index.php') !== false || preg_match('#/landlord/?$#', $sidebar_uri);
$sidebar_is_rooms      = strpos($sidebar_uri, '/landlord/rooms/') !== false;
$sidebar_is_rooms_add  = strpos($sidebar_uri, '/landlord/rooms/add.php') !== false;
$sidebar_is_requests   = strpos($sidebar_uri, '/landlord/requests/') !== false;
$sidebar_is_payments   = strpos($sidebar_uri, '/landlord/payments/') !== false;
$sidebar_is_tenants    = strpos($sidebar_uri, '/landlord/tenants/') !== false;
$sidebar_is_tenants_add = strpos($sidebar_uri, '/landlord/tenants/add.php') !== false;
$sidebar_unread_chat   = ($sidebar_user && isset($conn)) ? chat_unread_total($conn, $sidebar_user) : 0;

// Đếm số yêu cầu đang chờ duyệt (pending) của chủ trọ hiện tại
$sidebar_pending_count = 0;
if (!empty($sidebar_user['id']) && isset($conn)) {
    $stmt_sb_cnt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS cnt
         FROM rental_requests rr
         JOIN rooms r ON rr.room_id = r.id
         WHERE r.owner_id = ? AND rr.status = 'pending'"
    );
    if ($stmt_sb_cnt) {
        $sb_owner_id = (int)$sidebar_user['id'];
        mysqli_stmt_bind_param($stmt_sb_cnt, 'i', $sb_owner_id);
        mysqli_stmt_execute($stmt_sb_cnt);
        $res_sb_cnt = mysqli_stmt_get_result($stmt_sb_cnt);
        if ($row_sb_cnt = mysqli_fetch_assoc($res_sb_cnt)) {
            $sidebar_pending_count = (int)($row_sb_cnt['cnt'] ?? 0);
        }
        mysqli_stmt_close($stmt_sb_cnt);
    }
}
?>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<aside class="landlord-sidebar" id="landlordSidebar">
  <div class="sidebar-profile">
    <div class="sidebar-avatar"><?= e(first_initial($sidebar_user['full_name'] ?? 'C')) ?></div>
    <div class="sidebar-user-meta">
      <strong><?= e($sidebar_user['full_name'] ?? 'Chủ trọ') ?></strong>
      <span>Kênh quản lý chủ trọ</span>
    </div>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-label">Tổng quan</div>
    <a class="sidebar-link <?= $sidebar_is_dashboard ? 'active' : '' ?>" href="<?= BASE_URL ?>landlord/index.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
      <span>Bảng điều khiển</span>
    </a>
    <a class="sidebar-link <?= $sidebar_is_requests ? 'active' : '' ?>" href="<?= BASE_URL ?>landlord/requests/list.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
      <span style="flex:1;">Yêu cầu thuê</span>
      <?php if ($sidebar_pending_count > 0): ?>
        <span class="badge badge-orange" style="padding:2px 8px;font-size:11px;"><?= (int)$sidebar_pending_count ?></span>
      <?php endif; ?>
    </a>
    <a class="sidebar-link <?= $sidebar_is_payments ? 'active' : '' ?>" href="<?= BASE_URL ?>landlord/payments/list.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M14.5 9.5c-.5-.6-1.4-1-2.5-1-1.7 0-3 .9-3 2s1.3 1.8 3 2 3 .9 3 2-1.3 2-3 2c-1.1 0-2-.4-2.6-1"/><path d="M12 6.5v11"/></svg>
      <span>Thanh toán &amp; Giải ngân</span>
    </a>
    <a class="sidebar-link" href="<?= BASE_URL ?>pages/messages.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      <span style="flex:1;">Tin nhắn &amp; Hỗ trợ</span>
      <?php if ($sidebar_unread_chat > 0): ?>
        <span class="badge badge-orange" style="padding:2px 8px;font-size:11px;"><?= (int)$sidebar_unread_chat ?></span>
      <?php endif; ?>
    </a>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-label">Phòng trọ</div>
    <a class="sidebar-link <?= ($sidebar_is_rooms && !$sidebar_is_rooms_add) ? 'active' : '' ?>" href="<?= BASE_URL ?>landlord/rooms/list.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/></svg>
      <span>Danh sách phòng</span>
    </a>
    <a class="sidebar-link <?= $sidebar_is_rooms_add ? 'active' : '' ?>" href="<?= BASE_URL ?>landlord/rooms/add.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
      <span>Đăng phòng mới</span>
    </a>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-label">Người thuê</div>
    <a class="sidebar-link <?= ($sidebar_is_tenants && !$sidebar_is_tenants_add) ? 'active' : '' ?>" href="<?= BASE_URL ?>landlord/tenants/list.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span>Danh sách người thuê</span>
    </a>
    <a class="sidebar-link <?= $sidebar_is_tenants_add ? 'active' : '' ?>" href="<?= BASE_URL ?>landlord/tenants/add.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
      <span>Thêm người thuê</span>
    </a>
  </div>

  <div class="sidebar-section sidebar-bottom">
    <div class="sidebar-label">Tài khoản</div>
    <a class="sidebar-link" href="<?= BASE_URL ?>pages/profile.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="8" r="4"/></svg>
      <span>Hồ sơ cá nhân</span>
    </a>
    <a class="sidebar-link" href="<?= BASE_URL ?>pages/home.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
      <span>Xem trang tìm phòng</span>
    </a>
  </div>
</aside>
