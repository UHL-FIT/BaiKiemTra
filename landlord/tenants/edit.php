<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('landlord');

$landlord_id = current_user_id();
$tenant_id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare($conn, 'SELECT * FROM tenants WHERE id = ? AND landlord_id = ?');
mysqli_stmt_bind_param($stmt, 'ii', $tenant_id, $landlord_id);
mysqli_stmt_execute($stmt);
$res    = mysqli_stmt_get_result($stmt);
$tenant = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$tenant) {
    set_flash('error', 'Không tìm thấy người thuê hoặc bạn không có quyền chỉnh sửa.');
    header('Location: list.php');
    exit;
}

$myRooms = [];
$stmtR   = mysqli_prepare($conn, 'SELECT id, room_code, address, status FROM rooms WHERE owner_id = ? ORDER BY room_code ASC');
mysqli_stmt_bind_param($stmtR, 'i', $landlord_id);
mysqli_stmt_execute($stmtR);
$resR = mysqli_stmt_get_result($stmtR);
while ($r = mysqli_fetch_assoc($resR)) {
    $myRooms[] = $r;
}
mysqli_stmt_close($stmtR);

$errors    = [];
$full_name = $tenant['full_name'];
$phone     = $tenant['phone'] ?? '';
$email     = $tenant['email'] ?? '';
$id_card   = $tenant['id_card'] ?? '';
$room_id   = $tenant['room_id'] !== null ? (string)$tenant['room_id'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    } else {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $id_card   = trim($_POST['id_card'] ?? '');
        $room_id   = trim($_POST['room_id'] ?? '');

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
                if ($roomIdDb !== null && $roomIdDb !== (int)$tenant['room_id']) {
                    check_tenant_room($conn, $roomIdDb, (int)$landlord_id);
                }
                $upd = mysqli_prepare(
                    $conn,
                    'UPDATE tenants
                     SET room_id = ?, full_name = ?, phone = ?, email = ?, id_card = ?
                     WHERE id = ? AND landlord_id = ?'
                );
                mysqli_stmt_bind_param(
                    $upd,
                    'issssii',
                    $roomIdDb,
                    $full_name,
                    $phone,
                    $email,
                    $id_card,
                    $tenant_id,
                    $landlord_id
                );
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);

                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
                $errors[] = $e instanceof DomainException ? $e->getMessage() : 'Không thể lưu thông tin người thuê.';
            }
        }
        if (empty($errors)) {
            set_flash('success', 'Đã cập nhật thông tin người thuê ' . $full_name . '.');
            header('Location: list.php');
            exit;
        }
    }
}

$page_title = 'Chỉnh sửa người thuê — PhòngTrọ';
$page_css   = ['landlord.css'];
$is_landlord_layout = true;

include __DIR__ . '/../../components/header.php';
?>

<div class="landlord-shell">
  <?php include __DIR__ . '/../../components/sidebar.php'; ?>

  <main class="landlord-main">
    <div class="page-topbar">
      <div>
        <h1>Chỉnh sửa: <?= e($tenant['full_name']) ?></h1>
        <p>Cập nhật thông tin liên hệ, CCCD hoặc chuyển phòng cho người thuê.</p>
      </div>
      <a class="btn btn-outline" href="list.php">← Danh sách người thuê</a>
    </div>

    <?php foreach ($errors as $error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form class="form-panel" method="post" action="edit.php?id=<?= (int)$tenant_id ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

      <div class="form-row">
        <div class="form-group">
          <label for="full_name">Họ và tên <span class="label-required">*</span></label>
          <input id="full_name" type="text" name="full_name" required value="<?= e($full_name) ?>">
        </div>
        <div class="form-group">
          <label for="phone">Số điện thoại</label>
          <input id="phone" type="text" name="phone" value="<?= e($phone) ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="email">Email</label>
          <input id="email" type="email" name="email" value="<?= e($email) ?>">
        </div>
        <div class="form-group">
          <label for="id_card">Số CCCD / CMND</label>
          <input id="id_card" type="text" name="id_card" maxlength="20" value="<?= e($id_card) ?>">
        </div>
      </div>

      <div class="form-group">
        <label for="room_id">Phòng đang thuê</label>
        <select id="room_id" name="room_id">
          <option value="">-- Chưa gán phòng --</option>
          <?php foreach ($myRooms as $r): ?>
            <option value="<?= (int)$r['id'] ?>" <?= $room_id === (string)$r['id'] ? 'selected' : '' ?>>
              Phòng <?= e($r['room_code']) ?> — <?= e($r['address']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-actions">
        <button class="btn" type="submit">Lưu cập nhật</button>
        <a class="btn btn-outline" href="list.php">Hủy</a>
      </div>
    </form>
  </main>
</div>

<?php include __DIR__ . '/../../components/footer.php'; ?>
