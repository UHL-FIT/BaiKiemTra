<?php
/**
 * Các hàm dùng chung cho chat: hội thoại khách <-> chủ trọ và khách <-> nhân viên hỗ trợ.
 */

const CHAT_BOT_FALLBACK = 'Cảm ơn bạn đã nhắn tin! Nhân viên hỗ trợ sẽ phản hồi trong ít phút. Trong lúc chờ, bạn có thể hỏi nhanh về: "thanh toán", "giữ tiền", "hoàn tiền", "phí đăng phòng", "giải ngân" hoặc "gửi video".';

const CHAT_BOT_WELCOME = "Xin chào! Mình là trợ lý tự động của PhòngTrọ 👋\nBạn cần hỗ trợ về vấn đề gì? Bạn có thể gõ các từ khóa như:\n• \"thanh toán\" – cách chuyển khoản đặt thuê\n• \"giữ tiền\" – cơ chế web giữ tiền trung gian\n• \"hoàn tiền\" – khi chủ trọ từ chối\n• \"phí\" – phí nền tảng cho chủ trọ\n• \"nhân viên\" – gặp nhân viên hỗ trợ";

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

/** Chọn câu trả lời tự động theo từ khóa. Trả về null nếu không khớp. */
function chat_bot_answer(string $message): ?string {
    $t = ' ' . trim(preg_replace('/[^a-z0-9%]+/', ' ', vn_unaccent($message))) . ' ';
    $months = RENT_PAYMENT_MONTHS;
    $fee = payment_fee_percent();

    $rules = [
        [['nhan vien', 'tu van vien', 'gap nguoi', 'nguoi that', 'hotline', 'admin'],
            'Mình đã chuyển cuộc trò chuyện tới nhân viên hỗ trợ. Nhân viên sẽ trả lời bạn ngay tại khung chat này trong giờ làm việc (8:00 – 22:00). Bạn cứ mô tả chi tiết vấn đề nhé!'],
        [['hoan tien', 'hoan lai', 'refund', 'tra lai tien', 'tu choi'],
            'Nếu chủ trọ TỪ CHỐI yêu cầu (hoặc phòng đã được cho người khác thuê), hệ thống sẽ TỰ ĐỘNG hoàn 100% số tiền bạn đã thanh toán. Bạn có thể xem trạng thái "Đã hoàn tiền" trong mục "Yêu cầu của tôi".'],
        [['giai ngan', 'nhan tien', 'rut tien', 'khi nao chu tro', 'bao gio nhan'],
            'Tiền chỉ được giải ngân cho chủ trọ SAU KHI chủ trọ bấm "Chấp nhận cho thuê". Khi đó phòng chuyển sang "Đã thuê" và chủ trọ nhận số tiền sau khi trừ phí nền tảng ' . $fee . '.'],
        [[' phi ', 'hoa hong', 'chiet khau', '5%', '5 %'],
            'Đăng phòng hoàn toàn miễn phí. Khi phòng được thuê thành công qua web, hệ thống thu phí nền tảng ' . $fee . ' trên số tiền khách đã thanh toán và giải ngân phần còn lại cho chủ trọ.'],
        [['giu tien', 'trung gian', 'an toan', 'lua dao', 'escrow', 'dam bao'],
            'PhòngTrọ hoạt động như bên trung gian: tiền bạn thanh toán được WEB GIỮ, chưa chuyển cho chủ trọ. Chỉ khi chủ trọ xác nhận cho thuê, web mới giải ngân. Nếu bị từ chối, bạn được hoàn tiền tự động.'],
        [['dat coc', 'tien coc', 'bao nhieu tien', 'tra truoc', 'so tien'],
            'Khi đặt thuê, bạn thanh toán trước ' . $months . ' tháng tiền phòng (1 tháng tiền cọc + 1 tháng tiền nhà đầu tiên). Số tiền cụ thể hiển thị ở trang thanh toán của từng phòng.'],
        [['thanh toan', 'chuyen khoan', 'ma qr', ' qr ', 'tra tien', 'ngan hang'],
            'Cách thanh toán: (1) Vào trang phòng → "Đặt thuê & thanh toán". (2) Quét mã QR, chuyển khoản ĐÚNG số tiền và nội dung (mã PTxxxx). (3) Bấm "Tôi đã chuyển khoản". Nhân viên đối soát xong, tiền sẽ được web giữ an toàn.'],
        [['dang phong', 'dang tin', 'dang bai', 'cho thue phong'],
            'Chủ trọ đăng phòng tại "Quản lý trọ → Đăng phòng mới". Đăng tin miễn phí, phí ' . $fee . ' chỉ tính khi có khách thuê thành công qua web.'],
        [['video', 'hinh anh', 'gui anh', 'gui file', 'dung luong', '200'],
            'Trong khung chat, bấm biểu tượng 📎 để gửi ảnh (JPG, PNG, WEBP, GIF) hoặc video (MP4, WEBM, MOV). Mỗi file tối đa 200MB.'],
        [[' huy '],
            'Bạn có thể hủy yêu cầu thuê trong mục "Yêu cầu của tôi" khi chủ trọ chưa xác nhận. Nếu đã thanh toán, tiền sẽ được hoàn tự động.'],
        [['xin chao', ' chao ', ' hello ', ' hi ', ' alo '],
            'Chào bạn! Mình có thể giúp gì cho bạn? Gõ "thanh toán", "giữ tiền", "hoàn tiền", "phí" hoặc "nhân viên" để được hỗ trợ nhanh.'],
        [['cam on', 'thank'],
            'Rất vui được hỗ trợ bạn! Nếu cần thêm gì cứ nhắn cho PhòngTrọ nhé 😊'],
    ];

    foreach ($rules as [$keywords, $answer]) {
        foreach ($keywords as $kw) {
            if (strpos($t, $kw) !== false) {
                return $answer;
            }
        }
    }
    return null;
}

