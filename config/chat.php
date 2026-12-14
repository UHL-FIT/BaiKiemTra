<?php
/**
 * Các hàm dùng chung cho chat: hội thoại khách <-> chủ trọ và khách <-> nhân viên hỗ trợ.
 */

require_once __DIR__ . '/support.php';
const CHAT_BOT_FALLBACK = 'Mình chưa hiểu câu hỏi này. Bạn có thể hỏi về tìm phòng, ở ghép, tiền cọc, thanh toán hoặc gõ “gặp nhân viên” để được hỗ trợ trực tiếp.';
const CHAT_BOT_WELCOME = 'Chào bạn! Mình có thể hướng dẫn tìm phòng, ở ghép, đặt thuê và chia tiền. Nếu gặp sự cố, chọn “Báo lỗi thanh toán” hoặc “Yêu cầu hoàn tiền” để báo cho quản trị viên. Giao dịch chỉ là mô phỏng, bạn không chuyển tiền thật nhé.';

function chat_allowed_mimes(): array {
    return [
        'image/jpeg'      => ['image', 'jpg'],
        'image/png'       => ['image', 'png'],
        'image/webp'      => ['image', 'webp'],
        'image/gif'       => ['image', 'gif'],
        'video/mp4'       => ['video', 'mp4'],
        'video/webm'      => ['video', 'webm'],
        'video/quicktime' => ['video', 'mov'],
        'video/ogg'       => ['video', 'ogv'],
        'video/x-m4v'     => ['video', 'm4v'],
    ];
}

function chat_storage_dir(): string {
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'chat';
}

function format_bytes($bytes): string {
    $bytes = (float)$bytes;
    if ($bytes >= 1024 * 1024) {
        return rtrim(rtrim(number_format($bytes / 1024 / 1024, 1, '.', ''), '0'), '.') . ' MB';
    }
    if ($bytes >= 1024) {
        return rtrim(rtrim(number_format($bytes / 1024, 1, '.', ''), '0'), '.') . ' KB';
    }
    return (int)$bytes . ' B';
}

