-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2025 at 04:34 PM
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
-- Database: `whistleblowing_secure`
--

-- --------------------------------------------------------

--
-- Table structure for table `whistleblowing_access_logs`
--

CREATE TABLE `whistleblowing_access_logs` (
  `id` int(11) NOT NULL,
  `report_id` varchar(100) NOT NULL,
  `accessed_by` int(11) NOT NULL COMMENT 'Admin user ID',
  `accessed_by_name` varchar(100) DEFAULT NULL,
  `action` enum('view','update','export','print','status_change') NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `accessed_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `whistleblowing_access_logs`
--

INSERT INTO `whistleblowing_access_logs` (`id`, `report_id`, `accessed_by`, `accessed_by_name`, `action`, `details`, `ip_address`, `user_agent`, `accessed_at`) VALUES
(1, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-20 19:53:06'),
(2, 'WB-2025-9C2F4CC4', 1, NULL, 'status_change', 'Status changed to: under_review', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-20 19:58:21'),
(3, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-20 19:58:21'),
(4, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-20 20:03:38'),
(5, 'WB-2025-49717573', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-20 20:11:00'),
(6, 'WB-2025-6DC4ED27', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 00:04:21'),
(7, 'WB-2025-6DC4ED27', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 00:04:36'),
(8, 'WB-2025-6DC4ED27', 1, NULL, 'status_change', 'Status changed to: under_review', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 00:04:53'),
(9, 'WB-2025-6DC4ED27', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 00:04:53'),
(10, 'WB-2025-49717573', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 00:04:58'),
(11, 'WB-2025-49717573', 1, NULL, 'status_change', 'Status changed to: resolved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 00:05:08'),
(12, 'WB-2025-49717573', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 00:05:08'),
(13, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 09:32:13'),
(14, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 09:32:36'),
(15, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 09:38:04'),
(16, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 09:38:15'),
(17, 'WB-2025-49717573', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 09:38:42'),
(18, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:29:58'),
(19, 'WB-2025-6DC4ED27', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:30:17'),
(20, 'WB-2025-49717573', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:30:25'),
(21, 'WB-2025-74653A6F', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:30:31'),
(22, 'WB-2025-74653A6F', 1, NULL, 'status_change', 'Status changed to: under_review', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:30:58'),
(23, 'WB-2025-74653A6F', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:30:58'),
(24, 'WB-2025-74653A6F', 1, NULL, 'status_change', 'Status changed to: under_review', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:31:47'),
(25, 'WB-2025-74653A6F', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 11:31:47'),
(26, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 12:13:37'),
(27, 'WB-2025-74653A6F', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 12:13:45'),
(28, 'WB-2025-F993EDC2', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 12:46:30'),
(29, 'WB-2025-49717573', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 13:56:41'),
(30, 'WB-2025-49717573', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 13:57:08'),
(31, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 13:57:39'),
(32, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:01:46'),
(33, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:02:34'),
(34, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:02:34'),
(35, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:04:07'),
(36, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:05:17'),
(37, 'WB-2025-49717573', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:05:35'),
(38, 'WB-2025-49717573', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:06:11'),
(39, 'WB-2025-74653A6F', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:06:18'),
(40, 'WB-2025-74653A6F', 1, NULL, 'status_change', 'Status changed to: resolved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:07:59'),
(41, 'WB-2025-74653A6F', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:07:59'),
(42, 'WB-2025-F993EDC2', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:08:09'),
(43, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:08:16'),
(44, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:09:56'),
(45, 'WB-2025-74653A6F', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:10:25'),
(46, 'WB-2025-74653A6F', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:14:46'),
(47, 'WB-2025-74653A6F', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:15:07'),
(48, 'WB-2025-74653A6F', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:15:33'),
(49, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:22:16'),
(50, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:22:42'),
(51, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:22:48'),
(52, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:22:52'),
(53, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:22:55'),
(54, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:22:59'),
(55, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:25:11'),
(56, 'WB-2025-0C6E5B19', 1, NULL, 'status_change', 'Status changed to: new', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:25:17'),
(57, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:25:17'),
(58, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:28:02'),
(59, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:28:08'),
(60, 'WB-2025-0C6E5B19', 1, NULL, 'status_change', 'Status changed to: new', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:28:13'),
(61, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:28:13'),
(62, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:28:20'),
(63, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:44:04'),
(64, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 14:44:11'),
(65, 'WB-2025-149F54BC', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 19:21:20'),
(66, 'WB-2025-08C1608A', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 19:23:02'),
(67, 'WB-2025-08C1608A', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 19:24:45'),
(68, 'WB-2025-08C1608A', 1, NULL, 'status_change', 'Status changed to: investigating', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 19:24:57'),
(69, 'WB-2025-08C1608A', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 19:24:57'),
(70, 'WB-2025-08C1608A', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 19:38:19'),
(71, 'WB-2025-08C1608A', 1, NULL, 'status_change', 'Status changed to: resolved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 19:38:30'),
(72, 'WB-2025-08C1608A', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-21 19:38:30'),
(73, 'WB-2025-08C1608A', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 00:13:56'),
(74, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 00:14:03'),
(75, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 00:14:27'),
(76, 'WB-2025-0C6E5B19', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 00:14:32'),
(77, 'WB-2025-08C1608A', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 09:57:53'),
(78, 'WB-2025-149F54BC', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 09:58:01'),
(79, 'WB-2025-08C1608A', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 10:06:23'),
(80, 'WB-2025-74653A6F', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 10:06:28'),
(81, 'WB-2025-74653A6F', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 15:11:52'),
(82, 'WB-2025-08C1608A', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 15:20:31'),
(83, 'WB-2025-149F54BC', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 15:20:35'),
(84, 'WB-2025-08C1608A', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 20:00:02'),
(85, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-22 20:00:08'),
(86, 'WB-2025-149F54BC', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 01:37:38'),
(87, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-23 14:06:45'),
(88, 'WB-2025-9BE0E969', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-26 13:18:28'),
(89, 'WB-2025-9BE0E969', 1, NULL, 'status_change', 'Status changed to: investigating', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-26 13:18:47'),
(90, 'WB-2025-9BE0E969', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-26 13:18:47'),
(91, 'WB-2025-224561FB', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-29 15:03:58'),
(92, 'WB-2025-224561FB', 1, NULL, 'status_change', 'Status changed to: investigating', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-29 15:04:20'),
(93, 'WB-2025-224561FB', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-29 15:04:20'),
(94, 'WB-2025-224561FB', 1, NULL, 'status_change', 'Status changed to: investigating', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-29 15:05:10'),
(95, 'WB-2025-224561FB', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-29 15:05:10'),
(96, 'WB-2025-224561FB', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-29 15:05:28'),
(97, 'WB-2025-08C1608A', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-29 15:05:34'),
(98, 'WB-2025-9BE0E969', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-29 15:05:42'),
(99, 'WB-2025-149F54BC', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-04 20:45:01'),
(100, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:52:55'),
(101, 'WB-2025-5F074A57', 1, NULL, 'status_change', 'Status changed to: investigating', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:53:11'),
(102, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-07 23:53:11'),
(103, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-18 09:39:38'),
(104, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-23 21:32:53'),
(105, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-08 10:13:50'),
(106, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-08 10:14:49'),
(107, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-08 10:17:45'),
(108, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-08 10:18:07'),
(109, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-13 08:26:56'),
(110, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-13 08:31:28'),
(111, 'WB-2025-5F074A57', 1, NULL, 'status_change', 'Status changed to: resolved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-13 08:32:16'),
(112, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-13 08:32:16'),
(113, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-13 08:33:31'),
(114, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-13 08:33:36'),
(115, 'WB-2025-149F54BC', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-22 20:24:27'),
(116, 'WB-2025-149F54BC', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-29 20:38:33'),
(117, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 15:09:19'),
(118, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 15:09:30'),
(119, 'WB-2025-9C2F4CC4', 1, NULL, 'status_change', 'Status changed to: under_review', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 15:09:33'),
(120, 'WB-2025-9C2F4CC4', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 15:09:33'),
(121, 'WB-2025-149F54BC', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 13:53:33'),
(122, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 18:33:54'),
(123, 'WB-2025-5F074A57', 1, 'Admin ', 'view', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-23 20:03:02');

-- --------------------------------------------------------

--
-- Table structure for table `whistleblowing_attachments`
--

CREATE TABLE `whistleblowing_attachments` (
  `id` int(11) NOT NULL,
  `report_id` varchar(100) NOT NULL,
  `file_name_encrypted` text NOT NULL,
  `file_path_encrypted` text NOT NULL,
  `file_hash` varchar(255) NOT NULL COMMENT 'File integrity hash',
  `file_size` int(11) DEFAULT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `uploaded_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `whistleblowing_attachments`
--

INSERT INTO `whistleblowing_attachments` (`id`, `report_id`, `file_name_encrypted`, `file_path_encrypted`, `file_hash`, `file_size`, `mime_type`, `uploaded_at`) VALUES
(1, 'WB-2025-9C2F4CC4', 'JUHSUj4K5TH4cOuq1XqANQEK1CVb4NzKmkbPD+7zaywQEJAbqUykICe1f49phHtgpaF8vaLQJcPzZoWsg189/Q==', 'XGoNuI4RYpXEvS0pLIsQLcW8qVaOZdPU27pSTNEXbshiZt2nR089tDOMcRy+U6NPBbYl3VvKGe/dj9W4iqhvsw==', '986b7fc3499de7bd224f9546439b6d17f0c92706958a57588ba42c62869ea7a5', 114349, 'image/png', '2025-08-20 19:52:16'),
(2, 'WB-2025-49717573', 'kOk3xRr30/3pkHPWzfEBr2RcgIZqBY0PYLhuz1Aaq9aUQM5/Dw9dn9vw5RZ43Cknup/6aRMccPCc0D9MpMnwew==', 'LiepGN/L2a2HUhCc7tDz5h/FvN28FSLZq2ZoHODncXdtuYH7QCLdvcUoJPcHgghwn5KX0gRKFk5bpHvQFmA1VQ==', '6122d5bf657b4f18017db6319aaa19315b2c6316a2343390739692b204b64b46', 12555, 'image/png', '2025-08-20 20:09:44'),
(3, 'WB-2025-6DC4ED27', '2mB2bVkdWN1C9Q0wFWFgoIJ0zA6lnJRLPXCAUtGpFu8rt1Tl/PyPApWl7p4M5YVHydciOZPLXU40U6D095F23w==', 'dIPfOlVhr7idsbRJzzuFZhMyGfauY/Ua/qHTmPFcx7h9IhZvqnXroICAXMCl6V9mNwsMbG4nI9jrchvX8NTUog==', '0e27a1478186d8af28be2d4f2ef2ff8d04aa9a30e771005403ed583432a871b9', 22321, 'image/png', '2025-08-21 00:03:25'),
(4, 'WB-2025-74653A6F', '6wC6bB09zd7/ktdl0Etkvp8IB2rMKztPa0qJ+C5zUak=', 'g8et+cD2ZixOFukPpd9+yJFEtQxrEcivml0jgzaJIJPB4W8Vvj4G+CsSxc3mdsB9EbJjMDQ1vjs3XxlAiPOxuA==', 'd7bf29acfe3405dec1d972a28eee6d036c9fb0d0e49087f8450b4eb75cace85b', 21884, 'image/jpeg', '2025-08-21 11:28:47'),
(5, 'WB-2025-0C6E5B19', 'BMjojQjYhsxeflbKDOPCWUHuh+rtJobnYnG3nS69m0uxj08R3vAAl31BgCoSma6GXoeos800PHy0E65sY9XeEw==', '62bEVO8XtYuPBXZbttydHHlhMpgNfb6MYRkkewOn3PLr6YeSfdzXTG0ZJzE9J5sG6kGdTfeBcJBjb4QxWbD9gg==', '81d4726f9ab0fa9bd02c5c8c23068d236888cbab15f9a42a6da7157ee405811d', 114349, 'image/png', '2025-08-21 14:21:06'),
(6, 'WB-2025-0C6E5B19', '/qMMhYXRu/IR1p3QFB3JdCA1KDEAypf3TX1rj+tF1RTX6s0A8J0/FACA2IEK7NXChC6ec0cCiszhua/ZrJl9nw==', 'Uj1ArccQ7hkkyLZ+aAHV6qMpxTgT9CHoFXg0VypoPav0BItmGeoV/qbyKVWostE8iPWHr7v/sWjPWZ1U1m+liw==', '6a8b8144386680626972e8be21cf786901cb7a7f6e5df03be340096d5aa95291', 211456, 'image/png', '2025-08-21 14:21:06'),
(7, 'WB-2025-0C6E5B19', 'jLVXqXb9IS3hSId7CuIjnu+su2+90SEZz6hBkj4fq5mqsqi5dB2zEVJtBj6FeCOBl/aH0UJ86gAHa6AjSsbZ/w==', 'OiDKdrECy0L2btfy21/PzME8Y/8xWvD2/B6qtFf043McgzkNNbYlJPzKJ7OsEZkW0dbX7Z9c6O0k+Wal49esbg==', 'b77c915bded0d58fd51094c9db915b84720dd64ebf9addffae06caa9eb6e1b38', 5672, 'image/png', '2025-08-21 14:21:06'),
(8, 'WB-2025-0C6E5B19', 'MsqpaBAHXGOJBwdv0c6l+tI9k1MUAaC01F/NVmUTCjP887/n0Q8Nm1ONGplIFkJD+VDKTln7h0Kl6B78QxJ82A==', 't7b0H2yCSbZy1Xsvmla00QqmMwEZPKHTt0VODPDhaf7KCNRMTpI2XI9XBuUSpe6XQWMu/cKb0LKgFE5LcNZ+Aw==', '68a449dbe99312e2abfdade6a3543d960ad42ec7395bdb298a9a709749e90724', 12555, 'image/png', '2025-08-21 14:21:06'),
(9, 'WB-2025-149F54BC', 'UrT3lWCYqRde7wcfUvLO/7K7+iTAdBl3CIScUHH777dq61QsVYmNczAuj+Hz6IBzp4F1PaUZuWotkiXgthGpgw==', 'W7lJIEGsJ+1IJTKKCpR9IX7FrWZ/POZiLhcl1horGnzElFf/vwEtK2LjixH8GRqyVOKXtPR5SL6+mIazJfudJg==', '412b79ba86dbef95ef9e0befc03d71814e4f8b6a711754f18b06e677e7bd7871', 12087, 'image/png', '2025-08-21 19:20:18'),
(10, 'WB-2025-9BE0E969', 'jDUUkQjCoTQlYAhHzQu1vJWIzgb1jINqNazHKBkaJ5g=', '4cuidukNU0RxZN7+xVE2gynP0Ea8Ilws/9bntgpfLi4gRNDCQyaUBll4wSV1sR0scXB0LerHQwXAC+VsTmPVOw==', 'a8eb134c17ad5e0d5d44280264fab6cbf6ad12e38d4aa470c9ec20248bad9e58', 21884, 'image/jpeg', '2025-08-26 13:15:40'),
(11, 'WB-2025-224561FB', 'Pvu4kw+Oaxf+xzwg1FL7a/ohN92AWyu3YguW+c55XRHXpOsXp5I3B/2/fZhsnvrlqOxKlgVg9ipqASCVSU7plg==', 'xcEqcwlkll5LqDsXxANY6/0IJl3Qy2q5xdDU3TsW1uIyp+64WDqfdu1MC8kfpEX3Z6snLp4fDrtaFUlRPhLszQ==', 'd839b4b2e0751c084f9e77b9f3ac738d5e38743e0c98fe610438902b9d4c20a2', 114349, 'image/png', '2025-08-29 15:03:17'),
(12, 'WB-2025-224561FB', 'kt21TzMUenqOcn7QxHhN3fJnVu+l/HE35P+tM2MUfwhMF+y3+FbHJiwXhgqC4+9V4jcw3Cuxuf3HZ1Uf1YNuhw==', 'JXHDT0Qfk2XPuUN7nsoecG0/zQE0Bk8J7JtBAJkgnjc/FdktDVV2+B0BKT8MShPxxdtstvepGwE93Sp/vaA8KA==', '63b67ef18f4bc94fe2cd9927915d2a0db81211143a8730e961a9adc628f4883d', 211456, 'image/png', '2025-08-29 15:03:17'),
(13, 'WB-2025-5F074A57', 'RRIEcFNJ6vxeXOtt6QN4YiFbY6KLAS5EXpJ13szWHcw=', 'qLBqf+LkYxkdJiDwVIJnd6KI5rJMWKot9ZgDMIpS1ecnMZjVB0mS40MEqfZDEYbAQ+IvDmq0hAshfIlPn1GSPA==', '7150e8a3f4cd082ec15ab264ae25f70857d5bee963835c1a9547998566ce8af4', 273285, 'image/png', '2025-09-07 23:51:09'),
(14, 'WB-2025-5F074A57', 'lhf9oQ4RUetc0zqUr+z7yODkuJlbYyQh48PmteI/VKA=', '7DQfCWUpw7GHPOZCkJMOJZqG+UH3CAZTRBTu98LE4Eqawve0FnwGNASdZJg224nDiNiTtH7U4tz7BMBn3vk92w==', '7f741d6bf17c5832db65f34bf76ea6023cc85f4df3e3f729586d64ff7e013b7f', 4165, 'image/jpeg', '2025-09-07 23:51:09');

-- --------------------------------------------------------

--
-- Table structure for table `whistleblowing_followups`
--

CREATE TABLE `whistleblowing_followups` (
  `id` int(11) NOT NULL,
  `report_id` varchar(100) NOT NULL,
  `message_encrypted` text NOT NULL,
  `sender_type` enum('whistleblower','admin') NOT NULL,
  `sender_id` int(11) DEFAULT NULL COMMENT 'Admin ID if admin',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `whistleblowing_followups`
--

INSERT INTO `whistleblowing_followups` (`id`, `report_id`, `message_encrypted`, `sender_type`, `sender_id`, `is_read`, `created_at`) VALUES
(1, 'WB-2025-74653A6F', 'ZRUJcQswLrzgsgJtkr2zqh7n9/YAOdnZGY+IBrFL2oR/kcObXvtqB8npIF4UILRc', 'whistleblower', NULL, 0, '2025-08-21 11:31:36'),
(2, 'WB-2025-224561FB', 'wXd0iHMCSFy9XeThcLdx3TQ3M5AE4sjqlCp43c9itdUcoWLLAE4BGkwKgQ2SvMxP', 'whistleblower', NULL, 0, '2025-08-29 15:05:00');

-- --------------------------------------------------------

--
-- Table structure for table `whistleblowing_reports`
--

CREATE TABLE `whistleblowing_reports` (
  `id` int(11) NOT NULL,
  `report_id` varchar(100) NOT NULL COMMENT 'Unique anonymous identifier',
  `access_code` varchar(255) NOT NULL COMMENT 'Hashed access code for whistleblower',
  `severity` enum('low','medium','high','critical') DEFAULT 'medium',
  `title_encrypted` text NOT NULL COMMENT 'Encrypted title',
  `description_encrypted` text NOT NULL COMMENT 'Encrypted description',
  `department_involved` varchar(255) DEFAULT NULL COMMENT 'Department if disclosed',
  `persons_involved_encrypted` text DEFAULT NULL COMMENT 'Encrypted names if provided',
  `evidence_encrypted` text DEFAULT NULL COMMENT 'Encrypted evidence details',
  `contact_encrypted` text DEFAULT NULL COMMENT 'Optional encrypted contact for follow-up',
  `status` enum('new','under_review','investigating','resolved','dismissed') DEFAULT 'new',
  `admin_notes_encrypted` text DEFAULT NULL,
  `resolution_encrypted` text DEFAULT NULL,
  `encryption_key_hash` varchar(255) NOT NULL COMMENT 'Hash of encryption key for verification',
  `ip_hash` varchar(64) DEFAULT NULL COMMENT 'Hashed IP for security tracking',
  `submission_timestamp` datetime DEFAULT current_timestamp(),
  `last_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `is_archived` tinyint(1) DEFAULT 0,
  `priority_score` int(11) DEFAULT 0,
  `is_deleted` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `whistleblowing_reports`
--

INSERT INTO `whistleblowing_reports` (`id`, `report_id`, `access_code`, `severity`, `title_encrypted`, `description_encrypted`, `department_involved`, `persons_involved_encrypted`, `evidence_encrypted`, `contact_encrypted`, `status`, `admin_notes_encrypted`, `resolution_encrypted`, `encryption_key_hash`, `ip_hash`, `submission_timestamp`, `last_updated`, `reviewed_by`, `reviewed_at`, `resolved_at`, `is_archived`, `priority_score`, `is_deleted`) VALUES
(1, 'WB-2025-9C2F4CC4', '$2y$10$fnWPWwig0s8d46lL0Ds5iOM1LoK5OOXurTeDqt3StEtn2OYCK2LYe', 'high', 'UCeE1NbIRuLAjH+Jlo4bC1U9hecZYqTFqKAQahAbhS5eDV+i9RJZATqFHNQn8da+', 'cvRv8v4NveTTzf5fDqd/HM5KDpyAd8PrTZUnxwRDUpHc1n12H4MJUAwlgunXLNrU01ge02ND+C/MiN7bf03MsSBlLEjHtEGjR4fNVQbCExCDgdXnkWPMJEysK+/w73HqQIzt522US2Fh5QWs4LjWYA==', 'IT', 'ClUiObKTlxP31Rv5ET4A3E7Y7kBKneqh8EgYen/bxGU=', 'CkGJWo2J3vc3T2LM3bKwXa1JZ9qKoR3Jg7iBkAaZOwG47IeztcGsoY8g8jiyNGBkJH4EqFEjxjUnlcQ08LQ5C0FrOOp2ArS6/wGkNbg2BxFiLwA9NWkrtYcp+XCcX6noMMqEZfwf601VSUhh3bcqCg==', 'xCOi7iC9nzPQru5bCbD3mJ9Sn10n4xLurz6LT6/j9OoruqeTv60LmUV74KiTpZzN', 'under_review', 'h3A6B2YgUhxS/XbPS8tOLWd8y9F2b0nLWjnsHQ/8VBI=', NULL, '574ec672bc86f1706f42d366f7016f9e4638e7b4811533b2ba886a39de695827', '4e0efee2f9848205ffce75c0670f143d731cf6516ee66aa11f9a44dbe4b8781f', '2025-08-20 19:52:16', '2025-11-14 15:09:33', 1, '2025-11-14 15:09:33', NULL, 0, 75, 0),
(2, 'WB-2025-49717573', '$2y$10$GJALGhKLbsxPB5KLee9AEuI4BpspX5BiGlNJDQi/hFvJKBcQ5qbt6', 'medium', 'STQv22hmJmtQZW/OhJmv+xjclBlVxU8XhjDICbdSuTXczX7oofFCxP+LC4biTPQh', 'omRJKGsl9U9r3qe9n0DlAt/JB/7Q1n3zV5rMWuLGwneuzBUnnjf7c+v6vvoNgXAraHtlMIAfW/XPHXBMIUx1tP2XCi9MY71xhZM0HeVr3QjSyeZnRqXb8zW2+ZQk7ZnV', 'HR', 'ggE/73iUDQCx3qeeklNpfOCRwa+r7FN2o5jUr69HA4Q=', NULL, NULL, 'resolved', 'qRcWsnZCQbgiv/2u8dH7l9a6kFjC07ZAvwLstk0b6X4=', NULL, 'd9efb38d71e51f95680d5f947ad64d90e8e8238f0c382e47fb7396513a36e1d3', '4e0efee2f9848205ffce75c0670f143d731cf6516ee66aa11f9a44dbe4b8781f', '2025-08-20 20:09:44', '2025-08-21 00:05:08', 1, '2025-08-21 00:05:08', '2025-08-21 00:05:08', 0, 50, 0),
(3, 'WB-2025-6DC4ED27', '$2y$10$3ActQ0H.kareYDseykedIuW.dlIQ./NaqGxPbvHSWuOGhtx4ia5QW', 'low', 'O7gvZTo1Ss+HDkkhQ4QrmcD0Uzw9778NbBXA4CCF05imxG9g2dOBa9+5eU3aRggq', '3rq9gdS2WJHSb/1+QbQCgsxd1AfsUp5WSk9sQ8q5SK3aWtF2Yly2/JrT5Gt8fOOrr2/9OnOH4IzcEWDfFaR1Dc6VCN15sQGrkolN6j1kZBYihramP7BQm+TbPR55k/hbcjsY+Yt4+jJdPY68O0wbQyOh+FnXpGWKrMgQ6GGBVglqgOaQ84pz00lOKtzTDJiJ', 'HR', NULL, NULL, NULL, 'under_review', 'ywuMXvjIWYB5m+QYk23vQW0CkVty5WozpJg0mQgR7WY=', NULL, 'fadf9bbf5436e5e0021605f273f9dc9e0a8ac2e09cd59e89a99726a0cadd0a4d', '4e0efee2f9848205ffce75c0670f143d731cf6516ee66aa11f9a44dbe4b8781f', '2025-08-21 00:03:25', '2025-08-21 00:04:53', 1, '2025-08-21 00:04:53', NULL, 0, 25, 0),
(4, 'WB-2025-74653A6F', '$2y$10$fk4wod41IW.2EU7T1tO9D.2rfMcQQ.1uKN6YbINpv/nVts78PTsMO', 'medium', 'MYpGc0lpt12nz6azMz1NKRz9Dr9MSA1I+b21XJFuwrg7I76wNRfc0J5SCk657mEa', 'g1hS27QDkegpHhtAIJlASR6FWda+HupPRdLJ3aw6665+7a7EIcqzifleekYC5MjajU1O+wtWcF4H0zzdESjBYlA4b8rgYUnDbs3mQpbaoqA0Ct4Nwe6gK17/DBkuQ1ekVXYt5FzYHfN+jxf1+Hmrng==', 'HR', NULL, NULL, NULL, 'resolved', 'kJA10RWX3Ub7h5ZY+/K+/wU4nqYBAT07t2I98kvK7zMeo6HucaX82M93k3LCKkgd', NULL, '0d2972b598f4626ab59ae5a9f6def97c4fcd199908db820aaaa1bd2b54b54557', '4e0efee2f9848205ffce75c0670f143d731cf6516ee66aa11f9a44dbe4b8781f', '2025-08-21 11:28:47', '2025-08-21 14:07:59', 1, '2025-08-21 14:07:59', '2025-08-21 14:07:59', 0, 50, 0),
(5, 'WB-2025-F993EDC2', '$2y$10$CxG.8mfAGbfZOVlUuOncluBVutISj3AcP01XtukUuMUdN8irkAMWu', 'low', 'RAIRrhxb+xlzqGQVv3HqbSZPQo7pmVFr21TZVGfiWuw=', 'UmbJ649U0TLyEP8VNL7tySGAy/FOSXfi3Bq3ZQ2+9jHtH65AVh+vneu6U/D2k5Ddnk64VXvCMtND7cNpDpdOD1VUvgAj1rdyS8Pr7p3vTGo=', '', NULL, NULL, NULL, 'under_review', NULL, NULL, 'e5196ad91b56eda442f2e24e555321292784b35fab7ddd15e115ed642a55431c', '4e0efee2f9848205ffce75c0670f143d731cf6516ee66aa11f9a44dbe4b8781f', '2025-08-21 12:17:27', '2025-08-21 12:46:10', 1, '2025-08-21 12:46:10', NULL, 0, 25, 0),
(6, 'WB-2025-0C6E5B19', '$2y$10$lOnt9fPZLioPuQGuSphAe.tnxPAXgIbgTsB40N7R7CppqIMtUFXEq', 'low', 'rjqolQ17STj3PfcBFlAE3m5Jpbcp7msuaMAI8BWnDCpLxSheg3Ix8rXdpZwaheSb', 'Pwt07wm3qCEv9Mlynp+MjkCiFSBg0WmPfYt1XkdJ/RL2Y/ggDqa+lQQc9SKJv3iJKkFp3Kfr90Ck5QDIBVk91xsYbKWiUvTmCjg/FmvjhSYeJT5kSExaYs2H2U/TcIibkvOV+cDnkQY8xf5U4r0OJeHTQuDSj9Ej7i92bP410fs=', '', NULL, NULL, NULL, 'under_review', NULL, NULL, 'f6377b6200ffda930ade22d608210d23fc503492d9b07a6ea7a4f33a1b0a11a9', '4e0efee2f9848205ffce75c0670f143d731cf6516ee66aa11f9a44dbe4b8781f', '2025-08-21 14:21:06', '2025-08-21 14:28:20', 1, '2025-08-21 14:28:20', NULL, 0, 25, 0),
(7, 'WB-2025-149F54BC', '$2y$10$bvax22oxePxSjl0Y3dBkAOqA4k.xjavNPJFTFFqF3fHQybPI6ZUuK', 'critical', 'LmtwFDsq9BAhIrtIMQanI6qsoN0tlDJ2gwurrAzBL85y2DikM9N3fzxlS45od6Ch', 'CAE8JjWtAlYWZKX8jn7OHNVxKoKYNjFXZebzdcjhZCwDk1zD8Kl2S+S4gaZ3OExsVFEFlupkKd0QPMBhu77bQdYajhqnG63ECxnOs4YHO9LIbcOTHm63R9LjqlmShhPHOTKPKE9rqMMpRSXU6s2e3Q==', 'HR', NULL, NULL, NULL, 'under_review', NULL, NULL, 'a9743ef27d6597d863e2890d7a8356d1837ba085c4b53dbe37f7ff4bda07912d', '4e0efee2f9848205ffce75c0670f143d731cf6516ee66aa11f9a44dbe4b8781f', '2025-08-21 19:20:18', '2025-08-21 19:21:20', 1, '2025-08-21 19:21:20', NULL, 0, 100, 0),
(8, 'WB-2025-08C1608A', '$2y$10$eT1QjwloGQZKUQamgumsUekYDqF6vQzVpczoIfzmH1ngRILL38aCe', 'critical', 'BbjlTwdU5/BkN1XwYT3V/q7UAn7C65fq6D2/8jbEVUi8reQhsBo1fVhQyKfmQ+Ni', 'HSNBqynkgipeFTCx1kuBP+jWb3RHB37BySDPlXSQkzJESdoniThwSaVcTqErESoc', '', NULL, NULL, NULL, 'resolved', NULL, NULL, '826d4d3a1f24a210e8fb998479a39a310b0d20abc5f875efb49cdc7df93c8d47', '4e0efee2f9848205ffce75c0670f143d731cf6516ee66aa11f9a44dbe4b8781f', '2025-08-21 19:22:45', '2025-08-21 19:38:30', 1, '2025-08-21 19:38:30', '2025-08-21 19:38:30', 0, 100, 0),
(9, 'WB-2025-9BE0E969', '$2y$10$eZ2wgsiSts4Yh6wQhl6O4exUI5v5EPWa5J/qjEJ7lfCbDwRMEJcAa', 'low', 'giBurXV1W7DJqYGnf0OwRSbvG5j6OC8kZDy2jW01NFLPuc5wpTf+5PB+oFmuNzc2', '4f+JsonwG0XwSkoEwPdRZivIAemcTlVWKL7yKh7TaDVjn8X9Q3PV6vWOeFaYe3fKBxJr0Cy33jngDcnGCSoy/A==', '', NULL, NULL, NULL, 'investigating', 'ujPcGaEuCk8V60Hhaj23nUgUpyUOGbK7tEZe5DhiNfbQDXM8lHy2eXTAroJru0Dg', NULL, '19ff283f1352acf4d462c514e4fccc9b1a48886c55d183eeac1ad27f05e7e688', '4e0efee2f9848205ffce75c0670f143d731cf6516ee66aa11f9a44dbe4b8781f', '2025-08-26 13:15:40', '2025-08-26 13:18:47', 1, '2025-08-26 13:18:47', NULL, 0, 25, 0),
(10, 'WB-2025-224561FB', '$2y$10$R4XlmuD4ZFaWmCZNVZmqZOOAchSjXWU5Unsd7gE6meloCWPzFVE26', 'medium', '+AYbJp1A1g4ZRRoXjEKZwPcS74sjj6HzmIsHBTimKJmkJYI7rQkHzPzLGVQ49UNzOuLDiRaaaIpD0rqcL2dEWw==', 'HLuD7W7v3AocU4ZYC8PYvTmjItU/TioepOJLY/6itg3UpeRgilBVRbG9jRmCYm3e', 'HR', 'pjhkQFhvgPnZw80nvX88vQvATkJQR21drdxUSZg/e54=', 'iy9MZ6LMomyPin57AA8vbnKxlyMU3GDHhNC4o8VOI4c=', NULL, 'investigating', 'sLN2YrcGa2VRF2oawIfUdGDeM7wBXARJwmyKcWa/HUA=', NULL, '9fdf6e60ab03a3afdd43179f1d83238580af61f37e446dcd4c2840b8194847fa', '4e0efee2f9848205ffce75c0670f143d731cf6516ee66aa11f9a44dbe4b8781f', '2025-08-29 15:03:17', '2025-08-29 15:05:10', 1, '2025-08-29 15:05:10', NULL, 0, 50, 0),
(11, 'WB-2025-5F074A57', '$2y$10$MCRW9WKI/IQBlyEjBmOeUe2U1368ebCJmtWFedQH.yx8DRHYfZdp2', 'critical', '40ri+btpJ+0JUb5U9YAGsvbTe+o+J8Onx2qZp/hRdR7t3cBTfj8hGEqnGwxnYvAc', 'tS88WKuCcu87rCWBqqSExXr5OCJGBE24KJExg3CFJfIt03Ivabkybzln94OvGeQY', 'HR', 'R1kk9GDT9Tn0lMsVhPKYXmjcbm/8hVGse6WD8R/usrM=', NULL, NULL, 'resolved', '1J8CpXImv7fo+agucWYcAXgRZoIrcU/kWL/Dkq3oSs0=', NULL, '0ee2db89614efd736ea82adceea712b3116ce56c854d8caf04864d74fa2c6bc6', '4e0efee2f9848205ffce75c0670f143d731cf6516ee66aa11f9a44dbe4b8781f', '2025-09-07 23:51:08', '2025-10-13 08:32:16', 1, '2025-10-13 08:32:16', '2025-10-13 08:32:16', 0, 100, 0);

-- --------------------------------------------------------

--
-- Table structure for table `whistleblowing_settings`
--

CREATE TABLE `whistleblowing_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `whistleblowing_settings`
--

INSERT INTO `whistleblowing_settings` (`id`, `setting_key`, `setting_value`, `updated_at`) VALUES
(1, 'encryption_enabled', '1', '2025-08-19 21:01:04'),
(2, 'anonymous_submissions', '1', '2025-08-19 21:01:04'),
(3, 'require_access_code', '1', '2025-08-19 21:01:04'),
(4, 'auto_delete_days', '365', '2025-08-19 21:01:04'),
(5, 'max_file_size_mb', '10', '2025-08-19 21:01:04'),
(6, 'allowed_file_types', 'pdf,jpg,jpeg,png,doc,docx,txt', '2025-08-19 21:01:04'),
(7, 'notification_email', 'admin@cms.com', '2025-08-19 21:01:04');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `whistleblowing_access_logs`
--
ALTER TABLE `whistleblowing_access_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_report_id` (`report_id`),
  ADD KEY `idx_accessed_by` (`accessed_by`);

--
-- Indexes for table `whistleblowing_attachments`
--
ALTER TABLE `whistleblowing_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_report_id` (`report_id`);

--
-- Indexes for table `whistleblowing_followups`
--
ALTER TABLE `whistleblowing_followups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_report_id` (`report_id`);

--
-- Indexes for table `whistleblowing_reports`
--
ALTER TABLE `whistleblowing_reports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `report_id` (`report_id`),
  ADD KEY `idx_report_id` (`report_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_severity` (`severity`),
  ADD KEY `idx_submission_timestamp` (`submission_timestamp`);

--
-- Indexes for table `whistleblowing_settings`
--
ALTER TABLE `whistleblowing_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `whistleblowing_access_logs`
--
ALTER TABLE `whistleblowing_access_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=124;

--
-- AUTO_INCREMENT for table `whistleblowing_attachments`
--
ALTER TABLE `whistleblowing_attachments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `whistleblowing_followups`
--
ALTER TABLE `whistleblowing_followups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `whistleblowing_reports`
--
ALTER TABLE `whistleblowing_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `whistleblowing_settings`
--
ALTER TABLE `whistleblowing_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `whistleblowing_access_logs`
--
ALTER TABLE `whistleblowing_access_logs`
  ADD CONSTRAINT `whistleblowing_access_logs_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `whistleblowing_reports` (`report_id`) ON DELETE CASCADE;

--
-- Constraints for table `whistleblowing_attachments`
--
ALTER TABLE `whistleblowing_attachments`
  ADD CONSTRAINT `whistleblowing_attachments_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `whistleblowing_reports` (`report_id`) ON DELETE CASCADE;

--
-- Constraints for table `whistleblowing_followups`
--
ALTER TABLE `whistleblowing_followups`
  ADD CONSTRAINT `whistleblowing_followups_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `whistleblowing_reports` (`report_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
