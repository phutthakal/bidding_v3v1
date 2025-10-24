-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 24, 2025 at 11:45 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `biddingv3`
--
CREATE DATABASE IF NOT EXISTS `biddingv3` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `biddingv3`;

-- --------------------------------------------------------

--
-- Table structure for table `auction_rooms`
--

CREATE TABLE `auction_rooms` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `start_at` datetime NOT NULL,
  `end_at` datetime NOT NULL,
  `status` enum('Wait','Open','Close') NOT NULL DEFAULT 'Wait',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `auction_rooms`
--

INSERT INTO `auction_rooms` (`id`, `title`, `description`, `start_at`, `end_at`, `status`, `created_by`, `created_at`) VALUES
(1, 'test', 'test', '2025-10-17 12:00:00', '2025-10-17 13:00:00', 'Close', 1, '2025-10-17 06:28:53'),
(2, 'การประมูลกาว', 'การประมูลกาว', '2025-10-20 10:16:00', '2025-10-21 10:00:00', 'Close', 1, '2025-10-20 03:16:02'),
(3, 'test', 'test', '2025-10-21 12:00:00', '2025-10-31 13:00:00', 'Open', 1, '2025-10-21 03:13:41'),
(4, 'test', 'test', '2025-10-21 10:16:00', '2025-10-31 13:00:00', 'Open', 1, '2025-10-21 03:15:30'),
(5, 'job', 'Job', '2025-10-21 10:28:00', '2025-10-21 10:30:00', 'Close', 1, '2025-10-21 03:28:51');

-- --------------------------------------------------------

--
-- Table structure for table `bids`
--

