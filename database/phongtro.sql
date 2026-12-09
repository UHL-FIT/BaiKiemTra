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

INSERT INTO rooms (owner_id, room_code, address, price, area, max_people, description, status) VALUES
(1, 'P101', '12 Nguyễn Trãi, Thanh Xuân, Hà Nội', 2500000, 20, 2, 'Phòng sạch sẽ, có điều hòa, gần trường.', 'available'),
(1, 'P102', '12 Nguyễn Trãi, Thanh Xuân, Hà Nội', 3000000, 25, 3, 'Phòng rộng, có ban công, có chỗ nấu ăn.', 'available'),
(1, 'P201', '45 Lê Văn Lương, Cầu Giấy, Hà Nội', 2000000, 18, 2, 'Phòng giá rẻ, an ninh tốt, có wifi.', 'rented');

INSERT INTO tenants (landlord_id, room_id, full_name, phone, email) VALUES
(1, 3, 'Lê Minh Khoa', '0903333333', 'khoa@test.com');

INSERT INTO rental_requests (room_id, student_id, message, status) VALUES
(1, 2, 'Em là sinh viên năm 2, muốn xem phòng vào cuối tuần ạ.', 'pending'),
(2, 2, 'Em muốn thuê phòng này từ đầu tháng sau.', 'rejected');