function chat_fetch_one(mysqli $conn, string $sql, string $types = '', array $params = []): ?array {
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/** Lấy (hoặc tạo) hội thoại trực tiếp giữa 2 người dùng. */
function chat_get_or_create_direct(mysqli $conn, int $user_a, int $user_b, ?int $room_id = null): int {
    $one = min($user_a, $user_b);
    $two = max($user_a, $user_b);
    $row = chat_fetch_one(
        $conn,
        "SELECT id FROM conversations WHERE type = 'direct' AND user_one_id = ? AND user_two_id = ? LIMIT 1",
        'ii', [$one, $two]
    );
    if ($row) {
        $cid = (int)$row['id'];
        if ($room_id) {
            $stmt = mysqli_prepare($conn, 'UPDATE conversations SET room_id = ? WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'ii', $room_id, $cid);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        return $cid;
    }
    $stmt = mysqli_prepare($conn, "INSERT INTO conversations (type, user_one_id, user_two_id, room_id) VALUES ('direct', ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'iii', $one, $two, $room_id);
    mysqli_stmt_execute($stmt);
    $cid = (int)mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $cid;
}

/** Lấy (hoặc tạo) hội thoại hỗ trợ của khách hàng; tạo mới sẽ kèm lời chào tự động. */
function chat_get_or_create_support(mysqli $conn, int $user_id): int {
    $row = chat_fetch_one(
        $conn,
        "SELECT id FROM conversations WHERE type = 'support' AND user_one_id = ? ORDER BY id ASC LIMIT 1",
        'i', [$user_id]
    );
    if ($row) {
        return (int)$row['id'];
    }
    $stmt = mysqli_prepare($conn, "INSERT INTO conversations (type, user_one_id) VALUES ('support', ?)");
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    $cid = (int)mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    chat_insert_message($conn, $cid, null, CHAT_BOT_WELCOME);
    return $cid;
}

/** Kiểm tra quyền truy cập hội thoại. Trả về bản ghi hội thoại hoặc null. */
function chat_get_conversation_for_user(mysqli $conn, int $conversation_id, array $user): ?array {
    $conv = chat_fetch_one($conn, 'SELECT * FROM conversations WHERE id = ?', 'i', [$conversation_id]);
    if (!$conv) {
        return null;
    }
    $uid = (int)$user['id'];
    if ($user['role'] === 'admin') {
        return $conv['type'] === 'support' ? $conv : null;
    }
    if ((int)$conv['user_one_id'] === $uid || (int)$conv['user_two_id'] === $uid) {
        return $conv;
    }
    return null;
}

function chat_insert_message(mysqli $conn, int $conversation_id, ?int $sender_id, ?string $body, array $attachment = []): int {
    $path = $attachment['path'] ?? null;
    $type = $attachment['type'] ?? null;
    $name = $attachment['name'] ?? null;
    $mime = $attachment['mime'] ?? null;
    $size = isset($attachment['size']) ? (int)$attachment['size'] : null;

    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO messages (conversation_id, sender_id, body, attachment_path, attachment_type, attachment_name, attachment_mime, attachment_size)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($stmt, 'iisssssi', $conversation_id, $sender_id, $body, $path, $type, $name, $mime, $size);
    mysqli_stmt_execute($stmt);
    $mid = (int)mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    $stmtU = mysqli_prepare($conn, 'UPDATE conversations SET last_message_at = NOW() WHERE id = ?');
    mysqli_stmt_bind_param($stmtU, 'i', $conversation_id);
    mysqli_stmt_execute($stmtU);
    mysqli_stmt_close($stmtU);
    return $mid;
}

function chat_mark_read(mysqli $conn, int $conversation_id, int $user_id, int $message_id): void {
    if ($message_id <= 0) {
        return;
    }
    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO conversation_reads (conversation_id, user_id, last_read_message_id) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE last_read_message_id = GREATEST(last_read_message_id, VALUES(last_read_message_id))'
    );
    mysqli_stmt_bind_param($stmt, 'iii', $conversation_id, $user_id, $message_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/** Tổng số tin nhắn chưa đọc của người dùng (hiển thị badge trên menu). */
function chat_unread_total(mysqli $conn, ?array $user): int {
    if (!$user) {
        return 0;
    }
    $uid = (int)$user['id'];
    if ($user['role'] === 'admin') {
        // Nhân viên: chỉ đếm tin của khách trong các hội thoại hỗ trợ
        $row = chat_fetch_one(
            $conn,
            "SELECT COUNT(*) AS cnt
             FROM messages m
             JOIN conversations c ON c.id = m.conversation_id AND c.type = 'support'
             LEFT JOIN conversation_reads cr ON cr.conversation_id = c.id AND cr.user_id = ?
             WHERE m.sender_id = c.user_one_id AND m.id > COALESCE(cr.last_read_message_id, 0)",
            'i', [$uid]
        );
    } else {
        $row = chat_fetch_one(
            $conn,
            "SELECT COUNT(*) AS cnt
             FROM messages m
             JOIN conversations c ON c.id = m.conversation_id
             LEFT JOIN conversation_reads cr ON cr.conversation_id = c.id AND cr.user_id = ?
             WHERE (c.user_one_id = ? OR c.user_two_id = ?)
               AND (m.sender_id IS NULL OR m.sender_id <> ?)
               AND m.id > COALESCE(cr.last_read_message_id, 0)",
            'iiii', [$uid, $uid, $uid, $uid]
        );
    }
    return (int)($row['cnt'] ?? 0);
}

/** Bỏ dấu tiếng Việt để so khớp từ khóa (khách có thể gõ không dấu). */
function vn_unaccent(string $text): string {
    $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    $groups = [
        'a' => 'àáạảãâầấậẩẫăằắặẳẵ',
        'e' => 'èéẹẻẽêềếệểễ',
        'i' => 'ìíịỉĩ',
        'o' => 'òóọỏõôồốộổỗơờớợởỡ',
        'u' => 'ùúụủũưừứựửữ',
        'y' => 'ỳýỵỷỹ',
        'd' => 'đ',
    ];
    foreach ($groups as $plain => $chars) {
        $text = preg_replace('/[' . $chars . ']/u', $plain, $text);
    }
    return $text;
}

/**
 * Lưu file đính kèm chat (ảnh/video <= 200MB) vào uploads/chat/ (bị chặn truy cập trực tiếp).
 * Trả về [$attachmentArray|null, $errorMessage].
 */
function chat_handle_upload(?array $file): array {
    if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, ''];
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return [null, 'File vượt quá dung lượng cho phép của máy chủ (tối đa 200MB).'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Tải file lên thất bại, vui lòng thử lại.'];
    }
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0) {
        return [null, 'File rỗng hoặc không hợp lệ.'];
    }
    if ($size > CHAT_MAX_UPLOAD_BYTES) {
        return [null, 'File quá lớn (' . format_bytes($size) . '). Mỗi file tối đa 200MB.'];
    }

    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = (string)finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }
    }
    $allowed = chat_allowed_mimes();
    if (!isset($allowed[$mime])) {
        return [null, 'Chỉ hỗ trợ ảnh (JPG, PNG, WEBP, GIF) hoặc video (MP4, WEBM, MOV, OGG).'];
    }
    [$kind, $ext] = $allowed[$mime];

    $sub = date('Ym');
    $dir = chat_storage_dir() . DIRECTORY_SEPARATOR . $sub;
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        return [null, 'Không thể tạo thư mục lưu file.'];
    }
    $filename = $kind . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . DIRECTORY_SEPARATOR . $filename)) {
        return [null, 'Không thể lưu file lên máy chủ.'];
    }

    $original = basename((string)($file['name'] ?? ($kind . '.' . $ext)));
    if (function_exists('mb_substr')) {
        $original = mb_substr($original, 0, 200, 'UTF-8');
    }
    return [[
        'path' => 'uploads/chat/' . $sub . '/' . $filename,
        'type' => $kind,
        'name' => $original,
        'mime' => $mime,
        'size' => $size,
    ], ''];
}

