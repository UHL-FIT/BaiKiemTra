<?php
/**
 * Xử lý tải lên ảnh phòng trọ an toàn.
 * Trả về [$relativePath, $errorMessage].
 */
function handle_room_image_upload(array $file, string $currentImage = ''): array {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [$currentImage, ''];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [$currentImage, 'Tải ảnh lên thất bại, vui lòng thử lại.'];
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return [$currentImage, 'Ảnh quá lớn (tối đa 5MB).'];
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = (string)finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }
    } elseif (function_exists('getimagesize')) {
        $info = @getimagesize($file['tmp_name']);
        $mime = $info['mime'] ?? '';
    }

    $info = @getimagesize($file['tmp_name']);
    if (!isset($allowed[$mime]) || !$info || $info['mime'] !== $mime) {
        return [$currentImage, 'Chỉ hỗ trợ ảnh định dạng JPG, PNG, WEBP hoặc GIF.'];
    }

    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'rooms';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
        return [$currentImage, 'Không thể tạo thư mục lưu ảnh.'];
    }

    $filename = 'room_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $destPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return [$currentImage, 'Không thể lưu file ảnh lên máy chủ.'];
    }

    return ['uploads/rooms/' . $filename, ''];
}

/**
 * Xóa file ảnh cục bộ nếu nằm trong uploads/rooms/.
 */
function delete_local_room_image(?string $imagePath): void {
    $imagePath = trim((string)($imagePath ?? ''));
    if ($imagePath === '' || preg_match('#^https?://#i', $imagePath)) {
        return;
    }
    $normalized = ltrim(str_replace('\\', '/', $imagePath), '/');
    if (!preg_match('~^uploads/rooms/room_[0-9]{8}_[0-9]{6}_[a-f0-9]{8}\.(jpg|png|webp|gif)$~D', $normalized)) {
        return;
    }
    $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function uploaded_room_photos(array $files): array {
    $photos = [];
    foreach ($files['error'] ?? [] as $i => $error) {
        if ($error !== UPLOAD_ERR_NO_FILE) {
            $photos[] = ['error' => $error, 'size' => $files['size'][$i], 'tmp_name' => $files['tmp_name'][$i]];
        }
    }
    return $photos;
}
