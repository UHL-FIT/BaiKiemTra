<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Tên thư mục dự án trong htdocs. CẢ NHÓM PHẢI ĐẶT CÙNG TÊN.
define('BASE_URL', '/BaiKiemTra/');

require_once __DIR__ . '/database.php';
if (isset($_SESSION['user'])) {
    $sessionCheck = $conn->prepare('SELECT role,auth_version FROM users WHERE id=? AND is_locked=0');
    $sessionCheck->execute([current_user_id()]);
    $activeUser = $sessionCheck->get_result()->fetch_assoc();
    if (!$activeUser || !in_array($activeUser['role'], ['student','landlord','admin'], true)
        || $activeUser['role'] !== ($_SESSION['user']['role'] ?? '')
        || (int)$activeUser['auth_version'] !== ($_SESSION['user']['auth_version'] ?? -1)) {
        unset($_SESSION['user'], $_SESSION['csrf_token']);
        set_flash('error', 'Phiên đã hết hiệu lực. Vui lòng đăng nhập lại.');
    }
}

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
    unset($_SESSION["csrf_token"]);
    $_SESSION['user'] = [
        'id'        => $user['id'],
        'full_name' => $user['full_name'],
        'email'     => $user['email'],
        'role'      => $user['role'],
        'auth_version' => (int)$user['auth_version'],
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
    return str_contains(parse_url($uri, PHP_URL_PATH), $needle);
}

function format_area($area) {
    if ($area === null || $area === '') {
        return '';
    }
    // number_format luôn cho ra dạng "20.0", nên cắt số 0 rồi cắt dấu chấm là an toàn
    return rtrim(rtrim(number_format((float)$area, 1, '.', ''), '0'), '.');
}

require_once __DIR__ . '/rooms.php';

function redirect(string $path): never {
    header('Location: ' . BASE_URL . $path, true, 303);
    exit;
}

function input_text(array $input, string $key): string {
    return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
}

function positive_id($value): int {
    return (int)filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
}

function require_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit('Phương thức không hợp lệ.');
    }
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Phiên làm việc hết hạn. Vui lòng tải lại trang.');
    }
}

function flash_error(Throwable $error): void {
    if (!($error instanceof DomainException)) error_log($error->getMessage());
    set_flash('error', $error instanceof DomainException ? $error->getMessage() : 'Không lưu được thay đổi. Vui lòng thử lại.');
}
