DROP DATABASE IF EXISTS phongtro;
CREATE DATABASE phongtro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE phongtro;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  phone VARCHAR(15),
  password VARCHAR(255) NOT NULL,
  role ENUM('student','landlord') NOT NULL DEFAULT 'student',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NOT NULL,
  room_code VARCHAR(50) NOT NULL,
  address VARCHAR(255) NOT NULL,
  price INT NOT NULL,
  area FLOAT,
  max_people INT,
  description TEXT,
  image VARCHAR(255),
  status ENUM('available','rented') DEFAULT 'available',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES users(id)
);

CREATE TABLE tenants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  landlord_id INT NOT NULL,
  room_id INT,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(15),
  email VARCHAR(100),
  id_card VARCHAR(20),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (landlord_id) REFERENCES users(id),
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL
);
CREATE TABLE rental_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  student_id INT NOT NULL,
  message TEXT,
  occupant_count TINYINT UNSIGNED NOT NULL DEFAULT 1,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- DỮ LIỆU MẪU (mật khẩu của cả 2 tài khoản là: password)
INSERT INTO users (full_name, email, phone, password, role) VALUES
('Nguyễn Văn Chủ', 'chutro@test.com', '0901111111', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'landlord'),
('Trần Thị Sinh Viên', 'sinhvien@test.com', '0902222222', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student');

INSERT INTO rooms (owner_id, room_code, address, price, area, max_people, description, image, status) VALUES
(1, 'P101', '12 Nguyễn Trãi, Thanh Xuân, Hà Nội', 2500000, 20, 2, 'Cửa sổ lớn đón ánh sáng tự nhiên, bàn học kê cạnh tủ quần áo. Phòng có giường đơn và điều hòa, phù hợp với sinh viên muốn có góc học tập riêng gần trường.', 'uploads/rooms/sample_p101.jpg', 'available'),
(1, 'P102', '12 Nguyễn Trãi, Thanh Xuân, Hà Nội', 3000000, 25, 3, 'Ban công đón nắng, bếp riêng có sẵn bồn rửa và tủ bếp. Phòng có điều hòa, giường đôi và bàn học cạnh cửa kính. Không gian 25 m² cho nhóm tối đa 3 người.', 'uploads/rooms/sample_p102.jpg', 'available'),
(1, 'P201', '45 Lê Văn Lương, Cầu Giấy, Hà Nội', 2000000, 18, 2, 'Góc học tập bên cửa sổ, có Wi-Fi và điều hòa. Phòng được bố trí sẵn giường, tủ quần áo và bàn gỗ, phù hợp cho 1–2 người ở khu vực Cầu Giấy.', 'uploads/rooms/sample_p201.jpg', 'rented');

INSERT INTO tenants (landlord_id, room_id, full_name, phone, email) VALUES
(1, 3, 'Lê Minh Khoa', '0903333333', 'khoa@test.com');

INSERT INTO rental_requests (room_id, student_id, message, status) VALUES
(1, 2, 'Em là sinh viên năm 2, muốn xem phòng vào cuối tuần ạ.', 'pending'),
(2, 2, 'Em muốn thuê phòng này từ đầu tháng sau.', 'rejected');

-- =====================================================================
-- THANH TOÁN GIỮ TIỀN TRUNG GIAN + CHAT / HỖ TRỢ (giống migration_payment_chat.sql)
-- =====================================================================
-- 1. Thêm vai trò nhân viên hỗ trợ / quản trị (admin)
ALTER TABLE users
  MODIFY role ENUM('student','landlord','admin') NOT NULL DEFAULT 'student';

-- 2. Cho phép sinh viên tự hủy yêu cầu thuê
ALTER TABLE rental_requests
  MODIFY status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending';

-- 3. Bảng thanh toán giữ tiền trung gian
CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  request_id INT NOT NULL UNIQUE,
  student_id INT NOT NULL,
  landlord_id INT NOT NULL,
  room_id INT NOT NULL,
  code VARCHAR(20) NOT NULL UNIQUE,            -- Nội dung chuyển khoản
  amount INT NOT NULL,                          -- Khách trả (cọc + tháng đầu)
  fee_amount INT NOT NULL,                      -- Phí nền tảng 5%
  payout_amount INT NOT NULL,                   -- Chủ trọ thực nhận
  status ENUM('awaiting_payment','pending_confirm','held','released','refunded','cancelled')
         NOT NULL DEFAULT 'awaiting_payment',
  paid_at DATETIME NULL,                        -- Khách bấm "Tôi đã chuyển khoản"
  held_at DATETIME NULL,                        -- Nhân viên xác nhận đã nhận tiền
  released_at DATETIME NULL,                    -- Giải ngân cho chủ trọ
  refunded_at DATETIME NULL,                    -- Hoàn tiền cho khách
  confirmed_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (request_id) REFERENCES rental_requests(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (landlord_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
  FOREIGN KEY (confirmed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- 4. Hội thoại: direct (khách <-> chủ trọ) hoặc support (khách <-> nhân viên)
CREATE TABLE IF NOT EXISTS conversations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type ENUM('direct','support') NOT NULL,
  user_one_id INT NOT NULL,                     -- direct: id nhỏ hơn | support: khách hàng
  user_two_id INT NULL,                         -- direct: id lớn hơn | support: NULL
  room_id INT NULL,                             -- Phòng đang được trao đổi
  last_message_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_conversation (type, user_one_id, user_two_id),
  FOREIGN KEY (user_one_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (user_two_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  conversation_id INT NOT NULL,
  sender_id INT NULL,                           -- NULL = trợ lý trả lời tự động
  body TEXT NULL,
  attachment_path VARCHAR(255) NULL,
  attachment_type ENUM('image','video') NULL,
  attachment_name VARCHAR(255) NULL,
  attachment_mime VARCHAR(100) NULL,
  attachment_size BIGINT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_conv_id (conversation_id, id),
  FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS conversation_reads (
  conversation_id INT NOT NULL,
  user_id INT NOT NULL,
  last_read_message_id INT NOT NULL DEFAULT 0,
  PRIMARY KEY (conversation_id, user_id),
  FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 5. Tài khoản nhân viên hỗ trợ mẫu (mật khẩu: password)
INSERT IGNORE INTO users (full_name, email, phone, password, role) VALUES
('Nhân viên hỗ trợ', 'admin@test.com', '0909999999', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- 6. Tạo phiếu thanh toán "chờ thanh toán" cho các yêu cầu đang chờ duyệt cũ
INSERT INTO payments (request_id, student_id, landlord_id, room_id, code, amount, fee_amount, payout_amount, status)
SELECT rr.id, rr.student_id, r.owner_id, r.id,
       CONCAT('PT', LPAD(rr.id, 6, '0')),
       r.price * 2,
       ROUND(r.price * 2 * 0.05),
       r.price * 2 - ROUND(r.price * 2 * 0.05),
       'awaiting_payment'
FROM rental_requests rr
JOIN rooms r ON rr.room_id = r.id
LEFT JOIN payments p ON p.request_id = rr.id
WHERE rr.status = 'pending' AND p.id IS NULL;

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

-- 10 tin minh họa kèm ảnh AI. Bỏ qua mã đã có để giữ các thay đổi của chủ trọ.
INSERT INTO rooms (owner_id, room_code, address, price, area, max_people, description, image, status)
SELECT u.id, s.room_code, s.address, s.price, s.area, s.max_people, s.description, s.image, 'available'
FROM (
  SELECT 1 AS seq, 'HN305' AS room_code, 'Ngõ Quan Hoa, Cầu Giấy, Hà Nội' AS address, 1850000 AS price, 16 AS area, 1 AS max_people,
         'Phòng đơn có hai mặt cửa sổ và rèm tre để điều chỉnh ánh sáng. Giường thấp đặt ở góc phòng, kệ sách ngăn cách với bàn học có đèn riêng. Phù hợp nếu bạn muốn ở một mình.' AS description, 'uploads/rooms/sample_hn305.jpg' AS image
  UNION ALL
  SELECT 2 AS seq, 'HL308' AS room_code, 'Đường Nguyễn Văn Cừ, Hồng Hà, Hạ Long' AS address, 3200000 AS price, 32 AS area, 4 AS max_people,
         'Hai giường tầng bằng gỗ tạo bốn chỗ ngủ riêng, có thang và thanh chắn phía trên. Bàn học đôi đặt sát cửa sổ nhìn ra hàng cây. Lối đi giữa phòng đủ rộng để cả nhóm sinh hoạt.' AS description, 'uploads/rooms/sample_hl308.jpg' AS image
  UNION ALL
  SELECT 3 AS seq, 'HN307' AS room_code, 'Phố Khâm Thiên, Đống Đa, Hà Nội' AS address, 2700000 AS price, 23 AS area, 2 AS max_people,
         'Phòng áp mái có tường gạch đỏ và cửa sổ rộng nhìn ra các mái nhà. Bàn làm việc dài đặt đối diện giường đôi, bên cạnh có đèn đọc sách và kệ treo tường.' AS description, 'uploads/rooms/sample_hn307.jpg' AS image
  UNION ALL
  SELECT 4 AS seq, 'HL310' AS room_code, 'Đường Vườn Đào, Bãi Cháy, Hạ Long' AS address, 2900000 AS price, 26 AS area, 2 AS max_people,
         'Phòng tầng trệt mở thẳng ra sân nhỏ có cây xanh và ghế ngồi. Bên trong có giường đôi, bàn làm việc cạnh cửa sổ và kệ gỗ. Cửa kính gấp giúp mở rộng không gian vào ban ngày.' AS description, 'uploads/rooms/sample_hl310.jpg' AS image
  UNION ALL
  SELECT 5 AS seq, 'HN303' AS room_code, 'Đường Nguyễn Xiển, Thanh Xuân, Hà Nội' AS address, 2600000 AS price, 22 AS area, 2 AS max_people,
         'Hai giường đơn kê song song, mỗi bên có kệ để đồ riêng. Bàn dài dưới cửa sổ đủ cho hai người cùng học. Phòng có điều hòa và rèm che nắng.' AS description, 'uploads/rooms/sample_hn303.jpg' AS image
  UNION ALL
  SELECT 6 AS seq, 'HL304' AS room_code, 'Đường Hải Long, Hồng Hải, Hạ Long' AS address, 3150000 AS price, 29 AS area, 3 AS max_people,
         'Khu bếp riêng có tủ lạnh, bồn rửa và quầy ăn gỗ với hai ghế cao. Vách nan gỗ ngăn góc bếp với giường ngủ mà vẫn giữ được ánh sáng từ cửa sổ lớn.' AS description, 'uploads/rooms/sample_hl304.jpg' AS image
  UNION ALL
  SELECT 7 AS seq, 'HN309' AS room_code, 'Đường Trần Quốc Hoàn, Cầu Giấy, Hà Nội' AS address, 2950000 AS price, 24 AS area, 2 AS max_people,
         'Bệ cửa sổ rộng có đệm ngồi đọc sách, bên dưới là tủ gỗ đựng đồ. Phòng có giường đôi, giá sách cao và bàn học riêng nhìn ra tán cây.' AS description, 'uploads/rooms/sample_hn309.jpg' AS image
  UNION ALL
  SELECT 8 AS seq, 'HL306' AS room_code, 'Đường Trần Quốc Nghiễn, Hạ Long' AS address, 3600000 AS price, 28 AS area, 2 AS max_people,
         'Ban công có bàn ghế nhỏ nhìn ra vịnh Hạ Long. Cửa kính trượt và rèm hai lớp giúp điều chỉnh ánh sáng. Phòng có điều hòa, giường đôi, tủ quần áo và bàn làm việc.' AS description, 'uploads/rooms/sample_hl306.jpg' AS image
  UNION ALL
  SELECT 9 AS seq, 'HN302' AS room_code, 'Phố Đặng Văn Ngữ, Đống Đa, Hà Nội' AS address, 2850000 AS price, 21 AS area, 2 AS max_people,
         'Cửa vòm mở ra ban công trồng cây, đón ánh sáng buổi sáng. Phòng có giường đôi với đầu giường đan mây, bàn nhỏ và đèn thả. Rèm dày giúp che nắng khi cần.' AS description, 'uploads/rooms/sample_hn302.jpg' AS image
  UNION ALL
  SELECT 10 AS seq, 'HL301' AS room_code, 'Đường Cao Thắng, Hạ Long' AS address, 2400000 AS price, 24 AS area, 2 AS max_people,
         'Gác lửng bằng gỗ dành cho chỗ ngủ, phía dưới có sofa và bàn trà. Các bậc thang tích hợp ngăn kéo để cất đồ. Góc học tập cạnh cửa sổ lớn nhìn ra đường có bóng cây.' AS description, 'uploads/rooms/sample_hl301.jpg' AS image
) s
JOIN users u ON u.email = 'chutro@test.com' AND u.role = 'landlord'
LEFT JOIN rooms r ON r.room_code = s.room_code
WHERE r.id IS NULL
ORDER BY s.seq;

-- Thêm ba ảnh chi tiết cho phòng mẫu chưa có ảnh phụ.
INSERT INTO room_photos (room_id, image)
SELECT r.id, CONCAT('uploads/rooms/sample_', LOWER(r.room_code), '_', p.part, '.jpg')
FROM rooms r
CROSS JOIN (SELECT 1 AS seq, 'bed' AS part UNION ALL SELECT 2, 'feature' UNION ALL SELECT 3, 'bath') p
LEFT JOIN room_photos existing ON existing.room_id = r.id
WHERE existing.id IS NULL
  AND r.room_code IN ('P101','P102','P201','HL301','HN302','HN303','HL304','HN305','HL306','HN307','HL308','HN309','HL310')
  AND r.image = CONCAT('uploads/rooms/sample_', LOWER(r.room_code), '.jpg')
ORDER BY r.id, p.seq;

CREATE TABLE IF NOT EXISTS support_queue (
  conversation_id INT PRIMARY KEY,
  message_id INT NOT NULL,
  topic ENUM('payment','refund','staff') NOT NULL,
  FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE
);
