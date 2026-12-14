<?php
require_once __DIR__ . '/../config/auth.php';

if (is_logged_in()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$returnRoom = max(0, (int)($_GET['room_id'] ?? $_POST['room_id'] ?? 0));
$returnCount = max(1, (int)($_GET['occupant_count'] ?? $_POST['occupant_count'] ?? 1));
$returnQuery = $returnRoom ? '&room_id='.$returnRoom.'&occupant_count='.$returnCount : '';
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn,
        'SELECT id, full_name, email, password, role FROM users WHERE email = ?');
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user   = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($user && password_verify($password, $user['password'])) {
        login_user($user);

        if ($user['role'] === 'landlord') {
            header('Location: ' . BASE_URL . 'landlord/index.php');
        } elseif ($user['role'] === 'admin') {
            header('Location: ' . BASE_URL . 'admin/index.php');
        } elseif ($returnRoom) {
            header('Location: ' . BASE_URL . 'pages/room_detail.php?id=' . $returnRoom . '&people=' . $returnCount);
        } else {
            header('Location: ' . BASE_URL . 'index.php');
        }
        exit;
    } else {
        $error = 'Email hoặc mật khẩu không đúng.';
    }
}

$page_title = 'Đăng nhập — PhòngTrọ';
$page_css   = ['auth.css'];
?>
<?php include __DIR__ . '/../components/header.php'; ?>

<div class="auth-wrapper">
  <div class="form-box">
    <div class="form-header">
      <div class="auth-icon">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
      </div>
      <h2>Đăng nhập</h2>
      <p>Chào mừng bạn quay lại với PhòngTrọ</p>
    </div>

    <?php if (isset($_GET['registered'])): ?>
      <div class="alert alert-success">Đăng ký thành công! Hãy đăng nhập để tiếp tục.</div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php">
      <input type="hidden" name="room_id" value="<?= $returnRoom ?>">
      <input type="hidden" name="occupant_count" value="<?= $returnCount ?>">
      <div class="form-group">
        <label for="login_email">Email</label>
        <input id="login_email" type="email" name="email" required placeholder="example@email.com" value="<?= e($email) ?>">
      </div>
      <div class="form-group">
        <label for="login_password">Mật khẩu</label>
        <div class="password-field">
          <input id="login_password" type="password" name="password" required placeholder="Nhập mật khẩu">
          <button type="button" class="toggle-password" data-target="login_password" aria-label="Hiện hoặc ẩn mật khẩu">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>
      <button class="btn btn-block" type="submit">Đăng nhập</button>
    </form>

    <p class="form-footer">Chưa có tài khoản? <a href="register.php?<?= e(ltrim($returnQuery, '&')) ?>">Đăng ký ngay</a></p>

    <div class="demo-hint">
      <strong>Tài khoản mẫu:</strong><br>
      Chủ trọ: <code>chutro@test.com</code> / <code>password</code><br>
      Sinh viên: <code>sinhvien@test.com</code> / <code>password</code><br>
      Nhân viên hỗ trợ: <code>admin@test.com</code> / <code>password</code>
    </div>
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