CREATE TABLE `bids` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `bid_price` decimal(12,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bids`
--

INSERT INTO `bids` (`id`, `item_id`, `user_id`, `bid_price`, `created_at`) VALUES
(1, 12, 1, 29000.00, '2025-10-22 16:36:06'),
(2, 12, 1, 3000000.00, '2025-10-22 16:40:14'),
(3, 13, 0, 1900.00, '2025-10-23 08:02:51'),
(4, 13, 1, 1900.00, '2025-10-23 08:03:55'),
(5, 13, 1, 1900.00, '2025-10-23 08:04:10'),
(6, 13, 1, 20000.00, '2025-10-23 08:04:41'),
(7, 13, 1, 300.00, '2025-10-23 08:08:36'),
(8, 13, 1, 200.00, '2025-10-23 08:13:30'),
(9, 13, 1, 20.00, '2025-10-23 08:17:13'),
(10, 14, 1, 500.00, '2025-10-23 08:31:44'),
(11, 14, 1, 450.00, '2025-10-23 08:32:38'),
(12, 14, 1, 449.00, '2025-10-23 08:33:22'),
(13, 14, 1, 300.00, '2025-10-23 08:47:01'),
(14, 15, 1, 600.00, '2025-10-23 09:36:31'),
(15, 15, 1, 550.00, '2025-10-23 09:37:43'),
(16, 15, 1, 540.00, '2025-10-23 09:41:08'),
(17, 15, 1, 539.00, '2025-10-23 09:43:12'),
(18, 15, 1, 480.00, '2025-10-23 10:03:33'),
(19, 16, 3, 6000.00, '2025-10-24 15:28:11'),
(20, 16, 3, 5700.00, '2025-10-24 15:29:00');

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `starting_price` decimal(12,2) DEFAULT NULL,
  `quantity` decimal(12,3) DEFAULT NULL,
  `unit` varchar(64) NOT NULL,
  `unit1` varchar(64) NOT NULL,
  `status` enum('Wait','Open','Closed') NOT NULL DEFAULT 'Wait',
  `countdown_mode` enum('relative','absolute') NOT NULL DEFAULT 'relative',
  `start_at` datetime DEFAULT NULL,
  `end_at` datetime DEFAULT NULL,
  `countdown_seconds` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `attachment_mime` varchar(128) DEFAULT NULL,
  `attachment_size` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`id`, `room_id`, `title`, `description`, `starting_price`, `quantity`, `unit`, `unit1`, `status`, `countdown_mode`, `start_at`, `end_at`, `countdown_seconds`, `created_by`, `attachment_path`, `attachment_name`, `attachment_mime`, `attachment_size`, `created_at`) VALUES
(1, 4, 'พระ', 'พระ', 3000.00, 1.000, 'บาท', 'องค์', 'Closed', 'absolute', '2025-10-21 10:49:00', '2025-10-21 10:52:00', NULL, 1, 'uploads/2025/10/17ae2e2f3f992b48.png', 'Chocolate-candy-illustration-cartoon-chocolate-chocolate-illustrator-Delicious-candies_503943_wh860.png', 'image/png', 373558, '2025-10-21 03:50:25'),
(2, 4, 'test', 'test', 600.00, 32.000, 'บาท', 'ชิ้น', 'Closed', 'absolute', '2025-10-21 12:09:00', '2025-10-21 12:11:00', NULL, 1, 'uploads/2025/10/d9052901a8542d4d.jpg', 'IMG_20241112_081846.jpg', 'image/jpeg', 642286, '2025-10-21 05:09:59'),
(3, 4, 'ssd', 'ssd', 3000.00, 10.000, 'บาท', 'ชิ้น', 'Closed', 'absolute', '2025-10-21 12:15:00', '2025-10-21 12:20:00', NULL, 1, 'uploads/2025/10/c8f5f36df24ee2e7.png', '2Screenshot_1.png', 'image/png', 127909, '2025-10-21 05:16:10'),
(4, 4, 'บอล', 'บอล', 500.00, 3.000, 'บาท', 'ลูก', 'Closed', 'relative', '2025-10-22 07:54:24', '2025-10-22 08:24:24', 1800, 1, 'uploads/2025/10/094e7f357de4ef67.png', 'สีม่วง สีสัน น่ารัก ทันสมัย ตลาดนัด โปสเตอร์ (5).png', 'image/png', 717403, '2025-10-22 00:54:24'),
(5, 4, 'test', 'test', 500.00, 30.000, 'บาท', 'ชิ้น', 'Closed', 'relative', '2025-10-22 08:36:12', '2025-10-22 08:37:12', 60, 1, NULL, NULL, NULL, NULL, '2025-10-22 01:36:12'),
(6, 4, 'เครื่องจักร', 'เครื่องจักร', 3000000.00, 3.000, 'บาท', 'เครื่อง', 'Closed', 'relative', '2025-10-22 12:01:25', '2025-10-22 12:02:25', 60, 1, NULL, NULL, NULL, NULL, '2025-10-22 05:01:25'),
(7, 4, 'ggg', 'ggg', 3300.00, 2.000, 'บาท', 'ชิ้น', 'Closed', 'relative', '2025-10-22 12:04:59', '2025-10-22 12:05:59', 60, 1, NULL, NULL, NULL, NULL, '2025-10-22 05:04:59'),
(8, 4, 'ผผผ', 'ผผผ', 110.00, 12.000, 'บ', 'kg', 'Closed', 'relative', '2025-10-22 12:06:27', '2025-10-22 12:07:27', 60, 1, NULL, NULL, NULL, NULL, '2025-10-22 05:06:27'),
(9, 4, 'รถ', 'รถ', 20000.00, 1.000, 'บาท', 'คัน', 'Closed', 'relative', '2025-10-22 13:13:58', '2025-10-22 13:14:58', 60, 1, NULL, NULL, NULL, NULL, '2025-10-22 06:13:58'),
(10, 4, 'อาหาร', 'โรงอาหาร กินไร', 200.00, 1.000, 'บาท', 'ชิ้น', 'Closed', 'relative', '2025-10-22 13:34:50', '2025-10-22 13:35:50', 60, 1, NULL, NULL, NULL, NULL, '2025-10-22 06:34:50'),
(11, 4, 'เครื่องจัก', 'เครื่องจัก', 5000000.00, 3.000, 'บาท', 'เครื่อง', 'Closed', 'relative', '2025-10-22 16:22:54', '2025-10-22 16:27:54', 300, 1, NULL, NULL, NULL, NULL, '2025-10-22 09:22:54'),
(12, 4, 'มือกล', 'มือกล', 300000.00, 2.000, 'บาท', 'ชิ้น', 'Closed', 'relative', '2025-10-22 16:33:35', '2025-10-22 16:48:35', 900, 1, NULL, NULL, NULL, NULL, '2025-10-22 09:33:35'),
(13, 4, 'คอม', 'คอม', 2000.00, 2.000, 'บาท', 'เครื่อง', 'Closed', 'relative', '2025-10-23 07:47:36', '2025-10-23 08:17:36', 1800, 1, NULL, NULL, NULL, NULL, '2025-10-23 00:47:36'),
(14, 4, 'Color', 'Color', 500.00, 80.000, 'Price', 'lot', 'Closed', 'absolute', '2025-10-23 08:29:00', '2025-10-23 09:29:00', NULL, 1, NULL, NULL, NULL, NULL, '2025-10-23 01:30:08'),
(15, 4, 'แก้ว', 'แก้ว', 600.00, 300.000, 'บาท', 'ชิ้น', 'Closed', 'absolute', '2025-10-23 09:36:00', '2025-10-23 12:36:00', NULL, 1, NULL, NULL, NULL, NULL, '2025-10-23 02:36:13'),
(16, 4, 'Book', 'Book', 6000.00, 1.000, 'บาท', 'ชิ้น', 'Closed', 'absolute', '2025-10-24 15:26:00', '2025-10-24 16:26:00', NULL, 3, NULL, NULL, NULL, NULL, '2025-10-24 08:26:39');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `company_name` varchar(200) NOT NULL,
  `company_email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nationality` varchar(100) DEFAULT NULL,
  `company_location` varchar(255) DEFAULT NULL,
  `role` enum('Bidder','Admin','Purchasing') NOT NULL DEFAULT 'Bidder',
  `registered_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `first_name`, `last_name`, `company_name`, `company_email`, `password_hash`, `nationality`, `company_location`, `role`, `registered_at`, `updated_at`, `is_active`) VALUES
