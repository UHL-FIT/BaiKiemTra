<?php
require_once __DIR__ . '/../config/auth.php';
if (is_logged_in()) redirect('pages/home.php');
$rid = positive_id($_GET['room_id'] ?? null);
$email = input_text($_POST, 'email');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $stmt = $conn->prepare('SELECT id,full_name,email,password,role,auth_version FROM users WHERE email=? AND is_locked=0');
    $stmt->execute([$email]);
    $row = $stmt->get_result()->fetch_assoc();
    $pw = $_POST['password'] ?? null;
    if ($row && is_string($pw) && password_verify($pw,$row['password']) && in_array($row['role'],['student','landlord','admin'],true)) {
        login_user($row);
        if ($row['role']==='admin') redirect('pages/admin.php');
        if ($row['role']==='landlord') redirect('landlord/rooms/list.php');
        redirect($rid ? 'pages/room_detail.php?id='.$rid : 'pages/home.php');
    }
    $error='Thông tin đăng nhập chưa đúng hoặc tài khoản đã bị khóa.';
}
$page_title='Đăng nhập · PhòngTrọ';
include __DIR__.'/../components/header.php';
?>
<main class="panel account narrow">
<h1>Đăng nhập</h1>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif ?>
<form method="post" class="stack">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>Email<input type="email" name="email" autocomplete="username" maxlength="100" required value="<?= e($email) ?>"></label>
<label>Mật khẩu<input type="password" name="password" autocomplete="current-password" required></label>
<button class="btn">Đăng nhập</button>
</form><p>Chưa có tài khoản? <a href="register.php<?= $rid?'?room_id='.$rid:'' ?>">Đăng ký</a></p>
</main>
<?php include __DIR__.'/../components/footer.php'; ?>
