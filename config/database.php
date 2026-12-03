<?php
$host     = 'localhost';
$user     = 'root';
$password = '';                  // XAMPP mặc định không có mật khẩu
$db       = 'phongtro';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($host, $user, $password, $db);
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(503);
    $detail = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    die(
        '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lỗi kết nối cơ sở dữ liệu</title>' .
        '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#f8fafc;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px}' .
        '.box{max-width:520px;background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:28px;box-shadow:0 10px 30px -12px rgba(15,23,42,.12)}' .
        'h2{margin:0 0 10px;color:#dc2626;font-size:20px}p{margin:0 0 12px;line-height:1.6;color:#334155}code{background:#f1f5f9;padding:2px 6px;border-radius:6px;font-size:13px}</style></head>' .
        '<body><div class="box"><h2>Không thể kết nối cơ sở dữ liệu MySQL</h2>' .
        '<p>Hãy mở <strong>XAMPP Control Panel</strong> và đảm bảo dịch vụ <strong>MySQL</strong> đang ở trạng thái chạy (cổng <code>3306</code>), đồng thời đã import file <code>database/phongtro.sql</code>.</p>' .
        '<p style="font-size:13px;color:#64748b;margin-bottom:0">Chi tiết kỹ thuật: ' . $detail . '</p></div></body></html>'
    );
}
