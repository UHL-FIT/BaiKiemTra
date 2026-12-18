-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: phongtro
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `phongtro`
--

/*!40000 DROP DATABASE IF EXISTS `phongtro`*/;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `phongtro` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `phongtro`;

--
-- Table structure for table `conversation_reads`
--

DROP TABLE IF EXISTS `conversation_reads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `conversation_reads` (
  `conversation_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `last_read_message_id` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`conversation_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `conversation_reads_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `conversation_reads_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `conversation_reads`
--

LOCK TABLES `conversation_reads` WRITE;
/*!40000 ALTER TABLE `conversation_reads` DISABLE KEYS */;
/*!40000 ALTER TABLE `conversation_reads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `conversations`
--

DROP TABLE IF EXISTS `conversations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `conversations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` enum('direct','support') NOT NULL,
  `user_one_id` int(11) NOT NULL,
  `user_two_id` int(11) DEFAULT NULL,
  `room_id` int(11) DEFAULT NULL,
  `last_message_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_conversation` (`type`,`user_one_id`,`user_two_id`),
  KEY `user_one_id` (`user_one_id`),
  KEY `user_two_id` (`user_two_id`),
  KEY `room_id` (`room_id`),
  CONSTRAINT `conversations_ibfk_1` FOREIGN KEY (`user_one_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `conversations_ibfk_2` FOREIGN KEY (`user_two_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `conversations_ibfk_3` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `conversations`
--

LOCK TABLES `conversations` WRITE;
/*!40000 ALTER TABLE `conversations` DISABLE KEYS */;
/*!40000 ALTER TABLE `conversations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `conversation_id` int(11) NOT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `body` text DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `attachment_type` enum('image','video') DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `attachment_mime` varchar(100) DEFAULT NULL,
  `attachment_size` bigint(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_conv_id` (`conversation_id`,`id`),
  KEY `sender_id` (`sender_id`),
  CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payment_shares`
--

DROP TABLE IF EXISTS `payment_shares`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_shares` (
  `payment_id` int(11) NOT NULL,
  `member_no` tinyint(3) unsigned NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `amount` int(11) NOT NULL,
  `reported_at` datetime DEFAULT NULL,
  PRIMARY KEY (`payment_id`,`member_no`),
  CONSTRAINT `payment_shares_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_shares`
--

LOCK TABLES `payment_shares` WRITE;
/*!40000 ALTER TABLE `payment_shares` DISABLE KEYS */;
/*!40000 ALTER TABLE `payment_shares` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `landlord_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `code` varchar(20) NOT NULL,
  `amount` int(11) NOT NULL,
  `fee_amount` int(11) NOT NULL,
  `payout_amount` int(11) NOT NULL,
  `status` enum('awaiting_payment','pending_confirm','held','released','refunded','cancelled') NOT NULL DEFAULT 'awaiting_payment',
  `paid_at` datetime DEFAULT NULL,
  `held_at` datetime DEFAULT NULL,
  `released_at` datetime DEFAULT NULL,
  `refunded_at` datetime DEFAULT NULL,
  `confirmed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_id` (`request_id`),
  UNIQUE KEY `code` (`code`),
  KEY `student_id` (`student_id`),
  KEY `landlord_id` (`landlord_id`),
  KEY `room_id` (`room_id`),
  KEY `confirmed_by` (`confirmed_by`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `rental_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_ibfk_3` FOREIGN KEY (`landlord_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_ibfk_4` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_ibfk_5` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,1,2,1,1,'PT000001',5000000,250000,4750000,'awaiting_payment',NULL,NULL,NULL,NULL,NULL,'2026-12-16 15:18:06');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rental_requests`
--

DROP TABLE IF EXISTS `rental_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rental_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `message` text DEFAULT NULL,
  `occupant_count` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `room_id` (`room_id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `rental_requests_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `rental_requests_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rental_requests`
--

LOCK TABLES `rental_requests` WRITE;
/*!40000 ALTER TABLE `rental_requests` DISABLE KEYS */;
INSERT INTO `rental_requests` VALUES (1,1,2,'Em là sinh viên năm 2, muốn xem phòng vào cuối tuần ạ.',1,'pending','2026-12-16 15:18:06'),(2,2,2,'Em muốn thuê phòng này từ đầu tháng sau.',1,'rejected','2026-12-16 15:18:06');
/*!40000 ALTER TABLE `rental_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `room_photos`
--

DROP TABLE IF EXISTS `room_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_photos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_id` int(11) NOT NULL,
  `image` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `room_id` (`room_id`),
  CONSTRAINT `room_photos_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `room_photos`
--

LOCK TABLES `room_photos` WRITE;
/*!40000 ALTER TABLE `room_photos` DISABLE KEYS */;
INSERT INTO `room_photos` VALUES (1,1,'uploads/rooms/sample_p101_bed.jpg'),(2,1,'uploads/rooms/sample_p101_feature.jpg'),(3,1,'uploads/rooms/sample_p101_bath.jpg'),(4,2,'uploads/rooms/sample_p102_bed.jpg'),(5,2,'uploads/rooms/sample_p102_feature.jpg'),(6,2,'uploads/rooms/sample_p102_bath.jpg'),(7,3,'uploads/rooms/sample_p201_bed.jpg'),(8,3,'uploads/rooms/sample_p201_feature.jpg'),(9,3,'uploads/rooms/sample_p201_bath.jpg'),(10,4,'uploads/rooms/sample_hn305_bed.jpg'),(11,4,'uploads/rooms/sample_hn305_feature.jpg'),(12,4,'uploads/rooms/sample_hn305_bath.jpg'),(13,5,'uploads/rooms/sample_hl308_bed.jpg'),(14,5,'uploads/rooms/sample_hl308_feature.jpg'),(15,5,'uploads/rooms/sample_hl308_bath.jpg'),(16,6,'uploads/rooms/sample_hn307_bed.jpg'),(17,6,'uploads/rooms/sample_hn307_feature.jpg'),(18,6,'uploads/rooms/sample_hn307_bath.jpg'),(19,7,'uploads/rooms/sample_hl310_bed.jpg'),(20,7,'uploads/rooms/sample_hl310_feature.jpg'),(21,7,'uploads/rooms/sample_hl310_bath.jpg'),(22,8,'uploads/rooms/sample_hn303_bed.jpg'),(23,8,'uploads/rooms/sample_hn303_feature.jpg'),(24,8,'uploads/rooms/sample_hn303_bath.jpg'),(25,9,'uploads/rooms/sample_hl304_bed.jpg'),(26,9,'uploads/rooms/sample_hl304_feature.jpg'),(27,9,'uploads/rooms/sample_hl304_bath.jpg'),(28,10,'uploads/rooms/sample_hn309_bed.jpg'),(29,10,'uploads/rooms/sample_hn309_feature.jpg'),(30,10,'uploads/rooms/sample_hn309_bath.jpg'),(31,11,'uploads/rooms/sample_hl306_bed.jpg'),(32,11,'uploads/rooms/sample_hl306_feature.jpg'),(33,11,'uploads/rooms/sample_hl306_bath.jpg'),(34,12,'uploads/rooms/sample_hn302_bed.jpg'),(35,12,'uploads/rooms/sample_hn302_feature.jpg'),(36,12,'uploads/rooms/sample_hn302_bath.jpg'),(37,13,'uploads/rooms/sample_hl301_bed.jpg'),(38,13,'uploads/rooms/sample_hl301_feature.jpg'),(39,13,'uploads/rooms/sample_hl301_bath.jpg');
/*!40000 ALTER TABLE `room_photos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rooms`
--

DROP TABLE IF EXISTS `rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rooms` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `owner_id` int(11) NOT NULL,
  `room_code` varchar(50) NOT NULL,
  `address` varchar(255) NOT NULL,
  `price` int(11) NOT NULL,
  `area` float DEFAULT NULL,
  `max_people` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('available','rented') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `owner_id` (`owner_id`),
  CONSTRAINT `rooms_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rooms`
--

LOCK TABLES `rooms` WRITE;
/*!40000 ALTER TABLE `rooms` DISABLE KEYS */;
INSERT INTO `rooms` VALUES (1,1,'P101','12 Nguyễn Trãi, Thanh Xuân, Hà Nội',2500000,20,2,'Cửa sổ lớn đón ánh sáng tự nhiên, bàn học kê cạnh tủ quần áo. Phòng có giường đơn và điều hòa, phù hợp với sinh viên muốn có góc học tập riêng gần trường.','uploads/rooms/sample_p101.jpg','available','2026-12-16 15:18:05'),(2,1,'P102','12 Nguyễn Trãi, Thanh Xuân, Hà Nội',3000000,25,3,'Ban công đón nắng, bếp riêng có sẵn bồn rửa và tủ bếp. Phòng có điều hòa, giường đôi và bàn học cạnh cửa kính. Không gian 25 m² cho nhóm tối đa 3 người.','uploads/rooms/sample_p102.jpg','available','2026-12-16 15:18:05'),(3,1,'P201','45 Lê Văn Lương, Cầu Giấy, Hà Nội',2000000,18,2,'Góc học tập bên cửa sổ, có Wi-Fi và điều hòa. Phòng được bố trí sẵn giường, tủ quần áo và bàn gỗ, phù hợp cho 1–2 người ở khu vực Cầu Giấy.','uploads/rooms/sample_p201.jpg','rented','2026-12-16 15:18:05'),(4,1,'HN305','Ngõ Quan Hoa, Cầu Giấy, Hà Nội',1850000,16,1,'Phòng đơn có hai mặt cửa sổ và rèm tre để điều chỉnh ánh sáng. Giường thấp đặt ở góc phòng, kệ sách ngăn cách với bàn học có đèn riêng. Phù hợp nếu bạn muốn ở một mình.','uploads/rooms/sample_hn305.jpg','available','2026-12-16 15:18:06'),(5,1,'HL308','Đường Nguyễn Văn Cừ, Hồng Hà, Hạ Long',3200000,32,4,'Hai giường tầng bằng gỗ tạo bốn chỗ ngủ riêng, có thang và thanh chắn phía trên. Bàn học đôi đặt sát cửa sổ nhìn ra hàng cây. Lối đi giữa phòng đủ rộng để cả nhóm sinh hoạt.','uploads/rooms/sample_hl308.jpg','available','2026-12-16 15:18:06'),(6,1,'HN307','Phố Khâm Thiên, Đống Đa, Hà Nội',2700000,23,2,'Phòng áp mái có tường gạch đỏ và cửa sổ rộng nhìn ra các mái nhà. Bàn làm việc dài đặt đối diện giường đôi, bên cạnh có đèn đọc sách và kệ treo tường.','uploads/rooms/sample_hn307.jpg','available','2026-12-16 15:18:06'),(7,1,'HL310','Đường Vườn Đào, Bãi Cháy, Hạ Long',2900000,26,2,'Phòng tầng trệt mở thẳng ra sân nhỏ có cây xanh và ghế ngồi. Bên trong có giường đôi, bàn làm việc cạnh cửa sổ và kệ gỗ. Cửa kính gấp giúp mở rộng không gian vào ban ngày.','uploads/rooms/sample_hl310.jpg','available','2026-12-16 15:18:06'),(8,1,'HN303','Đường Nguyễn Xiển, Thanh Xuân, Hà Nội',2600000,22,2,'Hai giường đơn kê song song, mỗi bên có kệ để đồ riêng. Bàn dài dưới cửa sổ đủ cho hai người cùng học. Phòng có điều hòa và rèm che nắng.','uploads/rooms/sample_hn303.jpg','available','2026-12-16 15:18:06'),(9,1,'HL304','Đường Hải Long, Hồng Hải, Hạ Long',3150000,29,3,'Khu bếp riêng có tủ lạnh, bồn rửa và quầy ăn gỗ với hai ghế cao. Vách nan gỗ ngăn góc bếp với giường ngủ mà vẫn giữ được ánh sáng từ cửa sổ lớn.','uploads/rooms/sample_hl304.jpg','available','2026-12-16 15:18:06'),(10,1,'HN309','Đường Trần Quốc Hoàn, Cầu Giấy, Hà Nội',2950000,24,2,'Bệ cửa sổ rộng có đệm ngồi đọc sách, bên dưới là tủ gỗ đựng đồ. Phòng có giường đôi, giá sách cao và bàn học riêng nhìn ra tán cây.','uploads/rooms/sample_hn309.jpg','available','2026-12-16 15:18:06'),(11,1,'HL306','Đường Trần Quốc Nghiễn, Hạ Long',3600000,28,2,'Ban công có bàn ghế nhỏ nhìn ra vịnh Hạ Long. Cửa kính trượt và rèm hai lớp giúp điều chỉnh ánh sáng. Phòng có điều hòa, giường đôi, tủ quần áo và bàn làm việc.','uploads/rooms/sample_hl306.jpg','available','2026-12-16 15:18:06'),(12,1,'HN302','Phố Đặng Văn Ngữ, Đống Đa, Hà Nội',2850000,21,2,'Cửa vòm mở ra ban công trồng cây, đón ánh sáng buổi sáng. Phòng có giường đôi với đầu giường đan mây, bàn nhỏ và đèn thả. Rèm dày giúp che nắng khi cần.','uploads/rooms/sample_hn302.jpg','available','2026-12-16 15:18:06'),(13,1,'HL301','Đường Cao Thắng, Hạ Long',2400000,24,2,'Gác lửng bằng gỗ dành cho chỗ ngủ, phía dưới có sofa và bàn trà. Các bậc thang tích hợp ngăn kéo để cất đồ. Góc học tập cạnh cửa sổ lớn nhìn ra đường có bóng cây.','uploads/rooms/sample_hl301.jpg','available','2026-12-16 15:18:06');
/*!40000 ALTER TABLE `rooms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `support_queue`
--

DROP TABLE IF EXISTS `support_queue`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `support_queue` (
  `conversation_id` int(11) NOT NULL,
  `message_id` int(11) NOT NULL,
  `topic` enum('payment','refund','staff') NOT NULL,
  PRIMARY KEY (`conversation_id`),
  KEY `message_id` (`message_id`),
  CONSTRAINT `support_queue_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `support_queue_ibfk_2` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `support_queue`
--

LOCK TABLES `support_queue` WRITE;
/*!40000 ALTER TABLE `support_queue` DISABLE KEYS */;
/*!40000 ALTER TABLE `support_queue` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tenants`
--

DROP TABLE IF EXISTS `tenants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tenants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `landlord_id` int(11) NOT NULL,
  `room_id` int(11) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `id_card` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `landlord_id` (`landlord_id`),
  KEY `room_id` (`room_id`),
  CONSTRAINT `tenants_ibfk_1` FOREIGN KEY (`landlord_id`) REFERENCES `users` (`id`),
  CONSTRAINT `tenants_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tenants`
--

LOCK TABLES `tenants` WRITE;
/*!40000 ALTER TABLE `tenants` DISABLE KEYS */;
INSERT INTO `tenants` VALUES (1,1,3,'Lê Minh Khoa','0903333333','khoa@test.com',NULL,'2026-12-16 15:18:05');
/*!40000 ALTER TABLE `tenants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','landlord','admin') NOT NULL DEFAULT 'student',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Nguyễn Văn Chủ','chutro@test.com','0901111111','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','landlord','2026-12-16 15:18:05'),(2,'Trần Thị Sinh Viên','sinhvien@test.com','0902222222','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student','2026-12-16 15:18:05'),(3,'Nhân viên hỗ trợ','admin@test.com','0909999999','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin','2026-12-16 15:18:06');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-18 14:54:38
