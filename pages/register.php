<?php
require_once __DIR__ . '/../config/auth.php';
if (is_logged_in()) redirect('pages/home.php');
$rid = positive_id($_GET['room_id'] ?? null);
$return = $rid ? '?room_id='.$rid : '';
$name = input_text($_POST, 'full_name');
$email = input_text($_POST, 'email');
$phone = input_text($_POST, 'phone');
$role = $_POST['role'] ?? 'student';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $pw = $_POST['password'] ?? '';
    if (!$name || mb_strlen($name)>100) $error='Nhập họ và tên từ 1 đến 100 ký tự.';
    elseif (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>100) $error='Email không hợp lệ.';
    elseif ($phone !== '' && !preg_match('/^[+]?[0-9]{8,14}$/D',$phone)) $error='Số điện thoại không hợp lệ.';
    elseif (!in_array($role,['student','landlord'],true)) $error='Chọn vai trò hợp lệ.';
    elseif (!is_string($pw) || strlen($pw)<6 || strlen($pw)>72 || str_contains($pw,chr(0))) $error='Mật khẩu cần từ 6 đến 72 byte.';
    elseif ($pw !== ($_POST['confirm_password'] ?? null)) $error='Mật khẩu nhập lại không khớp.';
    else {
        try {
            $stmt = $conn->prepare('INSERT INTO users(full_name,email,phone,password,role) VALUES (?,?,?,?,?)');
            $stmt->execute([$name,$email,$phone,password_hash($pw,PASSWORD_DEFAULT),$role]);
            set_flash('success','Đã tạo tài khoản. Hãy đăng nhập để tiếp tục.');
            redirect('pages/login.php'.$return);
        } catch (mysqli_sql_exception $ex) {
            $error = $ex->getCode() === 1062 ? 'Email này đã được đăng ký.' : 'Chưa thể tạo tài khoản. Vui lòng thử lại.';
        }
    }
}
$page_title='Đăng ký tài khoản · PhòngTrọ';
include __DIR__.'/../components/header.php';
?>
<main class="panel account">
<h1>Tạo tài khoản</h1>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif ?>
<form method="post" class="stack">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<fieldset><legend>Bạn là</legend><div class="pair">
<?php foreach (['student'=>'Sinh viên','landlord'=>'Chủ trọ'] as $key=>$label): ?>
<label class="choice"><input type="radio" name="role" value="<?= $key ?>" <?= $role===$key?'checked':'' ?> required><?= $label ?></label>
<?php endforeach ?>
</div></fieldset>
<label>Họ và tên<input name="full_name" maxlength="100" autocomplete="name" value="<?= e($name) ?>" required></label>
<div class="pair">
<label>Email<input type="email" name="email" maxlength="100" autocomplete="email" value="<?= e($email) ?>" required></label>
<label>Điện thoại (tùy chọn)<input type="tel" name="phone" maxlength="15" value="<?= e($phone) ?>"></label>
</div><div class="pair">
<label>Mật khẩu<input type="password" name="password" autocomplete="new-password" placeholder="Tối thiểu 6 ký tự" minlength="6" required></label>
<label>Nhập lại mật khẩu<input type="password" name="confirm_password" autocomplete="new-password" required></label>
</div>
<button class="btn">Đăng ký</button></form>
<p>Đã có tài khoản? <a href="login.php<?= $return ?>">Đăng nhập</a></p>
</main>
<?php include __DIR__.'/../components/footer.php'; ?>
