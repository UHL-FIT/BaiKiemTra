<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../_helpers.php';
require_role('landlord');

$landlord_id = current_user_id();
$room_id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare($conn, 'SELECT * FROM rooms WHERE id = ? AND owner_id = ?');
mysqli_stmt_bind_param($stmt, 'ii', $room_id, $landlord_id);
mysqli_stmt_execute($stmt);
$res  = mysqli_stmt_get_result($stmt);
$room = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$room) {
    set_flash('error', 'Không tìm thấy phòng hoặc bạn không có quyền chỉnh sửa.');
    header('Location: list.php');
    exit;
}

$errors      = [];
$room_code   = $room['room_code'];
$address     = $room['address'];
$price       = (string)$room['price'];
$area        = $room['area'] !== null ? (string)$room['area'] : '';
$max_people  = $room['max_people'] !== null ? (string)$room['max_people'] : '';
$status      = $room['status'];
$description = $room['description'] ?? '';
$currentImg  = $room['image'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    } else {
        $room_code   = trim($_POST['room_code'] ?? '');
        $address     = trim($_POST['address'] ?? '');
        $price       = trim($_POST['price'] ?? '');
        $area        = trim($_POST['area'] ?? '');
        $max_people  = trim($_POST['max_people'] ?? '');
        $status      = $_POST['status'] ?? 'available';
        $description = trim($_POST['description'] ?? '');
        $removeImage = isset($_POST['remove_image']);

        if ($room_code === '') {
            $errors[] = 'Vui lòng nhập mã phòng.';
        }
        if ($address === '') {
            $errors[] = 'Vui lòng nhập địa chỉ phòng trọ.';
        }
        if ($price === '' || !is_numeric($price) || (int)$price <= 0) {
            $errors[] = 'Giá thuê phải là số lớn hơn 0.';
        }
        if ($area !== '' && (!is_numeric($area) || (float)$area <= 0)) {
            $errors[] = 'Diện tích phải lớn hơn 0.';
        }
        if ($max_people !== '' && (!is_numeric($max_people) || (int)$max_people < 1)) {
            $errors[] = 'Số người tối đa phải từ 1 trở lên.';
        }
        if (!in_array($status, ['available', 'rented'], true)) {
            $status = 'available';
        }

        // Chặn chuyển sang 'Còn trống' nếu số người thuê hiện tại đã đạt mức tối đa
        if (empty($errors) && $status === 'available' && $max_people !== '' && (int)$max_people > 0) {
            $stmtTC = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM tenants WHERE room_id = ?');
            mysqli_stmt_bind_param($stmtTC, 'i', $room_id);
            mysqli_stmt_execute($stmtTC);
            $resTC = mysqli_stmt_get_result($stmtTC);
            $rowTC = mysqli_fetch_assoc($resTC);
            mysqli_stmt_close($stmtTC);

            $curTC = (int)($rowTC['cnt'] ?? 0);
            if ($curTC >= (int)$max_people) {
                $errors[] = 'Phòng đang có ' . $curTC . '/' . (int)$max_people . ' người thuê (đã đủ chỗ), không thể đặt trạng thái Còn trống.';
            }
        }

        $newImage = $currentImg;
        if (empty($errors)) {
            if ($removeImage && (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE)) {
                delete_local_room_image($currentImg);
                $newImage = '';
            } elseif (isset($_FILES['image'])) {
                [$newImage, $imgErr] = handle_room_image_upload($_FILES['image'], $currentImg);
                if ($imgErr !== '') {
                    $errors[] = $imgErr;
                }
            }
        }

        if (empty($errors)) {
            $priceInt = (int)$price;
            $areaVal  = $area !== '' ? (float)$area : null;
            $maxVal   = $max_people !== '' ? (int)$max_people : null;
            $imgDb    = $newImage !== '' ? $newImage : null;

            $upd = mysqli_prepare(
                $conn,
                'UPDATE rooms
                 SET room_code = ?, address = ?, price = ?, area = ?, max_people = ?, description = ?, image = ?, status = ?
                 WHERE id = ? AND owner_id = ?'
            );
            mysqli_stmt_bind_param(
                $upd,
                'ssidisssii',
                $room_code,
                $address,
                $priceInt,
                $areaVal,
                $maxVal,
                $description,
                $imgDb,
                $status,
                $room_id,
                $landlord_id
            );
            mysqli_stmt_execute($upd);
            mysqli_stmt_close($upd);

            set_flash('success', 'Đã cập nhật thông tin phòng ' . $room_code . '.');
            header('Location: list.php');
            exit;
        }
    }
}

