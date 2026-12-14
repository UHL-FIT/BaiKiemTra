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
(1, 'P101', '12 Nguyễn Trãi, Thanh Xuân, Hà Nội', 2500000, 20, 2, 'Phòng sạch sẽ, có điều hòa, gần trường.', 'uploads/rooms/sample_p101.jpg', 'available'),
(1, 'P102', '12 Nguyễn Trãi, Thanh Xuân, Hà Nội', 3000000, 25, 3, 'Phòng rộng, có ban công, có chỗ nấu ăn.', 'uploads/rooms/sample_p102.jpg', 'available'),
(1, 'P201', '45 Lê Văn Lương, Cầu Giấy, Hà Nội', 2000000, 18, 2, 'Phòng giá rẻ, an ninh tốt, có wifi.', 'uploads/rooms/sample_p201.jpg', 'rented'),
(1, 'P103', 'Ngõ 58 Trần Bình, Mai Dịch, Cầu Giấy, Hà Nội', 1100000, 14, 1, 'Phòng trọ sinh viên giá tiết kiệm, phù hợp ở 1 người tập trung học tập.\n- Sẵn đệm đơn sạch sẽ, bàn học gấp gọn, quạt treo tường và cửa sổ thoáng.\n- Khu vệ sinh sạch sẽ, có sân phơi đồ rộng rãi và chỗ để xe máy tầng 1 miễn phí.\n- Cách ĐH Thương Mại, ĐH Quốc Gia khoảng 5 phút đi xe. Giờ giấc tự do, không chung chủ.', 'uploads/rooms/sample_p103.jpg', 'available'),
(1, 'P104', '24 Triều Khúc, Tân Triều, Thanh Xuân, Hà Nội', 1400000, 16, 2, 'Phòng trọ gọn gàng ngay khu phố sinh viên Triều Khúc, đi bộ ra chợ và bến xe buýt.\n- Trang bị sẵn giường đơn gỗ chắc chắn, bàn học, ghế ngồi, tủ vải đựng quần áo.\n- Cửa sổ nhìn ra tán cây xanh mát, ánh sáng tự nhiên cả ngày, wifi tốc độ cao từng tầng.\n- Gần ĐH Hà Nội, ĐH Công Nghệ GTVT, Học viện Mật Mã. Điện nước tính giá dân.', 'uploads/rooms/sample_p104.jpg', 'available'),
(1, 'P202', '105 Giải Phóng, Đồng Tâm, Hai Bà Trưng, Hà Nội', 1800000, 18, 2, 'Phòng trọ có gác xép gỗ cao ráo, tối ưu diện tích sinh hoạt cho 2 sinh viên.\n- Tầng lửng bố trí khu ngủ riêng kín đáo; tầng dưới có kệ bếp ốp gạch nấu ăn, bàn học và nhà vệ sinh khép kín.\n- Có bình nóng lạnh, cửa sổ đón gió thoáng mát, khóa vân tay cổng chính an ninh 24/7.\n- Rất gần ĐH Bách Khoa, ĐH Xây Dựng và ĐH Kinh Tế Quốc Dân.', 'uploads/rooms/sample_p202.jpg', 'available'),
(1, 'P203', '36 Xuân Thủy, Dịch Vọng Hậu, Cầu Giấy, Hà Nội', 2200000, 20, 2, 'Phòng khép kín đủ đồ cơ bản ngay trung tâm Xuân Thủy - Cầu Giấy.\n- Nội thất gồm: giường đôi gỗ, điều hòa 2 chiều, tủ quần áo 2 cánh, bàn học kèm kệ sách.\n- Cửa sổ lớn rèm voan trắng đón nắng sớm, hành lang sạch sẽ có camera an ninh từng tầng.\n- Thuận tiện đi bộ tới ĐH Sư Phạm Hà Nội, Học viện Báo Chí và ĐH Quốc Gia.', 'uploads/rooms/sample_p203.jpg', 'available'),
(1, 'P301', '82 Chùa Láng, Láng Thượng, Đống Đa, Hà Nội', 2400000, 22, 2, 'Phòng studio ấm cúng lát sàn vân gỗ sạch đẹp tại phố Chùa Láng.\n- Có sẵn giường gỗ, đệm ga gối, điều hòa, tủ lạnh mini, bàn học và góc bếp riêng có bồn rửa inox.\n- Nhà vệ sinh khép kín có nóng lạnh, máy giặt dùng chung miễn phí trên tầng thượng.\n- Cách ĐH Ngoại Thương và Học viện Ngoại Giao chỉ 400m, khu dân trí cao, yên tĩnh.', 'uploads/rooms/sample_p301.jpg', 'available'),
(1, 'P302', '19 Ngõ 165 Thái Hà, Láng Hạ, Đống Đa, Hà Nội', 2700000, 24, 2, 'Phòng trọ có ban công riêng trồng cây xanh cực thoáng, phơi đồ trực tiếp ngoài ban công.\n- Đầy đủ nội thất: giường gỗ lớn, tủ quần áo 2 cánh, bàn làm việc, điều hòa tiết kiệm điện, nóng lạnh.\n- Cửa kính trượt lớn cách âm tốt, ngõ rộng ô tô đỗ gần nhà, gần siêu thị và trạm xe buýt.\n- Phù hợp sinh viên ĐH Thủy Lợi, Học viện Ngân Hàng, ĐH Công Đoàn.', 'uploads/rooms/sample_p302.jpg', 'available'),
(1, 'P303', '70 Phan Văn Trường, Dịch Vọng Hậu, Cầu Giấy, Hà Nội', 2900000, 25, 3, 'Phòng ở ghép tiêu chuẩn thiết kế sẵn giường tầng chắc chắn cho nhóm 2 - 3 bạn sinh viên.\n- Trang bị giường tầng khung thép mặt gỗ, 2 bàn học đôi riêng biệt, tủ đồ lớn, điều hòa và nóng lạnh.\n- Chia đầu người chỉ chưa tới 1 triệu/tháng mà ở phòng rộng rãi, sáng sủa ngay cạnh chợ Nhà Xanh.\n- Cổng vân tay, giờ giấc tự do, camera giám sát khu để xe 24/24.', 'uploads/rooms/sample_p303.jpg', 'available'),
(1, 'P401', '150 Nguyễn Tuân, Nhân Chính, Thanh Xuân, Hà Nội', 3200000, 26, 2, 'Căn hộ mini khép kín hiện đại, sàn gỗ sồi sáng màu, chỉ việc xách vali vào ở.\n- Full đồ: giường đôi, tủ quần áo âm tường, kệ bếp đá kèm bếp từ đơn, tủ lạnh, bàn học và đèn đọc sách, điều hòa.\n- Tòa nhà có thang máy, hầm để xe rộng, hệ thống PCCC tiêu chuẩn.\n- Gần ĐH Khoa học Tự nhiên và ĐH Khoa học Xã hội & Nhân văn.', 'uploads/rooms/sample_p401.jpg', 'available'),
(1, 'P402', '48 Tạ Quang Bửu, Bách Khoa, Hai Bà Trưng, Hà Nội', 3400000, 28, 3, 'Phòng góc 2 mặt cửa sổ siêu thoáng sáng ngay khu Bách - Kinh - Xây.\n- Không gian rộng 28m² lát sàn gỗ, có giường đôi lớn, sofa nỉ đôi ngồi đọc sách/tiếp bạn, tủ gỗ 3 buồng, bàn học, điều hòa và bình nóng lạnh.\n- Khu bếp tách nhẹ cạnh cửa sổ nên nấu ăn không bị ám mùi vào phòng ngủ.\n- Khu vực an ninh tuyệt đối, hàng xóm toàn sinh viên và người đi làm văn minh.', 'uploads/rooms/sample_p402.jpg', 'available'),
(1, 'P403', '18 Ngõ 92 Nguyễn Khánh Toàn, Quan Hoa, Cầu Giấy, Hà Nội', 3500000, 30, 3, 'Studio full nội thất cao cấp rộng 30m², có cửa kính mở ra ban công đón nắng.\n- Trang bị đồng bộ phong cách Bắc Âu: giường lớn, hệ tủ bếp trên dưới có bồn rửa & tủ lạnh, tủ quần áo lớn, bàn làm việc, điều hòa Inverter.\n- Thang máy tốc độ cao, máy giặt sấy khu vực chung, dọn vệ sinh hành lang hàng tuần.\n- Thuận tiện di chuyển khắp Cầu Giấy - Ba Đình - Đống Đa.', 'uploads/rooms/sample_p403.jpg', 'available');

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
