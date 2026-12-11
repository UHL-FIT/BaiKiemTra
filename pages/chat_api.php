<?php
require_once __DIR__ . '/../config/auth.php';
require_login();

header('Content-Type: application/json; charset=utf-8');

$auth_user = current_user();
$uid       = (int)$auth_user['id'];
$action    = trim($_GET['action'] ?? $_POST['action'] ?? '');

function chat_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'list') {
    $convs = chat_list_conversations($conn, $auth_user);
    chat_json([
        'ok'            => true,
        'conversations' => $convs,
        'unread_total'  => chat_unread_total($conn, $auth_user),
    ]);
}

if ($action === 'fetch') {
    $conv_id  = isset($_GET['conversation_id']) ? (int)$_GET['conversation_id'] : 0;
    $after_id = isset($_GET['after_id']) ? (int)$_GET['after_id'] : 0;
    $conv     = chat_get_conversation_for_user($conn, $conv_id, $auth_user);
    if (!$conv) {
        chat_json(['ok' => false, 'error' => 'Không tìm thấy cuộc trò chuyện.'], 403);
    }
    $msgs = chat_fetch_messages($conn, $conv_id, $after_id, $auth_user);
    chat_json([
        'ok'           => true,
        'messages'     => $msgs,
        'unread_total' => chat_unread_total($conn, $auth_user),
    ]);
}

if ($action === 'send') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        chat_json(['ok' => false, 'error' => 'Phương thức không hợp lệ.'], 405);
    }
    // Khi file vượt quá post_max_size của PHP, $_POST và $_FILES bị trống dù CONTENT_LENGTH > 0
    if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        chat_json(['ok' => false, 'error' => 'Dữ liệu tải lên vượt quá giới hạn tối đa 200MB.'], 413);
    }
    if (!verify_csrf()) {
        chat_json(['ok' => false, 'error' => 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.'], 403);
    }

    $conv_id  = isset($_POST['conversation_id']) ? (int)$_POST['conversation_id'] : 0;
    $after_id = isset($_POST['after_id']) ? (int)$_POST['after_id'] : 0;
    $body     = trim($_POST['body'] ?? '');
    if (function_exists('mb_substr')) {
        $body = mb_substr($body, 0, 2000, 'UTF-8');
    } else {
        $body = substr($body, 0, 2000);
    }

    $conv = chat_get_conversation_for_user($conn, $conv_id, $auth_user);
    if (!$conv) {
        chat_json(['ok' => false, 'error' => 'Bạn không có quyền nhắn trong hội thoại này.'], 403);
    }

    [$attachment, $upload_err] = chat_handle_upload($_FILES['attachment'] ?? null);
    if ($upload_err !== '') {
        chat_json(['ok' => false, 'error' => $upload_err], 400);
    }
    if ($body === '' && !$attachment) {
        chat_json(['ok' => false, 'error' => 'Vui lòng nhập nội dung hoặc chọn ảnh/video để gửi.'], 400);
    }

    $body_db = $body !== '' ? $body : null;
    $new_mid = chat_insert_message($conn, $conv_id, $uid, $body_db, $attachment ?? []);
    chat_mark_read($conn, $conv_id, $uid, $new_mid);

    if ($conv['type'] === 'support' && $auth_user['role'] !== 'admin') {
        chat_bot_handle($conn, $conv, $body_db);
    }

    $msgs = chat_fetch_messages($conn, $conv_id, $after_id, $auth_user);
    chat_json([
        'ok'           => true,
        'messages'     => $msgs,
        'unread_total' => chat_unread_total($conn, $auth_user),
    ]);
}

chat_json(['ok' => false, 'error' => 'Yêu cầu không hợp lệ.'], 400);