/**
 * Trả lời tự động trong hội thoại hỗ trợ sau khi khách gửi tin.
 * - Nhân viên vừa trả lời trong 5 phút gần đây -> bot im lặng để nhân viên xử lý.
 * - Không khớp từ khóa -> gửi câu chờ nhân viên (tối đa 1 lần / 10 phút).
 */
function chat_bot_handle(mysqli $conn, array $conv, ?string $customer_text): ?int {
    if ($conv['type'] !== 'support') {
        return null;
    }
    $cid = (int)$conv['id'];

    $staffRecent = chat_fetch_one(
        $conn,
        "SELECT m.id FROM messages m JOIN users u ON u.id = m.sender_id
         WHERE m.conversation_id = ? AND u.role = 'admin' AND m.created_at >= (NOW() - INTERVAL 5 MINUTE)
         LIMIT 1",
        'i', [$cid]
    );
    if ($staffRecent) {
        return null;
    }

    $answer = $customer_text !== null && trim($customer_text) !== '' ? chat_bot_answer($customer_text) : null;
    if ($answer === null) {
        $fallback = CHAT_BOT_FALLBACK;
        $recentFallback = chat_fetch_one(
            $conn,
            'SELECT id FROM messages WHERE conversation_id = ? AND sender_id IS NULL AND body = ?
             AND created_at >= (NOW() - INTERVAL 10 MINUTE) LIMIT 1',
            'is', [$cid, $fallback]
        );
        if ($recentFallback) {
            return null;
        }
        $answer = $fallback;
    }
    return chat_insert_message($conn, $cid, null, $answer);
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
        $sql = "SELECT c.id, c.type, c.room_id, c.last_message_at, c.created_at,
                       u1.id AS peer_id, u1.full_name AS peer_name, u1.role AS peer_role, u1.email AS peer_email,
                       r.room_code,
                       (SELECT body FROM messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) AS last_body,
                       (SELECT attachment_type FROM messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) AS last_attach,
                       (SELECT COUNT(*) FROM messages m
                        WHERE m.conversation_id = c.id AND m.sender_id = c.user_one_id
                          AND m.id > COALESCE(cr.last_read_message_id, 0)) AS unread
                FROM conversations c
                JOIN users u1 ON u1.id = c.user_one_id
                LEFT JOIN rooms r ON r.id = c.room_id
                LEFT JOIN conversation_reads cr ON cr.conversation_id = c.id AND cr.user_id = ?
                WHERE c.type = 'support'
                ORDER BY COALESCE(c.last_message_at, c.created_at) DESC, c.id DESC";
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
         ORDER BY m.id ASC
         LIMIT 200"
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
    return $rows;
}
