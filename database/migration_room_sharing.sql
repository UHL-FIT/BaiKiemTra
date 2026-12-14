-- Chạy trên CSDL hiện có sau migration_payment_chat.sql. Không xóa bảng hay tạo lại CSDL.
-- MySQL và MariaDB đều hỗ trợ kiểm tra cột qua information_schema.
SET @ddl = IF(EXISTS(
  SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE()
  AND table_name = 'rental_requests' AND column_name = 'occupant_count'
), 'SELECT 1', 'ALTER TABLE rental_requests ADD occupant_count TINYINT UNSIGNED NOT NULL DEFAULT 1');
PREPARE cmd FROM @ddl;
EXECUTE cmd;
DEALLOCATE PREPARE cmd;

CREATE TABLE IF NOT EXISTS room_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  image VARCHAR(255) NOT NULL,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- Chỉ phiếu chia theo nhóm mới có các phần riêng. Số tiền của mỗi phần được chốt khi đặt.
CREATE TABLE IF NOT EXISTS payment_shares (
  payment_id INT NOT NULL,
  member_no TINYINT UNSIGNED NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  amount INT NOT NULL,
  reported_at DATETIME NULL,
  PRIMARY KEY (payment_id, member_no),
  FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE
);

-- Chỉ cập nhật nội dung mẫu còn nguyên bản.
UPDATE rooms SET description = 'Cửa sổ lớn đón ánh sáng tự nhiên, bàn học kê cạnh tủ quần áo. Phòng có giường đơn và điều hòa, phù hợp với sinh viên muốn có góc học tập riêng gần trường.'
WHERE room_code = 'P101' AND image = 'uploads/rooms/sample_p101.jpg' AND description = 'Phòng sạch sẽ, có điều hòa, gần trường.';
UPDATE rooms SET description = 'Ban công đón nắng, bếp riêng có sẵn bồn rửa và tủ bếp. Phòng có điều hòa, giường đôi và bàn học cạnh cửa kính. Không gian 25 m² cho nhóm tối đa 3 người.'
WHERE room_code = 'P102' AND image = 'uploads/rooms/sample_p102.jpg' AND description = 'Phòng rộng, có ban công, có chỗ nấu ăn.';
UPDATE rooms SET description = 'Góc học tập bên cửa sổ, có Wi-Fi và điều hòa. Phòng được bố trí sẵn giường, tủ quần áo và bàn gỗ, phù hợp cho 1–2 người ở khu vực Cầu Giấy.'
WHERE room_code = 'P201' AND image = 'uploads/rooms/sample_p201.jpg' AND description = 'Phòng giá rẻ, an ninh tốt, có wifi.';
