<?php require_once __DIR__ . '/../config/auth.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Phòng trọ sinh viên</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
</head>
<body>
<header class="site-header">
  <a class="logo" href="<?= BASE_URL ?>pages/home.php">PhòngTrọ</a>
  <nav>
    <a href="<?= BASE_URL ?>pages/home.php">Trang chủ</a>
    <?php if (is_logged_in()): ?>
      <?php if (current_user()['role'] === 'landlord'): ?>
        <a href="<?= BASE_URL ?>landlord/index.php">Quản lý</a>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>pages/profile.php"><?= e(current_user()['full_name']) ?></a>
      <a href="<?= BASE_URL ?>pages/logout.php">Đăng xuất</a>
    <?php else: ?>
      <a href="<?= BASE_URL ?>pages/login.php">Đăng nhập</a>
      <a href="<?= BASE_URL ?>pages/register.php">Đăng ký</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">