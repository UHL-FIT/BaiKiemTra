<?php
require_once __DIR__ . '/icons.php';
$me = current_user();
$roleNow = $me['role'] ?? '';
$notice = get_flash();
function nav_item(string $path, string $label, string $section = ''): void {
    $active = is_current_route($section ?: $path);
    echo '<a href="' . BASE_URL . $path . '"' . ($active ? ' aria-current="page"' : '') . '>' . $label . '</a>';
}
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>css/style.css?v=13">
</head>
<body>
<header class="top"><div class="wrap bar">
<?= brand() ?>
<nav>
<?php nav_item('pages/home.php','Tìm phòng'); ?>
<?php if ($roleNow === 'student'): ?>
    <?php nav_item('pages/my_requests.php','Yêu cầu của tôi'); ?>
<?php elseif ($roleNow === 'admin'): ?>
    <?php nav_item('pages/admin.php','Quản lý tài khoản'); ?>
<?php elseif ($roleNow === 'landlord'): ?>
    <?php nav_item('landlord/rooms/list.php','Phòng của tôi','landlord/rooms/'); ?>
    <?php nav_item('landlord/requests/list.php','Yêu cầu thuê','landlord/requests/'); ?>
<?php endif; ?>
</nav>
<div class="tools">
<?php if ($me): ?>
    <a href="<?= BASE_URL ?>pages/profile.php" class="profile"><span><?= e(first_initial($me['full_name'])) ?></span><?= e($me['full_name']) ?></a>
    <form method="post" action="<?= BASE_URL ?>pages/logout.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <button class="link">Đăng xuất</button>
    </form>
<?php else: ?>
    <a href="<?= BASE_URL ?>pages/login.php">Đăng nhập</a>
    <a href="<?= BASE_URL ?>pages/register.php" class="btn">Đăng ký</a>
<?php endif ?>
</div></div></header>
<div class="wrap content">
<?php if ($notice): ?><div role="status" class="alert alert-<?= e($notice['type']) ?>"><?= e($notice['message']) ?></div><?php endif ?>
