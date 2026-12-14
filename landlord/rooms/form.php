<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../_helpers.php';
require_role('landlord');

$landlord_id = (int)current_user_id();
$room_id = $room_id ?? 0;
$room = null;
$photos = [];
if ($room_id) {
    $stmt = $conn->prepare('SELECT * FROM rooms WHERE id = ? AND owner_id = ?');
    $stmt->execute([$room_id, $landlord_id]);
    $room = $stmt->get_result()->fetch_assoc();
    if (!$room) {
        set_flash('error', 'Không tìm thấy phòng thuộc tài khoản của bạn.');
        header('Location: list.php');
        exit;
    }
    $photos = room_photos($conn, $room);
}
$fields = [
    'room_code' => '', 'address' => '', 'price' => '', 'area' => '',
    'max_people' => '2', 'status' => 'available', 'description' => '',
];
$errors = [];
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
foreach ($fields as $key => $default) {
    $value = $post ? ($_POST[$key] ?? '') : ($room[$key] ?? $default);
    $fields[$key] = is_scalar($value) ? trim((string)$value) : '';
}

if ($post) {
    if (!verify_csrf()) {
        $errors[] = 'Phiên đã hết hạn, vui lòng tải lại trang.';
    }
    if ($fields['room_code'] === '' || mb_strlen($fields['room_code']) > 50 ||
        $fields['address'] === '' || mb_strlen($fields['address']) > 255) {
        $errors[] = 'Hãy nhập mã phòng và địa chỉ hợp lệ.';
    }
    if (!filter_var($fields['price'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>100000,'max_range'=>intdiv(2147483647, RENT_PAYMENT_MONTHS)]])) {
        $errors[] = 'Giá thuê phải là số nguyên từ 100.000đ và trong giới hạn thanh toán.';
    }
    if ($fields['area'] !== '' && (!is_numeric($fields['area']) || (float)$fields['area'] <= 0)) {
        $errors[] = 'Diện tích phải lớn hơn 0.';
    }
    $capacity = filter_var($fields['max_people'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>20]]);
    if (!$capacity) {
        $errors[] = 'Sức chứa phải là số nguyên từ 1 đến 20 người.';
    }
    if ($fields['description'] === '' || mb_strlen($fields['description']) > 4000) {
        $errors[] = 'Hãy nhập mô tả chi tiết phòng trọ, tối đa 4.000 ký tự.';
    }
    if (!in_array($fields['status'], ['available','rented'], true)) {
        $errors[] = 'Trạng thái không hợp lệ.';
    }

    $remove = array_filter((array)($_POST['remove'] ?? []), 'is_numeric');
    $kept = array_diff_key($photos, array_flip($remove));
    $deleted = array_diff_key($photos, $kept);
    $files = uploaded_room_photos($_FILES['photos'] ?? []);
    if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        array_unshift($files, $_FILES['image']);
    }
    $total = count($kept) + count($files);
    if ($total < 1 || $total > 6) {
        $errors[] = 'Mỗi phòng cần từ 1 đến 6 ảnh. Hãy kiểm tra ảnh đang giữ và ảnh mới.';
    }

    if (!$errors) {
        $uploaded = [];
        $conn->begin_transaction();
        try {
            if ($room_id) {
                $locked = lock_room($conn, $room_id);
                if (!$locked || (int)$locked['owner_id'] !== $landlord_id || room_photos($conn, $locked) !== $photos) {
                    throw new DomainException('Ảnh phòng vừa thay đổi. Vui lòng tải lại trang.');
                }
                if ($locked['tenant_count'] > $capacity || ($locked['tenant_count'] === $capacity && $fields['status'] === 'available')) {
                    throw new DomainException('Phòng đang có ' . $locked['tenant_count'] . ' người. Hãy kiểm tra sức chứa và trạng thái.');
                }
            }
            foreach ($files as $file) {
                [$path, $error] = handle_room_image_upload($file);
                if ($error !== '') {
                    throw new DomainException($error);
                }
                $uploaded[] = $path;
            }
            $all = array_merge(array_values($kept), $uploaded);
            $cover = array_shift($all);
            $values = [$fields['room_code'], $fields['address'], $fields['price'],
                $fields['area'] !== '' ? $fields['area'] : null, $capacity, $fields['description'], $cover, $fields['status']];
            if ($room_id) {
                $stmt = $conn->prepare('UPDATE rooms SET room_code=?, address=?, price=?, area=?, max_people=?, description=?, image=?, status=? WHERE id=? AND owner_id=?');
                $stmt->execute([...$values, $room_id, $landlord_id]);
                $conn->prepare('DELETE FROM room_photos WHERE room_id = ?')->execute([$room_id]);
            } else {
                $stmt = $conn->prepare('INSERT INTO rooms (room_code,address,price,area,max_people,description,image,status,owner_id) VALUES (?,?,?,?,?,?,?,?,?)');
                $stmt->execute([...$values, $landlord_id]);
                $room_id = $conn->insert_id;
            }
            $stmt = $conn->prepare('INSERT INTO room_photos (room_id,image) VALUES (?,?)');
            foreach ($all as $image) {
                $stmt->execute([$room_id, $image]);
            }
            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            foreach ($uploaded as $image) {
                delete_local_room_image($image);
            }
            $errors[] = $e instanceof DomainException ? $e->getMessage() : 'Không lưu được thông tin phòng. Vui lòng thử lại.';
        }
        if (!$errors) {
            foreach ($deleted as $image) {
                delete_local_room_image($image);
            }
            set_flash('success', 'Đã lưu phòng ' . $fields['room_code'] . ' với ' . $total . ' ảnh.');
            header('Location: list.php');
            exit;
        }
    }
}

