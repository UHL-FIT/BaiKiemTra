<?php
if (session_status() === PHP_SESSION_NONE) { //Bằng nhau hoàn toàn
    session_start();
}

// Tên thư mục dự án trong htdocs. CẢ NHÓM PHẢI ĐẶT CÙNG TÊN.
define('BASE_URL', '/BaiKiemTra/');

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
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}