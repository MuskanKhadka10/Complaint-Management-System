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
-- Database: `employee_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `department_name` varchar(100) NOT NULL,
  `department_code` varchar(20) NOT NULL,
  `department_head_id` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `department_name`, `department_code`, `department_head_id`, `description`, `is_active`, `created_at`) VALUES
(1, 'Information Technology', 'IT', NULL, 'IT Department', 1, '2025-08-01 23:47:49'),
(2, 'Human Resources', 'HR', NULL, 'HR Department', 1, '2025-08-01 23:47:49'),
(3, 'Finance', 'FIN', NULL, 'Finance Department', 1, '2025-08-01 23:47:49'),
(4, 'Marketing', 'MKT', NULL, 'Marketing Department', 1, '2025-08-01 23:47:49'),
(5, 'Operations', 'OPS', NULL, 'Operations Department', 1, '2025-08-01 23:47:49'),
(6, 'Sales', 'SLS', NULL, 'Sales Department', 1, '2025-08-01 23:47:49'),
(7, 'Customer Service', 'CS', NULL, 'Customer Service Department', 1, '2025-08-01 23:47:49'),
(8, 'Administration', 'ADM', NULL, 'Administration Department', 1, '2025-08-01 23:47:49');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `employee_id` varchar(50) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `full_name` varchar(200) GENERATED ALWAYS AS (concat(`first_name`,' ',`last_name`)) STORED,
  `email` varchar(100) NOT NULL,
  `personal_email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `alternate_phone` varchar(20) DEFAULT NULL,
  `department` varchar(100) NOT NULL,
  `designation` varchar(100) NOT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `marital_status` enum('Single','Married','Divorced','Widowed') DEFAULT 'Single',
  `blood_group` varchar(10) DEFAULT NULL,
  `address` text NOT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `country` varchar(100) DEFAULT 'Nepal',
  `postal_code` varchar(20) DEFAULT NULL,
  `emergency_contact_name` varchar(100) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `emergency_contact_relation` varchar(50) DEFAULT NULL,
  `joining_date` date NOT NULL,
  `employment_status` enum('Active','Inactive','On Leave','Terminated','Resigned') DEFAULT 'Active',
  `employee_type` enum('Full Time','Part Time','Contract','Intern') DEFAULT 'Full Time',
  `reporting_manager_id` varchar(50) DEFAULT NULL,
  `profile_photo` varchar(500) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `employee_id`, `first_name`, `last_name`, `email`, `personal_email`, `phone`, `alternate_phone`, `department`, `designation`, `date_of_birth`, `gender`, `marital_status`, `blood_group`, `address`, `city`, `state`, `country`, `postal_code`, `emergency_contact_name`, `emergency_contact_phone`, `emergency_contact_relation`, `joining_date`, `employment_status`, `employee_type`, `reporting_manager_id`, `profile_photo`, `created_at`, `updated_at`) VALUES
(10, 'EMP001', 'Bidhan', 'Karki', 'user@cms.com', NULL, '9745321346', NULL, 'Information Technology', 'Senior Developer', '2003-09-13', 'Male', 'Single', NULL, 'Bagaicha Marga, Tahachal', 'Kathmandu', 'Bagamati', 'Nepal', NULL, NULL, NULL, NULL, '2024-05-11', 'Active', 'Full Time', NULL, NULL, '2025-08-11 08:46:25', NULL),
(11, 'EMP002', 'Subin', 'Bista', 'user2@cms.com', NULL, '9825278317', NULL, 'Human Resources', 'HR Manager', '2003-01-11', 'Male', 'Single', NULL, 'Kalimati', 'Kathmandu', 'Bagamati', 'Nepal', NULL, NULL, NULL, NULL, '2025-02-11', 'Active', 'Full Time', NULL, NULL, '2025-08-11 08:48:50', '2025-08-21 12:45:29'),
(14, 'EMP003', 'Sunit', 'Karki', 'user3@cms.com', NULL, '9825278317', NULL, 'Administration', 'Admin', '2003-01-22', 'Male', 'Single', NULL, 'Bagaicha Marga', 'Kathmandu', 'Bagamati', 'Nepal', NULL, NULL, NULL, NULL, '2024-01-22', 'Active', 'Full Time', NULL, NULL, '2025-08-23 01:41:56', NULL),
(17, 'EMP007', 'Sujata', 'Karki', 'user7@cms.com', NULL, '9745321349', NULL, 'Marketing', 'Sales Manager', '2003-01-14', 'Female', 'Single', NULL, 'Bagaicha Marga, Tahachal', 'Kathmandu', 'Bagamati', 'Nepal', NULL, NULL, NULL, NULL, '2025-11-14', 'Active', 'Full Time', NULL, NULL, '2025-11-14 21:26:48', '2025-11-14 21:26:48');

-- --------------------------------------------------------

--
-- Table structure for table `employee_documents`
--

CREATE TABLE `employee_documents` (
  `id` int(11) NOT NULL,
  `employee_id` varchar(50) NOT NULL,
  `document_type` varchar(100) NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `document_path` varchar(500) NOT NULL,
  `uploaded_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `department_name` (`department_name`),
  ADD UNIQUE KEY `department_code` (`department_code`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_id` (`employee_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_department` (`department`),
  ADD KEY `idx_employment_status` (`employment_status`);

--
-- Indexes for table `employee_documents`
--
ALTER TABLE `employee_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_employee_id` (`employee_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `employee_documents`
--
ALTER TABLE `employee_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `employee_documents`
--
ALTER TABLE `employee_documents`
  ADD CONSTRAINT `employee_documents_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
