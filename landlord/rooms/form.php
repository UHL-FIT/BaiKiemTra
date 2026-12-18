<?php
require_once __DIR__ . '/../../config/requests.php';
require_once __DIR__ . '/../_helpers.php';
require_role('landlord');

$landlord_id = (int)current_user_id();
$room_id = $room_id ?? 0;
$room = null;
$photos = [];
if ($room_id) {
    $stmt = $conn->prepare('SELECT * FROM rooms WHERE id = ? AND owner_id = ? AND deleted_at IS NULL');
    $stmt->execute([$room_id, $landlord_id]);
    $room = $stmt->get_result()->fetch_assoc();
    if (!$room) {
        set_flash('error', 'Không tìm thấy phòng thuộc tài khoản của bạn.');
        header('Location: list.php');
        exit;
    }
    $photos = room_photos($conn, $room);
}
$captions = $room_id ? photo_captions($conn, $room_id) : [];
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
    if (!filter_var($fields['price'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>100000,'max_range'=>2147483647]])) {
        $errors[] = 'Giá thuê từ 100.000 đến 2.147.483.647 đồng, nhập số nguyên.';
    }
    if (!preg_match('/^\d{1,7}(\.\d)?$/D', $fields['area']) || (float)$fields['area'] <= 0) {
        $errors[] = 'Nhập diện tích dương, tối đa một chữ số thập phân.';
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
    $byImage = [];
    foreach ($kept as $id => $image) {
        $byImage[$image] = trim((string)($_POST['caption'][$id] ?? $captions[$image] ?? ''));
    }
    $newLabels = [];
    foreach ((array)($_POST['new_caption'] ?? []) as $pos => $label) {
        if (!is_string($label)) {
            $errors[] = 'Chú thích ảnh không hợp lệ.';
            break;
        }
        $newLabels[$pos] = trim($label);
    }
    foreach (array_merge($byImage, $newLabels) as $label) {
        if (mb_strlen($label) > 80) {
            $errors[] = 'Chú thích ảnh tối đa 80 ký tự.';
            break;
        }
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
                if (!$locked || (int)$locked['owner_id'] !== $landlord_id || room_photos($conn, $locked) !== $photos
                    || photo_captions($conn, $room_id) !== $captions) {
                    throw new DomainException('Ảnh phòng vừa thay đổi. Vui lòng tải lại trang.');
                }
            }
            foreach ($files as $pos => $file) {
                [$path, $error] = handle_room_image_upload($file);
                if ($error !== '') {
                    throw new DomainException($error);
                }
                $uploaded[] = $path;
                $byImage[$path] = $newLabels[$pos] ?? '';
            }
            $all = array_merge(array_values($kept), $uploaded);
            $cover = array_shift($all);
            $values = [$fields['room_code'], $fields['address'], $fields['price'],
                $fields['area'] !== '' ? $fields['area'] : null, $capacity, $fields['description'], $cover, $fields['status']];
            if ($room_id) {
                $stmt = $conn->prepare('UPDATE rooms SET room_code=?, address=?, price=?, area=?, max_people=?, description=?, image=?, status=? WHERE id=? AND owner_id=?');
                $stmt->execute([...$values, $room_id, $landlord_id]);
                if ($fields['status'] === 'rented') close_waiting($conn, $room_id);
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
            $conn->prepare('DELETE FROM photo_captions WHERE room_id=?')->execute([$room_id]);
            $saveCaption = $conn->prepare('INSERT INTO photo_captions (room_id,image,caption) VALUES (?,?,?)');
            foreach ($byImage as $image => $label) {
                if ($label !== '') $saveCaption->execute([$room_id, $image, $label]);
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
include __DIR__ . '/../../components/header.php';
?>
<div class="landlord-shell">
  <main class="landlord-main">
    <div class="page-topbar">
      <div>
        <h1><?= e($title) ?></h1>
        <p>Khi chuyển sang Đã thuê, các yêu cầu đang chờ của phòng sẽ bị từ chối.</p>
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
          <label for="area">Diện tích (m²) *</label>
          <input id="area" type="number" name="area" required min="0.1" step="0.1" placeholder="VD: 22" value="<?= e($fields['area']) ?>">
        </div>
        <div class="form-group">
          <label for="max_people">Số người ở tối đa *</label>
          <input id="max_people" type="number" name="max_people" min="1" max="20" required value="<?= e($fields['max_people']) ?>">
        </div>
      </div>
      <div class="form-group">
        <label for="price">Giá thuê cả phòng mỗi tháng (đ) *</label>
        <input id="price" type="number" name="price" required min="100000" max="<?= 2147483647 ?>" step="1" placeholder="VD: 2500000" value="<?= e($fields['price']) ?>">

      </div>
      <div class="form-group">
        <label for="description">Mô tả phòng trọ *</label>
        <textarea id="description" name="description" rows="5" required maxlength="4000" placeholder="Mô tả nội thất, ánh sáng, khu bếp, giá điện nước, chỗ để xe và quy định giờ giấc…"><?= e($fields['description']) ?></textarea>
      </div>
      <h2><?= icon('camera') ?> Hình ảnh phòng trọ</h2>
      <p class="form-hint">Từ 1 đến 6 ảnh JPG, PNG, WebP hoặc GIF, tối đa 5 MB mỗi ảnh. Ảnh đầu tiên là ảnh bìa. Đánh dấu ảnh muốn bỏ rồi lưu để áp dụng.</p>
      <div class="photo-editor" id="oldPhotos">
        <?php foreach ($photos as $id => $image): ?>
          <div><img src="<?= e(room_image_url($image)) ?>" alt="Ảnh phòng đã đăng">
            <input type="text" maxlength="80" aria-label="Chú thích ảnh" placeholder="Chú thích ảnh" name="caption[<?= (int)$id ?>]" value="<?= e($byImage[$image] ?? $captions[$image] ?? '') ?>">
            <label><input type="checkbox" name="remove[]" value="<?= $id ?>"> Bỏ ảnh <?= $id === 0 ? 'bìa' : '' ?></label>
          </div>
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
