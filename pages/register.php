<?php
require_once __DIR__ . '/../config/auth.php';

// Đã đăng nhập rồi thì không cần đăng ký nữa
if (is_logged_in()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$errors    = [];        // danh sách lỗi, ban đầu rỗng
$full_name = '';
$email     = '';
$phone     = '';
$role      = 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Lấy dữ liệu người dùng gửi lên
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $role      = $_POST['role'] ?? 'student';

    // 2. Kiểm tra dữ liệu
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
    if (!in_array($role, ['student', 'landlord'])) {
        $role = 'student';
    }

    // 3. Kiểm tra email đã có người dùng chưa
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

    // 4. Mọi thứ hợp lệ thì lưu vào database
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare($conn,
            'INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'sssss', $full_name, $email, $phone, $hash, $role);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        header('Location: login.php?registered=1');
        exit;
    }
}
?>
<?php include __DIR__ . '/../components/header.php'; ?>

<div class="form-box">
  <h2>Đăng ký tài khoản</h2>

  <?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
  <?php endforeach; ?>

  <form method="post" action="register.php">
    <div class="form-group">
      <label>Họ và tên</label>
      <input type="text" name="full_name" value="<?= e($full_name) ?>">
    </div>
    <div class="form-group">
      <label>Email</label>
      <input type="text" name="email" value="<?= e($email) ?>">
    </div>
    <div class="form-group">
      <label>Số điện thoại</label>
      <input type="text" name="phone" value="<?= e($phone) ?>">
    </div>
    <div class="form-group">
      <label>Mật khẩu</label>
      <input type="password" name="password">
    </div>
    <div class="form-group">
      <label>Nhập lại mật khẩu</label>
      <input type="password" name="confirm_password">
    </div>
    <div class="form-group">
      <label>Bạn là</label>
      <select name="role">
        <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Sinh viên (tìm phòng)</option>
        <option value="landlord" <?= $role === 'landlord' ? 'selected' : '' ?>>Chủ trọ (cho thuê phòng)</option>
      </select>
    </div>
    <button class="btn" type="submit">Đăng ký</button>
  </form>

  <p>Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
</div>

<?php include __DIR__ . '/../components/footer.php'; ?>