$previewUrl = room_image_url($currentImg);
$page_title = 'Chỉnh sửa phòng ' . $room['room_code'] . ' — PhòngTrọ';
$page_css   = ['landlord.css'];
$is_landlord_layout = true;

include __DIR__ . '/../../components/header.php';
?>

<div class="landlord-shell">
  <?php include __DIR__ . '/../../components/sidebar.php'; ?>

  <main class="landlord-main">
    <div class="page-topbar">
      <div>
        <h1>Chỉnh sửa phòng <?= e($room['room_code']) ?></h1>
        <p>Cập nhật giá thuê, trạng thái phòng hoặc hình ảnh mới nhất.</p>
      </div>
      <div class="topbar-actions">
        <a class="btn btn-outline" href="<?= BASE_URL ?>pages/room_detail.php?id=<?= (int)$room_id ?>">Xem trang chi tiết</a>
        <a class="btn btn-outline" href="list.php">← Danh sách phòng</a>
      </div>
    </div>

    <?php foreach ($errors as $error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form class="form-panel" method="post" action="edit.php?id=<?= (int)$room_id ?>" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

      <div class="form-row">
        <div class="form-group">
          <label for="room_code">Mã phòng <span class="label-required">*</span></label>
          <input id="room_code" type="text" name="room_code" required value="<?= e($room_code) ?>">
        </div>
        <div class="form-group">
          <label for="price">Giá thuê mỗi tháng (VNĐ) <span class="label-required">*</span></label>
          <input id="price" type="number" name="price" required min="100000" step="50000" value="<?= e($price) ?>">
        </div>
      </div>

      <div class="form-group">
        <label for="address">Địa chỉ phòng trọ <span class="label-required">*</span></label>
        <input id="address" type="text" name="address" required value="<?= e($address) ?>">
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="area">Diện tích (m²)</label>
          <input id="area" type="number" name="area" min="1" step="0.5" value="<?= e($area) ?>">
        </div>
        <div class="form-group">
          <label for="max_people">Số người ở tối đa</label>
          <input id="max_people" type="number" name="max_people" min="1" max="20" value="<?= e($max_people) ?>">
        </div>
      </div>

      <div class="form-group">
        <label for="status">Trạng thái phòng</label>
        <select id="status" name="status">
          <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Còn trống</option>
          <option value="rented" <?= $status === 'rented' ? 'selected' : '' ?>>Đã thuê</option>
        </select>
      </div>

      <div class="form-group">
        <label for="description">Mô tả chi tiết &amp; tiện ích</label>
        <textarea id="description" name="description"><?= e($description) ?></textarea>
      </div>

      <div class="form-group">
        <label for="room_image">Ảnh phòng trọ</label>
        <div class="upload-box">
          <img id="imagePreview" class="upload-preview" src="<?= $previewUrl !== '' ? e($previewUrl) : "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='110' height='80'%3E%3Crect width='100%25' height='100%25' fill='%23e2e8f0'/%3E%3Ctext x='50%25' y='52%25' dominant-baseline='middle' text-anchor='middle' font-family='sans-serif' font-size='12' fill='%2364748b'%3ECh%C6%B0a%20c%C3%B3%20%E1%BA%A3nh%3C/text%3E%3C/svg%3E" ?>" alt="Ảnh phòng">
          <div>
            <input id="room_image" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
            <span class="form-hint">Chọn ảnh mới để thay thế (JPG, PNG, WEBP, GIF, tối đa 5MB).</span>
            <?php if ($currentImg !== ''): ?>
              <label style="display:inline-flex;align-items:center;gap:6px;margin-top:8px;font-weight:500;">
                <input type="checkbox" name="remove_image" value="1" style="width:auto;">
                Xóa ảnh hiện tại
              </label>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="form-actions">
        <button class="btn" type="submit">Lưu cập nhật</button>
        <a class="btn btn-outline" href="list.php">Hủy</a>
      </div>
    </form>
  </main>
</div>

<script>
(function () {
  var input = document.getElementById('room_image');
  var preview = document.getElementById('imagePreview');
  if (!input || !preview) return;
  input.addEventListener('change', function () {
    var file = input.files && input.files[0];
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function (e) { preview.src = e.target.result; };
    reader.readAsDataURL(file);
  });
})();
</script>

<?php include __DIR__ . '/../../components/footer.php'; ?>
