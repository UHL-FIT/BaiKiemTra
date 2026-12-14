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