$title = $room ? 'Chỉnh sửa phòng ' . $room['room_code'] : 'Đăng phòng trọ mới';
$page_title = $title . ' — PhòngTrọ';
$page_css = ['landlord.css'];
$is_landlord_layout = true;
include __DIR__ . '/../../components/header.php';
?>
<div class="landlord-shell">
  <?php include __DIR__ . '/../../components/sidebar.php'; ?>
  <main class="landlord-main">
    <div class="page-topbar">
      <div>
        <h1><?= e($title) ?></h1>
        <p>Cập nhật thông tin, sức chứa và hình ảnh để người thuê dễ lựa chọn.</p>
      </div>
      <div class="topbar-actions">
        <?php if ($room): ?><a class="btn btn-outline" href="<?= BASE_URL ?>pages/room_detail.php?id=<?= $room_id ?>">Xem tin</a><?php endif; ?>
        <a class="btn btn-outline" href="list.php">Danh sách phòng</a>
      </div>
    </div>
    <?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?>
    <form class="form-panel room-editor" method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <h2><?= icon('home') ?> Thông tin phòng</h2>
      <div class="form-row">
        <div class="form-group">
          <label for="room_code">Mã phòng *</label>
          <input id="room_code" name="room_code" maxlength="50" required placeholder="VD: P101" value="<?= e($fields['room_code']) ?>">
        </div>
        <div class="form-group">
          <label for="status">Trạng thái phòng</label>
          <select id="status" name="status">
            <option value="available">Còn trống</option>
            <option value="rented" <?= $fields['status'] === 'rented' ? 'selected' : '' ?>>Đã thuê</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label for="address">Địa chỉ *</label>
        <input id="address" name="address" maxlength="255" required placeholder="Số nhà, tên đường, quận/huyện, thành phố" value="<?= e($fields['address']) ?>">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label for="area">Diện tích (m²)</label>
          <input id="area" type="number" name="area" min="0.1" step="0.1" placeholder="VD: 22" value="<?= e($fields['area']) ?>">
        </div>
        <div class="form-group">
          <label for="max_people">Số người ở tối đa *</label>
          <input id="max_people" type="number" name="max_people" min="1" max="20" required value="<?= e($fields['max_people']) ?>">
        </div>
      </div>
      <div class="form-group">
        <label for="price">Giá thuê cả phòng mỗi tháng (đ) *</label>
        <input id="price" type="number" name="price" required min="100000" max="<?= intdiv(2147483647, RENT_PAYMENT_MONTHS) ?>" step="1" placeholder="VD: 2500000" value="<?= e($fields['price']) ?>">
        <span class="form-hint" id="feeHint" data-rate="<?= PLATFORM_FEE_RATE ?>" data-months="<?= RENT_PAYMENT_MONTHS ?>"></span>
      </div>
      <div class="form-group">
        <label for="description">Mô tả phòng trọ *</label>
        <textarea id="description" name="description" rows="5" required maxlength="4000" placeholder="Mô tả nội thất, ánh sáng, khu bếp, giá điện nước, chỗ để xe và quy định giờ giấc…"><?= e($fields['description']) ?></textarea>
      </div>
      <h2><?= icon('camera') ?> Hình ảnh phòng trọ</h2>
      <p class="form-hint">Từ 1 đến 6 ảnh JPG, PNG, WebP hoặc GIF, tối đa 5 MB mỗi ảnh. Ảnh đầu tiên là ảnh bìa. Đánh dấu ảnh muốn bỏ rồi lưu để áp dụng.</p>
      <div class="photo-editor" id="oldPhotos">
        <?php foreach ($photos as $id => $image): ?>
          <label><img src="<?= e(room_image_url($image)) ?>" alt="Ảnh phòng đã đăng">
            <span><input type="checkbox" name="remove[]" value="<?= $id ?>"> Bỏ ảnh <?= $id === 0 ? 'bìa' : '' ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <label class="photo-upload">
        <?= icon('plus') ?> Chọn ảnh từ thiết bị
        <input type="file" id="room_image" name="photos[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple <?= !$photos ? 'required' : '' ?>>
      </label>
      <span class="form-hint" id="photoHint" role="status"></span>
      <div class="photo-editor" id="newPhotos"></div>
      <div class="form-actions">
        <button class="btn" type="submit"><?= $room ? 'Lưu cập nhật' : 'Đăng phòng' ?></button>
        <a class="btn btn-outline" href="list.php">Hủy</a>
      </div>
    </form>
  </main>
</div>
<script src="<?= BASE_URL ?>js/room-editor.js" defer></script>
<?php include __DIR__ . '/../../components/footer.php'; ?>
