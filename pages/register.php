<?php
require_once __DIR__ . '/../config/auth.php';

if (is_logged_in()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$errors    = [];
$full_name = '';
$email     = '';
$phone     = '';
$returnRoom = max(0, (int)($_GET['room_id'] ?? 0));
$returnCount = max(1, (int)($_GET['occupant_count'] ?? 1));
$returnQuery = $returnRoom ? '&room_id='.$returnRoom.'&occupant_count='.$returnCount : '';
$role      = 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $role      = $_POST['role'] ?? 'student';

    if ($full_name === '') {
        $errors[] = 'Vui lòng nhập họ tên.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Mật khẩu nhập lại không khớp.';
    }
    if (!in_array($role, ['student', 'landlord'], true)) {
        $role = 'student';
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ?');
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = 'Email này đã được đăng ký.';
        }
        mysqli_stmt_close($stmt);
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare($conn,
            'INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'sssss', $full_name, $email, $phone, $hash, $role);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        header('Location: login.php?registered=1' . $returnQuery);
        exit;
    }
}

$page_title = 'Đăng ký tài khoản — PhòngTrọ';
$page_css   = ['auth.css'];
?>
<?php include __DIR__ . '/../components/header.php'; ?>

<div class="auth-wrapper">
  <div class="form-box form-box-wide">
    <div class="form-header">
      <div class="auth-icon">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
      </div>
      <h2>Đăng ký tài khoản</h2>
      <p>Tạo tài khoản miễn phí để tìm phòng hoặc đăng tin cho thuê</p>
    </div>

    <?php foreach ($errors as $error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post" action="">
      <div class="form-group">
        <label for="reg_name">Họ và tên <span class="label-required">*</span></label>
        <input id="reg_name" type="text" name="full_name" required placeholder="Nguyễn Văn A" value="<?= e($full_name) ?>">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label for="reg_email">Email <span class="label-required">*</span></label>
          <input id="reg_email" type="email" name="email" required placeholder="example@email.com" value="<?= e($email) ?>">
        </div>
        <div class="form-group">
          <label for="reg_phone">Số điện thoại</label>
          <input id="reg_phone" type="text" name="phone" placeholder="0901234567" value="<?= e($phone) ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label for="reg_password">Mật khẩu <span class="label-required">*</span></label>
          <div class="password-field">
            <input id="reg_password" type="password" name="password" required minlength="6" placeholder="Tối thiểu 6 ký tự">
            <button type="button" class="toggle-password" data-target="reg_password" aria-label="Hiện hoặc ẩn mật khẩu">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>
        <div class="form-group">
          <label for="reg_confirm">Nhập lại mật khẩu <span class="label-required">*</span></label>
          <div class="password-field">
            <input id="reg_confirm" type="password" name="confirm_password" required minlength="6" placeholder="Nhập lại mật khẩu">
            <button type="button" class="toggle-password" data-target="reg_confirm" aria-label="Hiện hoặc ẩn mật khẩu">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label>Bạn tham gia với vai trò</label>
        <div class="role-cards">
          <label class="role-option">
            <input type="radio" name="role" value="student" <?= $role === 'student' ? 'checked' : '' ?>>
            <span class="role-card-ui">
              <span class="role-card-title">Sinh viên</span>
              <span class="role-card-desc">Tìm kiếm &amp; liên hệ thuê phòng</span>
            </span>
          </label>
          <label class="role-option">
            <input type="radio" name="role" value="landlord" <?= $role === 'landlord' ? 'checked' : '' ?>>
            <span class="role-card-ui">
              <span class="role-card-title">Chủ trọ</span>
              <span class="role-card-desc">Đăng phòng &amp; quản lý người thuê</span>
            </span>
          </label>
        </div>
      </div>

      <button class="btn btn-block" type="submit">Tạo tài khoản</button>
    </form>

    <p class="form-footer">Đã có tài khoản? <a href="login.php?<?= e(ltrim($returnQuery, '&')) ?>">Đăng nhập</a></p>
  </div>
</div>

<script>
document.querySelectorAll('.toggle-password').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var input = document.getElementById(btn.getAttribute('data-target'));
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
  });
});
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>
