-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Jan 30, 2026 at 07:26 PM
-- Server version: 8.0.45
-- PHP Version: 8.4.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `web1221192_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `cart_item_id` int UNSIGNED NOT NULL,
  `user_id` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `service_id` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `qty` int NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int NOT NULL,
  `category_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`) VALUES
(2, 'Design'),
(8, 'Digital Marketing'),
(6, 'Graphic Design'),
(4, 'Marketing'),
(1, 'Programming'),
(5, 'Translation'),
(7, 'Web Design'),
(9, 'Web Services'),
(3, 'Writing'),
(10, 'Writing & Translation');

-- --------------------------------------------------------

--
-- Table structure for table `file_attachments`
--

CREATE TABLE `file_attachments` (
  `file_id` int NOT NULL,
  `order_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_filename` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size` int NOT NULL,
  `mime_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'application/octet-stream',
  `file_type` enum('requirement','deliverable','revision') COLLATE utf8mb4_unicode_ci NOT NULL,
  `upload_timestamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `freelancer_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `service_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `service_title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `delivery_time` int NOT NULL,
  `revisions_included` int NOT NULL,
  `requirements` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `deliverable_notes` text COLLATE utf8mb4_unicode_ci,
  `status` enum('Pending','In Progress','Delivered','Completed','Revision Requested','Cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expected_delivery` date NOT NULL,
  `completion_date` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int UNSIGNED NOT NULL,
  `order_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `service_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `qty` int NOT NULL DEFAULT '1',
  `unit_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(10,2) NOT NULL DEFAULT '0.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `revision_requests`
--

CREATE TABLE `revision_requests` (
  `revision_id` int NOT NULL,
  `order_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `revision_notes` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `revision_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `request_status` enum('Pending','Accepted','Rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `request_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `response_date` timestamp NULL DEFAULT NULL,
  `freelancer_response` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `service_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `freelancer_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subcategory` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `delivery_time` int NOT NULL,
  `revisions_included` int NOT NULL,
  `image_1` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_2` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_3` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `featured_status` enum('Yes','No') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'No',
  `created_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`service_id`, `freelancer_id`, `title`, `category`, `subcategory`, `description`, `price`, `delivery_time`, `revisions_included`, `image_1`, `image_2`, `image_3`, `status`, `featured_status`, `created_date`) VALUES
