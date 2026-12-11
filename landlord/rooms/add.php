<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../_helpers.php';
require_role('landlord');

$landlord_id = current_user_id();
$errors      = [];

$room_code   = '';
$address     = '';
$price       = '';
$area        = '';
$max_people  = '2';
$status      = 'available';
$description = '';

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

        if ($room_code === '') {
            $errors[] = 'Vui lòng nhập mã phòng (VD: P101).';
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

        $imagePath = '';
        if (empty($errors) && isset($_FILES['image'])) {
            [$imagePath, $imgErr] = handle_room_image_upload($_FILES['image']);
            if ($imgErr !== '') {
                $errors[] = $imgErr;
            }
        }

        if (empty($errors)) {
            $priceInt  = (int)$price;
            $areaVal   = $area !== '' ? (float)$area : null;
            $maxVal    = $max_people !== '' ? (int)$max_people : null;
            $imgDb     = $imagePath !== '' ? $imagePath : null;

            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO rooms (owner_id, room_code, address, price, area, max_people, description, image, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param(
                $stmt,
                'issidisss',
                $landlord_id,
                $room_code,
                $address,
                $priceInt,
                $areaVal,
                $maxVal,
                $description,
                $imgDb,
                $status
            );
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            set_flash('success', 'Đã thêm phòng ' . $room_code . ' thành công!');
            header('Location: list.php');
            exit;
        }
    }
}

$page_title = 'Đăng phòng mới — PhòngTrọ';
$page_css   = ['landlord.css'];
$is_landlord_layout = true;

include __DIR__ . '/../../components/header.php';
?>

<div class="landlord-shell">
  <?php include __DIR__ . '/../../components/sidebar.php'; ?>

  <main class="landlord-main">
    <div class="page-topbar">
      <div>
        <h1>Đăng phòng trọ mới</h1>
        <p>Điền đầy đủ thông tin để sinh viên dễ dàng tìm kiếm và liên hệ.</p>
      </div>
      <a class="btn btn-outline" href="list.php">← Quay lại danh sách</a>
    </div>

    <?php foreach ($errors as $error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form class="form-panel" method="post" action="add.php" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

      <div class="form-row">
        <div class="form-group">
          <label for="room_code">Mã phòng <span class="label-required">*</span></label>
          <input id="room_code" type="text" name="room_code" required placeholder="VD: P101, P202..." value="<?= e($room_code) ?>">
        </div>
        <div class="form-group">
          <label for="price">Giá thuê mỗi tháng (VNĐ) <span class="label-required">*</span></label>
          <input id="price" type="number" name="price" required min="100000" step="50000" placeholder="VD: 2500000" value="<?= e($price) ?>">
          <span class="form-hint" id="feeHint">Phí nền tảng <?= e(payment_fee_percent()) ?> được trừ khi khách thuê thành công qua web.</span>
        </div>
      </div>
      <script>
      (function () {
        var input = document.getElementById('price');
        var hint = document.getElementById('feeHint');
        var rate = <?= json_encode(PLATFORM_FEE_RATE) ?>, months = <?= (int)RENT_PAYMENT_MONTHS ?>;
        function fmt(n) { return Math.round(n).toLocaleString('vi-VN') + 'đ'; }
        function update() {
          var p = parseInt(input.value, 10);
          if (!p || p <= 0) { hint.textContent = 'Phí nền tảng ' + (rate * 100) + '% được trừ khi khách thuê thành công qua web.'; return; }
          var total = p * months, fee = Math.round(total * rate);
          hint.textContent = 'Khách trả trước ' + fmt(total) + ' (cọc + tháng đầu) → phí nền tảng ' + (rate * 100) + '% = ' + fmt(fee) + ' → bạn nhận ' + fmt(total - fee) + '.';
        }
        input.addEventListener('input', update);
        update();
      })();
      </script>

      <div class="form-group">
        <label for="address">Địa chỉ phòng trọ <span class="label-required">*</span></label>
        <input id="address" type="text" name="address" required placeholder="Số nhà, tên đường, quận/huyện, thành phố" value="<?= e($address) ?>">
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="area">Diện tích (m²)</label>
          <input id="area" type="number" name="area" min="1" step="0.5" placeholder="VD: 22" value="<?= e($area) ?>">
        </div>
        <div class="form-group">
          <label for="max_people">Số người ở tối đa</label>
          <input id="max_people" type="number" name="max_people" min="1" max="20" placeholder="VD: 2" value="<?= e($max_people) ?>">
        </div>
      </div>

      <div class="form-group">
        <label for="status">Trạng thái phòng</label>
        <select id="status" name="status">
          <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Còn trống (hiển thị nổi bật để cho thuê)</option>
          <option value="rented" <?= $status === 'rented' ? 'selected' : '' ?>>Đã thuê</option>
        </select>
      </div>

      <div class="form-group">
        <label for="description">Mô tả chi tiết &amp; tiện ích</label>
        <textarea id="description" name="description" placeholder="VD: Phòng có điều hòa, nóng lạnh, ban công thoáng mát, giờ giấc tự do, gần ĐH Bách Khoa..."><?= e($description) ?></textarea>
      </div>

      <div class="form-group">
        <label for="room_image">Ảnh phòng trọ (tùy chọn)</label>
        <div class="upload-box">
          <img id="imagePreview" class="upload-preview" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='110' height='80'%3E%3Crect width='100%25' height='100%25' fill='%23e2e8f0'/%3E%3Ctext x='50%25' y='52%25' dominant-baseline='middle' text-anchor='middle' font-family='sans-serif' font-size='12' fill='%2364748b'%3ECh%C6%B0a%20c%C3%B3%20%E1%BA%A3nh%3C/text%3E%3C/svg%3E" alt="Xem trước ảnh phòng">
          <div>
            <input id="room_image" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
            <span class="form-hint">Hỗ trợ JPG, PNG, WEBP, GIF (tối đa 5MB).</span>
          </div>
        </div>
      </div>

      <div class="form-actions">
        <button class="btn btn-orange" type="submit">Đăng phòng ngay</button>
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