(1, 'Admin', 'User', 'Acme Co., Ltd.', 'admin@acme.co.th', '', 'Thai', 'Bangkok, Thailand', 'Admin', '2025-10-23 12:06:27', NULL, 1),
(2, 'Somchai', 'Prasert', 'Best Bid Co., Ltd.', 'somchai@bestbid.co.th', '', 'Thai', 'Rayong, Thailand', 'Bidder', '2025-10-23 12:06:27', '2025-10-23 12:08:30', 1),
(3, 'Phutthakal', 'Thammaivses', 'DAI-ICHIPACK', 'phutthakal@dai-ichipack.com', '$2y$10$0eI/wHh1QkPIu1dtk1V4T.MuglOpMYKuvl6lqUAN8G/YV26HAYcY2', 'THAI', 'กม.36 นิคมอุตสาหกรรมเวลโกรว์ 139 ทางคู่ขนาน ถนนบางนา-ตราด ตำบล บางสมัคร อำเภอบางปะกง ฉะเชิงเทรา 24180', 'Admin', '2025-10-24 08:48:28', '2025-10-24 15:12:20', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `auction_rooms`
--
ALTER TABLE `auction_rooms`
  ADD PRIMARY KEY (`id`),
  ADD KEY `status` (`status`,`start_at`),
  ADD KEY `end_at` (`end_at`);

--
-- Indexes for table `bids`
--
ALTER TABLE `bids`
  ADD PRIMARY KEY (`id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_company_email` (`company_email`),
  ADD KEY `idx_last_name` (`last_name`),
  ADD KEY `idx_company_name` (`company_name`),
  ADD KEY `idx_registered_at` (`registered_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `auction_rooms`
--
ALTER TABLE `auction_rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `bids`
--
ALTER TABLE `bids`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bids`
--
ALTER TABLE `bids`
  ADD CONSTRAINT `fk_bids_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`);

--
-- Constraints for table `items`
--
ALTER TABLE `items`
  ADD CONSTRAINT `fk_items_room` FOREIGN KEY (`room_id`) REFERENCES `auction_rooms` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
