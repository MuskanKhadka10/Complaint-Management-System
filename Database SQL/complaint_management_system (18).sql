-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2025 at 04:33 PM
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
-- Database: `complaint_management_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `priority` enum('high','medium','low') DEFAULT NULL COMMENT 'Deprecated - priority now determined by classification algorithm',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `priority`, `is_active`, `created_at`) VALUES
(20, 'Administration', 'This is administration', NULL, 1, '2025-09-04 16:03:57'),
(21, 'Information Technology', 'This is IT', NULL, 1, '2025-09-04 16:04:14'),
(22, 'Finance', 'This is finance', NULL, 1, '2025-09-04 16:04:27'),
(23, 'Human Resource', 'This is Human Resource', NULL, 1, '2025-09-04 16:04:40'),
(24, 'MLRC', 'This is MLRC', NULL, 1, '2025-11-14 19:41:27');

-- --------------------------------------------------------

--
-- Table structure for table `classification_metrics`
--

CREATE TABLE `classification_metrics` (
  `id` int(11) NOT NULL,
  `metric_date` date NOT NULL,
  `total_classifications` int(11) DEFAULT 0,
  `correct_classifications` int(11) DEFAULT 0,
  `high_precision` decimal(5,2) DEFAULT NULL,
  `medium_precision` decimal(5,2) DEFAULT NULL,
  `low_precision` decimal(5,2) DEFAULT NULL,
  `high_recall` decimal(5,2) DEFAULT NULL,
  `medium_recall` decimal(5,2) DEFAULT NULL,
  `low_recall` decimal(5,2) DEFAULT NULL,
  `overall_accuracy` decimal(5,2) DEFAULT NULL,
  `avg_confidence` decimal(5,2) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classification_metrics`
--

INSERT INTO `classification_metrics` (`id`, `metric_date`, `total_classifications`, `correct_classifications`, `high_precision`, `medium_precision`, `low_precision`, `high_recall`, `medium_recall`, `low_recall`, `overall_accuracy`, `avg_confidence`, `created_at`) VALUES
(1, '2025-09-05', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, 91.67, NULL, '2025-09-05 00:12:38'),
(2, '2025-09-22', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, 93.33, NULL, '2025-09-22 21:15:02'),
(3, '2025-10-05', 60, 52, 0.89, 0.83, 0.89, 0.89, 0.86, 0.85, 0.87, NULL, '2025-10-05 09:55:47'),
(4, '2025-11-18', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, 100.00, NULL, '2025-11-18 11:10:49'),
(5, '2025-11-23', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, 85.48, NULL, '2025-11-23 22:14:28');

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

CREATE TABLE `complaints` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `computed_priority` enum('high','medium','low') DEFAULT 'medium',
  `priority_confidence` decimal(5,2) DEFAULT NULL COMMENT 'Confidence score (0-1) of priority classification',
  `priority_analysis` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Detailed analysis data from classification' CHECK (json_valid(`priority_analysis`)),
  `priority_computed_at` datetime DEFAULT NULL COMMENT 'When priority was computed',
  `priority_override` enum('high','medium','low') DEFAULT NULL COMMENT 'Admin manual override if needed',
  `override_reason` text DEFAULT NULL COMMENT 'Reason for manual override',
  `override_by` int(11) DEFAULT NULL COMMENT 'Admin who overrode the priority',
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `status` enum('unresolved','work_in_progress','resolved','rejected') NOT NULL DEFAULT 'unresolved',
  `priority_score` int(11) DEFAULT 0,
  `admin_remarks` text DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `attachment_path` varchar(500) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT 0,
  `deleted_at` datetime DEFAULT NULL,
  `permanently_deleted` tinyint(1) DEFAULT 0,
  `notification_read` tinyint(1) DEFAULT 0,
  `notification_seen` tinyint(1) DEFAULT 0,
  `last_status_change` datetime DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL COMMENT 'Sub-admin ID if forwarded',
  `is_registered` tinyint(1) DEFAULT 0 COMMENT 'Whether complaint has been acknowledged by admin',
  `is_rejected` tinyint(1) DEFAULT 0,
  `rejection_reason` text DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejected_by` int(11) DEFAULT NULL,
  `registered_at` datetime DEFAULT NULL COMMENT 'When complaint was registered/acknowledged',
  `registered_by` int(11) DEFAULT NULL COMMENT 'Admin/Subadmin who registered the complaint',
  `work_started_at` datetime DEFAULT NULL COMMENT 'When work actually started (status changed to work_in_progress)',
  `estimated_resolution_hours` int(11) DEFAULT NULL COMMENT 'Estimated hours to resolve',
  `estimated_resolution_date` datetime DEFAULT NULL COMMENT 'Estimated resolution date',
  `actual_resolution_hours` int(11) DEFAULT NULL COMMENT 'Actual hours taken to resolve',
  `last_extension_hours` int(11) DEFAULT NULL COMMENT 'Hours added in last extension',
  `last_extension_at` datetime DEFAULT NULL COMMENT 'When the last extension was made',
  `extension_reason` text DEFAULT NULL COMMENT 'Reason for time extension',
  `extended_by` int(11) DEFAULT NULL COMMENT 'Admin who extended the time'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `complaints`
--

INSERT INTO `complaints` (`id`, `user_id`, `category_id`, `computed_priority`, `priority_confidence`, `priority_analysis`, `priority_computed_at`, `priority_override`, `override_reason`, `override_by`, `title`, `description`, `status`, `priority_score`, `admin_remarks`, `attachment_name`, `attachment_path`, `created_at`, `updated_at`, `resolved_at`, `is_deleted`, `deleted_at`, `permanently_deleted`, `notification_read`, `notification_seen`, `last_status_change`, `assigned_to`, `is_registered`, `is_rejected`, `rejection_reason`, `rejected_at`, `rejected_by`, `registered_at`, `registered_by`, `work_started_at`, `estimated_resolution_hours`, `estimated_resolution_date`, `actual_resolution_hours`, `last_extension_hours`, `last_extension_at`, `extension_reason`, `extended_by`) VALUES
(32, 19, 20, 'medium', NULL, NULL, NULL, NULL, NULL, NULL, 'URGENT: Critical Security Breach - Unauthorized Access to Server Room', 'This afternoon at approximately 2:15 PM, I witnessed an individual I did not recognize tailgating an employee into the secure server room on the 4th floor. The individual was not wearing a company ID and did not use their own access card to enter. I immediately challenged the person, who claimed to be with \"IT Support\" but could not name a contact person or show identification. They left the area quickly when I asked them to wait for security.', 'unresolved', 0, NULL, NULL, NULL, '2025-09-26 09:57:49', '2025-11-14 15:00:51', NULL, 0, NULL, 0, 1, 1, NULL, NULL, 1, 0, NULL, NULL, NULL, '2025-10-05 09:56:40', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(33, 19, 20, 'medium', NULL, NULL, NULL, NULL, NULL, NULL, 'Follow-up: Recurring Malfunction of Department Printer/Scanner (CF-1123)', 'This is my third follow-up regarding the consistent malfunction of the primary printer/scanner (Asset #CF-1123) in the Marketing department. The issue, reported over the past three weeks, involves paper jams and scanning errors that occur multiple times daily. While temporary fixes are applied, the root problem is not resolved.', 'unresolved', 0, NULL, NULL, NULL, '2025-09-26 09:58:52', NULL, NULL, 0, NULL, 0, 0, 0, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(34, 19, 22, 'low', 0.85, NULL, NULL, NULL, NULL, NULL, 'Suggestion Regarding Kitchenette Cleanliness', 'I would like to gently bring attention to the state of the 3rd-floor kitchenette. There seems to be a recurring issue with the sink being left with dirty dishes and the shared refrigerator containing expired food items.', 'unresolved', 0, NULL, NULL, NULL, '2025-09-26 09:59:35', '2025-10-05 10:08:55', NULL, 0, NULL, 0, 0, 0, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(35, 19, 22, 'high', 0.75, NULL, '2025-09-27 12:46:39', 'low', 'This is a minor inconvenience for anyone who was hoping to purchase Skittles from that machine today. It does not affect any work-related functions.', 1, 'URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor', 'Today at approximately 10:30 AM, I discovered a significant electrical hazard in the west corridor of the second floor, near the server room. A section of the ceiling panel is dislodged, exposing a bundle of live electrical wires that are hanging approximately 7 feet from the floor. The wires appear to be frayed in places, and the area is not cordoned off.', 'resolved', 0, 'ok\r\n[Extension] Added 2 hours. Reason: ok (2025-10-07 22:10:11)', NULL, NULL, '2025-09-27 12:46:39', '2025-11-17 19:26:48', '2025-11-17 19:26:48', 0, NULL, 0, 1, 1, '2025-11-17 19:26:48', 17, 1, 0, NULL, NULL, NULL, '2025-10-07 21:27:27', 1, '2025-10-07 21:27:44', 7399, '2026-08-12 04:27:44', 978, 7000, '2025-11-14 15:06:20', 'ok', 17),
(36, 19, 23, 'low', 0.85, NULL, '2025-09-27 12:49:07', 'low', 'It Does Not Pose an Immediate Risk, . It Does Not Halt or Severely Impede Core Business Functions, The Impact is Localized, The Resolution is Simple and Non-Urgent and Minor, ', 1, 'Suggestion for Better Lighting in the North-West Corner of the Open Office', 'I wanted to gently bring to your attention that the lighting in the north-west corner of our open-plan office (near the window) has been consistently flickering for the past week. It\'s not constant, but occurs intermittently throughout the day.', 'unresolved', 0, NULL, NULL, NULL, '2025-09-27 12:49:07', '2025-11-14 19:00:38', NULL, 0, NULL, 0, 1, 1, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(37, 19, 21, 'high', 0.75, NULL, '2025-09-27 12:53:18', NULL, NULL, NULL, 'Vending Machine M-12 is out of Skittles', 'Just wanted to let someone know that the snack vending machine on the 2nd floor (M-12) has run out of Skittles. The button is still lit up, but the dispense slot is empty.', 'resolved', 0, NULL, NULL, NULL, '2025-09-27 12:53:18', '2025-11-14 13:23:23', '2025-11-14 11:39:31', 0, NULL, 0, 1, 1, '2025-11-14 11:39:31', NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 11:39:25', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(48, 19, 20, 'low', 0.75, NULL, '2025-09-27 13:53:35', NULL, NULL, NULL, 'Test Complaint - System Error', 'This is a test complaint to check if the system is working correctly', 'unresolved', 0, NULL, NULL, NULL, '2025-09-27 13:53:35', '2025-11-14 15:07:35', NULL, 0, NULL, 0, 1, 1, NULL, NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 15:07:08', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(49, 19, 20, 'high', 0.75, NULL, '2025-09-27 13:55:52', 'low', 'Impact: Affects comfort or convenience, not core job functions, safety, or security.  Urgency: Does not require immediate action; a resolution in the next few days or during routine maintenance is fine.  Scope: The issue is localized and temporary.', 1, 'Thermostat in Conference Room B Seems Too High', 'I wanted to mention that during our 10 AM meeting today in Conference Room B, the room felt noticeably warm. The thermostat on the wall showed 75°F (24°C).', 'work_in_progress', 0, 'ok\n[Extension] Added 2 hours. Reason: ok (2025-10-07 22:05:42)\n[Extension] Added 2 hours. Reason: ok (2025-10-08 07:36:37)', NULL, NULL, '2025-09-27 13:55:52', '2025-11-14 15:01:49', NULL, 0, NULL, 0, 1, 1, '2025-10-07 21:43:50', NULL, 1, 0, NULL, NULL, NULL, '2025-10-07 21:43:35', 1, '2025-10-07 21:43:50', 48, '2025-10-08 01:43:50', NULL, NULL, NULL, NULL, NULL),
(50, 19, 20, 'high', 0.90, NULL, '2025-09-27 18:55:01', NULL, NULL, NULL, 'URGENT: System completely down', 'Emergency! The entire system has crashed and we cannot access anything. All operations have stopped. This is critical and needs immediate attention! Server failure!', 'resolved', 0, NULL, NULL, NULL, '2025-09-27 18:55:01', '2025-11-14 11:39:46', '2025-11-14 11:39:46', 0, NULL, 0, 0, 0, '2025-11-14 11:39:46', NULL, 1, 0, NULL, NULL, NULL, '2025-10-05 09:56:56', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(51, 19, 20, 'high', 0.90, NULL, '2025-09-27 18:55:01', NULL, NULL, NULL, 'Security breach detected - CRITICAL', 'Critical security issue! User data is at risk. The firewall has been breached and we have detected unauthorized access. This is an emergency! Immediate action required!', 'resolved', 0, NULL, NULL, NULL, '2025-09-27 18:55:01', '2025-11-14 11:40:05', '2025-11-14 11:40:05', 0, NULL, 0, 0, 0, '2025-11-14 11:40:05', NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 11:39:57', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(52, 19, 20, 'high', 0.90, NULL, '2025-09-27 18:55:01', NULL, NULL, NULL, 'Database crashed - cannot process any transactions', 'The main database server is down! We cannot process orders. Customers are unable to complete purchases. We are losing money every minute. URGENT URGENT URGENT!', 'resolved', 0, NULL, NULL, NULL, '2025-09-27 18:55:01', '2025-11-14 11:40:35', '2025-11-14 11:40:35', 0, NULL, 0, 0, 0, '2025-11-14 11:40:35', NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 11:40:29', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(53, 19, 20, 'high', 0.75, NULL, '2025-09-27 18:55:01', NULL, NULL, NULL, 'Performance degradation during business hours', 'The system becomes slow when many users are online. Response times are degraded. This issue is intermittent but happens daily during peak hours. Need investigation.', 'resolved', 0, 'done\r\n', NULL, NULL, '2025-09-27 18:55:01', '2025-10-13 09:12:20', '2025-10-13 09:12:20', 0, NULL, 0, 1, 1, '2025-10-13 09:12:20', NULL, 1, 0, NULL, NULL, NULL, '2025-10-07 22:06:58', 1, '2025-10-07 22:07:11', 48, '2025-10-08 00:07:11', 127, NULL, NULL, NULL, NULL),
(54, 19, 20, 'high', 0.75, NULL, '2025-09-27 18:55:01', 'medium', '', 1, 'Error messages appearing occasionally', 'Users are reporting error messages that appear sometimes. The errors are not consistent but occur a few times per day. The system continues to work but with issues.', 'work_in_progress', 0, 'Work is being done', NULL, NULL, '2025-09-27 18:55:01', '2025-11-17 19:11:08', NULL, 0, NULL, 0, 1, 1, '2025-10-13 09:36:13', NULL, 1, 0, NULL, NULL, NULL, '2025-10-13 09:35:46', 1, '2025-10-13 09:36:13', 56, '2025-10-15 17:36:13', NULL, NULL, NULL, NULL, NULL),
(55, 19, 20, 'high', 0.75, NULL, '2025-09-27 18:55:01', NULL, NULL, NULL, 'Login delays for some accounts', 'Several users experience delays when logging in. The problem affects about 20% of users. It is frustrating and needs to be addressed but work can continue.', 'work_in_progress', 0, 'ok\n[Extension] Added 2 hours. Reason: ok (2025-10-08 07:42:16)', NULL, NULL, '2025-09-27 18:55:01', '2025-11-14 19:00:47', NULL, 0, NULL, 0, 1, 1, '2025-10-08 07:41:13', NULL, 1, 0, NULL, NULL, NULL, '2025-10-08 07:41:04', 1, '2025-10-08 07:41:13', 54, '2025-10-10 13:41:13', NULL, 2, '2025-10-08 08:14:37', 'ok', 1),
(56, 19, 20, 'low', 0.85, NULL, '2025-09-27 18:55:02', NULL, NULL, NULL, 'Suggestion for interface improvement', 'It would be nice if the buttons were larger on mobile devices. This is a suggestion to enhance the user experience. Consider implementing when possible.', 'unresolved', 0, NULL, NULL, NULL, '2025-09-27 18:55:02', '2025-10-08 08:29:36', NULL, 0, NULL, 0, 1, 1, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(57, 19, 20, 'medium', 0.75, NULL, '2025-09-27 18:55:02', NULL, NULL, NULL, 'Request to update footer information', 'The footer still shows the old address. Could you please update it when you have time? This is a minor cosmetic change that would be good to have.', 'unresolved', 0, 'ok', NULL, NULL, '2025-09-27 18:55:02', '2025-11-17 19:20:00', NULL, 0, NULL, 0, 1, 1, '2025-11-17 19:20:00', NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 15:12:15', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(58, 19, 20, 'low', 0.85, NULL, '2025-09-27 18:55:02', NULL, NULL, NULL, 'Small typo in help section', 'Found a typo in the user manual. The word \"recieve\" should be \"receive\". This is a minor issue that can be fixed in the next update.', 'rejected', 0, NULL, NULL, NULL, '2025-09-27 18:55:02', '2025-10-14 09:23:17', NULL, 0, NULL, 0, 1, 1, '2025-10-14 09:22:28', NULL, 0, 1, 'ok', '2025-10-14 09:22:28', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(59, 19, 20, 'medium', 0.75, NULL, '2025-09-27 18:55:02', NULL, NULL, NULL, 'Enhancement request for reports', 'Would appreciate having a dark mode option for the reporting interface. This would improve the experience for users who prefer darker themes.', 'rejected', 0, NULL, NULL, NULL, '2025-09-27 18:55:02', '2025-10-14 09:23:09', NULL, 0, NULL, 0, 1, 1, '2025-10-14 09:22:01', NULL, 0, 1, 'not be done', '2025-10-14 09:22:01', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(73, 19, 20, 'high', 0.90, NULL, '2025-10-22 20:44:29', NULL, NULL, NULL, 'URGENT: System completely down', 'Emergency! The entire system has crashed and we cannot access anything. All operations have stopped. This is critical and needs immediate attention! Server failure!', 'resolved', 0, NULL, NULL, NULL, '2025-10-22 20:44:29', '2025-11-14 11:41:07', '2025-11-14 11:41:07', 0, NULL, 0, 0, 0, '2025-11-14 11:41:07', NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 11:41:01', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(74, 19, 20, 'high', 0.90, NULL, '2025-10-22 20:44:29', NULL, NULL, NULL, 'Security breach detected - CRITICAL', 'Critical security issue! User data is at risk. The firewall has been breached and we have detected unauthorized access. This is an emergency! Immediate action required!', 'resolved', 0, NULL, NULL, NULL, '2025-10-22 20:44:29', '2025-11-14 11:41:24', '2025-11-14 11:41:24', 0, NULL, 0, 0, 0, '2025-11-14 11:41:24', NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 11:41:18', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(75, 19, 20, 'high', 0.90, NULL, '2025-10-22 20:44:29', NULL, NULL, NULL, 'Database crashed - cannot process any transactions', 'The main database server is down! We cannot process orders. Customers are unable to complete purchases. We are losing money every minute. URGENT URGENT URGENT!', 'resolved', 0, NULL, NULL, NULL, '2025-10-22 20:44:29', '2025-11-14 11:41:45', '2025-11-14 11:41:45', 0, NULL, 0, 0, 0, '2025-11-14 11:41:45', NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 11:41:38', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(76, 19, 20, 'high', 0.75, NULL, '2025-10-22 20:44:30', NULL, NULL, NULL, 'Performance degradation during business hours', 'The system becomes slow when many users are online. Response times are degraded. This issue is intermittent but happens daily during peak hours. Need investigation.', 'resolved', 0, NULL, NULL, NULL, '2025-10-22 20:44:30', '2025-11-14 13:37:35', '2025-11-14 11:42:01', 0, NULL, 0, 1, 1, '2025-11-14 11:42:01', NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 11:41:55', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(77, 19, 20, 'high', 0.75, NULL, '2025-10-22 20:44:30', NULL, NULL, NULL, 'Error messages appearing occasionally', 'Users are reporting error messages that appear sometimes. The errors are not consistent but occur a few times per day. The system continues to work but with issues.', 'resolved', 0, NULL, NULL, NULL, '2025-10-22 20:44:30', '2025-11-14 11:42:19', '2025-11-14 11:42:19', 0, NULL, 0, 0, 0, '2025-11-14 11:42:19', NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 11:42:10', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(78, 19, 20, 'high', 0.75, NULL, '2025-10-22 20:44:30', NULL, NULL, NULL, 'Login delays for some accounts', 'Several users experience delays when logging in. The problem affects about 20% of users. It is frustrating and needs to be addressed but work can continue.', 'resolved', 0, NULL, NULL, NULL, '2025-10-22 20:44:30', '2025-11-14 11:42:47', '2025-11-14 11:42:47', 0, NULL, 0, 0, 0, '2025-11-14 11:42:47', NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 11:42:33', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(79, 19, 20, 'high', 0.85, NULL, '2025-10-22 20:44:30', NULL, NULL, NULL, 'Suggestion for interface improvement', 'It would be nice if the buttons were larger on mobile devices. This is a suggestion to enhance the user experience. Consider implementing when possible.', 'resolved', 0, NULL, NULL, NULL, '2025-10-22 20:44:30', '2025-11-14 11:43:13', '2025-11-14 11:43:13', 0, NULL, 0, 0, 0, '2025-11-14 11:43:13', NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 11:43:04', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(80, 19, 20, 'high', 0.85, NULL, '2025-10-22 20:44:30', NULL, NULL, NULL, 'Request to update footer information', 'The footer still shows the old address. Could you please update it when you have time? This is a minor cosmetic change that would be good to have.', 'resolved', 0, NULL, NULL, NULL, '2025-10-22 20:44:30', '2025-11-17 18:55:59', '2025-11-14 11:43:36', 0, NULL, 0, 1, 1, '2025-11-14 11:43:36', NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 11:43:30', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(81, 19, 20, 'high', 0.85, NULL, '2025-10-22 20:44:30', NULL, NULL, NULL, 'Small typo in help section', 'Found a typo in the user manual. The word \"recieve\" should be \"receive\". This is a minor issue that can be fixed in the next update.', 'resolved', 0, NULL, NULL, NULL, '2025-10-22 20:44:30', '2025-11-17 18:56:07', '2025-11-14 11:43:53', 0, NULL, 0, 1, 1, '2025-11-14 11:43:53', NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 11:43:45', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(82, 19, 20, 'high', 0.85, NULL, '2025-10-22 20:44:30', NULL, NULL, NULL, 'Enhancement request for reports', 'Would appreciate having a dark mode option for the reporting interface. This would improve the experience for users who prefer darker themes.', 'resolved', 0, NULL, NULL, NULL, '2025-10-22 20:44:30', '2025-11-14 19:01:16', '2025-11-14 11:44:15', 0, NULL, 0, 1, 1, '2025-11-14 11:44:15', NULL, 1, 0, NULL, NULL, NULL, '2025-11-14 11:44:06', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(89, 20, 24, 'high', 0.90, NULL, '2025-11-17 20:01:35', NULL, NULL, NULL, '\"Delayed Response to Water Leakage Issue in Building B, 3rd Floor\"', '\"I reported a severe water leakage problem in the 3rd floor corridor of Building B on Monday, December 2nd, 2024. The leak appears to be coming from the ceiling and has created a large puddle that poses a safety hazard for residents. Despite marking this as urgent, no maintenance team has visited the site yet. The water has now started seeping into nearby apartment units (301 and 302), potentially causing damage to personal property. This issue requires immediate attention as it\'s affecting multiple residents and may lead to structural damage if not addressed promptly. I have attached photos showing the extent of the water damage and its progression over the past 3 days.\"', 'unresolved', 0, NULL, NULL, NULL, '2025-11-17 20:01:35', '2025-11-18 10:09:17', NULL, 0, NULL, 0, 1, 1, NULL, NULL, 1, 0, NULL, NULL, NULL, '2025-11-17 20:14:25', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(90, 20, 23, 'high', 0.85, NULL, '2025-11-17 20:27:08', 'low', 'No immediate health or safety concern Current vegetarian options are available (though limited) Enhancement request rather than a critical issue Affects comfort/preference, not core operations', 1, 'Request to Add More Vegetarian Options in Cafeteria', 'I would like to suggest adding more vegetarian options to the cafeteria menu. Currently, there are only 2-3 vegetarian dishes available daily, and they tend to be repetitive. It would be great if we could have more variety, perhaps including some international vegetarian cuisines like Mediterranean or Asian vegetarian dishes. This would benefit the growing number of vegetarian employees and those trying to eat healthier.', 'unresolved', 0, NULL, NULL, NULL, '2025-11-17 20:27:08', '2025-11-17 20:27:58', NULL, 0, NULL, 0, 1, 1, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(91, 20, 21, 'high', 0.80, NULL, '2025-11-18 11:39:48', NULL, NULL, NULL, 'URGENT: Complete Payment System Failure - No Transactions Processing', 'Our entire payment gateway is down since 2 PM today. Customers cannot complete any purchases on our e-commerce platform. We\'re getting hundreds of complaints and losing approximately $10,000 per hour in revenue. The error message shows \"Gateway timeout - Code 502\". Multiple payment methods affected including credit cards, PayPal, and digital wallets. Our finance team confirms zero transactions in the last 3 hours.', 'unresolved', 0, NULL, NULL, NULL, '2025-11-18 11:39:48', NULL, NULL, 0, NULL, 0, 0, 0, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(92, 20, 23, 'high', 0.50, NULL, '2025-11-18 11:40:33', 'medium', 'Added to training dataset: Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', 1, 'Email Notifications Not Being Sent for New Orders', 'Since Monday, customers are not receiving email confirmations after placing orders. The orders are processing correctly and appear in the system, but the automated emails are failing. Customer service is getting many calls asking about order status. We can manually send confirmations but it\'s creating extra work. The email queue shows 500+ pending messages.', 'unresolved', 0, NULL, NULL, NULL, '2025-11-18 11:40:33', '2025-11-23 10:58:08', NULL, 0, NULL, 0, 0, 0, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(93, 20, 21, 'low', 0.70, NULL, '2025-11-18 11:40:58', NULL, NULL, NULL, 'UI Enhancement Request - Add Dark Mode Option', 'It would be really nice to have a dark mode option for the dashboard. Many users prefer dark themes, especially when working late hours. This would reduce eye strain and make the application more modern. Other competing platforms already offer this feature. Could you consider adding this in a future update?', 'unresolved', 0, NULL, NULL, NULL, '2025-11-18 11:40:58', NULL, NULL, 0, NULL, 0, 0, 0, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

--
-- Triggers `complaints`
--
DELIMITER $$
CREATE TRIGGER `complaint_history_delete` AFTER DELETE ON `complaints` FOR EACH ROW BEGIN
    UPDATE `complaint_history` 
    SET 
        `deleted_from_main` = 1,
        `deleted_at` = NOW()
    WHERE `complaint_id` = OLD.id AND `deleted_from_history` = 0;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `complaint_history_insert` AFTER INSERT ON `complaints` FOR EACH ROW BEGIN
    INSERT INTO `complaint_history` (
        `complaint_id`,
        `user_id`,
        `category_id`,
        `title`,
        `description`,
        `status`,
        `admin_remarks`,
        `attachment_name`,
        `attachment_path`,
        `created_at`,
        `updated_at`,
        `resolved_at`
    ) VALUES (
        NEW.id,
        NEW.user_id,
        NEW.category_id,
        NEW.title,
        NEW.description,
        NEW.status,
        NEW.admin_remarks,
        NEW.attachment_name,
        NEW.attachment_path,
        NEW.created_at,
        NEW.updated_at,
        NEW.resolved_at
    );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `complaint_history_update` AFTER UPDATE ON `complaints` FOR EACH ROW BEGIN
    UPDATE `complaint_history` 
    SET 
        `status` = NEW.status,
        `admin_remarks` = NEW.admin_remarks,
        `updated_at` = NEW.updated_at,
        `resolved_at` = NEW.resolved_at
    WHERE `complaint_id` = NEW.id AND `deleted_from_history` = 0;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `update_resolution_analytics_fixed` AFTER UPDATE ON `complaints` FOR EACH ROW BEGIN
    IF NEW.status = 'resolved' AND OLD.status != 'resolved' THEN
        
        SET @actual_hours = TIMESTAMPDIFF(HOUR, 
            COALESCE(NEW.work_started_at, NEW.registered_at, NEW.created_at), 
            NEW.resolved_at);
        
        
        INSERT INTO resolution_time_analytics (
            category_id,
            priority,
            avg_resolution_hours,
            min_resolution_hours,
            max_resolution_hours,
            total_resolved
        )
        SELECT
            NEW.category_id,
            cat.priority,
            @actual_hours,
            @actual_hours,
            @actual_hours,
            1
        FROM categories cat WHERE cat.id = NEW.category_id
        ON DUPLICATE KEY UPDATE
            avg_resolution_hours = (
                (avg_resolution_hours * total_resolved + @actual_hours)
                / (total_resolved + 1)
            ),
            min_resolution_hours = LEAST(min_resolution_hours, @actual_hours),
            max_resolution_hours = GREATEST(max_resolution_hours, @actual_hours),
            total_resolved = total_resolved + 1,
            last_updated = NOW();
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `complaint_attachments`
--

CREATE TABLE `complaint_attachments` (
  `id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_type` varchar(100) NOT NULL,
  `file_size` int(11) NOT NULL,
  `uploaded_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `complaint_attachments`