function chat_format_message(array $row, array $viewer): array {
    $senderId = $row['sender_id'] !== null ? (int)$row['sender_id'] : null;
    $isBot    = ($senderId === null);
    $isMine   = ($senderId !== null && $senderId === (int)$viewer['id']);

    if ($isBot) {
        $senderName = 'Trợ lý tự động';
        $senderRole = 'bot';
    } else {
        $senderName = $row['sender_name'] ?? 'Người dùng';
        $senderRole = $row['sender_role'] ?? 'student';
    }

    $attachUrl = !empty($row['attachment_path'])
        ? BASE_URL . 'pages/chat_media.php?id=' . (int)$row['id']
        : '';

    return [
        'id'                   => (int)$row['id'],
        'conversation_id'      => (int)$row['conversation_id'],
        'sender_id'            => $senderId,
        'sender_name'          => $senderName,
        'sender_role'          => $senderRole,
        'is_mine'              => $isMine,
        'is_bot'               => $isBot,
        'body'                 => $row['body'] ?? '',
        'attachment_url'       => $attachUrl,
        'attachment_type'      => $row['attachment_type'] ?? '',
        'attachment_name'      => $row['attachment_name'] ?? '',
        'attachment_size_text' => !empty($row['attachment_size']) ? format_bytes($row['attachment_size']) : '',
        'time_label'           => date('H:i · d/m', strtotime($row['created_at'])),
        'created_at'           => $row['created_at'],
    ];
}

