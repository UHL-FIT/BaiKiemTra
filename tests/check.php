<?php
// Chỉ đọc. Chạy bằng PHP CLI sau khi cấu hình kết nối.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../config/database.php';
$queries = [
    'users' => 'SELECT id,role,email,full_name,password,phone FROM users LIMIT 0',
    'rooms' => 'SELECT id,room_code,owner_id,price,area,image,description,address,max_people,status,deleted_at FROM rooms LIMIT 0',
    'room_photos' => 'SELECT id,room_id,image FROM room_photos LIMIT 0',
    'photo_captions' => 'SELECT room_id,image,caption FROM photo_captions LIMIT 0',
    'rental_requests' => 'SELECT id,room_id,student_id,message,status,created_at FROM rental_requests LIMIT 0'
];
foreach ($queries as $name=>$sql) {
    $conn->query($sql);
    echo $name, " OK\n";
}
$bad = $conn->query("SELECT room_id FROM rental_requests WHERE status='pending' GROUP BY room_id,student_id HAVING COUNT(*)>1");
$stale = $conn->query("SELECT q.id FROM rental_requests q JOIN rooms r ON r.id=q.room_id
    WHERE q.status='pending' AND (r.deleted_at IS NOT NULL OR r.status<>'available')");
if ($bad->num_rows || $stale->num_rows) {
    fwrite(STDERR, "Có yêu cầu chờ trùng hoặc thuộc phòng không còn trống.\n");
    exit(1);
}
echo "Các yêu cầu chờ hợp lệ.\n";
