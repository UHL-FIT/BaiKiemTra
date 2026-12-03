<?php
$user = current_user();
$uri = $_SERVER['REQUEST_URI'] ?? '';
$is_dashboard = strpos($uri, '/landlord/index.php') !== false || preg_match('#/landlord/?$#', $uri);
$is_rooms = strpos($uri, '/landlord/rooms/') !== false;
$is_rooms_add = strpos($uri, '/landlord/rooms/add.php') !== false;
$is_tenants = strpos($uri, '/landlord/tenants/') !== false;
$is_tenants_add = strpos($uri, '/landlord/tenants/add.php') !== false;
?>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<aside class="landlord-sidebar" id="landlordSidebar">
  <div class="sidebar-profile">
    <div class="sidebar-avatar"><?= e(first_initial($user['full_name'] ?? 'C')) ?></div>
    <div class="sidebar-user-meta">
      <strong><?= e($user['full_name'] ?? 'Chủ trọ') ?></strong>
      <span>Kênh quản lý chủ trọ</span>
    </div>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-label">Tổng quan</div>
    <a class="sidebar-link <?= $is_dashboard ? 'active' : '' ?>" href="<?= BASE_URL ?>landlord/index.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
      <span>Bảng điều khiển</span>
    </a>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-label">Phòng trọ</div>
    <a class="sidebar-link <?= ($is_rooms && !$is_rooms_add) ? 'active' : '' ?>" href="<?= BASE_URL ?>landlord/rooms/list.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/></svg>
      <span>Danh sách phòng</span>
    </a>
    <a class="sidebar-link <?= $is_rooms_add ? 'active' : '' ?>" href="<?= BASE_URL ?>landlord/rooms/add.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
      <span>Đăng phòng mới</span>
    </a>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-label">Người thuê</div>
    <a class="sidebar-link <?= ($is_tenants && !$is_tenants_add) ? 'active' : '' ?>" href="<?= BASE_URL ?>landlord/tenants/list.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span>Danh sách người thuê</span>
    </a>
    <a class="sidebar-link <?= $is_tenants_add ? 'active' : '' ?>" href="<?= BASE_URL ?>landlord/tenants/add.php">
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
