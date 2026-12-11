-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 09, 2026 at 03:30 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `rice_grain_dryer`
--

-- --------------------------------------------------------

--
-- Table structure for table `devices`
--

CREATE TABLE `devices` (
  `device_id` int(10) UNSIGNED NOT NULL,
  `organization_id` int(10) UNSIGNED NOT NULL,
  `device_uid` varchar(80) NOT NULL,
  `device_name` varchar(120) NOT NULL,
  `api_key_hash` char(64) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_seen_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `devices`
--

INSERT INTO `devices` (`device_id`, `organization_id`, `device_uid`, `device_name`, `api_key_hash`, `is_active`, `last_seen_at`, `created_at`) VALUES
(1, 1, 'RGD-Device-001', 'Manangkil_Dryer', 'b5accf006a04cbc22842ea9c60fe09ef2249f784a26d6f7569b38e3e59271496', 1, '2026-12-09 19:48:56', '2026-12-09 09:46:11'),
(2, 1, 'RGD-Device-002', 'Manangkil_Dryer', '0d83b3ad695cb0235349a0f4ea58e6b30dc33f5be9e3d2c722aeea79b4902233', 1, '2026-12-09 19:55:17', '2026-12-09 11:45:05'),
(4, 1, 'RGD-Device-003', 'Manangkil_Dryer(2)', 'bf6b2d0d52effe2affc4f304db7d765f26924f9f55f52e28d472e822b2e28547', 1, NULL, '2026-12-09 11:57:00');

-- --------------------------------------------------------

--
-- Table structure for table `device_commands`
--

CREATE TABLE `device_commands` (
  `command_id` bigint(20) UNSIGNED NOT NULL,
  `device_id` int(10) UNSIGNED NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `command_type` enum('FAN_MODE','FAN_STATUS','ROOF_MODE','ROOF_STATUS','MIXING_STATUS') NOT NULL,
  `command_value` varchar(20) NOT NULL,
  `command_state` enum('PENDING','SENT','ACKNOWLEDGED','FAILED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sent_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `device_commands`
--

INSERT INTO `device_commands` (`command_id`, `device_id`, `created_by`, `command_type`, `command_value`, `command_state`, `created_at`, `sent_at`, `completed_at`) VALUES
(1, 1, 2, 'FAN_STATUS', 'ON', 'CANCELLED', '2026-12-09 11:23:49', '2026-12-09 19:23:50', NULL),
(2, 1, 2, 'FAN_MODE', 'MANUAL', 'CANCELLED', '2026-12-09 11:23:49', '2026-12-09 19:23:50', NULL),
(3, 1, 2, 'ROOF_STATUS', 'OPEN', 'CANCELLED', '2026-12-09 11:24:09', '2026-12-09 19:24:11', NULL),
(4, 1, 2, 'ROOF_MODE', 'MANUAL', 'CANCELLED', '2026-12-09 11:24:09', '2026-12-09 19:24:11', NULL),
(5, 1, 2, 'ROOF_STATUS', 'OPEN', 'ACKNOWLEDGED', '2026-12-09 11:24:20', '2026-12-09 19:24:21', '2026-12-09 19:24:26'),
(6, 1, 2, 'ROOF_MODE', 'MANUAL', 'CANCELLED', '2026-12-09 11:24:20', '2026-12-09 19:24:21', NULL),
(7, 1, 2, 'FAN_STATUS', 'ON', 'CANCELLED', '2026-12-09 11:24:37', '2026-12-09 19:24:38', NULL),
(8, 1, 2, 'FAN_MODE', 'MANUAL', 'CANCELLED', '2026-12-09 11:24:37', '2026-12-09 19:24:38', NULL),
(9, 1, 2, 'FAN_STATUS', 'ON', 'CANCELLED', '2026-12-09 11:25:21', '2026-12-09 19:25:23', NULL),
(10, 1, 2, 'FAN_MODE', 'MANUAL', 'ACKNOWLEDGED', '2026-12-09 11:25:21', '2026-12-09 19:25:23', '2026-12-09 19:25:24'),
(11, 1, 2, 'ROOF_STATUS', 'OPEN', 'SENT', '2026-12-09 11:25:33', '2026-12-09 19:25:33', NULL),
(12, 1, 2, 'ROOF_MODE', 'MANUAL', 'ACKNOWLEDGED', '2026-12-09 11:25:33', '2026-12-09 19:25:33', '2026-12-09 19:25:34'),
(13, 1, 2, 'FAN_STATUS', 'ON', 'CANCELLED', '2026-12-09 11:26:52', '2026-12-09 19:26:54', NULL),
(14, 1, 2, 'FAN_MODE', 'MANUAL', 'ACKNOWLEDGED', '2026-12-09 11:26:52', NULL, '2026-12-09 19:26:52'),
(15, 1, 2, 'FAN_STATUS', 'ON', 'CANCELLED', '2026-12-09 11:27:01', '2026-12-09 19:27:02', NULL),
(16, 1, 2, 'FAN_MODE', 'MANUAL', 'ACKNOWLEDGED', '2026-12-09 11:27:01', '2026-12-09 19:27:02', '2026-12-09 19:27:02'),
(17, 1, 2, 'FAN_STATUS', 'ON', 'ACKNOWLEDGED', '2026-12-09 11:27:14', '2026-12-09 19:27:15', '2026-12-09 19:27:18'),
(18, 1, 2, 'FAN_MODE', 'MANUAL', 'ACKNOWLEDGED', '2026-12-09 11:27:14', '2026-12-09 19:27:15', '2026-12-09 19:27:18');

-- --------------------------------------------------------

--
-- Table structure for table `device_status`
--

CREATE TABLE `device_status` (
  `status_id` int(10) UNSIGNED NOT NULL,
  `device_id` int(10) UNSIGNED NOT NULL,
  `fan_status` enum('ON','OFF','UNKNOWN') NOT NULL DEFAULT 'UNKNOWN',
  `fan_mode` enum('AUTO','MANUAL') NOT NULL DEFAULT 'AUTO',
  `roof_status` enum('OPEN','CLOSED','MOVING','UNKNOWN') NOT NULL DEFAULT 'UNKNOWN',
  `roof_mode` enum('AUTO','MANUAL') NOT NULL DEFAULT 'AUTO',
  `mixing_status` enum('RUNNING','STOPPED','UNKNOWN') NOT NULL DEFAULT 'UNKNOWN',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `device_status`
--

INSERT INTO `device_status` (`status_id`, `device_id`, `fan_status`, `fan_mode`, `roof_status`, `roof_mode`, `mixing_status`, `updated_at`) VALUES
(1, 1, 'OFF', 'MANUAL', 'CLOSED', 'MANUAL', 'STOPPED', '2026-12-09 11:48:56'),
(73, 2, 'OFF', 'AUTO', 'CLOSED', 'AUTO', 'STOPPED', '2026-12-09 11:55:16'),
(178, 4, 'UNKNOWN', 'AUTO', 'UNKNOWN', 'AUTO', 'UNKNOWN', '2026-12-09 11:57:00');

-- --------------------------------------------------------

--
-- Table structure for table `organizations`
--

CREATE TABLE `organizations` (
  `organization_id` int(10) UNSIGNED NOT NULL,
  `organization_name` varchar(150) NOT NULL,
  `organization_type` enum('farmer','cooperative') NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organizations`
--

INSERT INTO `organizations` (`organization_id`, `organization_name`, `organization_type`, `created_by`, `is_active`, `created_at`) VALUES
(1, 'XYZ Cooperative', 'cooperative', 1, 1, '2026-12-09 09:44:41'),
(2, 'J&C Cooperative', 'farmer', 1, 1, '2026-12-09 13:12:21');

-- --------------------------------------------------------

--
-- Table structure for table `organization_members`
--

CREATE TABLE `organization_members` (
  `membership_id` int(10) UNSIGNED NOT NULL,
  `organization_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `membership_role` enum('farmer','cooperative_admin','operator') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organization_members`
--

INSERT INTO `organization_members` (`membership_id`, `organization_id`, `user_id`, `membership_role`, `is_active`, `joined_at`) VALUES
(1, 1, 2, 'cooperative_admin', 1, '2026-12-09 09:44:41'),
(2, 2, 3, 'farmer', 1, '2026-12-09 13:12:21');

-- --------------------------------------------------------

--
-- Table structure for table `sensor_readings`
--

CREATE TABLE `sensor_readings` (
  `reading_id` bigint(20) UNSIGNED NOT NULL,
  `device_id` int(10) UNSIGNED NOT NULL,
  `temperature_c` decimal(6,2) DEFAULT NULL,
  `rice_moisture_percent` decimal(6,2) DEFAULT NULL,
  `light_level` int(11) DEFAULT NULL,
  `rain_value` int(11) DEFAULT NULL,
  `rain_detected` tinyint(1) DEFAULT NULL,
  `weather_condition` enum('SUNNY','CLOUDY','DARK','RAIN','UNKNOWN') NOT NULL DEFAULT 'UNKNOWN',
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sensor_readings`
--

INSERT INTO `sensor_readings` (`reading_id`, `device_id`, `temperature_c`, `rice_moisture_percent`, `light_level`, `rain_value`, `rain_detected`, `weather_condition`, `recorded_at`) VALUES
(1, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:21:51'),
(2, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:22:01'),
(3, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:22:11'),
(4, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:22:21'),
(5, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:22:32'),
(6, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:22:42'),
(7, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:22:52'),
(8, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:23:02'),
(9, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:23:13'),
(10, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:23:23'),
(11, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:23:33'),
(12, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:23:43'),
(13, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:23:54'),
(14, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:24:04'),
(15, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:24:14'),
(16, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:24:25'),
(17, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:24:35'),
(18, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:24:46'),
(19, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:24:55'),
(20, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:25:06'),
(21, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:25:17'),
(22, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:25:26'),
(23, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:25:37'),
(24, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:25:47'),
(25, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:25:57'),
(26, 1, 26.90, 0.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:26:07'),
(27, 1, 26.90, 19.50, 4095, NULL, 0, 'DARK', '2026-12-09 11:26:17'),
(28, 1, 26.90, 3.10, 4095, NULL, 0, 'DARK', '2026-12-09 11:26:28'),
(29, 1, 27.00, 86.20, 4095, NULL, 0, 'DARK', '2026-12-09 11:26:38'),
(30, 1, 27.00, 22.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:26:49'),
(31, 1, 27.00, 29.70, 4095, NULL, 0, 'DARK', '2026-12-09 11:26:59'),
(32, 1, 27.00, 33.20, 4095, NULL, 0, 'DARK', '2026-12-09 11:27:10'),
(33, 1, 26.90, 32.10, 4095, NULL, 0, 'DARK', '2026-12-09 11:27:19'),
(34, 1, 26.90, 44.90, 4095, NULL, 0, 'DARK', '2026-12-09 11:27:31'),
(35, 1, 27.00, 41.20, 4095, NULL, 0, 'DARK', '2026-12-09 11:27:40'),
(36, 1, 26.90, 42.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:27:52'),
(37, 1, 27.00, 28.90, 4095, NULL, 0, 'DARK', '2026-12-09 11:46:08'),
(38, 1, 27.00, 31.10, 4095, NULL, 0, 'DARK', '2026-12-09 11:46:18'),
(39, 1, 27.00, 34.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:46:28'),
(40, 1, 26.90, 34.40, 4095, NULL, 0, 'DARK', '2026-12-09 11:46:37'),
(41, 1, 27.00, 34.70, 4095, NULL, 0, 'DARK', '2026-12-09 11:46:48'),
(42, 1, 27.00, 30.80, 4095, NULL, 0, 'DARK', '2026-12-09 11:46:58'),
(43, 1, 27.00, 19.70, 3546, NULL, 0, 'DARK', '2026-12-09 11:47:08'),
(44, 1, 27.00, 30.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:47:18'),
(45, 1, 27.00, 27.50, 4095, NULL, 0, 'DARK', '2026-12-09 11:47:30'),
(46, 1, 27.00, 31.30, 4085, NULL, 0, 'DARK', '2026-12-09 11:47:39'),
(47, 1, 27.00, 30.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:47:49'),
(48, 1, 27.00, 26.80, 4095, NULL, 0, 'DARK', '2026-12-09 11:48:00'),
(49, 1, 27.00, 32.80, 4095, NULL, 0, 'DARK', '2026-12-09 11:48:09'),
(50, 1, 27.00, 36.20, 4095, NULL, 0, 'DARK', '2026-12-09 11:48:20'),
(51, 1, 27.00, 35.70, 4095, NULL, 0, 'DARK', '2026-12-09 11:48:30'),
(52, 1, 27.00, 36.50, 4095, NULL, 0, 'DARK', '2026-12-09 11:48:40'),
(53, 1, 27.00, 37.10, 4095, NULL, 0, 'DARK', '2026-12-09 11:48:50'),
(54, 2, 27.00, 31.50, 4095, NULL, 0, 'DARK', '2026-12-09 11:49:25'),
(55, 2, 27.00, 35.80, 4095, NULL, 0, 'DARK', '2026-12-09 11:49:35'),
(56, 2, 27.00, 34.80, 4095, NULL, 0, 'DARK', '2026-12-09 11:49:45'),
(57, 2, 27.00, 34.30, 4095, NULL, 0, 'DARK', '2026-12-09 11:49:56'),
(58, 2, 27.10, 34.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:50:06'),
(59, 2, 27.00, 39.40, 4095, NULL, 0, 'DARK', '2026-12-09 11:50:16'),
(60, 2, 27.10, 38.80, 4095, NULL, 0, 'DARK', '2026-12-09 11:50:26'),
(61, 2, 27.00, 38.90, 4095, NULL, 0, 'DARK', '2026-12-09 11:50:37'),
(62, 2, 27.10, 37.60, 4095, NULL, 0, 'DARK', '2026-12-09 11:50:47'),
(63, 2, 27.10, 38.60, 4095, NULL, 0, 'DARK', '2026-12-09 11:50:57'),
(64, 2, 27.10, 38.60, 4095, NULL, 0, 'DARK', '2026-12-09 11:51:08'),
(65, 2, 27.10, 42.40, 4095, NULL, 0, 'DARK', '2026-12-09 11:51:18'),
(66, 2, 27.10, 43.40, 4095, NULL, 0, 'DARK', '2026-12-09 11:51:29'),
(67, 2, 27.10, 41.40, 4095, NULL, 0, 'DARK', '2026-12-09 11:51:39'),
(68, 2, 27.10, 40.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:51:49'),
(69, 2, 27.10, 38.60, 4095, NULL, 0, 'DARK', '2026-12-09 11:51:59'),
(70, 2, 27.10, 41.50, 4095, NULL, 0, 'DARK', '2026-12-09 11:52:10'),
(71, 2, 27.10, 39.40, 4095, NULL, 0, 'DARK', '2026-12-09 11:52:20'),
(72, 2, 27.10, 40.50, 4095, NULL, 0, 'DARK', '2026-12-09 11:52:30'),
(73, 2, 27.10, 40.80, 4095, NULL, 0, 'DARK', '2026-12-09 11:52:41'),
(74, 2, 27.10, 48.90, 4095, NULL, 0, 'DARK', '2026-12-09 11:52:51'),
(75, 2, 27.10, 42.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:53:01'),
(76, 2, 27.10, 38.60, 4095, NULL, 0, 'DARK', '2026-12-09 11:53:12'),
(77, 2, 27.10, 41.60, 4095, NULL, 0, 'DARK', '2026-12-09 11:53:22'),
(78, 2, 27.10, 45.70, 4095, NULL, 0, 'DARK', '2026-12-09 11:53:33'),
(79, 2, 27.10, 38.90, 4095, NULL, 0, 'DARK', '2026-12-09 11:53:43'),
(80, 2, 27.10, 43.50, 4095, NULL, 0, 'DARK', '2026-12-09 11:53:54'),
(81, 2, 27.10, 41.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:54:04'),
(82, 2, 27.10, 44.20, 4095, NULL, 0, 'DARK', '2026-12-09 11:54:14'),
(83, 2, 27.10, 45.30, 4095, NULL, 0, 'DARK', '2026-12-09 11:54:24'),
(84, 2, 27.10, 46.10, 4095, NULL, 0, 'DARK', '2026-12-09 11:54:34'),
(85, 2, 27.10, 40.80, 4095, NULL, 0, 'DARK', '2026-12-09 11:54:45'),
(86, 2, 27.10, 41.80, 4095, NULL, 0, 'DARK', '2026-12-09 11:54:55'),
(87, 2, 27.10, 42.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:55:05'),
(88, 2, 27.10, 43.00, 4095, NULL, 0, 'DARK', '2026-12-09 11:55:16');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `role` enum('admin','farmer','cooperative_admin','operator') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password_hash`, `full_name`, `email`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'jb_1123', '$2y$10$A4cZ8yyJJPYlB4BeMAxlV.Mb5X/rZ2x4Qe1VvLSNeaKcnh3tejX8u', 'Jade Bianca Manangkil', NULL, 'admin', 1, '2026-12-09 09:36:50', '2026-12-09 09:36:50'),
(2, 'jbi', '$2y$10$VxuBZw1vUyPXDWZckMMBDO.H6T0rcAqiE46HGGTVjVf7lTbGdr1qS', 'JB Manangkil', 'jeyydii@gmail.com', 'cooperative_admin', 1, '2026-12-09 09:44:41', '2026-12-09 09:44:41'),
(3, 'kyliee', '$2y$10$4j3f4FH6YHwgoA9N0jEhGu5p0qEPbkrMYaNKiXGZxUWtRhovpYOIS', 'Kylie Gwen Caser', NULL, 'farmer', 1, '2026-12-09 13:12:21', '2026-12-09 13:12:21');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `devices`
--
ALTER TABLE `devices`
  ADD PRIMARY KEY (`device_id`),
  ADD UNIQUE KEY `device_uid` (`device_uid`),
  ADD UNIQUE KEY `api_key_hash` (`api_key_hash`),
  ADD KEY `fk_devices_organization` (`organization_id`);

--
-- Indexes for table `device_commands`
--
ALTER TABLE `device_commands`
  ADD PRIMARY KEY (`command_id`),
  ADD KEY `idx_commands_device_state` (`device_id`,`command_state`,`command_id`),
  ADD KEY `fk_commands_user` (`created_by`);

--
-- Indexes for table `device_status`
--
ALTER TABLE `device_status`
  ADD PRIMARY KEY (`status_id`),
  ADD UNIQUE KEY `device_id` (`device_id`);

--
-- Indexes for table `organizations`
--
ALTER TABLE `organizations`
  ADD PRIMARY KEY (`organization_id`),
  ADD KEY `fk_organizations_created_by` (`created_by`);

--
-- Indexes for table `organization_members`
--
ALTER TABLE `organization_members`
  ADD PRIMARY KEY (`membership_id`),
  ADD UNIQUE KEY `unique_organization_member` (`organization_id`,`user_id`),
  ADD KEY `fk_members_user` (`user_id`);

--
-- Indexes for table `sensor_readings`
--
ALTER TABLE `sensor_readings`
  ADD PRIMARY KEY (`reading_id`),
  ADD KEY `idx_readings_device_time` (`device_id`,`recorded_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `devices`
--
ALTER TABLE `devices`
  MODIFY `device_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `device_commands`
--
ALTER TABLE `device_commands`
  MODIFY `command_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `device_status`
--
ALTER TABLE `device_status`
  MODIFY `status_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=179;

--
-- AUTO_INCREMENT for table `organizations`
--
ALTER TABLE `organizations`
  MODIFY `organization_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `organization_members`
--
ALTER TABLE `organization_members`
  MODIFY `membership_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `sensor_readings`
--
ALTER TABLE `sensor_readings`
  MODIFY `reading_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `devices`
--
ALTER TABLE `devices`
  ADD CONSTRAINT `fk_devices_organization` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`organization_id`) ON UPDATE CASCADE;

--
-- Constraints for table `device_commands`
--
ALTER TABLE `device_commands`
  ADD CONSTRAINT `fk_commands_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`device_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_commands_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `device_status`
--
ALTER TABLE `device_status`
  ADD CONSTRAINT `fk_status_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`device_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `organizations`
--
ALTER TABLE `organizations`
  ADD CONSTRAINT `fk_organizations_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `organization_members`
--
ALTER TABLE `organization_members`
  ADD CONSTRAINT `fk_members_organization` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`organization_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `sensor_readings`
--
ALTER TABLE `sensor_readings`
  ADD CONSTRAINT `fk_readings_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`device_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
