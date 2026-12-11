<?php
require_once __DIR__ . '/../config/auth.php';
require_login();

$message_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($message_id <= 0) {
    http_response_code(404);
    exit('Not found');
}

$msg = chat_fetch_one(
    $conn,
    'SELECT id, conversation_id, attachment_path, attachment_name, attachment_mime
     FROM messages WHERE id = ?',
    'i', [$message_id]
);

if (!$msg || empty($msg['attachment_path'])) {
    http_response_code(404);
    exit('Not found');
}

if (!chat_get_conversation_for_user($conn, (int)$msg['conversation_id'], current_user())) {
    http_response_code(403);
    exit('Forbidden');
}

$rel = ltrim(str_replace('\\', '/', $msg['attachment_path']), '/');
if (strpos($rel, 'uploads/chat/') !== 0) {
    http_response_code(404);
    exit('Not found');
}

$fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
$realFile = realpath($fullPath);
$realBase = realpath(chat_storage_dir());
if (!$realFile || !$realBase || strpos($realFile, $realBase) !== 0 || !is_file($realFile)) {
    http_response_code(404);
    exit('File not found');
}

$size = filesize($realFile);
$mime = $msg['attachment_mime'] ?: 'application/octet-stream';
$name = str_replace(['"', "\r", "\n"], '', $msg['attachment_name'] ?: basename($realFile));

// Giải phóng session lock trước khi stream video lớn
session_write_close();

header('Content-Type: ' . $mime);
header('Accept-Ranges: bytes');
header('Content-Disposition: inline; filename="' . $name . '"');
header('Cache-Control: private, max-age=86400');

$start = 0;
$end   = $size - 1;

if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/i', $_SERVER['HTTP_RANGE'], $m)) {
    $reqStart = $m[1] === '' ? 0 : (int)$m[1];
    $reqEnd   = $m[2] === '' ? $end : (int)$m[2];
    if ($reqStart > $end || $reqStart > $reqEnd) {
        http_response_code(416);
        header("Content-Range: bytes */$size");
        exit;
    }
    $start = $reqStart;
    $end   = min($reqEnd, $end);
    http_response_code(206);
    header("Content-Range: bytes $start-$end/$size");
}

$length = $end - $start + 1;
header('Content-Length: ' . $length);

$fp = fopen($realFile, 'rb');
if ($fp) {
    fseek($fp, $start);
    $remaining = $length;
    while ($remaining > 0 && !feof($fp)) {
        $chunk = min(65536, $remaining);
        $buf   = fread($fp, $chunk);
        if ($buf === false || $buf === '') {
            break;
        }
        echo $buf;
        flush();
        $remaining -= strlen($buf);
    }
    fclose($fp);
}
exit;
