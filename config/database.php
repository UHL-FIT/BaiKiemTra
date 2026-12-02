<?php 
$host = 'localhost';
$user = 'root';
$password = '';                  // XAMPP mặc định không có mật khẩu
$db = 'phongtro';

$conn = mysqli_connect($host, $user, $password, $db);
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8"); // Thiết lập charset là UTF-8