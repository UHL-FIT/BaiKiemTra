<?php
require_once __DIR__ . '/../config/auth.php';
require_login();
$stmt=$conn->prepare('SELECT full_name,phone,email,role FROM users WHERE id=?');
$stmt->execute([current_user_id()]);
$user=$stmt->get_result()->fetch_assoc();
if (!$user) { logout_user(); redirect('pages/login.php'); }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_post();
    $user['full_name']=input_text($_POST,'full_name');
    $user['phone']=input_text($_POST,'phone');
    if (!$user['full_name'] || mb_strlen($user['full_name'])>100) $error='Nhập họ tên hợp lệ.';
    elseif ($user['phone']!=='' && !preg_match('/^[+]?[0-9]{8,14}$/D',$user['phone'])) $error='Số điện thoại không hợp lệ.';
    else {
        $conn->prepare('UPDATE users SET full_name=?, phone=? WHERE id=?')->execute([$user['full_name'],$user['phone'],current_user_id()]);
        $_SESSION['user']['full_name']=$user['full_name'];
        set_flash('success','Đã cập nhật thông tin cá nhân.');
        redirect('pages/profile.php');
    }
}
$page_title='Thông tin cá nhân · PhòngTrọ';
include __DIR__.'/../components/header.php';
?>
<main class="panel account narrow">
<h1>Thông tin cá nhân</h1>
<p><?= ['student'=>'Sinh viên','landlord'=>'Chủ trọ','admin'=>'Quản trị viên'][$user['role']] ?> · <?= e($user['email']) ?></p>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="stack">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>Họ và tên<input name="full_name" maxlength="100" required value="<?= e($user['full_name']) ?>"></label>
<label>Điện thoại<input type="tel" name="phone" maxlength="15" value="<?= e($user['phone']) ?>"></label>
<button class="btn">Lưu thay đổi</button></form></main>
<?php include __DIR__.'/../components/footer.php'; ?>