function chat_list_conversations(mysqli $conn, array $user): array {
    $uid = (int)$user['id'];
    if ($user['role'] !== 'admin') {
        chat_get_or_create_support($conn, $uid);
    }

    if ($user['role'] === 'admin') {
        $sql = "SELECT q.topic, c.id, c.type, c.room_id, c.last_message_at, c.created_at,
                       u1.id AS peer_id, u1.full_name AS peer_name, u1.role AS peer_role, u1.email AS peer_email,
                       r.room_code,
                       (SELECT body FROM messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) AS last_body,
                       (SELECT attachment_type FROM messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) AS last_attach,
                       (SELECT COUNT(*) FROM messages m
                        WHERE m.conversation_id = c.id AND m.sender_id = c.user_one_id
                          AND m.id > COALESCE(cr.last_read_message_id, 0)) AS unread
                FROM conversations c
                LEFT JOIN support_queue q ON q.conversation_id = c.id
                JOIN users u1 ON u1.id = c.user_one_id
                LEFT JOIN rooms r ON r.id = c.room_id
                LEFT JOIN conversation_reads cr ON cr.conversation_id = c.id AND cr.user_id = ?
                WHERE c.type = 'support' AND EXISTS (SELECT 1 FROM messages m WHERE m.conversation_id=c.id AND m.sender_id=c.user_one_id)
                ORDER BY (q.topic IS NOT NULL) DESC, COALESCE(c.last_message_at, c.created_at) DESC, c.id DESC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $uid);
    } else {
        $sql = "SELECT c.id, c.type, c.user_one_id, c.user_two_id, c.room_id, c.last_message_at, c.created_at,
                       CASE WHEN c.type = 'support' THEN NULL
                            WHEN c.user_one_id = ? THEN u2.id ELSE u1.id END AS peer_id,
                       CASE WHEN c.type = 'support' THEN 'Hỗ trợ khách hàng'
                            WHEN c.user_one_id = ? THEN u2.full_name ELSE u1.full_name END AS peer_name,
                       CASE WHEN c.type = 'support' THEN 'support'
                            WHEN c.user_one_id = ? THEN u2.role ELSE u1.role END AS peer_role,
                       r.room_code,
                       (SELECT body FROM messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) AS last_body,
                       (SELECT attachment_type FROM messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) AS last_attach,
                       (SELECT COUNT(*) FROM messages m
                        WHERE m.conversation_id = c.id
                          AND (m.sender_id IS NULL OR m.sender_id <> ?)
                          AND m.id > COALESCE(cr.last_read_message_id, 0)) AS unread
                FROM conversations c
                JOIN users u1 ON u1.id = c.user_one_id
                LEFT JOIN users u2 ON u2.id = c.user_two_id
                LEFT JOIN rooms r ON r.id = c.room_id
                LEFT JOIN conversation_reads cr ON cr.conversation_id = c.id AND cr.user_id = ?
                WHERE c.user_one_id = ? OR c.user_two_id = ?
                ORDER BY (c.type = 'support') DESC, COALESCE(c.last_message_at, c.created_at) DESC, c.id DESC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'iiiiiii', $uid, $uid, $uid, $uid, $uid, $uid, $uid);
    }

    mysqli_stmt_execute($stmt);
    $res  = mysqli_stmt_get_result($stmt);
    $list = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $preview = trim((string)($row['last_body'] ?? ''));
        if ($preview === '' && !empty($row['last_attach'])) {
            $preview = $row['last_attach'] === 'video' ? '[Video]' : '[Hình ảnh]';
        }
        $row['preview'] = function_exists('mb_substr') ? mb_substr($preview, 0, 60, 'UTF-8') : substr($preview, 0, 60);
        $row['unread']  = (int)$row['unread'];
        $row['id']      = (int)$row['id'];
        $row['room_id'] = $row['room_id'] ? (int)$row['room_id'] : null;
        $row['peer_id'] = $row['peer_id'] ? (int)$row['peer_id'] : null;
        $list[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $list;
}

function chat_fetch_messages(mysqli $conn, int $conv_id, int $after_id, array $viewer): array {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT m.*, u.full_name AS sender_name, u.role AS sender_role
         FROM messages m
         LEFT JOIN users u ON u.id = m.sender_id
         WHERE m.conversation_id = ? AND m.id > ?
         ORDER BY m.id " . ($after_id ? "ASC" : "DESC") . " LIMIT 200"
    );
    mysqli_stmt_bind_param($stmt, 'ii', $conv_id, $after_id);
    mysqli_stmt_execute($stmt);
    $res   = mysqli_stmt_get_result($stmt);
    $rows  = [];
    $maxId = $after_id;
    while ($r = mysqli_fetch_assoc($res)) {
        $rows[] = chat_format_message($r, $viewer);
        $maxId  = max($maxId, (int)$r['id']);
    }
    mysqli_stmt_close($stmt);
    if ($maxId > $after_id) {
        chat_mark_read($conn, $conv_id, (int)$viewer['id'], $maxId);
    }
    return $after_id ? $rows : array_reverse($rows);
}