--

INSERT INTO `complaint_attachments` (`id`, `complaint_id`, `file_name`, `file_path`, `file_type`, `file_size`, `uploaded_at`) VALUES
(60, 33, 'agille.png', 'Uploads/complaints/68d61300418b6_1758860032_0.png', 'image/png', 21884, '2025-09-26 09:58:52'),
(61, 89, 'agille.png', 'Uploads/complaints/691b2e43c36a1_1763388995_0.png', 'image/png', 21884, '2025-11-17 20:01:35');

-- --------------------------------------------------------

--
-- Table structure for table `complaint_events`
--

CREATE TABLE `complaint_events` (
  `id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `event_type` varchar(50) NOT NULL,
  `event_data` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `complaint_events`
--

INSERT INTO `complaint_events` (`id`, `complaint_id`, `event_type`, `event_data`, `created_at`, `processed`) VALUES
(1, 14, 'status_change', 'resolved', '2025-08-31 13:02:01', 0),
(2, 15, 'status_change', 'work_in_progress', '2025-08-31 20:08:53', 0),
(3, 16, 'status_change', 'resolved', '2025-08-31 20:08:53', 0),
(4, 17, 'status_change', 'resolved', '2025-08-31 20:08:53', 0),
(5, 18, 'status_change', 'work_in_progress', '2025-08-31 20:08:53', 0),
(6, 15, 'status_change', 'resolved', '2025-08-31 20:10:36', 0),
(7, 18, 'status_change', 'unresolved', '2025-08-31 20:12:09', 0),
(8, 18, 'status_change', 'work_in_progress', '2025-08-31 20:13:36', 0),
(9, 20, 'status_change', 'work_in_progress', '2025-09-04 14:58:08', 0),
(10, 32, 'status_change', 'unresolved', '2025-09-27 07:13:04', 0),
(11, 33, 'status_change', 'unresolved', '2025-10-08 02:44:07', 0),
(12, 34, 'status_change', 'unresolved', '2025-10-08 02:44:07', 0),
(13, 35, 'status_change', 'work_in_progress', '2025-10-08 02:44:07', 0),
(14, 36, 'status_change', 'unresolved', '2025-10-08 02:44:07', 0),
(15, 37, 'status_change', 'unresolved', '2025-10-08 02:44:07', 0),
(16, 48, 'status_change', 'unresolved', '2025-10-08 02:44:07', 0),
(17, 49, 'status_change', 'work_in_progress', '2025-10-08 02:44:07', 0),
(18, 50, 'status_change', 'unresolved', '2025-10-08 02:44:07', 0),
(19, 51, 'status_change', 'unresolved', '2025-10-08 02:44:07', 0),
(20, 52, 'status_change', 'unresolved', '2025-10-08 02:44:07', 0),
(21, 53, 'status_change', 'work_in_progress', '2025-10-08 02:44:07', 0),
(22, 54, 'status_change', 'unresolved', '2025-10-08 02:44:07', 0),
(23, 55, 'status_change', 'work_in_progress', '2025-10-08 02:44:07', 0),
(24, 56, 'status_change', 'unresolved', '2025-10-08 02:44:07', 0),
(25, 57, 'status_change', 'unresolved', '2025-10-08 02:44:07', 0),
(26, 58, 'status_change', 'unresolved', '2025-10-08 02:44:07', 0),
(27, 59, 'status_change', 'unresolved', '2025-10-08 02:44:07', 0),
(28, 53, 'status_change', 'resolved', '2025-10-13 04:37:31', 0),
(29, 54, 'status_change', 'work_in_progress', '2025-10-13 04:37:32', 0),
(30, 58, 'status_change', 'rejected', '2025-10-14 03:37:54', 0),
(31, 59, 'status_change', 'rejected', '2025-10-14 03:37:54', 0),
(32, 37, 'status_change', 'resolved', '2025-11-14 07:18:10', 0),
(33, 50, 'status_change', 'resolved', '2025-11-14 07:18:10', 0),
(34, 51, 'status_change', 'resolved', '2025-11-14 07:18:10', 0),
(35, 52, 'status_change', 'resolved', '2025-11-14 07:18:10', 0),
(36, 73, 'status_change', 'resolved', '2025-11-14 07:18:10', 0),
(37, 74, 'status_change', 'resolved', '2025-11-14 07:18:10', 0),
(38, 75, 'status_change', 'resolved', '2025-11-14 07:18:10', 0),
(39, 76, 'status_change', 'resolved', '2025-11-14 07:18:10', 0),
(40, 77, 'status_change', 'resolved', '2025-11-14 07:18:10', 0),
(41, 78, 'status_change', 'resolved', '2025-11-14 07:18:10', 0),
(42, 79, 'status_change', 'resolved', '2025-11-14 07:18:10', 0),
(43, 80, 'status_change', 'resolved', '2025-11-14 07:18:10', 0),
(44, 81, 'status_change', 'resolved', '2025-11-14 07:18:10', 0),
(45, 82, 'status_change', 'resolved', '2025-11-14 07:18:10', 0);

-- --------------------------------------------------------

--
-- Table structure for table `complaint_forwards`
--

CREATE TABLE `complaint_forwards` (
  `id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `forwarded_from` int(11) NOT NULL COMMENT 'Admin user ID who forwarded',
  `forwarded_to` int(11) NOT NULL COMMENT 'Sub-admin user ID who received',
  `forward_note` text DEFAULT NULL,
  `forwarded_at` datetime DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1 COMMENT '1 if this is the current assignment',
  `notification_seen` tinyint(1) DEFAULT 0 COMMENT 'Track if admin has seen this forwarded complaint'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `complaint_forwards`
--

INSERT INTO `complaint_forwards` (`id`, `complaint_id`, `forwarded_from`, `forwarded_to`, `forward_note`, `forwarded_at`, `is_active`, `notification_seen`) VALUES
(9, 35, 1, 17, 'This is important', '2025-10-07 21:29:44', 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `complaint_history`
--

CREATE TABLE `complaint_history` (
  `id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL COMMENT 'Original complaint ID from main table',
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `status` enum('unresolved','work_in_progress','resolved','rejected') NOT NULL DEFAULT 'unresolved',
  `admin_remarks` text DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `attachment_path` varchar(500) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  `deleted_from_history` tinyint(1) DEFAULT 0 COMMENT 'If user deletes from history page',
  `deleted_from_main` tinyint(1) DEFAULT 0 COMMENT 'If complaint was deleted from main dashboard',
  `deleted_at` datetime DEFAULT NULL,
  `is_registered` tinyint(1) DEFAULT 0,
  `registered_at` datetime DEFAULT NULL,
  `estimated_resolution_hours` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `complaint_history`
--

INSERT INTO `complaint_history` (`id`, `complaint_id`, `user_id`, `category_id`, `title`, `description`, `status`, `admin_remarks`, `attachment_name`, `attachment_path`, `created_at`, `updated_at`, `resolved_at`, `deleted_from_history`, `deleted_from_main`, `deleted_at`, `is_registered`, `registered_at`, `estimated_resolution_hours`) VALUES
(12, 8, 19, 12, 'This is complaint 1', 'okokok', 'unresolved', NULL, NULL, NULL, '2025-08-28 13:53:53', '2025-08-28 14:19:36', NULL, 1, 1, '2025-08-28 14:19:36', 0, NULL, NULL),
(13, 9, 19, 18, 'This is permanent delete', 'okokok', 'unresolved', NULL, NULL, NULL, '2025-08-28 14:07:36', '2025-08-28 14:19:32', NULL, 1, 0, '2025-08-28 14:19:32', 0, NULL, NULL),
(14, 10, 19, 12, 'This is delete testing', 'ok', 'unresolved', NULL, NULL, NULL, '2025-08-28 14:20:01', '2025-08-28 19:43:56', NULL, 0, 1, '2025-08-28 19:43:56', 0, NULL, NULL),
(15, 11, 19, 12, 'This is testing for resolved 1', 'ok', 'resolved', 'ok', NULL, NULL, '2025-08-28 14:21:37', '2025-08-28 19:43:58', '2025-08-28 14:25:30', 0, 1, '2025-08-28 19:43:58', 0, NULL, NULL),
(16, 12, 19, 16, 'This is resolved complaint 2', 'ok', 'resolved', 'done', NULL, NULL, '2025-08-28 14:22:09', '2025-08-28 19:44:01', '2025-08-28 14:25:14', 0, 1, '2025-08-28 19:44:01', 0, NULL, NULL),
(17, 13, 19, 16, 'This is complaint 3', 'this is xyz', 'work_in_progress', 'ok', NULL, NULL, '2025-08-28 18:48:19', '2025-08-28 19:44:04', NULL, 0, 1, '2025-08-28 19:44:04', 0, NULL, NULL),
(18, 14, 19, 18, 'This is 1st complaint', 'okokok', 'resolved', 'ok', NULL, NULL, '2025-08-28 19:45:09', '2025-09-04 16:00:06', '2025-08-29 10:44:16', 0, 1, '2025-09-04 16:00:06', 0, NULL, NULL),
(19, 15, 19, 12, 'This is second complaint', 'okokok', 'resolved', 'can do now', NULL, NULL, '2025-08-29 10:45:41', '2025-09-04 16:00:09', '2025-09-01 01:55:32', 0, 1, '2025-09-04 16:00:09', 0, NULL, NULL),
(20, 16, 19, 12, 'THis is third complaint', 'ok', 'resolved', 'ok', NULL, NULL, '2025-08-29 11:02:40', '2025-09-04 16:00:13', '2025-08-30 15:55:37', 0, 1, '2025-09-04 16:00:13', 0, NULL, NULL),
(21, 17, 19, 12, 'This is new complaint', 'okokok', 'resolved', 'ok', NULL, NULL, '2025-08-29 15:00:00', '2025-09-04 16:00:16', '2025-08-30 16:23:28', 0, 1, '2025-09-04 16:00:16', 0, NULL, NULL),
(22, 18, 19, 14, 'This is for notification', 'ok', 'work_in_progress', 'ok', NULL, NULL, '2025-08-31 14:11:36', '2025-09-04 16:00:20', NULL, 0, 1, '2025-09-04 16:00:20', 0, NULL, NULL),
(23, 19, 19, 19, 'This is trsting', 'ok', 'unresolved', NULL, NULL, NULL, '2025-09-03 09:51:14', '2025-09-04 16:00:23', NULL, 0, 1, '2025-09-04 16:00:23', 0, NULL, NULL),
(24, 20, 19, 20, 'Critical Safety Hazard - Exposed Live Wires in Server Room B', 'I am reporting an immediate and severe safety hazard. In Server Room B on the 3rd floor, a panel was removed for maintenance this morning and has not been replaced. This has exposed a bundle of live electrical wires and an uncovered circuit breaker. The area is not cordoned off, and there is a noticeable smell of ozone or burning insulation. Several employees need to access this room to retrieve equipment. This presents an extreme risk of electrocution or an electrical fire that could endanger the entire floor. This requires an immediate shutdown and repair by a qualified electrician. Please treat this with the utmost urgency.', 'work_in_progress', 'ok', NULL, NULL, '2025-09-04 16:10:26', '2025-09-26 09:54:01', NULL, 0, 1, '2025-09-26 09:54:01', 0, NULL, NULL),
(25, 21, 19, 20, 'Critical Safety Hazard - Exposed Live Wires in Server Room B', 'I am reporting an immediate and severe safety hazard. In Server Room B on the 3rd floor, a panel was removed for maintenance this morning and has not been replaced. This has exposed a bundle of live electrical wires and an uncovered circuit breaker. The area is not cordoned off, and there is a noticeable smell of ozone or burning insulation. Several employees need to access this room to retrieve equipment. This presents an extreme risk of electrocution or an electrical fire that could endanger the entire floor. This requires an immediate shutdown and repair by a qualified electrician. Please treat this with the utmost urgency.', 'unresolved', NULL, NULL, NULL, '2025-09-04 16:11:17', '2025-09-26 09:54:04', NULL, 0, 1, '2025-09-26 09:54:04', 0, NULL, NULL),
(26, 22, 19, 20, 'Critical Safety Hazard - Exposed Live Wires in Server Room B', 'I am reporting an immediate and severe safety hazard. In Server Room B on the 3rd floor, a panel was removed for maintenance this morning and has not been replaced. This has exposed a bundle of live electrical wires and an uncovered circuit breaker. The area is not cordoned off, and there is a noticeable smell of ozone or burning insulation. Several employees need to access this room to retrieve equipment. This presents an extreme risk of electrocution or an electrical fire that could endanger the entire floor. This requires an immediate shutdown and repair by a qualified electrician. Please treat this with the utmost urgency.', 'unresolved', NULL, NULL, NULL, '2025-09-04 18:06:58', '2025-09-26 09:54:07', NULL, 0, 1, '2025-09-26 09:54:07', 0, NULL, NULL),
(27, 23, 19, 22, 'Persistent Malfunction of Department Printer C-12 Causing Work Delays', 'For the past two weeks, the primary departmental printer (Model XJ-500, ID: C-12) has been consistently jamming and producing streaked, unreadable copies. Our team has submitted three informal requests to the facilities ticketing system, but the issue has only been temporarily resolved each time before recurring. This malfunction is causing significant delays in preparing client reports and meeting internal deadlines, as we have to queue for a printer on another floor. We request a permanent fix, which may require a full replacement or a visit from an external technician, to restore our team\'s productivity.', 'resolved', 'ok', NULL, NULL, '2025-09-04 19:15:45', '2025-09-26 09:54:10', '2025-09-18 09:41:21', 0, 1, '2025-09-26 09:54:10', 0, NULL, NULL),
(28, 24, 19, 23, 'Suggestion for Improved Break Room Amenities', 'This is a suggestion rather than a formal complaint. The break room on the 2nd floor is functional but could be significantly improved with a few small additions. Specifically, I would like to propose the addition of a water filter pitcher or a cooler for better-tasting water, as the current tap water has a strong metallic taste. Additionally, a few more varieties of herbal tea would be a welcome and low-cost amenity for employees who don\'t drink coffee. This would greatly improve morale and employee comfort during breaks. Thank you for considering this feedback.', 'resolved', 'ok', NULL, NULL, '2025-09-04 19:19:30', '2025-09-26 09:54:14', '2025-09-18 09:41:04', 0, 1, '2025-09-26 09:54:14', 0, NULL, NULL),
(29, 25, 19, 20, 'This is complaint', 'This is complaint', 'unresolved', NULL, NULL, NULL, '2025-09-05 00:04:17', '2025-09-26 09:54:17', NULL, 0, 1, '2025-09-26 09:54:17', 0, NULL, NULL),
(30, 26, 19, 21, 'Minor Website Navigation Issue', 'I\'ve noticed that the menu button on the mobile version of the website sometimes takes a couple of clicks to open the navigation menu. It\'s not a major issue, but it can be slightly annoying when browsing on my phone. The issue seems to happen intermittently, and I\'m using an iPhone 12 with the latest iOS version. Could this be looked into when you have the chance? Thanks!', 'work_in_progress', 'ok', NULL, NULL, '2025-09-05 00:10:57', '2025-09-26 09:54:20', NULL, 0, 1, '2025-09-26 09:54:20', 0, NULL, NULL),
(31, 27, 19, 21, 'Minor Website Navigation Issue', 'I\'ve noticed that the menu button on the mobile version of the website sometimes takes a couple of clicks to open the navigation menu. It\'s not a major issue, but it can be slightly annoying when browsing on my phone. The issue seems to happen intermittently, and I\'m using an iPhone 12 with the latest iOS version. Could this be looked into when you have the chance? Thanks!', 'work_in_progress', 'ok', NULL, NULL, '2025-09-05 00:13:46', '2025-09-26 09:54:23', NULL, 0, 1, '2025-09-26 09:54:23', 0, NULL, NULL),
(32, 28, 19, 23, 'Critical Safety Hazard - Exposed Live Wires in Server Room B', 'I am reporting an immediate and severe safety hazard. In Server Room B on the 3rd floor, a panel was removed for maintenance this morning and has not been replaced. This has exposed a bundle of live electrical wires and an uncovered circuit breaker. The area is not cordoned off, and there is a noticeable smell of ozone or burning insulation. Several employees need to access this room to retrieve equipment. This presents an extreme risk of electrocution or an electrical fire that could endanger the entire floor. This requires an immediate shutdown and repair by a qualified electrician. Please treat this with the utmost urgency.', 'work_in_progress', 'ok', NULL, NULL, '2025-09-18 09:53:54', '2025-09-26 09:54:26', NULL, 0, 1, '2025-09-26 09:54:26', 0, NULL, NULL),
(33, 29, 19, 20, 'Critical Security Breach - Unauthorized Access to HR Database', 'I discovered that our HR database containing sensitive employee information (including salaries and personal data) is accessible without proper authentication. Multiple employees can view confidential records they shouldn\'t have access to. This poses a serious security risk and violates data protection policies. Immediate action is required to prevent potential data misuse.', 'unresolved', NULL, NULL, NULL, '2025-09-25 21:29:49', '2025-09-26 09:54:30', NULL, 0, 1, '2025-09-26 09:54:30', 0, NULL, NULL),
(34, 30, 19, 23, 'Recurring Network Connectivity Issues in Marketing Department', 'For the past two weeks, our team has been experiencing frequent network disconnections (3-4 times daily), particularly between 2-4 PM. This disrupts our online meetings and file transfers, affecting productivity. We\'ve tried basic troubleshooting but the issue persists. Request IT department to investigate and provide a permanent solution.', 'unresolved', NULL, NULL, NULL, '2025-09-25 21:32:00', '2025-09-26 09:54:33', NULL, 0, 1, '2025-09-26 09:54:33', 0, NULL, NULL),
(35, 31, 19, 20, 'Maintenance Request - Broken Coffee Machine on 3rd Floor', 'The coffee machine near the east wing staircase on the 3rd floor has been out of order since Monday. It displays an error code E-05 and doesn\'t dispense hot water. This is causing inconvenience to employees who use this area. Request facilities team to repair or replace the machine at their earliest convenience.', 'unresolved', NULL, NULL, NULL, '2025-09-25 21:34:30', '2025-09-26 09:54:37', NULL, 0, 1, '2025-09-26 09:54:37', 0, NULL, NULL),
(36, 32, 19, 20, 'URGENT: Critical Security Breach - Unauthorized Access to Server Room', 'This afternoon at approximately 2:15 PM, I witnessed an individual I did not recognize tailgating an employee into the secure server room on the 4th floor. The individual was not wearing a company ID and did not use their own access card to enter. I immediately challenged the person, who claimed to be with \"IT Support\" but could not name a contact person or show identification. They left the area quickly when I asked them to wait for security.', 'unresolved', NULL, NULL, NULL, '2025-09-26 09:57:49', '2025-11-23 19:33:45', NULL, 0, 0, NULL, 0, NULL, NULL),
(37, 33, 19, 20, 'Follow-up: Recurring Malfunction of Department Printer/Scanner (CF-1123)', 'This is my third follow-up regarding the consistent malfunction of the primary printer/scanner (Asset #CF-1123) in the Marketing department. The issue, reported over the past three weeks, involves paper jams and scanning errors that occur multiple times daily. While temporary fixes are applied, the root problem is not resolved.', 'unresolved', NULL, NULL, NULL, '2025-09-26 09:58:52', NULL, NULL, 0, 0, NULL, 0, NULL, NULL),
(38, 34, 19, 22, 'Suggestion Regarding Kitchenette Cleanliness', 'I would like to gently bring attention to the state of the 3rd-floor kitchenette. There seems to be a recurring issue with the sink being left with dirty dishes and the shared refrigerator containing expired food items.', 'unresolved', NULL, NULL, NULL, '2025-09-26 09:59:35', '2025-10-05 10:08:55', NULL, 0, 0, NULL, 0, NULL, NULL),
(39, 35, 19, 22, 'URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor', 'Today at approximately 10:30 AM, I discovered a significant electrical hazard in the west corridor of the second floor, near the server room. A section of the ceiling panel is dislodged, exposing a bundle of live electrical wires that are hanging approximately 7 feet from the floor. The wires appear to be frayed in places, and the area is not cordoned off.', 'resolved', 'ok\r\n[Extension] Added 2 hours. Reason: ok (2025-10-07 22:10:11)', NULL, NULL, '2025-09-27 12:46:39', '2025-11-17 19:32:01', '2025-11-17 19:26:48', 0, 0, NULL, 0, NULL, NULL),
(40, 36, 19, 23, 'Suggestion for Better Lighting in the North-West Corner of the Open Office', 'I wanted to gently bring to your attention that the lighting in the north-west corner of our open-plan office (near the window) has been consistently flickering for the past week. It\'s not constant, but occurs intermittently throughout the day.', 'unresolved', NULL, NULL, NULL, '2025-09-27 12:49:07', '2025-11-23 19:33:38', NULL, 0, 0, NULL, 0, NULL, NULL),
(41, 37, 19, 21, 'Vending Machine M-12 is out of Skittles', 'Just wanted to let someone know that the snack vending machine on the 2nd floor (M-12) has run out of Skittles. The button is still lit up, but the dispense slot is empty.', 'resolved', NULL, NULL, NULL, '2025-09-27 12:53:18', '2025-11-14 13:23:23', '2025-11-14 11:39:31', 0, 0, NULL, 0, NULL, NULL),
(42, 48, 19, 20, 'Test Complaint - System Error', 'This is a test complaint to check if the system is working correctly', 'unresolved', NULL, NULL, NULL, '2025-09-27 13:53:35', '2025-11-23 19:33:32', NULL, 0, 0, NULL, 0, NULL, NULL),
(43, 49, 19, 20, 'Thermostat in Conference Room B Seems Too High', 'I wanted to mention that during our 10 AM meeting today in Conference Room B, the room felt noticeably warm. The thermostat on the wall showed 75°F (24°C).', 'work_in_progress', 'ok\n[Extension] Added 2 hours. Reason: ok (2025-10-07 22:05:42)\n[Extension] Added 2 hours. Reason: ok (2025-10-08 07:36:37)', NULL, NULL, '2025-09-27 13:55:52', '2025-11-14 15:01:58', NULL, 0, 0, NULL, 0, NULL, NULL),
(44, 50, 19, 20, 'URGENT: System completely down', 'Emergency! The entire system has crashed and we cannot access anything. All operations have stopped. This is critical and needs immediate attention! Server failure!', 'resolved', NULL, NULL, NULL, '2025-09-27 18:55:01', '2025-11-14 11:39:46', '2025-11-14 11:39:46', 0, 0, NULL, 0, NULL, NULL),
(45, 51, 19, 20, 'Security breach detected - CRITICAL', 'Critical security issue! User data is at risk. The firewall has been breached and we have detected unauthorized access. This is an emergency! Immediate action required!', 'resolved', NULL, NULL, NULL, '2025-09-27 18:55:01', '2025-11-14 11:40:05', '2025-11-14 11:40:05', 0, 0, NULL, 0, NULL, NULL),
(46, 52, 19, 20, 'Database crashed - cannot process any transactions', 'The main database server is down! We cannot process orders. Customers are unable to complete purchases. We are losing money every minute. URGENT URGENT URGENT!', 'resolved', NULL, NULL, NULL, '2025-09-27 18:55:01', '2025-11-14 11:40:35', '2025-11-14 11:40:35', 0, 0, NULL, 0, NULL, NULL),
(47, 53, 19, 20, 'Performance degradation during business hours', 'The system becomes slow when many users are online. Response times are degraded. This issue is intermittent but happens daily during peak hours. Need investigation.', 'resolved', 'done\r\n', NULL, NULL, '2025-09-27 18:55:01', '2025-11-14 19:06:17', '2025-10-13 09:12:20', 0, 0, NULL, 0, NULL, NULL),
(48, 54, 19, 20, 'Error messages appearing occasionally', 'Users are reporting error messages that appear sometimes. The errors are not consistent but occur a few times per day. The system continues to work but with issues.', 'work_in_progress', 'Work is being done', NULL, NULL, '2025-09-27 18:55:01', '2025-11-17 19:11:08', NULL, 0, 0, NULL, 0, NULL, NULL),
(49, 55, 19, 20, 'Login delays for some accounts', 'Several users experience delays when logging in. The problem affects about 20% of users. It is frustrating and needs to be addressed but work can continue.', 'work_in_progress', 'ok\n[Extension] Added 2 hours. Reason: ok (2025-10-08 07:42:16)', NULL, NULL, '2025-09-27 18:55:01', '2025-11-14 19:00:47', NULL, 0, 0, NULL, 0, NULL, NULL),
(50, 56, 19, 20, 'Suggestion for interface improvement', 'It would be nice if the buttons were larger on mobile devices. This is a suggestion to enhance the user experience. Consider implementing when possible.', 'unresolved', NULL, NULL, NULL, '2025-09-27 18:55:02', '2025-11-23 22:17:31', NULL, 0, 0, NULL, 0, NULL, NULL),
(51, 57, 19, 20, 'Request to update footer information', 'The footer still shows the old address. Could you please update it when you have time? This is a minor cosmetic change that would be good to have.', 'unresolved', 'ok', NULL, NULL, '2025-09-27 18:55:02', '2025-11-23 19:33:27', NULL, 0, 0, NULL, 0, NULL, NULL),
(52, 58, 19, 20, 'Small typo in help section', 'Found a typo in the user manual. The word \"recieve\" should be \"receive\". This is a minor issue that can be fixed in the next update.', 'rejected', NULL, NULL, NULL, '2025-09-27 18:55:02', '2025-11-14 19:05:17', NULL, 0, 0, NULL, 0, NULL, NULL),
(53, 59, 19, 20, 'Enhancement request for reports', 'Would appreciate having a dark mode option for the reporting interface. This would improve the experience for users who prefer darker themes.', 'rejected', NULL, NULL, NULL, '2025-09-27 18:55:02', '2025-10-14 09:23:13', NULL, 0, 0, NULL, 0, NULL, NULL),
(54, 73, 19, 20, 'URGENT: System completely down', 'Emergency! The entire system has crashed and we cannot access anything. All operations have stopped. This is critical and needs immediate attention! Server failure!', 'resolved', NULL, NULL, NULL, '2025-10-22 20:44:29', '2025-11-14 11:41:07', '2025-11-14 11:41:07', 0, 0, NULL, 0, NULL, NULL),
(55, 74, 19, 20, 'Security breach detected - CRITICAL', 'Critical security issue! User data is at risk. The firewall has been breached and we have detected unauthorized access. This is an emergency! Immediate action required!', 'resolved', NULL, NULL, NULL, '2025-10-22 20:44:29', '2025-11-14 11:41:24', '2025-11-14 11:41:24', 0, 0, NULL, 0, NULL, NULL),
(56, 75, 19, 20, 'Database crashed - cannot process any transactions', 'The main database server is down! We cannot process orders. Customers are unable to complete purchases. We are losing money every minute. URGENT URGENT URGENT!', 'resolved', NULL, NULL, NULL, '2025-10-22 20:44:29', '2025-11-14 11:41:45', '2025-11-14 11:41:45', 0, 0, NULL, 0, NULL, NULL),
(57, 76, 19, 20, 'Performance degradation during business hours', 'The system becomes slow when many users are online. Response times are degraded. This issue is intermittent but happens daily during peak hours. Need investigation.', 'resolved', NULL, NULL, NULL, '2025-10-22 20:44:30', '2025-11-14 19:12:19', '2025-11-14 11:42:01', 0, 0, NULL, 0, NULL, NULL),
(58, 77, 19, 20, 'Error messages appearing occasionally', 'Users are reporting error messages that appear sometimes. The errors are not consistent but occur a few times per day. The system continues to work but with issues.', 'resolved', NULL, NULL, NULL, '2025-10-22 20:44:30', '2025-11-14 11:42:19', '2025-11-14 11:42:19', 0, 0, NULL, 0, NULL, NULL),
(59, 78, 19, 20, 'Login delays for some accounts', 'Several users experience delays when logging in. The problem affects about 20% of users. It is frustrating and needs to be addressed but work can continue.', 'resolved', NULL, NULL, NULL, '2025-10-22 20:44:30', '2025-11-14 11:42:47', '2025-11-14 11:42:47', 0, 0, NULL, 0, NULL, NULL),
(60, 79, 19, 20, 'Suggestion for interface improvement', 'It would be nice if the buttons were larger on mobile devices. This is a suggestion to enhance the user experience. Consider implementing when possible.', 'resolved', NULL, NULL, NULL, '2025-10-22 20:44:30', '2025-11-14 11:43:13', '2025-11-14 11:43:13', 0, 0, NULL, 0, NULL, NULL),
(61, 80, 19, 20, 'Request to update footer information', 'The footer still shows the old address. Could you please update it when you have time? This is a minor cosmetic change that would be good to have.', 'resolved', NULL, NULL, NULL, '2025-10-22 20:44:30', '2025-11-17 18:56:02', '2025-11-14 11:43:36', 0, 0, NULL, 0, NULL, NULL),
(62, 81, 19, 20, 'Small typo in help section', 'Found a typo in the user manual. The word \"recieve\" should be \"receive\". This is a minor issue that can be fixed in the next update.', 'resolved', NULL, NULL, NULL, '2025-10-22 20:44:30', '2025-11-17 18:56:07', '2025-11-14 11:43:53', 0, 0, NULL, 0, NULL, NULL),
(63, 82, 19, 20, 'Enhancement request for reports', 'Would appreciate having a dark mode option for the reporting interface. This would improve the experience for users who prefer darker themes.', 'resolved', NULL, NULL, NULL, '2025-10-22 20:44:30', '2025-11-17 19:32:16', '2025-11-14 11:44:15', 0, 0, NULL, 0, NULL, NULL),
(64, 89, 20, 24, '\"Delayed Response to Water Leakage Issue in Building B, 3rd Floor\"', '\"I reported a severe water leakage problem in the 3rd floor corridor of Building B on Monday, December 2nd, 2024. The leak appears to be coming from the ceiling and has created a large puddle that poses a safety hazard for residents. Despite marking this as urgent, no maintenance team has visited the site yet. The water has now started seeping into nearby apartment units (301 and 302), potentially causing damage to personal property. This issue requires immediate attention as it\'s affecting multiple residents and may lead to structural damage if not addressed promptly. I have attached photos showing the extent of the water damage and its progression over the past 3 days.\"', 'unresolved', NULL, NULL, NULL, '2025-11-17 20:01:35', '2025-11-18 10:09:17', NULL, 0, 0, NULL, 0, NULL, NULL),
(65, 90, 20, 23, 'Request to Add More Vegetarian Options in Cafeteria', 'I would like to suggest adding more vegetarian options to the cafeteria menu. Currently, there are only 2-3 vegetarian dishes available daily, and they tend to be repetitive. It would be great if we could have more variety, perhaps including some international vegetarian cuisines like Mediterranean or Asian vegetarian dishes. This would benefit the growing number of vegetarian employees and those trying to eat healthier.', 'unresolved', NULL, NULL, NULL, '2025-11-17 20:27:08', '2025-11-17 21:16:19', NULL, 0, 0, NULL, 0, NULL, NULL),
(66, 91, 20, 21, 'URGENT: Complete Payment System Failure - No Transactions Processing', 'Our entire payment gateway is down since 2 PM today. Customers cannot complete any purchases on our e-commerce platform. We\'re getting hundreds of complaints and losing approximately $10,000 per hour in revenue. The error message shows \"Gateway timeout - Code 502\". Multiple payment methods affected including credit cards, PayPal, and digital wallets. Our finance team confirms zero transactions in the last 3 hours.', 'unresolved', NULL, NULL, NULL, '2025-11-18 11:39:48', NULL, NULL, 0, 0, NULL, 0, NULL, NULL),
(67, 92, 20, 23, 'Email Notifications Not Being Sent for New Orders', 'Since Monday, customers are not receiving email confirmations after placing orders. The orders are processing correctly and appear in the system, but the automated emails are failing. Customer service is getting many calls asking about order status. We can manually send confirmations but it\'s creating extra work. The email queue shows 500+ pending messages.', 'unresolved', NULL, NULL, NULL, '2025-11-18 11:40:33', '2025-11-23 10:58:08', NULL, 0, 0, NULL, 0, NULL, NULL),
(68, 93, 20, 21, 'UI Enhancement Request - Add Dark Mode Option', 'It would be really nice to have a dark mode option for the dashboard. Many users prefer dark themes, especially when working late hours. This would reduce eye strain and make the application more modern. Other competing platforms already offer this feature. Could you consider adding this in a future update?', 'unresolved', NULL, NULL, NULL, '2025-11-18 11:40:58', NULL, NULL, 0, 0, NULL, 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Stand-in structure for view `complaint_statistics`
-- (See below for the actual view)
--
CREATE TABLE `complaint_statistics` (
`total_complaints` bigint(21)
,`unresolved_count` decimal(22,0)
,`in_progress_count` decimal(22,0)
,`resolved_count` decimal(22,0)
,`resolution_rate` decimal(5,2)
);

-- --------------------------------------------------------

--
-- Table structure for table `complaint_training_data`
--

CREATE TABLE `complaint_training_data` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `expected_priority` enum('high','medium','low') NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1 COMMENT 'Whether to use this in training',
  `accuracy_score` decimal(5,2) DEFAULT NULL COMMENT 'How accurate this sample has been',
  `usage_count` int(11) DEFAULT 0 COMMENT 'Times used in training',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `added_by` int(11) DEFAULT NULL COMMENT 'Admin who added this training data'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `complaint_training_data`
--

INSERT INTO `complaint_training_data` (`id`, `title`, `description`, `category_id`, `expected_priority`, `department`, `is_active`, `accuracy_score`, `usage_count`, `created_at`, `updated_at`, `added_by`) VALUES
(1, 'System completely down', 'The entire system has crashed and no one can access it. All work has stopped and we cannot process any requests.', 1, 'high', 'IT', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(2, 'Payroll processing failed', 'Payroll system not working and salaries are due tomorrow. Employees won\'t receive their payments on time.', 1, 'high', 'Finance', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(3, 'Security breach detected', 'Unauthorized access attempts detected on main server. Confidential data may be compromised.', 1, 'high', 'IT', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(4, 'Fire alarm malfunction', 'Fire safety system not working in Building A. This is a serious safety hazard for all employees.', 1, 'high', 'Administration', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(5, 'Data loss incident', 'Critical customer database has been corrupted. Cannot recover backup files. Business operations affected.', 1, 'high', 'IT', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(6, 'Harassment complaint', 'Experiencing severe harassment from supervisor including threats. Need immediate intervention.', 1, 'high', 'HR', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(7, 'Network completely offline', 'Entire network infrastructure is down. No internet or internal systems access.', 1, 'high', 'IT', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(8, 'Electrical hazard', 'Exposed live wires in production area. Immediate risk of electrocution.', 1, 'high', 'Maintenance', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(9, 'Cannot access employee records', 'HR database inaccessible and government audit is tomorrow. Critical compliance issue.', 1, 'high', 'HR', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(10, 'Payment system failure', 'Customer payment processing system crashed. Losing thousands in sales per hour.', 1, 'high', 'Finance', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(11, 'Emergency evacuation system failed', 'Emergency exits locked and alarm system not functioning. Safety violation.', 1, 'high', 'Safety', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(12, 'Confidential data exposed', 'Sensitive employee data visible to all users. Privacy breach affecting hundreds.', 1, 'high', 'IT', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(13, 'Production line stopped', 'Main production equipment failure. Entire manufacturing halted. Orders will be delayed.', 1, 'high', 'Operations', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(14, 'Biometric system failure', 'Attendance system down across all locations. Cannot track employee hours for payroll.', 1, 'high', 'HR', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(15, 'Server room flooding', 'Water leak in server room. Equipment at risk of permanent damage.', 1, 'high', 'Facilities', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(16, 'Slow system performance', 'The system is running slower than usual. Takes extra time to load pages but still functional.', 1, 'medium', 'IT', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(17, 'Printer not working', 'Main office printer is showing error messages. Need to fix for daily reports.', 1, 'medium', 'Administration', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(18, 'Software update needed', 'Current software version has bugs. Need to schedule update for better performance.', 1, 'medium', 'IT', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(19, 'Meeting room booking issue', 'Cannot book meeting rooms through the system. Have to do manual bookings.', 1, 'medium', 'Administration', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(20, 'Email delays', 'Emails taking 30 minutes to deliver. Communication is delayed but still working.', 1, 'medium', 'IT', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(21, 'Report generation error', 'Monthly reports showing incorrect totals. Need to verify and fix calculations.', 1, 'medium', 'Finance', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(22, 'Training materials outdated', 'Employee training documents need updating with new procedures.', 1, 'medium', 'HR', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(23, 'Parking access problem', 'Parking gate card reader intermittently failing. Sometimes works, sometimes doesn\'t.', 1, 'medium', 'Facilities', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(24, 'Website loading slowly', 'Company website takes long to load. Customers complaining about performance.', 1, 'medium', 'IT', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(25, 'AC not cooling properly', 'Air conditioning in office not maintaining temperature. Uncomfortable but bearable.', 1, 'medium', 'Maintenance', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(26, 'Timesheet submission issue', 'Some employees cannot submit timesheets online. Using paper forms as backup.', 1, 'medium', 'HR', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(27, 'Inventory discrepancy', 'Stock numbers not matching physical count. Need to investigate and reconcile.', 1, 'medium', 'Operations', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(28, 'Phone system echo', 'Conference calls have echo problem. Can still communicate but quality is poor.', 1, 'medium', 'IT', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(29, 'Badge printing delay', 'New employee ID badges taking longer than usual to print.', 1, 'medium', 'Administration', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(30, 'Software license expiring', 'Several software licenses expire next month. Need renewal process started.', 1, 'medium', 'IT', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(31, 'Update contact list', 'Please update the employee contact list with new phone numbers.', 1, 'low', 'Administration', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(32, 'Coffee machine maintenance', 'Coffee machine needs cleaning and servicing. Still works but not optimal.', 1, 'low', 'Facilities', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(33, 'Desktop wallpaper change', 'Request to change default desktop wallpaper to new company logo.', 1, 'low', 'IT', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(34, 'Suggestion for cafeteria menu', 'Would like to suggest adding more vegetarian options to lunch menu.', 1, 'low', 'Administration', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(35, 'Training feedback', 'Recent training session was good. Some suggestions for improvement attached.', 1, 'low', 'HR', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(36, 'Office supplies request', 'Running low on printer paper and pens. Need to order more supplies.', 1, 'low', 'Administration', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(37, 'Website typo', 'Found a spelling mistake on the About Us page of company website.', 1, 'low', 'Marketing', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(38, 'Parking lot lines faded', 'Parking space lines need repainting. Still visible but getting faint.', 1, 'low', 'Facilities', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(39, 'Update holiday calendar', 'Please add the newly announced holiday to the company calendar.', 1, 'low', 'HR', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(40, 'Name plate request', 'New employee needs name plate for desk. No rush on this.', 1, 'low', 'Administration', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(41, 'Clean whiteboard', 'Conference room whiteboard has permanent marker stains. Needs special cleaning.', 1, 'low', 'Facilities', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(42, 'Update phone directory', 'Some extension numbers have changed. Directory needs updating.', 1, 'low', 'Administration', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(43, 'Plants need watering', 'Office plants looking dry. Need to set up regular watering schedule.', 1, 'low', 'Facilities', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(44, 'Old files archive', 'Previous year files need to be archived. No immediate deadline.', 1, 'low', 'Administration', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(45, 'Feedback on new policy', 'Have some suggestions about the new remote work policy for consideration.', 1, 'low', 'HR', 1, NULL, 0, '2025-09-03 10:03:54', NULL, NULL),
(46, 'URGENT: Complete system failure', 'All systems are down. No one can work. Business operations completely stopped. Emergency!', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(47, 'Critical security breach detected', 'Hackers have accessed sensitive data. Customer information exposed. Need immediate response.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(48, 'Employee injured - needs ambulance', 'Serious workplace accident. Employee unconscious. Called emergency services. Need immediate help.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(49, 'Fire in server room', 'Smoke and flames visible in IT server room. Evacuation in progress. Fire department called.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(50, 'Toxic gas leak in building', 'Strange smell detected. Employees feeling sick. Building evacuation required immediately.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(51, 'Complete power outage - backup failed', 'Main power and UPS both failed. All systems offline. Emergency lighting not working.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(52, 'Ransomware encrypting all files', 'Malware detected encrypting critical files. Spreading rapidly across network. Business paralyzed.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(53, 'Structural damage - ceiling collapse risk', 'Cracks in ceiling getting worse. Risk of collapse. Area needs immediate evacuation.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(54, 'URGENT: Payroll system crashed before payday', 'Cannot process salaries. Employees won\'t get paid tomorrow. Major crisis.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(55, 'Chemical contamination in water supply', 'Water testing shows dangerous contamination levels. Health hazard for all employees.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(56, 'Active threat - suspicious person in building', 'Unknown person behaving aggressively. Security cannot locate. Police notified.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(57, 'Main database corrupted - no backups', 'Production database completely corrupted. Backup system also failed. Data loss imminent.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(58, 'HVAC system leaking toxic fumes', 'Air conditioning spreading chemical fumes. Multiple people feeling sick. Evacuation needed.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(59, 'Elevator malfunction - people trapped', 'Three employees stuck in elevator for 2 hours. Emergency button not working.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(60, 'Critical: Contract system inaccessible', 'Cannot access contracts for major deal closing today. Will lose million dollar client.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(61, 'Emergency exit doors locked', 'All emergency exits jammed. Fire safety violation. People cannot evacuate if needed.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(62, 'Severe data breach - customer data stolen', 'Confirmed theft of customer credit card data. Legal implications. Regulatory violation.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(63, 'Production line explosion risk', 'Gas leak near production equipment. Spark could cause explosion. Immediate shutdown required.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(64, 'URGENT: Banking system compromised', 'Company bank accounts showing unauthorized access. Funds being transferred out.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(65, 'Critical infrastructure failure', 'Core network infrastructure down. Affects all locations. No workaround available.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(66, 'Biometric system locking everyone out', 'Access control system failed. No one can enter building. Employees locked outside.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(67, 'Severe flooding in data center', 'Water pipe burst in data center. Servers submerged. Electrical hazard present.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(68, 'EMERGENCY: Compliance audit failure', 'Failed critical regulatory audit. License may be revoked. Business closure risk.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(69, 'Violence incident - immediate intervention needed', 'Physical altercation between employees escalating. Someone injured. Security overwhelmed.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(70, 'Critical supplier system integration failed', 'Cannot connect to supplier systems. Production stopped. Orders cannot be fulfilled.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(71, 'URGENT: Website hacked - defaced', 'Company website showing inappropriate content. Reputation damage ongoing. Customers complaining.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(72, 'Asbestos discovered - health hazard', 'Construction work exposed asbestos. Immediate health risk. Building needs evacuation.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(73, 'Payment gateway totally down', 'Cannot process any customer payments. Losing thousands per minute. Black Friday sale affected.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(74, 'CRITICAL: Legal deadline system failure', 'Court filing system down. Will miss critical legal deadline today. Severe consequences.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(75, 'Emergency: Confidential data publicly exposed', 'Sensitive internal documents visible on public website. Privacy breach affecting hundreds.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(76, 'Life safety system malfunction', 'Fire suppression system activated incorrectly. Damaging equipment. People evacuating.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(77, 'URGENT: Manufacturing defect discovered', 'Critical safety defect in shipped products. Recall needed immediately. Legal liability.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(78, 'Core application unresponsive', 'Main business application frozen. Affects all users. No transactions possible.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(79, 'Electrical fire in wiring', 'Sparks and smoke from electrical panel. Fire risk high. Power needs immediate cutoff.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(80, 'CRITICAL: Tax filing system error', 'Cannot submit tax returns due today. Will incur massive penalties. Urgent fix needed.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(81, 'Pandemic protocol breach', 'COVID exposure not reported. Multiple departments at risk. Immediate action required.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(82, 'Urgent: Board meeting system failure', 'Video conference for board meeting not working. CEO and directors waiting. Starting in 5 minutes.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(83, 'Catastrophic storage failure', 'SAN storage array failed. All virtual machines down. Complete infrastructure outage.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(84, 'EMERGENCY: Inventory system shows negative stock', 'System showing we owe products we don\'t have. Customer orders failing. Accounting impact.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(85, 'Security cameras all offline', 'Complete surveillance system failure during high-risk period. Security compromised.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(86, 'Critical: Pension system calculation errors', 'Pension payments calculated wrongly. Affecting retirees. Legal and financial crisis.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(87, 'URGENT: License server down', 'Software license server crashed. All users locked out of critical applications.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(88, 'Emergency broadcast system failed', 'Cannot send emergency notifications to employees. Safety communication broken during crisis.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(89, 'Hazmat incident in warehouse', 'Dangerous materials spill. Hazmat team needed. Area cordoned off. Health risk.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(90, 'CRITICAL: Merger documents inaccessible', 'Cannot access merger documents for signing today. Multi-million dollar deal at risk.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(91, 'Backup generators not starting', 'Power outage and backup generators failed. Critical systems on battery with 10 minutes left.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(92, 'Urgent: Student records system breach', 'Student personal data exposed. Parents complaining. Media attention. Privacy violation.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(93, 'EMERGENCY: Trading system giving wrong prices', 'Financial trading system showing incorrect prices. Massive losses occurring. Trading halted.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(94, 'Critical infrastructure under cyber attack', 'Active cyber attack in progress. Systems being compromised. Attacker has admin access.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(95, 'Severe: Cooling system failure in server room', 'Temperature critical in server room. Servers overheating and shutting down. Hardware damage risk.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(96, 'URGENT: Government audit in 1 hour - system down', 'Regulatory audit starting soon. Required system not accessible. Compliance failure imminent.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(97, 'Emergency: Prescription system giving wrong doses', 'Medical prescription system calculating wrong dosages. Patient safety at immediate risk.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(98, 'Building structural integrity compromised', 'Engineering report shows building unsafe. Immediate evacuation required. Collapse risk.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(99, 'CRITICAL: Point of sale systems all down', 'No POS system working in any store. Cannot make sales. Black Friday disaster.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(100, 'Urgent data recovery needed', 'Accidentally deleted critical project data. No backup. Deadline is tomorrow. Career-ending mistake.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(101, 'EMERGENCY: Air traffic control system error', 'ATC system showing wrong data. Flight safety compromised. FAA investigation started.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(102, 'Biochemical hazard detected', 'Unknown substance causing illness. Multiple hospitalizations. CDC notified. Quarantine required.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(103, 'Critical: Insurance claim system failed', 'Cannot process urgent insurance claims. Hurricane victims waiting. Media scrutiny increasing.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(104, 'URGENT: Voting system malfunction', 'Electronic voting system crashed during election. Votes may be lost. Legal crisis.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(105, 'Emergency response system down', '911 call system not working. Emergency services unreachable. Public safety crisis.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(106, 'Radioactive material containment breach', 'Radiation leak detected. Evacuation zone established. Health department notified.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(107, 'CRITICAL: Life support systems failing', 'Hospital life support systems malfunctioning. Patient lives at risk. Backup systems engaging.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(108, 'Urgent: Exam system crashed during finals', 'Online examination system failed. Thousands of students affected. Exams need rescheduling.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(109, 'EMERGENCY: Food contamination detected', 'Contaminated food served in cafeteria. Multiple people sick. Health department investigating.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(110, 'Critical safety equipment failure', 'Safety equipment not functioning. Workers at risk. OSHA violation. Work stopped.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(111, 'Urgent: Privacy breach affecting minors', 'Children\'s data exposed online. COPPA violation. Parents threatening legal action.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(112, 'CRITICAL: Transplant matching system error', 'Organ transplant matching system giving wrong results. Lives at stake. Immediate fix needed.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(113, 'Emergency: Toxic mold discovered', 'Black mold found in ventilation system. Serious health hazard. Building uninhabitable.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(114, 'Severe network intrusion detected', 'APT (Advanced Persistent Threat) discovered. Nation-state actor suspected. FBI contacted.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(115, 'URGENT: Pharmaceutical formula error', 'Drug manufacturing system showing wrong formula. Product recall needed. FDA notification required.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(116, 'Critical: Nuclear facility control system', 'Control system anomaly at nuclear facility. Safety protocols activated. Regulator notified.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(117, 'Emergency evacuation system failure', 'Evacuation alarm and PA system not working. Cannot communicate emergency instructions.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(118, 'CRITICAL: Blood bank refrigeration failed', 'Blood storage refrigeration system failed. Blood supply spoiling. Lives at risk.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(119, 'Urgent: Witness protection data exposed', 'Protected witness information leaked. Lives in danger. Law enforcement notified.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(120, 'Catastrophic pipeline pressure buildup', 'Dangerous pressure in gas pipeline. Explosion risk. Neighborhood evacuation started.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(121, 'EMERGENCY: Aircraft maintenance records lost', 'Critical maintenance records deleted. Planes grounded. FAA investigation. Flights cancelled.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(122, 'Critical: Emergency dispatch system down', 'Fire and ambulance dispatch system failed. Cannot route emergency vehicles. Lives at risk.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(123, 'Urgent biohazard containment breach', 'Research lab containment failed. Dangerous pathogen risk. CDC emergency response activated.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(124, 'CRITICAL: Dam monitoring system offline', 'Dam structural monitoring system failed. Cannot detect problems. Flood risk to town.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(125, 'Emergency: Vaccine cold chain broken', 'Vaccine storage temperature exceeded limits. Entire stock may be unusable. Health crisis.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(126, 'Severe: Train signaling system malfunction', 'Railway signaling showing wrong information. Collision risk. All trains emergency stopped.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(127, 'URGENT: Evidence management system breached', 'Legal evidence database compromised. Chain of custody broken. Trials affected.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(128, 'Critical financial reporting error', 'SEC filing system showing wrong numbers. Stock price affected. Trading halted. Investigation started.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(129, 'Emergency: Tsunami warning system down', 'Coastal warning system not functioning. Cannot alert population. Disaster preparedness compromised.', 1, 'high', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(130, 'Email delivery delays', 'Emails taking 2-3 hours to deliver. Business communication affected but alternative methods available.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(131, 'Printer queue stuck', 'Main printer has 50+ documents stuck in queue. Need to clear and restart spooler service.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(132, 'Meeting room display not updating', 'Conference room booking displays showing old information. Manual checking required.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(133, 'VPN connection dropping frequently', 'Remote users experiencing disconnections every 30 minutes. Can reconnect but productivity affected.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(134, 'Slow database queries', 'Report generation taking 5x longer than normal. Users frustrated but system still working.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(135, 'WiFi signal weak in east wing', 'Employees in east wing reporting poor WiFi. Can use ethernet as workaround.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(136, 'Backup taking too long', 'Nightly backup extending into business hours. Slowing down morning operations.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(137, 'User permissions need review', 'Several users have incorrect access levels. Security audit recommended. Not urgent but important.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(138, 'Software update causing compatibility issues', 'Latest update broke integration with one module. Workaround exists but inconvenient.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(139, 'Desk phones echoing', 'Conference calls have echo problems. Can use headsets as alternative. Annoying but manageable.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(140, 'Parking barrier occasionally stuck', 'Parking gate not opening smoothly. Manual override needed 2-3 times daily.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(141, 'Report formatting issues', 'Monthly reports not displaying charts correctly. Data is accurate but presentation poor.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(142, 'Search function returning incomplete results', 'Document search missing some files. Can browse manually but time-consuming.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(143, 'Air conditioning uneven', 'Some offices too cold, others too warm. Comfort issue but not health risk.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(144, 'Inventory counts not matching', 'Physical count differs from system by 5%. Need reconciliation but operations continue.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(145, 'Calendar sync delays', 'Outlook calendar taking 20 minutes to sync with mobile. Causes scheduling confusion.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(146, 'Cafeteria payment system slow', 'Card payments taking 2-3 minutes to process. Long queues during lunch hour.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(147, 'Security badges printing with errors', 'New badges have formatting issues. Readable but not professional looking.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(148, 'Video quality poor in meetings', 'Video conferencing pixelated and choppy. Audio works fine. Affects remote collaboration.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(149, 'File sharing permissions complex', 'Users confused by new permission system. Need training and documentation update.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(150, 'Elevator making unusual noise', 'Service elevator making grinding sound. Still operational but needs inspection.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(151, 'Website loading slowly for users', 'Company website takes 10+ seconds to load. Customers complaining but not leaving.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(152, 'Timesheet approval delays', 'Manager approvals taking longer in new system. Payroll can manage but prefer faster.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(153, 'Conference room too bright', 'New lighting too bright for presentations. Need dimmer adjustment. Usable but uncomfortable.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(154, 'Mobile app crashing occasionally', 'Company app crashes once daily for most users. Can restart but frustrating.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(155, 'Duplicate entries in database', 'Finding duplicate customer records. Data integrity issue but not critical.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(156, 'Spam filter too aggressive', 'Legitimate emails being marked as spam. Users need to check spam folder regularly.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(157, 'Network drive mapping issues', 'Drives not mapping correctly for 20% of users. Can map manually but inconvenient.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(158, 'Old computers need replacement', 'Several computers over 5 years old. Slow but functional. Affecting productivity.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(159, 'Training room projector dim', 'Projector bulb needs replacement. Still visible but straining to see. Training affected.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(160, 'CRM system needs update', 'Customer management software 2 versions behind. Missing new features but stable.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(161, 'Bathroom hand dryers not working', 'Half of hand dryers broken. Paper towels available but preference for dryers.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(162, 'Visitor management system glitchy', 'Visitor check-in system freezes occasionally. Can use paper backup but less efficient.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(163, 'Office supplies ordering complex', 'New procurement system confusing. Orders getting delayed but not critical items.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(164, 'Desk booking system issues', 'Hot desk booking showing wrong availability. Causing confusion but manageable.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(165, 'Phone system voicemail full', 'Main voicemail box reaching capacity. Need to archive old messages. Some calls missed.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(166, 'Loading dock scanner problems', 'Barcode scanners intermittently failing. Can enter manually but slows receiving.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(167, 'Employee portal slow', 'HR portal taking long to load pages. Frustrating but all functions work eventually.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(168, 'Break room microwave broken', 'One of three microwaves not working. Others available but lunch queues longer.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(169, 'Compliance training not tracking', 'System not recording training completion properly. Manual tracking required. Audit concern.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(170, 'Reception area WiFi for guests', 'Guest WiFi not working in lobby. Affects visitor experience but not critical.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(171, 'Document scanner quality poor', 'Scanned documents slightly blurry. Readable but not archive quality. Need calibration.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(172, 'Meeting room temperature controls', 'Cannot adjust temperature in conference rooms. Uncomfortable but bearable.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(173, 'Badge reader delays', 'Door card readers taking 5-10 seconds to respond. Annoying but working.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(174, 'Expense report system confusing', 'New expense system has poor UI. Taking longer to submit reports. Training needed.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(175, 'Printer toner alerts not working', 'Not getting low toner warnings. Running out unexpectedly. Need manual monitoring.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(176, 'Video archives not indexed', 'Training videos not searchable. Have to browse manually. Time wasting.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(177, 'Collaboration tool notifications', 'Getting too many notifications from Slack/Teams. Productivity affected. Need configuration.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(178, 'Warehouse lighting inadequate', 'Some areas poorly lit. Not dangerous but efficiency affected. Need more lights.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(179, 'Customer portal timeout issues', 'Sessions timing out too quickly. Customers complaining but can re-login.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(180, 'Delivery tracking not updating', 'Package tracking showing old status. Customer service getting more calls.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(181, 'Meeting recordings not saving', 'Some video meetings not recording properly. Important but not critical information lost.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(182, 'Password reset taking long', 'Self-service password reset taking 30 minutes. IT getting more manual reset requests.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(183, 'Scheduling conflicts in system', 'Resource scheduling showing conflicts incorrectly. Need manual verification.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(184, 'Office furniture needs repair', 'Several chairs and desks wobbly. Usable but uncomfortable. Affecting morale.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(185, 'Software license warnings', 'Getting alerts about expiring licenses. Need renewal in 60 days. Planning required.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(186, 'Intranet search broken', 'Cannot search internal wiki/documentation. Have to navigate manually. Productivity impact.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(187, 'Time zone issues in calendar', 'International meeting times showing incorrectly. Causing some missed meetings.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(188, 'Print quality degrading', 'Color prints looking faded. Need maintenance but not urgent. Affecting presentation quality.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(189, 'VoIP call quality issues', 'Occasional static and drops in calls. Can call back but professional image affected.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(190, 'Dashboard data delayed', 'Management dashboards showing day-old data. Decision making affected but not critical.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(191, 'USB ports not working', 'Some workstation USB ports dead. Others available but inconvenient placement.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(192, 'Shared drive organization messy', 'Files and folders disorganized. Can find items but taking longer. Cleanup needed.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(193, 'AC condensation leak', 'Small water drip from AC unit. Bucket catching it but needs proper repair.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(194, 'Security camera angles wrong', 'Some cameras not covering intended areas. Security gaps but not critical zones.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(195, 'Wireless presenter not working', 'Presentation clicker not connecting. Can advance slides manually but less professional.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(196, 'Notification system noisy', 'Too many system alerts. Alert fatigue setting in. Need to tune thresholds.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(197, 'Kitchen appliances need service', 'Coffee machine and dishwasher need maintenance. Working but not efficiently.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(198, 'ID card photos poor quality', 'Employee photos printing dark. IDs functional but not professional looking.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(199, 'Booking system double-booking', 'Resources sometimes double-booked. Causing conflicts need manual resolution.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(200, 'Archive system slow retrieval', 'Old documents taking hours to retrieve. Planning affected but not immediate work.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(201, 'Mobile device management issues', 'MDM not pushing updates properly. Devices working but not fully secured.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(202, 'Facilities request system down', 'Cannot submit maintenance requests online. Using email instead but less tracking.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(203, 'Video display color calibration', 'Monitor colors inconsistent. Design work affected but not critically.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(204, 'Telephony reports incomplete', 'Call statistics missing data. Can track manually but time consuming.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(205, 'Office move coordination', 'Systems for coordinating office relocation not integrated. Extra work but manageable.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(206, 'Knowledge base outdated', 'Documentation needs updating. Contains old procedures. Causing some confusion.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(207, 'Asset tracking incomplete', 'Not all equipment in asset system. Inventory management harder but functioning.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(208, 'Break area water cooler warm', 'Water cooler not cooling properly. Water safe but not refreshing. Morale issue.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(209, 'Subscription management complex', 'Hard to track all software subscriptions. Risk of auto-renewals. Budget impact.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(210, 'Visitor parking insufficient', 'Not enough visitor spaces. Guests complaining. Image issue but manageable.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(211, 'Help desk ticket routing', 'Tickets going to wrong teams. Delays in resolution but getting handled.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(212, 'Building signage outdated', 'Department signs showing old information. Visitors getting lost occasionally.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(213, 'Workstation ergonomics poor', 'Several desks not ergonomically set up. Comfort issues developing. Health concern.', 1, 'medium', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(214, 'Office plant needs watering schedule', 'Reception area plants looking dry. Need regular watering routine established.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(215, 'Suggestion box not being checked', 'Employee suggestion box full. Should be reviewed monthly. No urgent items expected.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(216, 'Old magazines in waiting area', 'Reception magazines are 6 months old. Should update for better impression.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(217, 'Whiteboard markers dried out', 'Conference room markers not writing well. Need replacement. Can manage for now.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(218, 'Office birthday calendar outdated', 'Birthday list needs updating with new employees. Missing celebrations.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(219, 'Parking lot lines fading more', 'Line marking getting harder to see. Re-painting recommended but not urgent.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(220, 'Company newsletter typos', 'Found spelling errors in internal newsletter. Should proofread better.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(221, 'Bulletin board cluttered', 'Notice board has old announcements. Needs cleaning and organization.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(222, 'Water fountain needs cleaning', 'Mineral deposits on fountain. Still works but looks unprofessional.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(223, 'Lobby music volume', 'Background music slightly too loud. Preference issue. Some like it.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(224, 'Desk drawer stuck', 'Bottom drawer of my desk sticks. Can force it open. Minor inconvenience.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(225, 'Mouse pad worn out', 'Mouse pad surface peeling. Mouse still works but not smooth.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(226, 'Office clock running slow', 'Wall clock 5 minutes behind. Everyone uses computers for time anyway.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(227, 'Coat rack wobbly', 'Entrance coat rack unstable. Still holds coats but should be tightened.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(228, 'Recycling bins need labels', 'Recycling containers not clearly marked. People unsure what goes where.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(229, 'Company logo outdated on forms', 'Old letterhead still has previous logo. Should update when current stock runs out.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(230, 'Keyboard keys fading', 'Letters wearing off keyboard. Touch typists unaffected. Others managing.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(231, 'Screensaver settings', 'Default screensaver boring. Would like company branded one instead.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(232, 'Office wall colors dull', 'Walls need fresh paint. Current beige uninspiring but functional.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(233, 'Bike rack needs expansion', 'Bicycle parking getting full. More employees cycling. Good problem to have.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(234, 'Holiday decorations storage', 'No designated space for seasonal decorations. Currently in random closets.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(235, 'Team photo outdated', 'Department photo on website is 2 years old. Several new faces missing.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(236, 'Name plate misspelling', 'My door nameplate has typo. Embarrassing but not critical.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(237, 'Coffee variety limited', 'Only one type of coffee available. Would like more options for morale.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(238, 'Umbrella stand needed', 'No place to put wet umbrellas. Floor gets wet on rainy days.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(239, 'Office art outdated', 'Wall art from the 90s. Could use refresh for modern feel.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(240, 'Lunch menu suggestions', 'Cafeteria menu repetitive. Staff requesting more variety. Quality fine though.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(241, 'Phone list format', 'Extension list hard to read. Could use better formatting and larger font.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(242, 'Pen supplies running low', 'Office pens disappearing quickly. Need to order more. Still some available.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(243, 'Meeting room names confusing', 'Conference rooms have unclear names. Visitors get confused. Consider renaming.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(244, 'Sticky notes quality', 'Current sticky notes don\'t stick well. Should try different brand next order.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(245, 'Office directory needs update', 'Building directory has wrong room numbers for some departments.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(246, 'Carpet stain in hallway', 'Coffee stain on corridor carpet. Tried cleaning but still visible.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(247, 'Window blinds dusty', 'Blinds need thorough cleaning. Still functional but collecting dust.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(248, 'Old equipment in storage', 'Storage room has obsolete equipment. Should dispose properly. Taking space.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(249, 'Business card design', 'Business cards look dated. Could use modern design refresh.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(250, 'Entrance mat worn', 'Front door mat threadbare. Still catches dirt but looks shabby.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(251, 'Filing cabinet labels', 'Cabinet labels peeling off. Need new labels. Can still identify contents.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(252, 'Office temperature preferences', 'Ongoing debate about ideal temperature. No perfect solution. All opinions.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(253, 'Lost and found box full', 'Lost property box overflowing. Need to clear out old items.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(254, 'Elevator music annoying', 'Elevator muzak irritating. Would prefer silence or better music.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(255, 'Soap dispenser dripping', 'Bathroom soap dispenser has small drip. Messy but still functional.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(256, 'Desk cable management', 'Cables under desk messy and tangled. Works but looks unprofessional.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(257, 'Old posters in break room', 'Motivational posters from years ago. Dated but harmless. Could use refresh.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(258, 'Microwave needs deep clean', 'Microwave interior needs thorough cleaning. Still heats food fine.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(259, 'Printer paper quality', 'Current paper feels cheap. Would prefer better quality for presentations.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(260, 'Doormat inside entrance', 'Could use second mat inside door. Floor gets dirty in rain.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(261, 'Coat hooks needed', 'Not enough coat hooks in entrance. Winter crowding expected.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(262, 'Water cooler cups', 'Running low on disposable cups. Still have some but need reorder soon.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(263, 'Office games outdated', 'Break room board games all old and missing pieces. Morale activity affected.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(264, 'Fridge needs defrosting', 'Ice buildup in freezer compartment. Door hard to close. Still cooling.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(265, 'Notice board reorganization', 'Bulletin board layout confusing. Information hard to find. Needs sections.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(266, 'Hand towel dispensers', 'Paper towel dispensers hard to use. Need different model next time.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(267, 'Office music playlist', 'Lobby music repetitive. Same songs daily. Would appreciate variety.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL);
INSERT INTO `complaint_training_data` (`id`, `title`, `description`, `category_id`, `expected_priority`, `department`, `is_active`, `accuracy_score`, `usage_count`, `created_at`, `updated_at`, `added_by`) VALUES
(268, 'Tissue box empty', 'Reception desk tissues need refilling. Not urgent but noticed by visitors.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(269, 'Company swag outdated', 'Promotional items have old logo. Should use up then reorder.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(270, 'Meeting room chair height', 'Some chairs won\'t adjust properly. Still usable but not comfortable for all.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(271, 'Outdoor seating area', 'Picnic area furniture weathered. Would be nice to update for summer.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(272, 'Kitchen sponges old', 'Dish sponges need replacing. Getting worn but still functional.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(273, 'First aid kit check', 'Should verify first aid supplies current. Probably fine but good practice.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(274, 'Suggestion for team building', 'Staff requesting more social events. Would help morale but not critical.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(275, 'Office plant selection', 'Could use more greenery in office. Would improve atmosphere.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(276, 'Parking spot numbering', 'Some parking numbers worn off. Occasional confusion but manageable.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(277, 'Kitchen timer broken', 'Microwave timer not beeping. Can use phone instead. Minor issue.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(278, 'Office celebrations calendar', 'No system for tracking birthdays and anniversaries. Missing recognition opportunities.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(279, 'Rubber stamp ink dry', 'Date stamp running out of ink. Can still read but faint. Need refill.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(280, 'Bulletin board pins', 'Running low on push pins for board. Still have some but need more.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(281, 'Desk organizer needed', 'Desk supplies scattered. Would benefit from organizer tray.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(282, 'Office hours sign', 'Reception hours sign outdated. Shows old schedule. Confusing for visitors.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(283, 'Elevator certificate expired', 'Inspection certificate in elevator outdated. Elevator works fine, just paperwork.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(284, 'Paper clips supply', 'Running low on paper clips. Still have some but should reorder.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(285, 'Break room chairs uncomfortable', 'Lunch room seating hard and uncomfortable. Would like cushioned chairs.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(286, 'Trophy case dusty', 'Award display case needs cleaning. Achievements hard to see through dust.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(287, 'Office mascot suggestion', 'Team suggesting office mascot for morale. Fun idea but not priority.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(288, 'Door closer adjustment', 'Front door closes too hard. Startles people. Needs adjustment.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(289, 'Stationery cabinet messy', 'Supply closet disorganized. Can find things but takes time.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(290, 'Wall calendar outdated', 'Still showing last year\'s calendar on wall. Decorative only but looks bad.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(291, 'Kitchen radio broken', 'Break room radio stopped working. Some enjoy quiet, others miss music.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(292, 'Visitor badge design old', 'Visitor passes look outdated. Functional but not professional image.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(293, 'Office flag faded', 'Company flag outside weather-worn. Should replace for better image.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(294, 'Meeting room plant dying', 'Conference room plant needs attention or replacement. Looks neglected.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(295, 'Stapler keeps jamming', 'Desk stapler jams occasionally. Can clear it but annoying.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(296, 'Exit sign dim', 'One exit sign bulb dim. Still visible but should replace bulb.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(297, 'Paper tray labels', 'Printer tray labels worn off. Confusion about which paper where.', 1, 'low', NULL, 1, NULL, 0, '2025-09-03 19:47:49', NULL, NULL),
(298, 'Minor Website Navigation Issue', 'I\'ve noticed that the menu button on the mobile version of the website sometimes takes a couple of clicks to open the navigation menu. It\'s not a major issue, but it can be slightly annoying when browsing on my phone. The issue seems to happen intermittently, and I\'m using an iPhone 12 with the latest iOS version. Could this be looked into when you have the chance? Thanks!', 21, 'low', NULL, 1, NULL, 0, '2025-09-18 09:44:04', NULL, 1),
(299, 'Email Notifications Not Being Sent for New Orders', 'Since Monday, customers are not receiving email confirmations after placing orders. The orders are processing correctly and appear in the system, but the automated emails are failing. Customer service is getting many calls asking about order status. We can manually send confirmations but it\'s creating extra work. The email queue shows 500+ pending messages.', 23, 'medium', NULL, 1, NULL, 0, '2025-11-18 11:43:25', NULL, 1),
(300, 'UI Enhancement Request - Add Dark Mode Option', 'It would be really nice to have a dark mode option for the dashboard. Many users prefer dark themes, especially when working late hours. This would reduce eye strain and make the application more modern. Other competing platforms already offer this feature. Could you consider adding this in a future update?', 21, 'high', 'Testing', 1, 85.00, 0, '2025-11-23 18:28:03', '2025-11-23 18:28:03', 1),
(301, 'URGENT: Complete Payment System Failure - No Transactions Processing', 'Our entire payment gateway is down since 2 PM today. Customers cannot complete any purchases on our e-commerce platform. We\'re getting hundreds of complaints and losing approximately $10,000 per hour in revenue. The error message shows \"Gateway timeout - Code 502\". Multiple payment methods affected including credit cards, PayPal, and digital wallets. Our finance team confirms zero transactions in the last 3 hours.', 21, 'high', 'Testing', 1, 85.00, 0, '2025-11-23 18:40:27', '2025-11-23 18:40:27', 1),
(302, 'Request to Add More Vegetarian Options in Cafeteria', 'I would like to suggest adding more vegetarian options to the cafeteria menu. Currently, there are only 2-3 vegetarian dishes available daily, and they tend to be repetitive. It would be great if we could have more variety, perhaps including some international vegetarian cuisines like Mediterranean or Asian vegetarian dishes. This would benefit the growing number of vegetarian employees and those trying to eat healthier.', 23, 'high', 'Testing', 1, 85.00, 0, '2025-11-23 18:42:03', '2025-11-23 18:42:03', 1),
(303, '\"Delayed Response to Water Leakage Issue in Building B, 3rd Floor\"', '\"I reported a severe water leakage problem in the 3rd floor corridor of Building B on Monday, December 2nd, 2024. The leak appears to be coming from the ceiling and has created a large puddle that poses a safety hazard for residents. Despite marking this as urgent, no maintenance team has visited the site yet. The water has now started seeping into nearby apartment units (301 and 302), potentially causing damage to personal property. This issue requires immediate attention as it\'s affecting multiple residents and may lead to structural damage if not addressed promptly. I have attached photos showing the extent of the water damage and its progression over the past 3 days.\"', 24, 'high', 'Testing', 1, 85.00, 0, '2025-11-23 18:42:40', '2025-11-23 18:42:40', 1),
(304, '\"Delayed Response to Water Leakage Issue in Building B, 3rd Floor\"', '\"I reported a severe water leakage problem in the 3rd floor corridor of Building B on Monday, December 2nd, 2024. The leak appears to be coming from the ceiling and has created a large puddle that poses a safety hazard for residents. Despite marking this as urgent, no maintenance team has visited the site yet. The water has now started seeping into nearby apartment units (301 and 302), potentially causing damage to personal property. This issue requires immediate attention as it\'s affecting multiple residents and may lead to structural damage if not addressed promptly. I have attached photos showing the extent of the water damage and its progression over the past 3 days.\"', 24, 'high', 'Testing', 1, 85.00, 0, '2025-11-23 18:42:45', '2025-11-23 18:42:45', 1),
(305, 'Enhancement request for reports', 'Would appreciate having a dark mode option for the reporting interface. This would improve the experience for users who prefer darker themes.', 20, 'high', 'Testing', 1, 85.00, 0, '2025-11-23 18:44:57', '2025-11-23 18:44:57', 1),
(306, 'Enhancement request for reports', 'Would appreciate having a dark mode option for the reporting interface. This would improve the experience for users who prefer darker themes.', 20, 'high', 'Testing', 1, 85.00, 0, '2025-11-23 18:45:00', '2025-11-23 18:45:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `feedbacks`
--

CREATE TABLE `feedbacks` (
  `id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comments` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedbacks`
--

INSERT INTO `feedbacks` (`id`, `complaint_id`, `user_id`, `rating`, `comments`, `created_at`) VALUES
(2, 53, 19, 4, 'It wasokey', '2025-10-13 09:52:31'),
(3, 82, 19, 3, 'Too late', '2025-11-17 19:32:16');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `icon` varchar(10) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` timestamp NULL DEFAULT NULL,
  `event_timestamp` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `complaint_id`, `type`, `title`, `message`, `icon`, `is_read`, `created_at`, `read_at`, `event_timestamp`) VALUES
(1, 19, 14, 'submitted', 'Complaint Submitted', 'Your complaint \"This is 1st complaint\" has been submitted successfully. ID: #00014', '📝', 1, '2025-08-28 14:00:09', NULL, NULL),
(2, 19, 14, 'registered', 'Complaint Registered', 'Your complaint \"This is 1st complaint\" has been registered by Administrator and will be processed soon.', '✅', 1, '2025-08-28 14:00:50', '2025-08-31 08:38:29', NULL),
(3, 19, 14, 'work_in_progress', 'Work In Progress', 'Your complaint \"This is 1st complaint\" is now being actively worked on. Expected resolution in 36 hours.', '🔄', 1, '2025-08-28 14:01:48', '2025-08-31 08:38:29', NULL),
(4, 19, 14, 'time_extended', 'Resolution Time Extended', 'Resolution time for \"This is 1st complaint\" has been extended by 10 hours.', '⏰', 1, '2025-08-29 04:51:40', '2025-08-31 08:38:29', NULL),
(5, 19, 14, 'resolved', 'Complaint Resolved', 'Your complaint \"This is 1st complaint\" has been resolved. Resolution time: 11 hours. Please provide your feedback.', '✅', 1, '2025-08-29 04:59:16', '2025-08-31 08:38:29', NULL),
(6, 19, 15, 'submitted', 'Complaint Submitted', 'Your complaint \"This is second complaint\" has been submitted successfully. ID: #00015', '📝', 1, '2025-08-29 05:00:41', NULL, NULL),
(7, 19, 15, 'registered', 'Complaint Registered', 'Your complaint \"This is second complaint\" has been registered by Administrator and will be processed soon.', '✅', 1, '2025-08-29 05:01:31', '2025-08-31 08:38:29', NULL),
(8, 19, 15, 'work_in_progress', 'Work In Progress', 'Your complaint \"This is second complaint\" is now being actively worked on. Expected resolution in 24 hours.', '🔄', 1, '2025-08-30 15:08:12', '2025-08-31 08:38:29', NULL),
(9, 19, 15, 'time_extended', 'Resolution Time Extended', 'Resolution time for \"This is second complaint\" has been extended by 5 hours.', '⏰', 1, '2025-08-30 10:45:00', '2025-08-31 08:38:29', NULL),
(10, 19, 16, 'submitted', 'Complaint Submitted', 'Your complaint \"THis is third complaint\" has been submitted successfully. ID: #00016', '📝', 1, '2025-08-29 05:17:40', NULL, NULL),
(11, 19, 16, 'registered', 'Complaint Registered', 'Your complaint \"THis is third complaint\" has been registered by Administrator and will be processed soon.', '✅', 1, '2025-08-29 05:18:25', '2025-08-31 08:38:29', NULL),
(12, 19, 16, 'work_in_progress', 'Work In Progress', 'Your complaint \"THis is third complaint\" is now being actively worked on. Expected resolution in 34 hours.', '🔄', 1, '2025-08-29 09:11:45', '2025-08-31 08:38:29', NULL),
(13, 19, 16, 'time_extended', 'Resolution Time Extended', 'Resolution time for \"THis is third complaint\" has been extended by 10 hours.', '⏰', 1, '2025-08-30 10:08:40', '2025-08-31 08:38:29', NULL),
(14, 19, 16, 'resolved', 'Complaint Resolved', 'Your complaint \"THis is third complaint\" has been resolved. Resolution time: 21 hours. Please provide your feedback.', '✅', 1, '2025-08-30 10:10:37', '2025-08-31 08:38:29', NULL),
(15, 19, 17, 'submitted', 'Complaint Submitted', 'Your complaint \"This is new complaint\" has been submitted successfully. ID: #00017', '📝', 1, '2025-08-29 09:15:00', NULL, NULL),
(16, 19, 17, 'registered', 'Complaint Registered', 'Your complaint \"This is new complaint\" has been registered by Administrator and will be processed soon.', '✅', 1, '2025-08-29 09:16:30', '2025-08-31 08:38:29', NULL),
(17, 19, 17, 'work_in_progress', 'Work In Progress', 'Your complaint \"This is new complaint\" is now being actively worked on. Expected resolution in 24 hours.', '🔄', 1, '2025-08-30 10:23:04', '2025-08-31 08:38:29', NULL),
(18, 19, 17, 'resolved', 'Complaint Resolved', 'Your complaint \"This is new complaint\" has been resolved. Resolution time: -4 hours. Please provide your feedback.', '✅', 1, '2025-08-30 10:38:28', '2025-08-31 08:38:29', NULL),
(19, 19, 18, 'submitted', 'Complaint Submitted', 'Your complaint \"This is for notification\" has been submitted successfully. ID: #00018', '📝', 1, '2025-08-31 08:26:36', NULL, NULL),
(20, 19, 18, 'registered', 'Complaint Registered', 'Your complaint \"This is for notification\" has been registered by Administrator and will be processed soon.', '✅', 1, '2025-08-31 08:28:56', '2025-08-31 08:38:29', NULL),
(21, 19, 18, 'work_in_progress', 'Work In Progress', 'Your complaint \"This is for notification\" is now being actively worked on. Expected resolution in 73 hours.', '🔄', 1, '2025-08-31 08:32:06', '2025-08-31 08:38:29', NULL),
(22, 19, 18, 'time_extended', 'Resolution Time Extended', 'Resolution time for \"This is for notification\" has been extended by 1 hours.', '⏰', 1, '2025-08-31 08:32:33', '2025-08-31 08:38:29', NULL),
(23, 19, 14, 'registered', 'Complaint Registered', 'Your complaint \"This is 1st complaint\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-08-31 20:08:53', '2025-08-31 20:09:03', '2025-08-28 14:00:50'),
(24, 19, 14, 'time_extended', 'Resolution Time Extended', 'Resolution time for \"This is 1st complaint\" has been extended by 10 hours by Admin . Reason: okok', '⏰', 1, '2025-08-31 20:08:53', '2025-08-31 20:09:03', '2025-08-29 04:51:40'),
(25, 19, 15, 'work_in_progress', 'Work In Progress', 'Your complaint \"This is second complaint\" is now being actively worked on. Expected resolution in 24 hours.', '🔄', 1, '2025-08-31 20:08:53', '2025-08-31 20:09:03', '2025-08-30 15:08:12'),
(26, 19, 15, 'registered', 'Complaint Registered', 'Your complaint \"This is second complaint\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-08-31 20:08:53', '2025-08-31 20:09:03', '2025-08-29 05:01:31'),
(27, 19, 15, 'time_extended', 'Resolution Time Extended', 'Resolution time for \"This is second complaint\" has been extended by 5 hours by Admin . Reason: need it', '⏰', 1, '2025-08-31 20:08:53', '2025-08-31 20:09:03', '2025-08-30 10:45:00'),
(28, 19, 16, 'resolved', 'Complaint Resolved', 'Your complaint \"THis is third complaint\" has been resolved. Please provide your feedback.', '✅', 1, '2025-08-31 20:08:53', '2025-08-31 20:09:03', '2025-08-30 10:10:37'),
(29, 19, 16, 'registered', 'Complaint Registered', 'Your complaint \"THis is third complaint\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-08-31 20:08:53', '2025-08-31 20:09:03', '2025-08-29 05:18:25'),
(30, 19, 16, 'time_extended', 'Resolution Time Extended', 'Resolution time for \"THis is third complaint\" has been extended by 10 hours by Subadmin. Reason: it will not be enough', '⏰', 1, '2025-08-31 20:08:53', '2025-08-31 20:09:03', '2025-08-30 10:08:40'),
(31, 19, 17, 'resolved', 'Complaint Resolved', 'Your complaint \"This is new complaint\" has been resolved. Please provide your feedback.', '✅', 1, '2025-08-31 20:08:53', '2025-08-31 20:09:03', '2025-08-30 10:38:28'),
(32, 19, 17, 'registered', 'Complaint Registered', 'Your complaint \"This is new complaint\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-08-31 20:08:53', '2025-08-31 20:09:03', '2025-08-29 09:16:30'),
(33, 19, 18, 'work_in_progress', 'Work In Progress', 'Your complaint \"This is for notification\" is now being actively worked on. Expected resolution in 76 hours.', '🔄', 1, '2025-08-31 20:08:53', '2025-08-31 20:09:03', '2025-08-31 08:40:12'),
(34, 19, 18, 'registered', 'Complaint Registered', 'Your complaint \"This is for notification\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-08-31 20:08:53', '2025-08-31 20:09:03', '2025-08-31 08:28:56'),
(35, 19, 18, 'time_extended', 'Resolution Time Extended', 'Resolution time for \"This is for notification\" has been extended by 4 hours by Admin . Reason: ok', '⏰', 1, '2025-08-31 20:08:53', '2025-08-31 20:09:03', '2025-08-31 08:42:50'),
(36, 19, 15, 'resolved', 'Complaint Resolved', 'Your complaint \"This is second complaint\" has been resolved. Please provide your feedback.', '✅', 1, '2025-08-31 20:10:36', '2025-08-31 20:11:31', '2025-08-31 20:10:32'),
(37, 19, 18, 'status_unresolved', 'Status Changed to Unresolved', 'Your complaint \"This is for notification\" has been changed back to unresolved status.', '⚠️', 1, '2025-08-31 20:12:09', '2025-08-31 20:12:21', '2025-08-31 20:12:07'),
(38, 19, 18, 'work_in_progress', 'Work In Progress', 'Your complaint \"This is for notification\" is now being actively worked on. Expected resolution in 72 hours.', '🔄', 1, '2025-08-31 20:13:36', '2025-08-31 20:14:22', '2025-08-31 20:13:34'),
(39, 19, 18, 'time_extended', 'Resolution Time Extended', 'Resolution time for \"This is for notification\" has been extended by 2 hours by Admin . Reason: ok', '⏰', 1, '2025-08-31 20:14:08', '2025-08-31 20:27:08', '2025-08-31 20:14:07'),
(40, 19, 20, 'work_in_progress', 'Work In Progress', 'Your complaint \"Critical Safety Hazard - Exposed Live Wires in Server Room B\" is now being actively worked on. Expected resolution in 48 hours.', '🔄', 1, '2025-09-04 14:58:08', '2025-10-08 02:44:22', '2025-09-04 14:56:38'),
(41, 19, 20, 'registered', 'Complaint Registered', 'Your complaint \"Critical Safety Hazard - Exposed Live Wires in Server Room B\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-09-04 14:58:08', '2025-10-08 02:44:22', '2025-09-04 13:35:22'),
(42, 19, 32, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Critical Security Breach - Unauthorized Access to Server Room\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-10-08 02:34:44', '2025-10-08 02:44:22', '2025-10-05 04:11:40'),
(43, 19, 32, 'submitted', 'Complaint Submitted', 'Your complaint \"URGENT: Critical Security Breach - Unauthorized Access to Server Room\" has been submitted successfully. ID: #00032', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-26 04:12:49'),
(44, 19, 33, 'submitted', 'Complaint Submitted', 'Your complaint \"Follow-up: Recurring Malfunction of Department Printer/Scanner (CF-1123)\" has been submitted successfully. ID: #00033', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-26 04:13:52'),
(45, 19, 34, 'submitted', 'Complaint Submitted', 'Your complaint \"Suggestion Regarding Kitchenette Cleanliness\" has been submitted successfully. ID: #00034', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-26 04:14:35'),
(46, 19, 35, 'work_in_progress', 'Work In Progress', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" is now being actively worked on. Expected resolution in 54 hours.', '🔄', 1, '2025-10-08 02:44:07', '2025-10-08 02:44:22', '2025-10-07 15:42:44'),
(47, 19, 35, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-10-08 02:44:07', '2025-10-08 02:44:22', '2025-10-07 15:42:27'),
(48, 19, 35, 'time_extended', 'Resolution Time Extended', 'Resolution time for \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been extended by 2 hours by Subadmin. Reason: ok', '⏰', 1, '2025-10-08 02:44:07', '2025-10-08 02:44:22', '2025-10-08 02:30:17'),
(49, 19, 35, 'submitted', 'Complaint Submitted', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been submitted successfully. ID: #00035', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 07:01:39'),
(50, 19, 36, 'submitted', 'Complaint Submitted', 'Your complaint \"Suggestion for Better Lighting in the North-West Corner of the Open Office\" has been submitted successfully. ID: #00036', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 07:04:07'),
(51, 19, 37, 'submitted', 'Complaint Submitted', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been submitted successfully. ID: #00037', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 07:08:18'),
(52, 19, 48, 'submitted', 'Complaint Submitted', 'Your complaint \"Test Complaint - System Error\" has been submitted successfully. ID: #00048', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 08:08:35'),
(53, 19, 49, 'work_in_progress', 'Work In Progress', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" is now being actively worked on. Expected resolution in 48 hours.', '🔄', 1, '2025-10-08 02:44:07', '2025-10-08 02:44:22', '2025-10-07 15:58:50'),
(54, 19, 49, 'registered', 'Complaint Registered', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-10-08 02:44:07', '2025-10-08 02:44:22', '2025-10-07 15:58:35'),
(55, 19, 49, 'submitted', 'Complaint Submitted', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" has been submitted successfully. ID: #00049', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 08:10:52'),
(56, 19, 50, 'status_unresolved', 'Status Changed to Unresolved', 'Your complaint \"URGENT: System completely down\" has been changed back to unresolved status.', '⚠️', 1, '2025-10-08 02:44:07', '2025-10-08 02:44:22', NULL),
(57, 19, 50, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-10-08 02:44:07', '2025-10-08 02:44:22', '2025-10-05 04:11:56'),
(58, 19, 50, 'submitted', 'Complaint Submitted', 'Your complaint \"URGENT: System completely down\" has been submitted successfully. ID: #00050', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 13:10:01'),
(59, 19, 51, 'submitted', 'Complaint Submitted', 'Your complaint \"Security breach detected - CRITICAL\" has been submitted successfully. ID: #00051', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 13:10:01'),
(60, 19, 52, 'submitted', 'Complaint Submitted', 'Your complaint \"Database crashed - cannot process any transactions\" has been submitted successfully. ID: #00052', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 13:10:01'),
(61, 19, 53, 'work_in_progress', 'Work In Progress', 'Your complaint \"Performance degradation during business hours\" is now being actively worked on. Expected resolution in 48 hours.', '🔄', 1, '2025-10-08 02:44:07', '2025-10-08 02:44:22', '2025-10-07 16:22:11'),
(62, 19, 53, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-10-08 02:44:07', '2025-10-08 02:44:22', '2025-10-07 16:21:58'),
(63, 19, 53, 'submitted', 'Complaint Submitted', 'Your complaint \"Performance degradation during business hours\" has been submitted successfully. ID: #00053', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 13:10:01'),
(64, 19, 54, 'submitted', 'Complaint Submitted', 'Your complaint \"Error messages appearing occasionally\" has been submitted successfully. ID: #00054', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 13:10:01'),
(65, 19, 55, 'work_in_progress', 'Work In Progress', 'Your complaint \"Login delays for some accounts\" is now being actively worked on. Expected resolution in 54 hours.', '🔄', 1, '2025-10-08 02:44:07', '2025-10-08 02:44:22', '2025-10-08 01:56:13'),
(66, 19, 55, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-10-08 02:44:07', '2025-10-08 02:44:22', '2025-10-08 01:56:04'),
(67, 19, 55, 'time_extended', 'Resolution Time Extended', 'Resolution time for \"Login delays for some accounts\" has been extended by 2 hours by Admin . Reason: ok', '⏰', 1, '2025-10-08 02:44:07', '2025-10-08 02:44:22', '2025-10-08 02:29:37'),
(68, 19, 55, 'submitted', 'Complaint Submitted', 'Your complaint \"Login delays for some accounts\" has been submitted successfully. ID: #00055', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 13:10:01'),
(69, 19, 56, 'submitted', 'Complaint Submitted', 'Your complaint \"Suggestion for interface improvement\" has been submitted successfully. ID: #00056', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 13:10:02'),
(70, 19, 57, 'submitted', 'Complaint Submitted', 'Your complaint \"Request to update footer information\" has been submitted successfully. ID: #00057', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 13:10:02'),
(71, 19, 58, 'submitted', 'Complaint Submitted', 'Your complaint \"Small typo in help section\" has been submitted successfully. ID: #00058', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 13:10:02'),
(72, 19, 59, 'submitted', 'Complaint Submitted', 'Your complaint \"Enhancement request for reports\" has been submitted successfully. ID: #00059', '📝', 1, '2025-10-08 02:44:07', NULL, '2025-09-27 13:10:02'),
(73, 19, 53, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-10-13 04:37:32', '2025-10-13 04:37:52', '2025-10-13 03:27:20'),
(74, 19, 54, 'work_in_progress', 'Work In Progress', 'Your complaint \"Error messages appearing occasionally\" is now being actively worked on. Expected resolution in 56 hours.', '🔄', 1, '2025-10-13 04:37:32', '2025-10-13 04:37:52', '2025-10-13 03:51:13'),
(75, 19, 54, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-10-13 04:37:32', '2025-10-13 04:37:52', '2025-10-13 03:50:46'),
(76, 19, 35, 'time_extended', 'Resolution Time Extended', 'Resolution time for \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been extended by 75 hours by Subadmin. Reason: ok', '⏰', 1, '2025-10-14 03:37:54', '2025-10-14 03:38:03', '2025-10-13 04:40:45'),
(77, 19, 58, 'rejected', 'Complaint Rejected', 'Your complaint \"Small typo in help section\" has been rejected. Reason: ok', '❌', 1, '2025-10-14 03:37:54', '2025-10-14 03:38:17', '2025-10-14 03:37:28'),
(78, 19, 59, 'rejected', 'Complaint Rejected', 'Your complaint \"Enhancement request for reports\" has been rejected. Reason: not be done', '❌', 1, '2025-10-14 03:37:54', '2025-10-14 03:38:13', '2025-10-14 03:37:01'),
(79, 19, 35, 'time_extended', 'Resolution Time Extended', 'Resolution time for \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been extended by 270 hours by Subadmin. Reason: needed', '⏰', 1, '2025-10-22 14:43:41', '2025-10-22 14:43:44', '2025-10-22 14:41:38'),
(80, 19, 37, 'resolved', 'Complaint Resolved', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:22', '2025-11-14 05:54:31'),
(81, 19, 37, 'registered', 'Complaint Registered', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:54:25'),
(82, 19, 50, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: System completely down\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:54:46'),
(83, 19, 51, 'resolved', 'Complaint Resolved', 'Your complaint \"Security breach detected - CRITICAL\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:55:05'),
(84, 19, 51, 'registered', 'Complaint Registered', 'Your complaint \"Security breach detected - CRITICAL\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:54:57'),
(85, 19, 52, 'resolved', 'Complaint Resolved', 'Your complaint \"Database crashed - cannot process any transactions\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:55:35'),
(86, 19, 52, 'registered', 'Complaint Registered', 'Your complaint \"Database crashed - cannot process any transactions\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:55:29'),
(87, 19, 73, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: System completely down\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:56:07'),
(88, 19, 73, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:56:01'),
(89, 19, 73, 'submitted', 'Complaint Submitted', 'Your complaint \"URGENT: System completely down\" has been submitted successfully. ID: #00073', '📝', 1, '2025-11-14 07:18:10', NULL, '2025-10-22 14:59:29'),
(90, 19, 74, 'resolved', 'Complaint Resolved', 'Your complaint \"Security breach detected - CRITICAL\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:56:24'),
(91, 19, 74, 'registered', 'Complaint Registered', 'Your complaint \"Security breach detected - CRITICAL\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:56:18'),
(92, 19, 74, 'submitted', 'Complaint Submitted', 'Your complaint \"Security breach detected - CRITICAL\" has been submitted successfully. ID: #00074', '📝', 1, '2025-11-14 07:18:10', NULL, '2025-10-22 14:59:29'),
(93, 19, 75, 'resolved', 'Complaint Resolved', 'Your complaint \"Database crashed - cannot process any transactions\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:56:45'),
(94, 19, 75, 'registered', 'Complaint Registered', 'Your complaint \"Database crashed - cannot process any transactions\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:56:38'),
(95, 19, 75, 'submitted', 'Complaint Submitted', 'Your complaint \"Database crashed - cannot process any transactions\" has been submitted successfully. ID: #00075', '📝', 1, '2025-11-14 07:18:10', NULL, '2025-10-22 14:59:29'),
(96, 19, 76, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:57:01'),
(97, 19, 76, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:56:55'),
(98, 19, 76, 'submitted', 'Complaint Submitted', 'Your complaint \"Performance degradation during business hours\" has been submitted successfully. ID: #00076', '📝', 1, '2025-11-14 07:18:10', NULL, '2025-10-22 14:59:30'),
(99, 19, 77, 'resolved', 'Complaint Resolved', 'Your complaint \"Error messages appearing occasionally\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:57:19'),
(100, 19, 77, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:57:10'),
(101, 19, 77, 'submitted', 'Complaint Submitted', 'Your complaint \"Error messages appearing occasionally\" has been submitted successfully. ID: #00077', '📝', 1, '2025-11-14 07:18:10', NULL, '2025-10-22 14:59:30'),
(102, 19, 78, 'resolved', 'Complaint Resolved', 'Your complaint \"Login delays for some accounts\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:57:47'),
(103, 19, 78, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:57:33'),
(104, 19, 78, 'submitted', 'Complaint Submitted', 'Your complaint \"Login delays for some accounts\" has been submitted successfully. ID: #00078', '📝', 1, '2025-11-14 07:18:10', NULL, '2025-10-22 14:59:30'),
(105, 19, 79, 'resolved', 'Complaint Resolved', 'Your complaint \"Suggestion for interface improvement\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:58:13'),
(106, 19, 79, 'registered', 'Complaint Registered', 'Your complaint \"Suggestion for interface improvement\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:58:04'),
(107, 19, 79, 'submitted', 'Complaint Submitted', 'Your complaint \"Suggestion for interface improvement\" has been submitted successfully. ID: #00079', '📝', 1, '2025-11-14 07:18:10', NULL, '2025-10-22 14:59:30'),
(108, 19, 80, 'resolved', 'Complaint Resolved', 'Your complaint \"Request to update footer information\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:58:36'),
(109, 19, 80, 'registered', 'Complaint Registered', 'Your complaint \"Request to update footer information\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:58:30'),
(110, 19, 80, 'submitted', 'Complaint Submitted', 'Your complaint \"Request to update footer information\" has been submitted successfully. ID: #00080', '📝', 1, '2025-11-14 07:18:10', NULL, '2025-10-22 14:59:30'),
(111, 19, 81, 'resolved', 'Complaint Resolved', 'Your complaint \"Small typo in help section\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:58:53'),
(112, 19, 81, 'registered', 'Complaint Registered', 'Your complaint \"Small typo in help section\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:58:45'),
(113, 19, 81, 'submitted', 'Complaint Submitted', 'Your complaint \"Small typo in help section\" has been submitted successfully. ID: #00081', '📝', 1, '2025-11-14 07:18:10', NULL, '2025-10-22 14:59:30'),
(114, 19, 82, 'resolved', 'Complaint Resolved', 'Your complaint \"Enhancement request for reports\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:59:15'),
(115, 19, 82, 'registered', 'Complaint Registered', 'Your complaint \"Enhancement request for reports\" has been registered by Admin  and will be processed soon.', '✅', 1, '2025-11-14 07:18:10', '2025-11-14 07:38:21', '2025-11-14 05:59:06'),
(116, 19, 82, 'submitted', 'Complaint Submitted', 'Your complaint \"Enhancement request for reports\" has been submitted successfully. ID: #00082', '📝', 1, '2025-11-14 07:18:10', NULL, '2025-10-22 14:59:30'),
(117, 19, 32, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Critical Security Breach - Unauthorized Access to Server Room\" has been registered by Admin .', '✅', 1, '2025-11-14 09:15:48', '2025-11-14 09:15:51', '2025-10-05 04:11:40'),
(118, 19, 35, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been registered by Admin .', '✅', 1, '2025-11-14 09:15:48', '2025-11-14 09:16:38', '2025-10-07 15:42:27'),
(119, 19, 35, 'work_in_progress', 'Work In Progress', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" is now being actively worked on.', '🔄', 1, '2025-11-14 09:15:48', '2025-11-14 09:16:44', '2025-10-07 15:42:44'),
(120, 19, 49, 'registered', 'Complaint Registered', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" has been registered by Admin .', '✅', 1, '2025-11-14 09:15:48', '2025-11-14 09:16:48', '2025-10-07 15:58:35'),
(121, 19, 49, 'work_in_progress', 'Work In Progress', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" is now being actively worked on.', '🔄', 1, '2025-11-14 09:15:48', '2025-11-14 09:16:55', '2025-10-07 15:58:50'),
(122, 19, 50, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin .', '✅', 1, '2025-11-14 09:15:48', '2025-11-14 09:16:55', '2025-10-05 04:11:56'),
(123, 19, 53, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin .', '✅', 1, '2025-11-14 09:15:48', '2025-11-14 09:16:55', '2025-10-07 16:21:58'),
(124, 19, 53, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-14 09:15:48', '2025-11-14 09:16:55', '2025-10-13 03:27:20'),
(125, 19, 54, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin .', '✅', 1, '2025-11-14 09:15:48', '2025-11-14 09:16:55', '2025-10-13 03:50:46'),
(126, 19, 54, 'work_in_progress', 'Work In Progress', 'Your complaint \"Error messages appearing occasionally\" is now being actively worked on.', '🔄', 1, '2025-11-14 09:15:48', '2025-11-14 09:16:55', '2025-10-13 03:51:13'),
(127, 19, 55, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin .', '✅', 1, '2025-11-14 09:15:48', '2025-11-14 09:16:55', '2025-10-08 01:56:04'),
(128, 19, 55, 'work_in_progress', 'Work In Progress', 'Your complaint \"Login delays for some accounts\" is now being actively worked on.', '🔄', 1, '2025-11-14 09:15:48', '2025-11-14 09:16:55', '2025-10-08 01:56:13'),
(129, 19, 58, 'rejected', 'Complaint Rejected', 'Your complaint \"Small typo in help section\" has been rejected. Reason: ok', '❌', 1, '2025-11-14 09:15:48', '2025-11-14 09:16:55', '2025-10-14 03:37:28'),
(130, 19, 59, 'rejected', 'Complaint Rejected', 'Your complaint \"Enhancement request for reports\" has been rejected. Reason: not be done', '❌', 1, '2025-11-14 09:15:48', '2025-11-14 09:16:55', '2025-10-14 03:37:01'),
(131, 19, 48, 'registered', 'Complaint Registered', 'Your complaint \"Test Complaint - System Error\" has been registered by Admin .', '✅', 1, '2025-11-14 09:22:27', '2025-11-14 09:22:33', '2025-11-14 09:22:08'),
(132, 19, 57, 'registered', 'Complaint Registered', 'Your complaint \"Request to update footer information\" has been registered by Admin .', '✅', 1, '2025-11-14 09:27:20', '2025-11-14 09:27:25', '2025-11-14 09:27:15'),
(133, 19, 32, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Critical Security Breach - Unauthorized Access to Server Room\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-10-05 04:11:40'),
(134, 19, 35, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-10-07 15:42:27'),
(135, 19, 35, 'work_in_progress', 'Work In Progress', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" is now being actively worked on.', '🔄', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-10-07 15:42:44'),
(136, 19, 37, 'registered', 'Complaint Registered', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:54:25'),
(137, 19, 37, 'resolved', 'Complaint Resolved', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:54:31'),
(138, 19, 48, 'registered', 'Complaint Registered', 'Your complaint \"Test Complaint - System Error\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 09:22:08'),
(139, 19, 49, 'registered', 'Complaint Registered', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-10-07 15:58:35'),
(140, 19, 49, 'work_in_progress', 'Work In Progress', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" is now being actively worked on.', '🔄', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-10-07 15:58:50'),
(141, 19, 50, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-10-05 04:11:56'),
(142, 19, 50, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: System completely down\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:54:46'),
(143, 19, 51, 'registered', 'Complaint Registered', 'Your complaint \"Security breach detected - CRITICAL\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:54:57'),
(144, 19, 51, 'resolved', 'Complaint Resolved', 'Your complaint \"Security breach detected - CRITICAL\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:55:05'),
(145, 19, 52, 'registered', 'Complaint Registered', 'Your complaint \"Database crashed - cannot process any transactions\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:55:29'),
(146, 19, 52, 'resolved', 'Complaint Resolved', 'Your complaint \"Database crashed - cannot process any transactions\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:55:35'),
(147, 19, 53, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-10-07 16:21:58'),
(148, 19, 53, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-10-13 03:27:20'),
(149, 19, 54, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-10-13 03:50:46'),
(150, 19, 54, 'work_in_progress', 'Work In Progress', 'Your complaint \"Error messages appearing occasionally\" is now being actively worked on.', '🔄', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-10-13 03:51:13'),
(151, 19, 55, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-10-08 01:56:04'),
(152, 19, 55, 'work_in_progress', 'Work In Progress', 'Your complaint \"Login delays for some accounts\" is now being actively worked on.', '🔄', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-10-08 01:56:13'),
(153, 19, 57, 'registered', 'Complaint Registered', 'Your complaint \"Request to update footer information\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 09:27:15'),
(154, 19, 58, 'rejected', 'Complaint Rejected', 'Your complaint \"Small typo in help section\" has been rejected. Reason: ok', '❌', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-10-14 03:37:28'),
(155, 19, 59, 'rejected', 'Complaint Rejected', 'Your complaint \"Enhancement request for reports\" has been rejected. Reason: not be done', '❌', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-10-14 03:37:01'),
(156, 19, 73, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:56:01'),
(157, 19, 73, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: System completely down\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:56:07'),
(158, 19, 74, 'registered', 'Complaint Registered', 'Your complaint \"Security breach detected - CRITICAL\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:56:18'),
(159, 19, 74, 'resolved', 'Complaint Resolved', 'Your complaint \"Security breach detected - CRITICAL\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:56:24'),
(160, 19, 75, 'registered', 'Complaint Registered', 'Your complaint \"Database crashed - cannot process any transactions\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:56:38'),
(161, 19, 75, 'resolved', 'Complaint Resolved', 'Your complaint \"Database crashed - cannot process any transactions\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:56:45'),
(162, 19, 76, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:56:55'),
(163, 19, 76, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:57:01'),
(164, 19, 77, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:57:10'),
(165, 19, 77, 'resolved', 'Complaint Resolved', 'Your complaint \"Error messages appearing occasionally\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:57:19'),
(166, 19, 78, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:57:33'),
(167, 19, 78, 'resolved', 'Complaint Resolved', 'Your complaint \"Login delays for some accounts\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:57:47'),
(168, 19, 79, 'registered', 'Complaint Registered', 'Your complaint \"Suggestion for interface improvement\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:58:04'),
(169, 19, 79, 'resolved', 'Complaint Resolved', 'Your complaint \"Suggestion for interface improvement\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:58:13'),
(170, 19, 80, 'registered', 'Complaint Registered', 'Your complaint \"Request to update footer information\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:58:30'),
(171, 19, 80, 'resolved', 'Complaint Resolved', 'Your complaint \"Request to update footer information\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:58:36'),
(172, 19, 81, 'registered', 'Complaint Registered', 'Your complaint \"Small typo in help section\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:58:45'),
(173, 19, 81, 'resolved', 'Complaint Resolved', 'Your complaint \"Small typo in help section\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:58:53'),
(174, 19, 82, 'registered', 'Complaint Registered', 'Your complaint \"Enhancement request for reports\" has been registered by Admin .', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:59:06'),
(175, 19, 82, 'resolved', 'Complaint Resolved', 'Your complaint \"Enhancement request for reports\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-15 05:59:22', '2025-11-15 05:59:30', '2025-11-14 05:59:15'),
(176, 19, 32, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Critical Security Breach - Unauthorized Access to Server Room\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-10-05 04:11:40'),
(177, 19, 35, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-10-07 15:42:27'),
(178, 19, 35, 'work_in_progress', 'Work In Progress', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" is now being actively worked on.', '🔄', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-10-07 15:42:44'),
(179, 19, 37, 'registered', 'Complaint Registered', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:54:25'),
(180, 19, 37, 'resolved', 'Complaint Resolved', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:54:31'),
(181, 19, 48, 'registered', 'Complaint Registered', 'Your complaint \"Test Complaint - System Error\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 09:22:08'),
(182, 19, 49, 'registered', 'Complaint Registered', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-10-07 15:58:35'),
(183, 19, 49, 'work_in_progress', 'Work In Progress', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" is now being actively worked on.', '🔄', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-10-07 15:58:50'),
(184, 19, 50, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-10-05 04:11:56'),
(185, 19, 50, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: System completely down\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:54:46'),
(186, 19, 51, 'registered', 'Complaint Registered', 'Your complaint \"Security breach detected - CRITICAL\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:54:57'),
(187, 19, 51, 'resolved', 'Complaint Resolved', 'Your complaint \"Security breach detected - CRITICAL\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:55:05'),
(188, 19, 52, 'registered', 'Complaint Registered', 'Your complaint \"Database crashed - cannot process any transactions\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:55:29'),
(189, 19, 52, 'resolved', 'Complaint Resolved', 'Your complaint \"Database crashed - cannot process any transactions\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:55:35'),
(190, 19, 53, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-10-07 16:21:58'),
(191, 19, 53, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-10-13 03:27:20'),
(192, 19, 54, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-10-13 03:50:46'),
(193, 19, 54, 'work_in_progress', 'Work In Progress', 'Your complaint \"Error messages appearing occasionally\" is now being actively worked on.', '🔄', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-10-13 03:51:13'),
(194, 19, 55, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-10-08 01:56:04'),
(195, 19, 55, 'work_in_progress', 'Work In Progress', 'Your complaint \"Login delays for some accounts\" is now being actively worked on.', '🔄', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-10-08 01:56:13'),
(196, 19, 57, 'registered', 'Complaint Registered', 'Your complaint \"Request to update footer information\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 09:27:15'),
(197, 19, 58, 'rejected', 'Complaint Rejected', 'Your complaint \"Small typo in help section\" has been rejected. Reason: ok', '❌', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-10-14 03:37:28'),
(198, 19, 59, 'rejected', 'Complaint Rejected', 'Your complaint \"Enhancement request for reports\" has been rejected. Reason: not be done', '❌', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-10-14 03:37:01'),
(199, 19, 73, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:56:01'),
(200, 19, 73, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: System completely down\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:56:07'),
(201, 19, 74, 'registered', 'Complaint Registered', 'Your complaint \"Security breach detected - CRITICAL\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:56:18'),
(202, 19, 74, 'resolved', 'Complaint Resolved', 'Your complaint \"Security breach detected - CRITICAL\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:56:24'),
(203, 19, 75, 'registered', 'Complaint Registered', 'Your complaint \"Database crashed - cannot process any transactions\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:56:38'),
(204, 19, 75, 'resolved', 'Complaint Resolved', 'Your complaint \"Database crashed - cannot process any transactions\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:56:45'),
(205, 19, 76, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:56:55'),
(206, 19, 76, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:57:01'),
(207, 19, 77, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:57:10'),
(208, 19, 77, 'resolved', 'Complaint Resolved', 'Your complaint \"Error messages appearing occasionally\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:57:19'),
(209, 19, 78, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:57:33'),
(210, 19, 78, 'resolved', 'Complaint Resolved', 'Your complaint \"Login delays for some accounts\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:57:47'),
(211, 19, 79, 'registered', 'Complaint Registered', 'Your complaint \"Suggestion for interface improvement\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:58:04'),
(212, 19, 79, 'resolved', 'Complaint Resolved', 'Your complaint \"Suggestion for interface improvement\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:58:13'),
(213, 19, 80, 'registered', 'Complaint Registered', 'Your complaint \"Request to update footer information\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:58:30'),
(214, 19, 80, 'resolved', 'Complaint Resolved', 'Your complaint \"Request to update footer information\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:58:36'),
(215, 19, 81, 'registered', 'Complaint Registered', 'Your complaint \"Small typo in help section\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:58:45'),
(216, 19, 81, 'resolved', 'Complaint Resolved', 'Your complaint \"Small typo in help section\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:58:53'),
(217, 19, 82, 'registered', 'Complaint Registered', 'Your complaint \"Enhancement request for reports\" has been registered by Admin .', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:59:06'),
(218, 19, 82, 'resolved', 'Complaint Resolved', 'Your complaint \"Enhancement request for reports\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-16 17:00:38', '2025-11-16 17:00:44', '2025-11-14 05:59:15');
INSERT INTO `notifications` (`id`, `user_id`, `complaint_id`, `type`, `title`, `message`, `icon`, `is_read`, `created_at`, `read_at`, `event_timestamp`) VALUES
(219, 19, 32, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Critical Security Breach - Unauthorized Access to Server Room\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-10-05 04:11:40'),
(220, 19, 35, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-10-07 15:42:27'),
(221, 19, 35, 'work_in_progress', 'Work In Progress', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" is now being actively worked on.', '🔄', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-10-07 15:42:44'),
(222, 19, 37, 'registered', 'Complaint Registered', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:54:25'),
(223, 19, 37, 'resolved', 'Complaint Resolved', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:54:31'),
(224, 19, 48, 'registered', 'Complaint Registered', 'Your complaint \"Test Complaint - System Error\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 09:22:08'),
(225, 19, 49, 'registered', 'Complaint Registered', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-10-07 15:58:35'),
(226, 19, 49, 'work_in_progress', 'Work In Progress', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" is now being actively worked on.', '🔄', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-10-07 15:58:50'),
(227, 19, 50, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-10-05 04:11:56'),
(228, 19, 50, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: System completely down\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:54:46'),
(229, 19, 51, 'registered', 'Complaint Registered', 'Your complaint \"Security breach detected - CRITICAL\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:54:57'),
(230, 19, 51, 'resolved', 'Complaint Resolved', 'Your complaint \"Security breach detected - CRITICAL\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:55:05'),
(231, 19, 52, 'registered', 'Complaint Registered', 'Your complaint \"Database crashed - cannot process any transactions\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:55:29'),
(232, 19, 52, 'resolved', 'Complaint Resolved', 'Your complaint \"Database crashed - cannot process any transactions\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:55:35'),
(233, 19, 53, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-10-07 16:21:58'),
(234, 19, 53, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-10-13 03:27:20'),
(235, 19, 54, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-10-13 03:50:46'),
(236, 19, 54, 'work_in_progress', 'Work In Progress', 'Your complaint \"Error messages appearing occasionally\" is now being actively worked on.', '🔄', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-10-13 03:51:13'),
(237, 19, 55, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-10-08 01:56:04'),
(238, 19, 55, 'work_in_progress', 'Work In Progress', 'Your complaint \"Login delays for some accounts\" is now being actively worked on.', '🔄', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-10-08 01:56:13'),
(239, 19, 57, 'registered', 'Complaint Registered', 'Your complaint \"Request to update footer information\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 09:27:15'),
(240, 19, 58, 'rejected', 'Complaint Rejected', 'Your complaint \"Small typo in help section\" has been rejected. Reason: ok', '❌', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-10-14 03:37:28'),
(241, 19, 59, 'rejected', 'Complaint Rejected', 'Your complaint \"Enhancement request for reports\" has been rejected. Reason: not be done', '❌', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-10-14 03:37:01'),
(242, 19, 73, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:56:01'),
(243, 19, 73, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: System completely down\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:56:07'),
(244, 19, 74, 'registered', 'Complaint Registered', 'Your complaint \"Security breach detected - CRITICAL\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:56:18'),
(245, 19, 74, 'resolved', 'Complaint Resolved', 'Your complaint \"Security breach detected - CRITICAL\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:56:24'),
(246, 19, 75, 'registered', 'Complaint Registered', 'Your complaint \"Database crashed - cannot process any transactions\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:56:38'),
(247, 19, 75, 'resolved', 'Complaint Resolved', 'Your complaint \"Database crashed - cannot process any transactions\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:56:45'),
(248, 19, 76, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:56:55'),
(249, 19, 76, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:57:01'),
(250, 19, 77, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:57:10'),
(251, 19, 77, 'resolved', 'Complaint Resolved', 'Your complaint \"Error messages appearing occasionally\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:57:19'),
(252, 19, 78, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:57:33'),
(253, 19, 78, 'resolved', 'Complaint Resolved', 'Your complaint \"Login delays for some accounts\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:57:47'),
(254, 19, 79, 'registered', 'Complaint Registered', 'Your complaint \"Suggestion for interface improvement\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:58:04'),
(255, 19, 79, 'resolved', 'Complaint Resolved', 'Your complaint \"Suggestion for interface improvement\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:58:13'),
(256, 19, 80, 'registered', 'Complaint Registered', 'Your complaint \"Request to update footer information\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:10:58', '2025-11-14 05:58:30'),
(257, 19, 80, 'resolved', 'Complaint Resolved', 'Your complaint \"Request to update footer information\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:02', '2025-11-14 05:58:36'),
(258, 19, 81, 'registered', 'Complaint Registered', 'Your complaint \"Small typo in help section\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:07', '2025-11-14 05:58:45'),
(259, 19, 81, 'resolved', 'Complaint Resolved', 'Your complaint \"Small typo in help section\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:58:53'),
(260, 19, 82, 'registered', 'Complaint Registered', 'Your complaint \"Enhancement request for reports\" has been registered by Admin .', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:59:06'),
(261, 19, 82, 'resolved', 'Complaint Resolved', 'Your complaint \"Enhancement request for reports\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:10:54', '2025-11-17 13:11:23', '2025-11-14 05:59:15'),
(262, 19, 35, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-17 13:46:55', '2025-11-17 13:47:01', '2025-11-17 13:41:48'),
(263, 20, 89, 'submitted', 'Complaint Submitted', 'Your complaint \"\"Delayed Response to Water Leakage Issue in Building B, 3rd Floor\"\" has been submitted successfully. ID: #00089', '📝', 1, '2025-11-17 14:16:35', '2025-11-17 14:16:43', '2025-11-17 14:16:35'),
(264, 20, 89, 'registered', 'Complaint Registered', 'Your complaint \"\"Delayed Response to Water Leakage Issue in Building B, 3rd Floor\"\" has been registered by Admin .', '✅', 1, '2025-11-17 14:32:45', '2025-11-17 14:32:49', '2025-11-17 14:29:25'),
(265, 20, 90, 'submitted', 'Complaint Submitted', 'Your complaint \"Request to Add More Vegetarian Options in Cafeteria\" has been submitted successfully. ID: #00090', '📝', 1, '2025-11-17 14:42:08', '2025-11-17 14:42:20', '2025-11-17 14:42:08'),
(266, 20, 91, 'submitted', 'Complaint Submitted', 'Your complaint \"URGENT: Complete Payment System Failure - No Transactions Processing\" has been submitted successfully. ID: #00091', '📝', 1, '2025-11-18 05:54:48', '2025-11-18 06:12:59', '2025-11-18 05:54:48'),
(267, 20, 92, 'submitted', 'Complaint Submitted', 'Your complaint \"Email Notifications Not Being Sent for New Orders\" has been submitted successfully. ID: #00092', '📝', 1, '2025-11-18 05:55:33', '2025-11-18 06:12:59', '2025-11-18 05:55:33'),
(268, 20, 93, 'submitted', 'Complaint Submitted', 'Your complaint \"UI Enhancement Request - Add Dark Mode Option\" has been submitted successfully. ID: #00093', '📝', 1, '2025-11-18 05:55:58', '2025-11-18 06:12:59', '2025-11-18 05:55:58'),
(269, 20, 89, 'registered', 'Complaint Registered', 'Your complaint \"\"Delayed Response to Water Leakage Issue in Building B, 3rd Floor\"\" has been registered by Admin .', '✅', 1, '2025-11-18 06:12:52', '2025-11-18 06:12:59', '2025-11-17 14:29:25'),
(270, 19, 32, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Critical Security Breach - Unauthorized Access to Server Room\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-10-05 04:11:40'),
(271, 19, 35, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-10-07 15:42:27'),
(272, 19, 35, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-17 13:41:48'),
(273, 19, 37, 'registered', 'Complaint Registered', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:54:25'),
(274, 19, 37, 'resolved', 'Complaint Resolved', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:54:31'),
(275, 19, 48, 'registered', 'Complaint Registered', 'Your complaint \"Test Complaint - System Error\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 09:22:08'),
(276, 19, 49, 'registered', 'Complaint Registered', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-10-07 15:58:35'),
(277, 19, 49, 'work_in_progress', 'Work In Progress', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" is now being actively worked on.', '🔄', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-10-07 15:58:50'),
(278, 19, 50, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-10-05 04:11:56'),
(279, 19, 50, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: System completely down\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:54:46'),
(280, 19, 51, 'registered', 'Complaint Registered', 'Your complaint \"Security breach detected - CRITICAL\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:54:57'),
(281, 19, 51, 'resolved', 'Complaint Resolved', 'Your complaint \"Security breach detected - CRITICAL\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:55:05'),
(282, 19, 52, 'registered', 'Complaint Registered', 'Your complaint \"Database crashed - cannot process any transactions\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:55:29'),
(283, 19, 52, 'resolved', 'Complaint Resolved', 'Your complaint \"Database crashed - cannot process any transactions\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:55:35'),
(284, 19, 53, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-10-07 16:21:58'),
(285, 19, 53, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-10-13 03:27:20'),
(286, 19, 54, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-10-13 03:50:46'),
(287, 19, 54, 'work_in_progress', 'Work In Progress', 'Your complaint \"Error messages appearing occasionally\" is now being actively worked on.', '🔄', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-10-13 03:51:13'),
(288, 19, 55, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-10-08 01:56:04'),
(289, 19, 55, 'work_in_progress', 'Work In Progress', 'Your complaint \"Login delays for some accounts\" is now being actively worked on.', '🔄', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-10-08 01:56:13'),
(290, 19, 57, 'registered', 'Complaint Registered', 'Your complaint \"Request to update footer information\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 09:27:15'),
(291, 19, 58, 'rejected', 'Complaint Rejected', 'Your complaint \"Small typo in help section\" has been rejected. Reason: ok', '❌', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-10-14 03:37:28'),
(292, 19, 59, 'rejected', 'Complaint Rejected', 'Your complaint \"Enhancement request for reports\" has been rejected. Reason: not be done', '❌', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-10-14 03:37:01'),
(293, 19, 73, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:56:01'),
(294, 19, 73, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: System completely down\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:56:07'),
(295, 19, 74, 'registered', 'Complaint Registered', 'Your complaint \"Security breach detected - CRITICAL\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:56:18'),
(296, 19, 74, 'resolved', 'Complaint Resolved', 'Your complaint \"Security breach detected - CRITICAL\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:56:24'),
(297, 19, 75, 'registered', 'Complaint Registered', 'Your complaint \"Database crashed - cannot process any transactions\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:56:38'),
(298, 19, 75, 'resolved', 'Complaint Resolved', 'Your complaint \"Database crashed - cannot process any transactions\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:56:45'),
(299, 19, 76, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:56:55'),
(300, 19, 76, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:57:01'),
(301, 19, 77, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:57:10'),
(302, 19, 77, 'resolved', 'Complaint Resolved', 'Your complaint \"Error messages appearing occasionally\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:57:19'),
(303, 19, 78, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:57:33'),
(304, 19, 78, 'resolved', 'Complaint Resolved', 'Your complaint \"Login delays for some accounts\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:57:47'),
(305, 19, 79, 'registered', 'Complaint Registered', 'Your complaint \"Suggestion for interface improvement\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:58:04'),
(306, 19, 79, 'resolved', 'Complaint Resolved', 'Your complaint \"Suggestion for interface improvement\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:58:13'),
(307, 19, 80, 'registered', 'Complaint Registered', 'Your complaint \"Request to update footer information\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:58:30'),
(308, 19, 80, 'resolved', 'Complaint Resolved', 'Your complaint \"Request to update footer information\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:58:36'),
(309, 19, 81, 'registered', 'Complaint Registered', 'Your complaint \"Small typo in help section\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:58:45'),
(310, 19, 81, 'resolved', 'Complaint Resolved', 'Your complaint \"Small typo in help section\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:58:53'),
(311, 19, 82, 'registered', 'Complaint Registered', 'Your complaint \"Enhancement request for reports\" has been registered by Admin .', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:59:06'),
(312, 19, 82, 'resolved', 'Complaint Resolved', 'Your complaint \"Enhancement request for reports\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-23 05:24:24', '2025-11-23 05:24:28', '2025-11-14 05:59:15'),
(313, 20, 89, 'registered', 'Complaint Registered', 'Your complaint \"\"Delayed Response to Water Leakage Issue in Building B, 3rd Floor\"\" has been registered by Admin .', '✅', 1, '2025-11-23 16:33:14', '2025-11-23 16:33:21', '2025-11-17 14:29:25'),
(314, 19, 32, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Critical Security Breach - Unauthorized Access to Server Room\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-10-05 04:11:40'),
(315, 19, 35, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-10-07 15:42:27'),
(316, 19, 35, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-17 13:41:48'),
(317, 19, 37, 'registered', 'Complaint Registered', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:54:25'),
(318, 19, 37, 'resolved', 'Complaint Resolved', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:54:31'),
(319, 19, 48, 'registered', 'Complaint Registered', 'Your complaint \"Test Complaint - System Error\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 09:22:08'),
(320, 19, 49, 'registered', 'Complaint Registered', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-10-07 15:58:35'),
(321, 19, 49, 'work_in_progress', 'Work In Progress', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" is now being actively worked on.', '🔄', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-10-07 15:58:50'),
(322, 19, 50, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-10-05 04:11:56'),
(323, 19, 50, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: System completely down\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:54:46'),
(324, 19, 51, 'registered', 'Complaint Registered', 'Your complaint \"Security breach detected - CRITICAL\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:54:57'),
(325, 19, 51, 'resolved', 'Complaint Resolved', 'Your complaint \"Security breach detected - CRITICAL\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:55:05'),
(326, 19, 52, 'registered', 'Complaint Registered', 'Your complaint \"Database crashed - cannot process any transactions\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:55:29'),
(327, 19, 52, 'resolved', 'Complaint Resolved', 'Your complaint \"Database crashed - cannot process any transactions\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:55:35'),
(328, 19, 53, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-10-07 16:21:58'),
(329, 19, 53, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-10-13 03:27:20'),
(330, 19, 54, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-10-13 03:50:46'),
(331, 19, 54, 'work_in_progress', 'Work In Progress', 'Your complaint \"Error messages appearing occasionally\" is now being actively worked on.', '🔄', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-10-13 03:51:13'),
(332, 19, 55, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-10-08 01:56:04'),
(333, 19, 55, 'work_in_progress', 'Work In Progress', 'Your complaint \"Login delays for some accounts\" is now being actively worked on.', '🔄', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-10-08 01:56:13'),
(334, 19, 57, 'registered', 'Complaint Registered', 'Your complaint \"Request to update footer information\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 09:27:15'),
(335, 19, 58, 'rejected', 'Complaint Rejected', 'Your complaint \"Small typo in help section\" has been rejected. Reason: ok', '❌', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-10-14 03:37:28'),
(336, 19, 59, 'rejected', 'Complaint Rejected', 'Your complaint \"Enhancement request for reports\" has been rejected. Reason: not be done', '❌', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-10-14 03:37:01'),
(337, 19, 73, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:56:01'),
(338, 19, 73, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: System completely down\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:56:07'),
(339, 19, 74, 'registered', 'Complaint Registered', 'Your complaint \"Security breach detected - CRITICAL\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:56:18'),
(340, 19, 74, 'resolved', 'Complaint Resolved', 'Your complaint \"Security breach detected - CRITICAL\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:56:24'),
(341, 19, 75, 'registered', 'Complaint Registered', 'Your complaint \"Database crashed - cannot process any transactions\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:56:38'),
(342, 19, 75, 'resolved', 'Complaint Resolved', 'Your complaint \"Database crashed - cannot process any transactions\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:56:45'),
(343, 19, 76, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:56:55'),
(344, 19, 76, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:57:01'),
(345, 19, 77, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:57:10'),
(346, 19, 77, 'resolved', 'Complaint Resolved', 'Your complaint \"Error messages appearing occasionally\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:57:19'),
(347, 19, 78, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:57:33'),
(348, 19, 78, 'resolved', 'Complaint Resolved', 'Your complaint \"Login delays for some accounts\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:57:47'),
(349, 19, 79, 'registered', 'Complaint Registered', 'Your complaint \"Suggestion for interface improvement\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:58:04'),
(350, 19, 79, 'resolved', 'Complaint Resolved', 'Your complaint \"Suggestion for interface improvement\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:58:13'),
(351, 19, 80, 'registered', 'Complaint Registered', 'Your complaint \"Request to update footer information\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:58:30'),
(352, 19, 80, 'resolved', 'Complaint Resolved', 'Your complaint \"Request to update footer information\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:58:36'),
(353, 19, 81, 'registered', 'Complaint Registered', 'Your complaint \"Small typo in help section\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:58:45'),
(354, 19, 81, 'resolved', 'Complaint Resolved', 'Your complaint \"Small typo in help section\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:58:53'),
(355, 19, 82, 'registered', 'Complaint Registered', 'Your complaint \"Enhancement request for reports\" has been registered by Admin .', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:59:06'),
(356, 19, 82, 'resolved', 'Complaint Resolved', 'Your complaint \"Enhancement request for reports\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-27 03:26:51', '2025-11-27 03:26:55', '2025-11-14 05:59:15'),
(357, 20, 89, 'registered', 'Complaint Registered', 'Your complaint \"\"Delayed Response to Water Leakage Issue in Building B, 3rd Floor\"\" has been registered by Admin .', '✅', 1, '2025-11-27 03:27:43', '2025-11-27 03:27:46', '2025-11-17 14:29:25'),
(358, 19, 32, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Critical Security Breach - Unauthorized Access to Server Room\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-10-05 04:11:40'),
(359, 19, 35, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-10-07 15:42:27'),
(360, 19, 35, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: Safety Hazard - Exposed Live Wires in Second-Floor West Corridor\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-17 13:41:48'),
(361, 19, 37, 'registered', 'Complaint Registered', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 05:54:25'),
(362, 19, 37, 'resolved', 'Complaint Resolved', 'Your complaint \"Vending Machine M-12 is out of Skittles\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 05:54:31'),
(363, 19, 48, 'registered', 'Complaint Registered', 'Your complaint \"Test Complaint - System Error\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 09:22:08'),
(364, 19, 49, 'registered', 'Complaint Registered', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-10-07 15:58:35'),
(365, 19, 49, 'work_in_progress', 'Work In Progress', 'Your complaint \"Thermostat in Conference Room B Seems Too High\" is now being actively worked on.', '🔄', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-10-07 15:58:50'),
(366, 19, 50, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-10-05 04:11:56'),
(367, 19, 50, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: System completely down\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 05:54:46'),
(368, 19, 51, 'registered', 'Complaint Registered', 'Your complaint \"Security breach detected - CRITICAL\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 05:54:57'),
(369, 19, 51, 'resolved', 'Complaint Resolved', 'Your complaint \"Security breach detected - CRITICAL\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 05:55:05'),
(370, 19, 52, 'registered', 'Complaint Registered', 'Your complaint \"Database crashed - cannot process any transactions\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 05:55:29'),
(371, 19, 52, 'resolved', 'Complaint Resolved', 'Your complaint \"Database crashed - cannot process any transactions\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 05:55:35'),
(372, 19, 53, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-10-07 16:21:58'),
(373, 19, 53, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-10-13 03:27:20'),
(374, 19, 54, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-10-13 03:50:46'),
(375, 19, 54, 'work_in_progress', 'Work In Progress', 'Your complaint \"Error messages appearing occasionally\" is now being actively worked on.', '🔄', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-10-13 03:51:13'),
(376, 19, 55, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-10-08 01:56:04'),
(377, 19, 55, 'work_in_progress', 'Work In Progress', 'Your complaint \"Login delays for some accounts\" is now being actively worked on.', '🔄', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-10-08 01:56:13'),
(378, 19, 57, 'registered', 'Complaint Registered', 'Your complaint \"Request to update footer information\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 09:27:15'),
(379, 19, 58, 'rejected', 'Complaint Rejected', 'Your complaint \"Small typo in help section\" has been rejected. Reason: ok', '❌', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-10-14 03:37:28'),
(380, 19, 59, 'rejected', 'Complaint Rejected', 'Your complaint \"Enhancement request for reports\" has been rejected. Reason: not be done', '❌', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-10-14 03:37:01'),
(381, 19, 73, 'registered', 'Complaint Registered', 'Your complaint \"URGENT: System completely down\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 05:56:01'),
(382, 19, 73, 'resolved', 'Complaint Resolved', 'Your complaint \"URGENT: System completely down\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 05:56:07'),
(383, 19, 74, 'registered', 'Complaint Registered', 'Your complaint \"Security breach detected - CRITICAL\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 05:56:18'),
(384, 19, 74, 'resolved', 'Complaint Resolved', 'Your complaint \"Security breach detected - CRITICAL\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 05:56:24'),
(385, 19, 75, 'registered', 'Complaint Registered', 'Your complaint \"Database crashed - cannot process any transactions\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 05:56:38'),
(386, 19, 75, 'resolved', 'Complaint Resolved', 'Your complaint \"Database crashed - cannot process any transactions\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 05:56:45'),
(387, 19, 76, 'registered', 'Complaint Registered', 'Your complaint \"Performance degradation during business hours\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:48', '2025-11-29 14:27:52', '2025-11-14 05:56:55'),
(388, 19, 76, 'resolved', 'Complaint Resolved', 'Your complaint \"Performance degradation during business hours\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:49', '2025-11-29 14:27:52', '2025-11-14 05:57:01'),
(389, 19, 77, 'registered', 'Complaint Registered', 'Your complaint \"Error messages appearing occasionally\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:49', '2025-11-29 14:27:52', '2025-11-14 05:57:10'),
(390, 19, 77, 'resolved', 'Complaint Resolved', 'Your complaint \"Error messages appearing occasionally\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:49', '2025-11-29 14:27:52', '2025-11-14 05:57:19'),
(391, 19, 78, 'registered', 'Complaint Registered', 'Your complaint \"Login delays for some accounts\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:49', '2025-11-29 14:27:52', '2025-11-14 05:57:33'),
(392, 19, 78, 'resolved', 'Complaint Resolved', 'Your complaint \"Login delays for some accounts\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:49', '2025-11-29 14:27:52', '2025-11-14 05:57:47'),
(393, 19, 79, 'registered', 'Complaint Registered', 'Your complaint \"Suggestion for interface improvement\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:49', '2025-11-29 14:27:52', '2025-11-14 05:58:04'),
(394, 19, 79, 'resolved', 'Complaint Resolved', 'Your complaint \"Suggestion for interface improvement\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:49', '2025-11-29 14:27:52', '2025-11-14 05:58:13'),
(395, 19, 80, 'registered', 'Complaint Registered', 'Your complaint \"Request to update footer information\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:49', '2025-11-29 14:27:52', '2025-11-14 05:58:30'),
(396, 19, 80, 'resolved', 'Complaint Resolved', 'Your complaint \"Request to update footer information\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:49', '2025-11-29 14:27:52', '2025-11-14 05:58:36'),
(397, 19, 81, 'registered', 'Complaint Registered', 'Your complaint \"Small typo in help section\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:49', '2025-11-29 14:27:52', '2025-11-14 05:58:45'),
(398, 19, 81, 'resolved', 'Complaint Resolved', 'Your complaint \"Small typo in help section\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:49', '2025-11-29 14:27:52', '2025-11-14 05:58:53'),
(399, 19, 82, 'registered', 'Complaint Registered', 'Your complaint \"Enhancement request for reports\" has been registered by Admin .', '✅', 1, '2025-11-29 14:27:49', '2025-11-29 14:27:52', '2025-11-14 05:59:06'),
(400, 19, 82, 'resolved', 'Complaint Resolved', 'Your complaint \"Enhancement request for reports\" has been resolved. Please provide your feedback.', '✅', 1, '2025-11-29 14:27:49', '2025-11-29 14:27:52', '2025-11-14 05:59:15');

-- --------------------------------------------------------

--
-- Table structure for table `priority_classification_log`
--

CREATE TABLE `priority_classification_log` (
  `id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `classified_at` datetime DEFAULT current_timestamp(),
  `title_analyzed` varchar(255) NOT NULL,
  `description_analyzed` text NOT NULL,
  `computed_priority` enum('high','medium','low') NOT NULL,
  `confidence_score` decimal(5,2) NOT NULL,
  `high_score` decimal(10,2) DEFAULT NULL,
  `medium_score` decimal(10,2) DEFAULT NULL,
  `low_score` decimal(10,2) DEFAULT NULL,
  `similar_complaints` text DEFAULT NULL COMMENT 'IDs of similar complaints used',
  `features_extracted` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Features used for classification' CHECK (json_valid(`features_extracted`)),
  `algorithm_version` varchar(20) DEFAULT 'v1.0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `priority_classification_log`
--

INSERT INTO `priority_classification_log` (`id`, `complaint_id`, `classified_at`, `title_analyzed`, `description_analyzed`, `computed_priority`, `confidence_score`, `high_score`, `medium_score`, `low_score`, `similar_complaints`, `features_extracted`, `algorithm_version`) VALUES
(1, 35, '2025-09-27 12:46:39', '', '', 'high', 0.75, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(2, 36, '2025-09-27 12:49:07', '', '', 'high', 0.75, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(3, 37, '2025-09-27 12:53:18', '', '', 'high', 0.75, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(4, 48, '2025-09-27 13:53:35', '', '', 'low', 0.75, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(5, 49, '2025-09-27 13:55:52', '', '', 'high', 0.75, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(6, 50, '2025-09-27 18:55:01', '', '', 'high', 0.90, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(7, 51, '2025-09-27 18:55:01', '', '', 'high', 0.90, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(8, 52, '2025-09-27 18:55:01', '', '', 'high', 0.90, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(9, 53, '2025-09-27 18:55:01', '', '', 'high', 0.75, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(10, 54, '2025-09-27 18:55:01', '', '', 'high', 0.75, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(11, 55, '2025-09-27 18:55:01', '', '', 'high', 0.75, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(12, 56, '2025-09-27 18:55:02', '', '', 'high', 0.85, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(13, 57, '2025-09-27 18:55:02', '', '', 'high', 0.85, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(14, 58, '2025-09-27 18:55:02', '', '', 'high', 0.85, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(15, 59, '2025-09-27 18:55:02', '', '', 'high', 0.85, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(16, 73, '2025-10-22 20:44:29', '', '', 'high', 0.90, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(17, 74, '2025-10-22 20:44:29', '', '', 'high', 0.90, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(18, 75, '2025-10-22 20:44:29', '', '', 'high', 0.90, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(19, 76, '2025-10-22 20:44:30', '', '', 'high', 0.75, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(20, 77, '2025-10-22 20:44:30', '', '', 'high', 0.75, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(21, 78, '2025-10-22 20:44:30', '', '', 'high', 0.75, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(22, 79, '2025-10-22 20:44:30', '', '', 'high', 0.85, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(23, 80, '2025-10-22 20:44:30', '', '', 'high', 0.85, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(24, 81, '2025-10-22 20:44:30', '', '', 'high', 0.85, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(25, 82, '2025-10-22 20:44:30', '', '', 'high', 0.85, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(26, 89, '2025-11-17 20:01:35', '', '', 'high', 0.90, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(27, 90, '2025-11-17 20:27:08', '', '', 'high', 0.85, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(28, 91, '2025-11-18 11:39:48', '', '', 'high', 0.80, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(29, 92, '2025-11-18 11:40:33', '', '', 'high', 0.50, NULL, NULL, NULL, NULL, NULL, 'v1.0'),
(30, 93, '2025-11-18 11:40:58', '', '', 'low', 0.70, NULL, NULL, NULL, NULL, NULL, 'v1.0');

-- --------------------------------------------------------

--
-- Stand-in structure for view `priority_distribution_view`
-- (See below for the actual view)
--
CREATE TABLE `priority_distribution_view` (
`priority` enum('high','medium','low')
,`total_count` bigint(21)
,`avg_confidence` decimal(9,6)
,`unresolved_count` bigint(21)
,`in_progress_count` bigint(21)
,`resolved_count` bigint(21)
,`rejected_count` bigint(21)
,`override_count` bigint(21)
);

-- --------------------------------------------------------

--
-- Table structure for table `priority_learning_feedback`
--

CREATE TABLE `priority_learning_feedback` (
  `id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `original_priority` enum('high','medium','low') NOT NULL,
  `corrected_priority` enum('high','medium','low') NOT NULL,
  `corrected_by` int(11) NOT NULL,
  `correction_reason` text DEFAULT NULL,
  `patterns_identified` text DEFAULT NULL,
  `added_to_training` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `priority_learning_feedback`
--

INSERT INTO `priority_learning_feedback` (`id`, `complaint_id`, `original_priority`, `corrected_priority`, `corrected_by`, `correction_reason`, `patterns_identified`, `added_to_training`, `created_at`) VALUES
(1, 20, 'medium', 'high', 1, 'It must be high because the safety of the employee is in line and is critical in the subject', NULL, 0, '2025-09-04 19:18:16'),
(2, 24, 'medium', 'low', 1, 'This is low as it is a formal complaint and is related to luxury rather than functional', NULL, 0, '2025-09-04 19:22:21'),
(3, 26, 'medium', 'low', 1, 'It is minor complaint and also says in description that it is not major issue', NULL, 0, '2025-09-05 00:12:12'),
(4, 27, 'medium', 'low', 1, '\"Minor issue\" says in subject and \"not major issue\" says in description', NULL, 0, '2025-09-05 00:16:05'),
(5, 26, 'medium', 'low', 1, 'It is minor complaint and also says in description that it is not major issue', NULL, 0, '2025-09-18 09:44:04'),
(6, 36, 'high', 'low', 1, 'It Does Not Pose an Immediate Risk, . It Does Not Halt or Severely Impede Core Business Functions, The Impact is Localized, The Resolution is Simple and Non-Urgent and Minor, ', NULL, 0, '2025-09-27 12:51:18'),
(7, 35, 'high', 'low', 1, 'This is a minor inconvenience for anyone who was hoping to purchase Skittles from that machine today. It does not affect any work-related functions.', NULL, 0, '2025-09-27 12:54:05'),
(8, 49, 'high', 'low', 1, 'Impact: Affects comfort or convenience, not core job functions, safety, or security.  Urgency: Does not require immediate action; a resolution in the next few days or during routine maintenance is fine.  Scope: The issue is localized and temporary.', NULL, 0, '2025-09-27 13:56:38'),
(9, 54, 'high', 'medium', 1, '', NULL, 0, '2025-11-17 19:11:08'),
(10, 90, 'high', 'low', 1, 'No immediate health or safety concern Current vegetarian options are available (though limited) Enhancement request rather than a critical issue Affects comfort/preference, not core operations', NULL, 0, '2025-11-17 20:27:58'),
(11, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:25'),
(12, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:25'),
(13, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:25'),
(14, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:25'),
(15, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:26'),
(16, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:26'),
(17, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:26'),
(18, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:26'),
(19, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:26'),
(20, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:26'),
(21, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:27'),
(22, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:27'),
(23, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:27'),
(24, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:27'),
(25, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:27'),
(26, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:27'),
(27, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:28'),
(28, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:28'),
(29, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:28'),
(30, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:28'),
(31, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:28'),
(32, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:28'),
(33, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:28'),
(34, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:29'),
(35, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:29'),
(36, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-18 11:43:29'),
(37, 92, 'high', 'medium', 1, 'Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', '', 1, '2025-11-23 10:58:08'),
(38, 92, 'high', 'medium', 1, 'Added to training dataset: Communication Issue: Important but not critical Manual Workaround: Can send emails manually System Functional: Orders still processing Customer Impact: Confusion but not blocking Keywords: \"not receiving\", \"failing\", \"issue\", \"problem\"', NULL, 0, '2025-11-23 10:58:08'),
(39, 93, 'medium', 'high', 1, 'Test: Critical priority based on impact assessment', 'Test patterns: urgent, critical', 1, '2025-11-23 18:28:03'),
(40, 91, 'medium', 'high', 1, 'Test: Critical priority based on impact assessment', 'Test patterns: urgent, critical', 1, '2025-11-23 18:40:27'),
(41, 90, 'medium', 'high', 1, 'Test: Critical priority based on impact assessment', 'Test patterns: urgent, critical', 1, '2025-11-23 18:42:03'),
(42, 89, 'medium', 'high', 1, 'Test: Critical priority based on impact assessment', 'Test patterns: urgent, critical', 1, '2025-11-23 18:42:40'),
(43, 89, 'medium', 'high', 1, 'Test: Critical priority based on impact assessment', 'Test patterns: urgent, critical', 1, '2025-11-23 18:42:45'),
(44, 82, 'medium', 'high', 1, 'Test: Critical priority based on impact assessment', 'Test patterns: urgent, critical', 1, '2025-11-23 18:44:57'),
(45, 82, 'medium', 'high', 1, 'Test: Critical priority based on impact assessment', 'Test patterns: urgent, critical', 1, '2025-11-23 18:45:00');

-- --------------------------------------------------------

--
-- Stand-in structure for view `resolution_statistics`
-- (See below for the actual view)
--
CREATE TABLE `resolution_statistics` (
`category_id` int(11)
,`category_name` varchar(100)
,`priority` enum('high','medium','low')
,`total_resolved` bigint(21)
,`avg_resolution_hours` decimal(24,4)
,`min_resolution_hours` bigint(21)
,`max_resolution_hours` bigint(21)
,`avg_estimated_hours` decimal(14,4)
,`resolved_on_time` bigint(21)
);

-- --------------------------------------------------------

--
-- Table structure for table `resolution_time_analytics`
--

CREATE TABLE `resolution_time_analytics` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `priority` enum('high','medium','low') NOT NULL,
  `avg_resolution_hours` decimal(10,2) DEFAULT NULL,
  `min_resolution_hours` int(11) DEFAULT NULL,
  `max_resolution_hours` int(11) DEFAULT NULL,
  `total_resolved` int(11) DEFAULT 0,
  `last_updated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resolution_time_analytics`
--

INSERT INTO `resolution_time_analytics` (`id`, `category_id`, `priority`, `avg_resolution_hours`, `min_resolution_hours`, `max_resolution_hours`, `total_resolved`, `last_updated`) VALUES
(9, 23, '', 249.00, 249, 249, 1, '2025-09-18 09:41:04'),
(10, 22, '', 652.50, 324, 981, 2, '2025-11-17 19:26:48'),
(11, 20, '', 78.00, 0, 961, 14, '2025-11-14 11:44:15'),
(12, 21, '', 0.00, 0, 0, 1, '2025-11-14 11:39:31');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','subadmin','user') NOT NULL DEFAULT 'user',
  `department` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `employee_id` varchar(50) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `department`, `phone`, `profile_photo`, `employee_id`, `is_active`, `created_at`, `last_login`) VALUES
(1, 'Admin ', 'admin@cms.com', '$2y$10$7Ghn3EFaon0dja950amK.uVVbZMGUdSirz6lEz9ZYlusiAqFW2lvK', 'admin', 'Administration', '', 'uploads/profile_photos/admin_1_1763194482.jpg', 'ADMIN001', 1, '2025-07-20 22:14:59', '2025-11-29 21:05:47'),
(17, 'Subadmin', 'subadmin@cms.com', '$2y$10$00rEdSn2vfc/UkMFf7jXpOs7NrtDilXshKZg1.0JyZL1PUKcJmque', 'subadmin', 'All Departments', '9845123415', 'uploads/profile_photos/profile_17_1763196619.jpg', 'SUB6256', 1, '2025-08-06 09:29:10', '2025-11-29 21:10:33'),
(19, 'Bidhan Karki', 'user@cms.com', '$2y$10$ANTKEyeUhBI9F7vrWT7Bk.7l.MnMmR4Rvh98ij4isH0HyQfXHSFIq', 'user', 'Information Technology', '9745321346', NULL, 'EMP001', 1, '2025-08-11 08:47:00', '2025-11-29 21:09:27'),
(20, 'Subin Karki', 'user2@cms.com', '$2y$10$.3fGPhYMydtEsyH/Ou017.QrrJY2IXcawWTKlCEM7qYF8CueySMgO', 'user', 'HR', '9825278317', 'uploads/profile_photos/profile_20_1763193200.jpg', 'EMP002', 1, '2025-08-11 08:49:34', '2025-11-29 20:45:07');

-- --------------------------------------------------------

--
-- Stand-in structure for view `user_complaint_summary`
-- (See below for the actual view)
--
CREATE TABLE `user_complaint_summary` (
`user_id` int(11)
,`name` varchar(100)
,`department` varchar(100)
,`total_complaints` bigint(21)
,`resolved_complaints` decimal(22,0)
,`avg_feedback_rating` decimal(14,4)
);

-- --------------------------------------------------------

--
-- Structure for view `complaint_statistics`
--
DROP TABLE IF EXISTS `complaint_statistics`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `complaint_statistics`  AS SELECT count(0) AS `total_complaints`, sum(case when `complaints`.`status` = 'unresolved' then 1 else 0 end) AS `unresolved_count`, sum(case when `complaints`.`status` = 'work_in_progress' then 1 else 0 end) AS `in_progress_count`, sum(case when `complaints`.`status` = 'resolved' then 1 else 0 end) AS `resolved_count`, round(avg(case when `complaints`.`status` = 'resolved' then 100 else 0 end),2) AS `resolution_rate` FROM `complaints` ;

-- --------------------------------------------------------

--
-- Structure for view `priority_distribution_view`
--
DROP TABLE IF EXISTS `priority_distribution_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `priority_distribution_view`  AS SELECT `complaints`.`computed_priority` AS `priority`, count(0) AS `total_count`, avg(`complaints`.`priority_confidence`) AS `avg_confidence`, count(case when `complaints`.`status` = 'unresolved' then 1 end) AS `unresolved_count`, count(case when `complaints`.`status` = 'work_in_progress' then 1 end) AS `in_progress_count`, count(case when `complaints`.`status` = 'resolved' then 1 end) AS `resolved_count`, count(case when `complaints`.`status` = 'rejected' then 1 end) AS `rejected_count`, count(case when `complaints`.`priority_override` is not null then 1 end) AS `override_count` FROM `complaints` WHERE `complaints`.`permanently_deleted` = 0 GROUP BY `complaints`.`computed_priority` ;

-- --------------------------------------------------------

--
-- Structure for view `resolution_statistics`
--
DROP TABLE IF EXISTS `resolution_statistics`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `resolution_statistics`  AS SELECT `c`.`category_id` AS `category_id`, `cat`.`name` AS `category_name`, `cat`.`priority` AS `priority`, count(case when `c`.`status` = 'resolved' then 1 end) AS `total_resolved`, avg(case when `c`.`status` = 'resolved' and `c`.`registered_at` is not null then timestampdiff(HOUR,`c`.`registered_at`,`c`.`resolved_at`) else NULL end) AS `avg_resolution_hours`, min(case when `c`.`status` = 'resolved' and `c`.`registered_at` is not null then timestampdiff(HOUR,`c`.`registered_at`,`c`.`resolved_at`) else NULL end) AS `min_resolution_hours`, max(case when `c`.`status` = 'resolved' and `c`.`registered_at` is not null then timestampdiff(HOUR,`c`.`registered_at`,`c`.`resolved_at`) else NULL end) AS `max_resolution_hours`, avg(case when `c`.`estimated_resolution_hours` is not null then `c`.`estimated_resolution_hours` else NULL end) AS `avg_estimated_hours`, count(case when `c`.`status` = 'resolved' and `c`.`estimated_resolution_date` is not null and `c`.`resolved_at` <= `c`.`estimated_resolution_date` then 1 end) AS `resolved_on_time` FROM (`complaints` `c` join `categories` `cat` on(`c`.`category_id` = `cat`.`id`)) WHERE `c`.`permanently_deleted` = 0 GROUP BY `c`.`category_id`, `cat`.`name`, `cat`.`priority` ;

-- --------------------------------------------------------

--
-- Structure for view `user_complaint_summary`
--
DROP TABLE IF EXISTS `user_complaint_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `user_complaint_summary`  AS SELECT `u`.`id` AS `user_id`, `u`.`name` AS `name`, `u`.`department` AS `department`, count(`c`.`id`) AS `total_complaints`, sum(case when `c`.`status` = 'resolved' then 1 else 0 end) AS `resolved_complaints`, avg(`f`.`rating`) AS `avg_feedback_rating` FROM ((`users` `u` left join `complaints` `c` on(`u`.`id` = `c`.`user_id`)) left join `feedbacks` `f` on(`c`.`id` = `f`.`complaint_id`)) WHERE `u`.`role` = 'user' GROUP BY `u`.`id`, `u`.`name`, `u`.`department` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_category_name` (`name`);

--
-- Indexes for table `classification_metrics`
--
ALTER TABLE `classification_metrics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_metric_date` (`metric_date`),
  ADD KEY `idx_metric_date` (`metric_date`);

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_category_id` (`category_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_is_deleted` (`is_deleted`),
  ADD KEY `idx_permanently_deleted` (`permanently_deleted`),
  ADD KEY `idx_notification_read` (`notification_read`),
  ADD KEY `idx_notification_seen` (`notification_seen`),
  ADD KEY `idx_user_status_notification` (`user_id`,`status`,`notification_read`,`notification_seen`),
  ADD KEY `idx_priority_score` (`priority_score`),
  ADD KEY `idx_assigned_to` (`assigned_to`),
  ADD KEY `idx_registered` (`is_registered`),
  ADD KEY `idx_registered_by` (`registered_by`),
  ADD KEY `fk_rejected_by` (`rejected_by`),
  ADD KEY `idx_work_started` (`work_started_at`),
  ADD KEY `idx_computed_priority` (`computed_priority`),
  ADD KEY `idx_priority_confidence` (`priority_confidence`),
  ADD KEY `idx_priority_computed_at` (`priority_computed_at`);

--
-- Indexes for table `complaint_attachments`
--
ALTER TABLE `complaint_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_complaint_id` (`complaint_id`);

--
-- Indexes for table `complaint_events`
--
ALTER TABLE `complaint_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_complaint_processed` (`complaint_id`,`processed`);

--
-- Indexes for table `complaint_forwards`
--
ALTER TABLE `complaint_forwards`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_complaint_id` (`complaint_id`),
  ADD KEY `idx_forwarded_to` (`forwarded_to`),
  ADD KEY `idx_forwarded_from` (`forwarded_from`),
  ADD KEY `idx_notification_seen` (`notification_seen`);

--
-- Indexes for table `complaint_history`
--
ALTER TABLE `complaint_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_complaint_id` (`complaint_id`),
  ADD KEY `idx_deleted_from_history` (`deleted_from_history`);

--
-- Indexes for table `complaint_training_data`
--
ALTER TABLE `complaint_training_data`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_expected_priority` (`expected_priority`),
  ADD KEY `idx_is_active` (`is_active`),
  ADD KEY `idx_category_training` (`category_id`);

--
-- Indexes for table `feedbacks`
--
ALTER TABLE `feedbacks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_complaint_feedback` (`complaint_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_complaint_id` (`complaint_id`),
  ADD KEY `idx_rating` (`rating`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_complaint` (`complaint_id`);

--
-- Indexes for table `priority_classification_log`
--
ALTER TABLE `priority_classification_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_complaint_id` (`complaint_id`),
  ADD KEY `idx_classified_at` (`classified_at`),
  ADD KEY `idx_computed_priority_log` (`computed_priority`);

--
-- Indexes for table `priority_learning_feedback`
--
ALTER TABLE `priority_learning_feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_complaint_feedback` (`complaint_id`),
  ADD KEY `idx_corrected_by` (`corrected_by`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `resolution_time_analytics`
--
ALTER TABLE `resolution_time_analytics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_category_priority` (`category_id`,`priority`),
  ADD KEY `idx_category` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `employee_id` (`employee_id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_role` (`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `classification_metrics`
--
ALTER TABLE `classification_metrics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `complaints`
--
ALTER TABLE `complaints`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=96;

--
-- AUTO_INCREMENT for table `complaint_attachments`
--
ALTER TABLE `complaint_attachments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=62;

--
-- AUTO_INCREMENT for table `complaint_events`
--
ALTER TABLE `complaint_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `complaint_forwards`
--
ALTER TABLE `complaint_forwards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `complaint_history`
--
ALTER TABLE `complaint_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT for table `complaint_training_data`
--
ALTER TABLE `complaint_training_data`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=307;

--
-- AUTO_INCREMENT for table `feedbacks`
--
ALTER TABLE `feedbacks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=401;

--
-- AUTO_INCREMENT for table `priority_classification_log`
--
ALTER TABLE `priority_classification_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `priority_learning_feedback`
--
ALTER TABLE `priority_learning_feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `resolution_time_analytics`
--
ALTER TABLE `resolution_time_analytics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `complaints_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  ADD CONSTRAINT `fk_assigned_to` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_registered_by` FOREIGN KEY (`registered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_rejected_by` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `complaint_attachments`
--
ALTER TABLE `complaint_attachments`
  ADD CONSTRAINT `fk_complaint_attachment` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `complaint_forwards`
--
ALTER TABLE `complaint_forwards`
  ADD CONSTRAINT `fk_complaint_forward` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_forward_from` FOREIGN KEY (`forwarded_from`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_forward_to` FOREIGN KEY (`forwarded_to`) REFERENCES `users` (`id`);

--
-- Constraints for table `feedbacks`
--
ALTER TABLE `feedbacks`
  ADD CONSTRAINT `feedbacks_ibfk_1` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `feedbacks_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `resolution_time_analytics`
--
ALTER TABLE `resolution_time_analytics`
  ADD CONSTRAINT `fk_analytics_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
