<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/icons.php';
$page_title = $page_title ?? 'PhòngTrọ — Tìm phòng trọ sinh viên';
$is_landlord_layout = $is_landlord_layout ?? false;
$nav_user = current_user();
$nav_unread = $nav_user ? chat_unread_total($conn, $nav_user) : 0;
$on_home = is_current_route('pages/home.php');
$on_saved = $on_home && !empty($_GET['saved']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#087965">
  <title><?= e($page_title) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <?php foreach (array_merge(['style.css'], $page_css ?? []) as $css_file): ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>css/<?= e($css_file) ?>?v=<?= filemtime(__DIR__ . '/../css/' . $css_file) ?>">
  <?php endforeach; ?>
</head>
<body class="<?= $is_landlord_layout ? 'has-sidebar' : '' ?> <?= $on_home ? 'discover' : '' ?>">
<header class="site-header">
  <div class="header-inner">
    <div class="header-left">
      <?php if ($is_landlord_layout): ?>
        <button type="button" class="icon-btn mobile-sidebar-btn" id="sidebarToggle" aria-label="Mở menu quản lý"><?= icon('menu') ?></button>
      <?php endif; ?>
      <?= brand() ?>
    </div>
    <button type="button" class="icon-btn mobile-nav-btn" id="navToggle" aria-label="Mở điều hướng" aria-expanded="false" aria-controls="mainNav"><?= icon('menu') ?></button>
    <nav id="mainNav" class="main-nav" aria-label="Điều hướng chính">
      <a class="nav-link <?= $on_home && !$on_saved ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/home.php">Tìm phòng</a>
      <a class="nav-link <?= $on_saved ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/home.php?saved=1#rooms"><?= icon('heart',18) ?> Đã lưu <span id="savedCount" hidden></span></a>
      <?php if ($nav_user): ?>
        <?php if ($nav_user['role'] === 'admin'): ?>
          <a class="nav-link <?= is_current_route('/admin/') ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/index.php">Quản trị</a>
        <?php elseif ($nav_user['role'] === 'landlord'): ?>
          <a class="nav-link <?= is_current_route('/landlord/') ? 'active' : '' ?>" href="<?= BASE_URL ?>landlord/index.php">Quản lý trọ</a>
        <?php else: ?>
          <a class="nav-link <?= is_current_route('pages/my_requests.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/my_requests.php">Yêu cầu của tôi</a>
        <?php endif; ?>
        <a class="nav-link <?= is_current_route('pages/messages.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/messages.php">
          <?= $nav_user['role'] === 'admin' ? 'Hỗ trợ' : 'Tin nhắn' ?>
          <?php if ($nav_unread > 0): ?><span class="nav-unread"><?= (int)$nav_unread ?></span><?php endif; ?>
        </a>
        <a class="nav-link nav-user <?= is_current_route('pages/profile.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/profile.php">
          <span class="nav-avatar"><?= e(first_initial($nav_user['full_name'])) ?></span>
          <span><?= e($nav_user['full_name']) ?></span>
        </a>
        <a class="nav-link nav-logout" href="<?= BASE_URL ?>pages/logout.php">Đăng xuất</a>
      <?php else: ?>
        <a class="nav-link" href="<?= BASE_URL ?>pages/home.php#guide">Hướng dẫn</a>
        <a class="nav-link login-link" href="<?= BASE_URL ?>pages/login.php"><?= icon('user',18) ?> Đăng nhập</a>
        <a class="btn register-link" href="<?= BASE_URL ?>pages/register.php">Đăng ký</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php if (!$is_landlord_layout): ?>
<main class="container">
<?php endif; ?>
