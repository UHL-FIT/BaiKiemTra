<?php
if (session_status() === PHP_SESSION_NONE) { //Bằng nhau hoàn toàn
    session_start();
}

// Tên thư mục dự án trong htdocs. CẢ NHÓM PHẢI ĐẶT CÙNG TÊN.
define('BASE_URL', '/BaiKiemTra/');

// ===== Cấu hình thanh toán giữ tiền trung gian (mô phỏng) =====
define('PLATFORM_FEE_RATE', 0.05);          // Phí nền tảng 5% trừ vào tiền giải ngân cho chủ trọ
define('RENT_PAYMENT_MONTHS', 2);           // Khách trả trước: 1 tháng cọc + 1 tháng đầu
define('PLATFORM_BANK_ID', 'MB');           // Mã ngân hàng theo chuẩn VietQR (minh họa)
define('PLATFORM_BANK_NAME', 'MB Bank');
define('PLATFORM_BANK_ACCOUNT', '0123456789');
define('PLATFORM_ACCOUNT_NAME', 'CONG TY PHONGTRO');

// ===== Cấu hình chat =====
define('CHAT_MAX_UPLOAD_BYTES', 200 * 1024 * 1024); // 200MB / file ảnh hoặc video

require_once __DIR__ . '/database.php';

function is_logged_in() {
    return isset($_SESSION['user']);
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function current_user_id() {
    return $_SESSION['user']['id'] ?? 0;
}

// Gọi sau khi kiểm tra đúng email + mật khẩu
function login_user($user) {
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'        => $user['id'],
        'full_name' => $user['full_name'],
        'email'     => $user['email'],
        'role'      => $user['role'],
    ];
}

function logout_user() {
    $_SESSION = [];
    session_destroy();
}

// Bắt buộc đăng nhập, chưa đăng nhập thì đẩy về trang login
function require_login() {
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . 'pages/login.php');
        exit;
    }
}

// Bắt buộc đúng vai trò: require_role('landlord');
function require_role($role) {
    require_login();
    if ($_SESSION['user']['role'] !== $role) {
        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }
}

// Chống XSS: luôn bọc dữ liệu khi in ra HTML (xem hướng dẫn trong tài liệu nhóm)
function e($text) {
    return htmlspecialchars((string)($text ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_price($price) {
    return number_format((int)$price, 0, ',', '.') . 'đ';
}

function first_initial($name) {
    $name = trim((string)($name ?? ''));
    if ($name === '') {
        return 'U';
    }
    if (function_exists('mb_substr') && function_exists('mb_strtoupper')) {
        return mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8');
    }
    return strtoupper(substr($name, 0, 1));
}

function room_image_url($image) {
    $image = trim((string)($image ?? ''));
    if ($image === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $image)) {
        return $image;
    }
    $clean = ltrim(str_replace('\\', '/', $image), '/');
    return BASE_URL . $clean;
}

function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash() {
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf() {
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function is_current_route($needle) {
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    return strpos($uri, $needle) !== false;
}

function format_area($area) {
    if ($area === null || $area === '') {
        return '';
    }
    // number_format luôn cho ra dạng "20.0", nên cắt số 0 rồi cắt dấu chấm là an toàn
    return rtrim(rtrim(number_format((float)$area, 1, '.', ''), '0'), '.');
}

require_once __DIR__ . '/rooms.php';
require_once __DIR__ . '/payment.php';
require_once __DIR__ . '/chat.php';
