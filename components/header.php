<?php
require_once __DIR__ . '/../config/auth.php';
$page_title = $page_title ?? 'PhòngTrọ — Tìm phòng trọ sinh viên';
$page_css   = $page_css ?? [];
$is_landlord_layout = $is_landlord_layout ?? false;
$nav_user = current_user();
$nav_unread = ($nav_user && isset($conn)) ? chat_unread_total($conn, $nav_user) : 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
  <?php foreach ($page_css as $css_file): ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>css/<?= e($css_file) ?>">
  <?php endforeach; ?>
</head>
<body class="<?= $is_landlord_layout ? 'has-sidebar' : '' ?>">
<header class="site-header">
  <div class="header-inner">
    <div class="header-left">
      <?php if ($is_landlord_layout): ?>
        <button type="button" class="icon-btn mobile-sidebar-btn" id="sidebarToggle" aria-label="Mở menu quản lý">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
      <?php endif; ?>
      <a class="logo" href="<?= BASE_URL ?>pages/home.php">
        <span class="logo-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/><path d="M9 21v-6a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v6"/></svg>
        </span>
        <span>PhòngTrọ<span class="logo-dot">.</span></span>
      </a>
    </div>

    <button type="button" class="icon-btn mobile-nav-btn" id="navToggle" aria-label="Mở điều hướng" aria-expanded="false">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="7" x2="21" y2="7"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="17" x2="21" y2="17"/></svg>
    </button>

    <nav id="mainNav" class="main-nav">
      <a class="nav-link <?= is_current_route('pages/home.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/home.php">Trang chủ</a>
      <a class="nav-link <?= is_current_route('status=available') ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/home.php?status=available#rooms">Phòng còn trống</a>
      <?php if (is_logged_in()): ?>
        <?php if ($nav_user['role'] === 'admin'): ?>
          <a class="nav-link <?= is_current_route('/admin/') ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/index.php">
            <span class="nav-dot"></span>Quản trị thanh toán
          </a>
        <?php elseif ($nav_user['role'] === 'landlord'): ?>
          <a class="nav-link <?= is_current_route('/landlord/') ? 'active' : '' ?>" href="<?= BASE_URL ?>landlord/index.php">
            <span class="nav-dot"></span>Quản lý trọ
          </a>
        <?php elseif ($nav_user['role'] === 'student'): ?>
          <a class="nav-link <?= is_current_route('pages/my_requests.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/my_requests.php">
            Yêu cầu của tôi
          </a>
        <?php endif; ?>
        <a class="nav-link <?= is_current_route('pages/messages.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/messages.php">
          <?= $nav_user['role'] === 'admin' ? 'Hỗ trợ KH' : 'Tin nhắn' ?>
          <?php if ($nav_unread > 0): ?>
            <span class="nav-unread"><?= (int)$nav_unread ?></span>
          <?php endif; ?>
        </a>
        <a class="nav-link nav-user <?= is_current_route('pages/profile.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/profile.php">
          <span class="nav-avatar"><?= e(first_initial($nav_user['full_name'])) ?></span>
          <span><?= e($nav_user['full_name']) ?></span>
        </a>
        <a class="nav-link nav-logout" href="<?= BASE_URL ?>pages/logout.php">Đăng xuất</a>
      <?php else: ?>
        <a class="nav-link <?= is_current_route('pages/login.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/login.php">Đăng nhập</a>
        <a class="btn btn-sm" href="<?= BASE_URL ?>pages/register.php">Đăng ký ngay</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php if (!$is_landlord_layout): ?>
<main class="container">
<?php endif; ?>
