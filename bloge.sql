-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 20, 2026 at 07:49 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `bloge`
--

-- --------------------------------------------------------

--
-- Table structure for table `api_access_links`
--

CREATE TABLE `api_access_links` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `api_package_slug` varchar(170) NOT NULL,
  `resource_ref` varchar(80) NOT NULL DEFAULT '',
  `api_label` varchar(190) NOT NULL DEFAULT '',
  `origin_url` varchar(255) NOT NULL,
  `sport_api_key_id` int(10) UNSIGNED DEFAULT NULL,
  `sport_api_key` varchar(128) NOT NULL DEFAULT '',
  `sport_allowed_origin_id` int(10) UNSIGNED DEFAULT NULL,
  `sport_plan_type` varchar(50) NOT NULL DEFAULT 'free',
  `sport_key_name` varchar(190) NOT NULL DEFAULT '',
  `allowed_country_names` longtext DEFAULT NULL,
  `allowed_league_ids` longtext DEFAULT NULL,
  `restrict_country_scope` tinyint(1) NOT NULL DEFAULT 0,
  `restrict_league_scope` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(40) NOT NULL DEFAULT 'active',
  `last_synced_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `api_packages`
--

CREATE TABLE `api_packages` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(170) NOT NULL,
  `name` varchar(120) NOT NULL,
  `badge_text` varchar(120) NOT NULL DEFAULT '',
  `theme` varchar(20) NOT NULL DEFAULT 'pro',
  `price` varchar(30) NOT NULL,
  `currency` varchar(20) NOT NULL DEFAULT 'USD',
  `billing_note` varchar(120) NOT NULL DEFAULT '',
  `description` text NOT NULL,
  `included_features` longtext NOT NULL,
  `excluded_features` longtext NOT NULL,
  `cta_text` varchar(120) NOT NULL DEFAULT 'Get Started',
  `cta_url` varchar(255) NOT NULL DEFAULT '',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `app_settings`
--

CREATE TABLE `app_settings` (
  `setting_key` varchar(120) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `app_settings`
--

INSERT INTO `app_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('gmail', '', '2026-04-19 05:57:52'),
('hero_image_url', '', '2026-04-19 05:36:32'),
('hero_side_image_url', 'assets/images/hayachout.png', '2026-04-19 16:02:20'),
('hero_video_url', '/bloge/uploads/hero/hero-video-338362b2.mp4', '2026-04-19 17:23:49'),
('paypal_client_id', 'AafB_4fwCDXbMN99L54zpoDFfJB8uJHF4DxYJYm0G1xjDuNks9yzbY-dnwsMKfYTTYby7ruBm98pnkx_', '2026-04-19 05:36:32'),
('paypal_mode', 'sandbox', '2026-04-19 06:02:42'),
('paypal_secret', 'EOmLdpBTAJ4YKRZY1b2Rav1dC2Cd0axRyofqhe0TZMilvtBAiwKDOIOc7T1Hy99foJ2HomKCvZGWwBsa', '2026-04-19 05:36:32'),
('site_logo', '/bloge/uploads/logos/site-logo-2362222d.png', '2026-04-19 17:45:03'),
('smtp_encryption', 'tls', '2026-04-15 04:48:16'),
('smtp_host', '', '2026-04-15 04:48:16'),
('smtp_pass', '', '2026-04-15 04:48:16'),
('smtp_port', '587', '2026-04-15 04:48:16'),
('smtp_user', '', '2026-04-15 04:48:16'),
('telegram', '', '2026-04-09 02:31:50'),
('whatsapp_label', '0643641248', '2026-04-09 02:35:43'),
('whatsapp_number', '', '2026-04-19 05:57:52'),
('x', '', '2026-04-09 02:31:50');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempt_type` varchar(30) NOT NULL DEFAULT 'login',
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `packages`
--

CREATE TABLE `packages` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(170) NOT NULL,
  `name` varchar(190) NOT NULL,
  `category` varchar(120) NOT NULL,
  `price` varchar(60) NOT NULL,
  `rating` varchar(30) NOT NULL,
  `downloads` varchar(30) NOT NULL,
  `updated_label` varchar(80) NOT NULL,
  `summary` text NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `template_type` varchar(20) NOT NULL DEFAULT 'blogger',
  `xml_path` varchar(255) NOT NULL,
  `project_path` varchar(255) NOT NULL DEFAULT '',
  `gallery_images` longtext DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `package_ratings`
--

CREATE TABLE `package_ratings` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `package_slug` varchar(170) NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `package_slug` varchar(190) NOT NULL,
  `package_type` varchar(50) NOT NULL DEFAULT 'template',
  `paypal_order_id` varchar(190) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) NOT NULL,
  `status` varchar(50) NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_messages`
--

CREATE TABLE `support_messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `topic` varchar(120) NOT NULL,
  `message` text NOT NULL,
  `reply_content` text DEFAULT NULL,
  `status` enum('pending','read','archived') NOT NULL DEFAULT 'pending',
  `replied_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `package_slugs` longtext NOT NULL,
  `api_package_slugs` longtext NOT NULL,
  `bonus_api_package_slug` varchar(170) DEFAULT NULL,
  `bonus_api_expires_at` datetime DEFAULT NULL,
  `api_plan_origins` longtext NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `package_slugs`, `api_package_slugs`, `bonus_api_package_slug`, `bonus_api_expires_at`, `api_plan_origins`, `created_at`) VALUES
(1, 'Admin', 'opsirmiz@gmail.com', '$2y$10$O.kWLIycYr87BLqbWaBMX.z9.rE9OUmcCSOMbhw.dN1JtyeUgD802', 'admin', '[\"fqqqqqfe\"]', '', 'mk7', '2026-05-19 22:43:42', '{\"testv2\":\"http://localhost666777\",\"mk7\":\"http://localhostr43\"}', '2026-04-07 14:23:32');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `api_access_links`
--
ALTER TABLE `api_access_links`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_api_access_user` (`user_id`);

--
-- Indexes for table `api_packages`
--
ALTER TABLE `api_packages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_api_package_slug` (`slug`);

--
-- Indexes for table `app_settings`
--
ALTER TABLE `app_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_attempts_ip_type` (`ip_address`,`attempt_type`),
  ADD KEY `idx_attempts_time` (`attempted_at`);

--
-- Indexes for table `packages`
--
ALTER TABLE `packages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_package_slug` (`slug`);

--
-- Indexes for table `package_ratings`
--
ALTER TABLE `package_ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_package_rating` (`user_id`,`package_slug`),
  ADD KEY `idx_rating_package` (`package_slug`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `paypal_order_id` (`paypal_order_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `support_messages`
--
ALTER TABLE `support_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `api_access_links`
--
ALTER TABLE `api_access_links`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `api_packages`
--
ALTER TABLE `api_packages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `packages`
--
ALTER TABLE `packages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `package_ratings`
--
ALTER TABLE `package_ratings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_messages`
--
ALTER TABLE `support_messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5870;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `package_ratings`
--
ALTER TABLE `package_ratings`
  ADD CONSTRAINT `package_ratings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
