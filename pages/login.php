<?php
require_once __DIR__ . '/../config/auth.php';

if (is_logged_in()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Tìm người dùng theo email
    $stmt = mysqli_prepare($conn,
        'SELECT id, full_name, email, password, role FROM users WHERE email = ?');
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user   = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    // Có người dùng và mật khẩu khớp với bản băm
    if ($user && password_verify($password, $user['password'])) {
        login_user($user);

        if ($user['role'] === 'landlord') {
            header('Location: ' . BASE_URL . 'landlord/index.php');
        } else {
            header('Location: ' . BASE_URL . 'index.php');
        }
        exit;
    } else {
        $error = 'Email hoặc mật khẩu không đúng.';
    }
}
?>
<?php include __DIR__ . '/../components/header.php'; ?>

<div class="form-box">
  <h2>Đăng nhập</h2>

  <?php if (isset($_GET['registered'])): ?>
    <div class="alert alert-success">Đăng ký thành công! Hãy đăng nhập.</div>
  <?php endif; ?>

  <?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="login.php">
    <div class="form-group">
      <label>Email</label>
      <input type="text" name="email" value="<?= e($email) ?>">
    </div>
    <div class="form-group">
      <label>Mật khẩu</label>
      <input type="password" name="password">
    </div>
    <button class="btn" type="submit">Đăng nhập</button>
  </form>

  <p>Chưa có tài khoản? <a href="register.php">Đăng ký</a></p>
</div>

<?php include __DIR__ . '/../components/footer.php'; ?>