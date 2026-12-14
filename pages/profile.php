<?php
require_once __DIR__ . '/../config/auth.php';
require_login();

$user_id = current_user_id();
$errors  = [];
$success = '';

// Lấy thông tin mới nhất từ database
$stmt = mysqli_prepare($conn, 'SELECT id, full_name, email, phone, password, role, created_at FROM users WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$res  = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$user) {
    logout_user();
    header('Location: ' . BASE_URL . 'pages/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_info') {
            $full_name = trim($_POST['full_name'] ?? '');
            $phone     = trim($_POST['phone'] ?? '');

            if ($full_name === '') {
                $errors[] = 'Họ và tên không được để trống.';
            }
            if ($phone !== '' && !preg_match('/^[0-9+\s.-]{8,15}$/', $phone)) {
                $errors[] = 'Số điện thoại không hợp lệ.';
            }

            if (empty($errors)) {
                $upd = mysqli_prepare($conn, 'UPDATE users SET full_name = ?, phone = ? WHERE id = ?');
                mysqli_stmt_bind_param($upd, 'ssi', $full_name, $phone, $user_id);
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);

                $_SESSION['user']['full_name'] = $full_name;
                $user['full_name'] = $full_name;
                $user['phone']     = $phone;
                $success = 'Đã cập nhật thông tin cá nhân thành công.';
            }
        } elseif ($action === 'change_password') {
            $current_pw = $_POST['current_password'] ?? '';
            $new_pw     = $_POST['new_password'] ?? '';
            $confirm_pw = $_POST['confirm_password'] ?? '';

            if (!password_verify($current_pw, $user['password'])) {
                $errors[] = 'Mật khẩu hiện tại không chính xác.';
            }
            if (strlen($new_pw) < 6) {
                $errors[] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
            }
            if ($new_pw !== $confirm_pw) {
                $errors[] = 'Mật khẩu nhập lại không khớp.';
            }

            if (empty($errors)) {
                $hash = password_hash($new_pw, PASSWORD_DEFAULT);
                $upd  = mysqli_prepare($conn, 'UPDATE users SET password = ? WHERE id = ?');
                mysqli_stmt_bind_param($upd, 'si', $hash, $user_id);
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);

                $user['password'] = $hash;
                $success = 'Đã đổi mật khẩu thành công.';
            }
        }
    }
}

$page_title = 'Hồ sơ cá nhân — PhòngTrọ';
$page_css   = ['home.css'];

include __DIR__ . '/../components/header.php';
?>

<div class="section-header">
  <div>
    <h2>Hồ sơ cá nhân</h2>
    <p class="section-sub">Quản lý thông tin liên hệ và bảo mật tài khoản của bạn</p>
  </div>
  <?php if ($user['role'] === 'landlord'): ?>
    <a class="btn btn-outline" href="<?= BASE_URL ?>landlord/index.php">Vào kênh chủ trọ</a>
  <?php else: ?>
    <a class="btn btn-outline" href="<?= BASE_URL ?>pages/home.php#rooms">Tìm phòng trọ</a>
  <?php endif; ?>
</div>

<?php if ($success !== ''): ?>
  <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php foreach ($errors as $error): ?>
  <div class="alert alert-error"><?= e($error) ?></div>
<?php endforeach; ?>

<div class="profile-layout">
  <aside class="profile-summary-card">
    <div class="profile-avatar-lg"><?= e(first_initial($user['full_name'])) ?></div>
    <h2><?= e($user['full_name']) ?></h2>
    <span class="badge <?= $user['role'] === 'landlord' ? 'badge-orange' : 'badge-blue' ?>">
      <?= match ($user['role']) { 'landlord' => 'Chủ trọ', 'admin' => 'Quản trị viên', default => 'Sinh viên' } ?>
    </span>

    <div class="profile-meta-list">
      <div class="profile-meta-item">
        <span>Email</span>
        <strong><?= e($user['email']) ?></strong>
      </div>
      <div class="profile-meta-item">
        <span>Số điện thoại</span>
        <strong><?= !empty($user['phone']) ? e($user['phone']) : 'Chưa cập nhật' ?></strong>
      </div>
      <div class="profile-meta-item">
        <span>Tham gia</span>
        <strong><?= e(date('d/m/Y', strtotime($user['created_at']))) ?></strong>
      </div>
    </div>
  </aside>

  <div class="profile-panels">
    <section class="profile-panel">
      <h3>Thông tin cá nhân</h3>
      <p class="profile-panel-sub">Số điện thoại sẽ hiển thị trên các tin đăng phòng nếu bạn là chủ trọ.</p>

      <form method="post" action="profile.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="update_info">

        <div class="form-row">
          <div class="form-group">
            <label for="full_name">Họ và tên <span class="label-required">*</span></label>
            <input id="full_name" type="text" name="full_name" required value="<?= e($user['full_name']) ?>">
          </div>
          <div class="form-group">
            <label for="phone">Số điện thoại</label>
            <input id="phone" type="text" name="phone" placeholder="0901234567" value="<?= e($user['phone'] ?? '') ?>">
          </div>
        </div>

        <div class="form-group">
          <label for="email_ro">Email đăng nhập</label>
          <input id="email_ro" type="email" value="<?= e($user['email']) ?>" disabled>
        </div>

        <button class="btn" type="submit">Lưu thay đổi</button>
      </form>
    </section>

    <section class="profile-panel">
      <h3>Đổi mật khẩu</h3>
      <p class="profile-panel-sub">Sử dụng mật khẩu tối thiểu 6 ký tự để bảo vệ tài khoản.</p>

      <form method="post" action="profile.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="change_password">

        <div class="form-group">
          <label for="current_password">Mật khẩu hiện tại</label>
          <input id="current_password" type="password" name="current_password" required placeholder="Nhập mật khẩu hiện tại">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="new_password">Mật khẩu mới</label>
            <input id="new_password" type="password" name="new_password" required minlength="6" placeholder="Tối thiểu 6 ký tự">
          </div>
          <div class="form-group">
            <label for="confirm_password">Nhập lại mật khẩu mới</label>
            <input id="confirm_password" type="password" name="confirm_password" required minlength="6" placeholder="Nhập lại mật khẩu mới">
          </div>
        </div>

        <button class="btn btn-outline" type="submit">Cập nhật mật khẩu</button>
      </form>
    </section>
  </div>
</div>

<?php include __DIR__ . '/../components/footer.php'; ?>
