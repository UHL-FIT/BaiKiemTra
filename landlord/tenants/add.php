<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('landlord');

$landlord_id = current_user_id();
$errors      = [];

// Lấy danh sách phòng của chủ trọ
$myRooms = [];
$stmtR   = mysqli_prepare($conn, 'SELECT id, room_code, address, status FROM rooms WHERE owner_id = ? ORDER BY room_code ASC');
mysqli_stmt_bind_param($stmtR, 'i', $landlord_id);
mysqli_stmt_execute($stmtR);
$resR = mysqli_stmt_get_result($stmtR);
while ($r = mysqli_fetch_assoc($resR)) {
    $myRooms[] = $r;
}
mysqli_stmt_close($stmtR);

$full_name = '';
$phone     = '';
$email     = '';
$id_card   = '';
$room_id   = '';
$mark_rented = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    } else {
        $full_name   = trim($_POST['full_name'] ?? '');
        $phone       = trim($_POST['phone'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $id_card     = trim($_POST['id_card'] ?? '');
        $room_id     = trim($_POST['room_id'] ?? '');
        $mark_rented = isset($_POST['mark_room_rented']);

        if ($full_name === '') {
            $errors[] = 'Vui lòng nhập họ và tên người thuê.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+\s.-]{8,15}$/', $phone)) {
            $errors[] = 'Số điện thoại không hợp lệ.';
        }

        $roomIdDb = null;
        if ($room_id !== '') {
            if (!ctype_digit($room_id)) {
                $errors[] = 'Phòng được chọn không hợp lệ.';
            } else {
                $candidateId = (int)$room_id;
                $found = false;
                foreach ($myRooms as $mr) {
                    if ((int)$mr['id'] === $candidateId) {
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $errors[] = 'Bạn không sở hữu phòng đã chọn.';
                } else {
                    $roomIdDb = $candidateId;
                }
            }
        }

        if (empty($errors)) {
            $conn->begin_transaction();
            try {
                if ($roomIdDb !== null) {
                    check_tenant_room($conn, $roomIdDb, (int)$landlord_id);
                }
                $stmt = mysqli_prepare(
                    $conn,
                    'INSERT INTO tenants (landlord_id, room_id, full_name, phone, email, id_card)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                mysqli_stmt_bind_param(
                    $stmt,
                    'iissss',
                    $landlord_id,
                    $roomIdDb,
                    $full_name,
                    $phone,
                    $email,
                    $id_card
                );
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                if ($roomIdDb !== null && $mark_rented) {
                    $upd = mysqli_prepare($conn, "UPDATE rooms SET status = 'rented' WHERE id = ? AND owner_id = ?");
                    mysqli_stmt_bind_param($upd, 'ii', $roomIdDb, $landlord_id);
                    mysqli_stmt_execute($upd);
                    mysqli_stmt_close($upd);
                }

                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
                $errors[] = $e instanceof DomainException ? $e->getMessage() : 'Không thể lưu thông tin người thuê.';
            }
        }
        if (empty($errors)) {
            set_flash('success', 'Đã thêm người thuê ' . $full_name . ' thành công!');
            header('Location: list.php');
            exit;
        }
    }
}

$page_title = 'Thêm người thuê — PhòngTrọ';
$page_css   = ['landlord.css'];
$is_landlord_layout = true;

include __DIR__ . '/../../components/header.php';
?>

<div class="landlord-shell">
  <?php include __DIR__ . '/../../components/sidebar.php'; ?>

  <main class="landlord-main">
    <div class="page-topbar">
      <div>
        <h1>Thêm người thuê mới</h1>
        <p>Ghi nhận thông tin khách thuê và gán vào phòng tương ứng.</p>
      </div>
      <a class="btn btn-outline" href="list.php">← Quay lại danh sách</a>
    </div>

    <?php foreach ($errors as $error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form class="form-panel" method="post" action="add.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

      <div class="form-row">
        <div class="form-group">
          <label for="full_name">Họ và tên <span class="label-required">*</span></label>
          <input id="full_name" type="text" name="full_name" required placeholder="VD: Lê Minh Khoa" value="<?= e($full_name) ?>">
        </div>
        <div class="form-group">
          <label for="phone">Số điện thoại</label>
          <input id="phone" type="text" name="phone" placeholder="0903333333" value="<?= e($phone) ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="email">Email</label>
          <input id="email" type="email" name="email" placeholder="example@email.com" value="<?= e($email) ?>">
        </div>
        <div class="form-group">
          <label for="id_card">Số CCCD / CMND</label>
          <input id="id_card" type="text" name="id_card" maxlength="20" placeholder="VD: 001203012345" value="<?= e($id_card) ?>">
        </div>
      </div>

      <div class="form-group">
        <label for="room_id">Phòng đang thuê</label>
        <select id="room_id" name="room_id">
          <option value="">-- Chưa gán phòng --</option>
          <?php foreach ($myRooms as $r): ?>
            <option value="<?= (int)$r['id'] ?>" <?= $room_id === (string)$r['id'] ? 'selected' : '' ?>>
              Phòng <?= e($r['room_code']) ?> — <?= e($r['address']) ?> (<?= $r['status'] === 'available' ? 'Còn trống' : 'Đã thuê' ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (empty($myRooms)): ?>
          <span class="form-hint">Bạn chưa có phòng nào. Bạn vẫn có thể lưu người thuê và gán phòng sau.</span>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label style="display:inline-flex;align-items:center;gap:8px;font-weight:500;cursor:pointer;">
          <input type="checkbox" name="mark_room_rented" value="1" <?= $mark_rented ? 'checked' : '' ?> style="width:auto;">
          Tự động chuyển trạng thái phòng được chọn sang <strong>Đã thuê</strong>
        </label>
      </div>

      <div class="form-actions">
        <button class="btn btn-orange" type="submit">Lưu người thuê</button>
        <a class="btn btn-outline" href="list.php">Hủy</a>
      </div>
    </form>
  </main>
</div>

<?php include __DIR__ . '/../../components/footer.php'; ?>