('1000000001', '9876543210', 'Article Writing', 'Writing', 'Articles', 'I will write a clear and well-structured article in simple English, based on your topic and instructions.', 120.00, 2, 1, 'assets/images/services/service-1.jpg', NULL, NULL, 'Active', 'No', '2026-01-14 18:53:23'),
('1000000002', '9876543210', 'English to Arabic Translation', 'Translation', 'General Translation', 'I will translate your text from English to Arabic while keeping the meaning natural and easy to understand.', 80.00, 2, 1, 'assets/images/services/service-2.jpg', NULL, NULL, 'Active', 'No', '2026-01-14 18:53:23'),
('1000000003', '9876543210', 'Arabic to English Translation', 'Translation', 'General Translation', 'I will translate your content from Arabic to English with correct grammar and clear wording.', 80.00, 2, 1, 'assets/images/services/service-3.jpg', NULL, NULL, 'Active', 'No', '2026-01-14 18:53:23'),
('1000000004', '9876543210', 'Social Media Post Design', 'Graphic Design', 'Social Media', 'I will design clean and attractive social media posts that match your brand style.', 150.00, 3, 2, 'assets/images/services/service-4.jpg', NULL, NULL, 'Active', 'Yes', '2026-01-14 18:53:23'),
('1000000005', '9876543210', 'Logo Design', 'Graphic Design', 'Branding', 'I will design a simple and professional logo that represents your business clearly.', 200.00, 4, 2, 'assets/images/services/service-5.jpg', NULL, NULL, 'Active', 'No', '2026-01-14 18:53:23'),
('1000000006', '9876543210', 'Landing Page Website', 'Web Design', 'Landing Page', 'I will build a simple landing page for your business with clear sections and modern layout.', 450.00, 5, 1, 'assets/images/services/service-6.jpg', NULL, NULL, 'Active', 'No', '2026-01-14 18:53:23'),
('1000000007', '9876543210', 'Website Content Writing', 'Writing', 'Website Content', 'I will write clear and friendly content for your website pages such as About Us and Services.', 180.00, 3, 1, 'assets/images/services/service-7.jpg', NULL, NULL, 'Active', 'No', '2026-01-14 18:53:23'),
('1000000008', '9876543210', 'Content Management', 'Digital Marketing', 'Content Management', 'I will manage and organize your content plan and keep your pages updated regularly.', 300.00, 7, 1, 'assets/images/services/service-7.jpg', NULL, NULL, 'Active', 'No', '2026-01-14 18:53:23'),
('1000000009', '9876543210', 'Basic SEO Optimization', 'Digital Marketing', 'SEO', 'I will improve your website basics for search engines such as titles, descriptions, and keywords.', 250.00, 4, 1, 'assets/images/services/service-7.jpg', NULL, NULL, 'Active', 'No', '2026-01-14 18:53:23'),
('1000000010', '9876543210', 'Simple Website Maintenance', 'Web Services', 'Maintenance', 'I will fix small website issues and make simple updates when needed.', 150.00, 2, 1, 'assets/images/services/service-7.jpg', NULL, NULL, 'Active', 'No', '2026-01-14 18:53:23'),
('2588258752', '3581771907', 'aa', 'aa', 'aa', 'aa', 70.00, 7, 1, '', NULL, NULL, 'Active', 'No', '2026-01-30 15:53:26'),
('5555555555', '9876543210', 'Logo Design', 'Graphic Design', 'Logo Design', 'Clean logo and branding visuals for your business.', 80.00, 3, 2, 'assets/images/services/service-5555555555.jpg', NULL, NULL, 'Active', 'No', '2026-01-07 11:01:27'),
('6666666666', '9876543210', 'Content Writing', 'Writing & Translation', 'Content Writing', 'Engaging website/blog content, SEO-friendly.', 60.00, 2, 1, 'assets/images/services/service-6666666666.jpg', NULL, NULL, 'Active', 'Yes', '2026-01-07 11:01:27');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `first_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `country` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `city` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('Client','Freelancer') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `profile_photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `registration_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `rating` decimal(2,1) NOT NULL DEFAULT '0.0',
  `bio` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `first_name`, `last_name`, `email`, `password`, `phone`, `country`, `city`, `role`, `status`, `profile_photo`, `registration_date`, `rating`, `bio`) VALUES
('1234567890', 'Test', 'Client', 'client@test.com', '$2y$10$CwTycUXWue0Thq9StjUM0uJ8yQk0wq8nq3Xn2Zzq5w3j3w0m9d1aK', '0590000000', 'Palestine', 'Ramallah', 'Client', 'Active', NULL, '2026-01-07 11:01:17', 0.0, NULL),
('1393627994', 'test', 'fs', 'fs@gmail.com', '$2y$12$NRXA1ALpYwXQGdOffGXCFOW2AgXG6ZpQo.ppNNKjW1nzDnrdh56oy', '0595253558', 'Palestine', 'nablus', 'Freelancer', 'Active', NULL, '2026-01-30 13:05:03', 0.0, NULL),
('3581771907', 'fl', '', 'free@gmail.com', '$2y$12$tcFnQYNUKpJ0aI36QcD22eDrX9MGNl8wg1nWBe6imzAm7MasmMRsW', '0595253558', 'Palestine', 'nablus', 'Freelancer', 'Active', NULL, '2026-01-30 14:48:15', 0.0, NULL),
('4627759791', 'Client', '', 'Client@gmail.com', '$2y$12$aiAesHHhRn6q89d2K9eaE.fd6FaLADL7DJAcmiGyM3eCfDB6aGqI6', '0595253558', 'Palestine', 'nablus', 'Client', 'Active', NULL, '2026-01-30 17:00:14', 0.0, NULL),
('5992661617', 'Alaa', 'Haj Ali', 'Test@gmail.com', '$2y$12$xYfKwFlAin29FiE4uJYIjOElbuivaCn7t/iyD0U4SmcdFHhIOlBji', '0595253558', 'Palestine', 'nablus', 'Client', 'Active', NULL, '2026-01-29 19:00:58', 0.0, NULL),
('9876543210', 'Test', 'Freelancer', 'freelancer@test.com', '$2y$10$CwTycUXWue0Thq9StjUM0uJ8yQk0wq8nq3Xn2Zzq5w3j3w0m9d1aK', '0591111111', 'Palestine', 'Birzeit', 'Freelancer', 'Active', NULL, '2026-01-07 11:01:17', 0.0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_bios`
--

CREATE TABLE `user_bios` (
  `user_id` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `bio` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`cart_item_id`),
  ADD UNIQUE KEY `uq_user_service` (`user_id`,`service_id`),
  ADD KEY `fk_cart_service` (`service_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`),
  ADD UNIQUE KEY `uq_category_name` (`category_name`);

--
-- Indexes for table `file_attachments`
--
ALTER TABLE `file_attachments`
  ADD PRIMARY KEY (`file_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `idx_files_order_id` (`order_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `freelancer_id` (`freelancer_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `idx_orders_client_id` (`client_id`),
  ADD KEY `idx_orders_freelancer_id` (`freelancer_id`),
  ADD KEY `idx_orders_service_id` (`service_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `idx_items_order` (`order_id`),
  ADD KEY `idx_items_service` (`service_id`);

--
-- Indexes for table `revision_requests`
--
ALTER TABLE `revision_requests`
  ADD PRIMARY KEY (`revision_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `idx_revisions_order_id` (`order_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`service_id`),
  ADD KEY `freelancer_id` (`freelancer_id`),
  ADD KEY `idx_services_freelancer_id` (`freelancer_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_bios`
--
ALTER TABLE `user_bios`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `cart_item_id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `file_attachments`
--
ALTER TABLE `file_attachments`
  MODIFY `file_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `revision_requests`
--
ALTER TABLE `revision_requests`
  MODIFY `revision_id` int NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cart_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `file_attachments`
--
ALTER TABLE `file_attachments`
  ADD CONSTRAINT `file_attachments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_files_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_client` FOREIGN KEY (`client_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_orders_freelancer` FOREIGN KEY (`freelancer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_orders_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`freelancer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_items_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON DELETE CASCADE;

--
-- Constraints for table `revision_requests`
--
ALTER TABLE `revision_requests`
  ADD CONSTRAINT `fk_revisions_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `revision_requests_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `services`
--
ALTER TABLE `services`
  ADD CONSTRAINT `fk_services_freelancer` FOREIGN KEY (`freelancer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `user_bios`
--
ALTER TABLE `user_bios`
  ADD CONSTRAINT `fk_user_bios_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
