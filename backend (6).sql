-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 08, 2025 at 06:51 AM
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
-- Database: `backend`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `migrate_department_to_college` ()   BEGIN
  -- students table
  IF (SELECT COUNT(*) FROM information_schema.COLUMNS 
      WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='students' AND COLUMN_NAME='department') = 1 THEN
    ALTER TABLE students CHANGE `department` `college` varchar(120) DEFAULT NULL;
  END IF;

  -- teachers table
  IF (SELECT COUNT(*) FROM information_schema.COLUMNS 
      WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='teachers' AND COLUMN_NAME='department') = 1 THEN
    ALTER TABLE teachers CHANGE `department` `college` varchar(120) DEFAULT NULL;
  END IF;

  -- schedules table
  IF (SELECT COUNT(*) FROM information_schema.COLUMNS 
      WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='schedules' AND COLUMN_NAME='department') = 1 THEN
    ALTER TABLE schedules CHANGE `department` `college` varchar(120) DEFAULT NULL;
  END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `__tmp_migrate_department_to_college_runner` ()   BEGIN
  DECLARE proc_exists INT DEFAULT 0;
  DECLARE cnt INT DEFAULT 0;

  SELECT COUNT(*) INTO proc_exists
    FROM information_schema.ROUTINES
    WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_NAME = 'migrate_department_to_college';

  IF proc_exists = 1 THEN
    CALL migrate_department_to_college();
  ELSE
    -- students
    SELECT COUNT(*) INTO cnt FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND COLUMN_NAME = 'department';
    IF cnt = 1 THEN
      ALTER TABLE `students` CHANGE `department` `college` VARCHAR(120) DEFAULT NULL;
    END IF;

    -- teachers
    SELECT COUNT(*) INTO cnt FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'teachers' AND COLUMN_NAME = 'department';
    IF cnt = 1 THEN
      ALTER TABLE `teachers` CHANGE `department` `college` VARCHAR(120) DEFAULT NULL;
    END IF;

    -- schedules
    SELECT COUNT(*) INTO cnt FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'schedules' AND COLUMN_NAME = 'department';
    IF cnt = 1 THEN
      ALTER TABLE `schedules` CHANGE `department` `college` VARCHAR(120) DEFAULT NULL;
    END IF;
  END IF;

  -- Add indexes if they don't exist
  SELECT COUNT(*) INTO cnt FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND INDEX_NAME = 'idx_students_college';
  IF cnt = 0 THEN
    ALTER TABLE `students` ADD INDEX `idx_students_college` (`college`);
  END IF;

  SELECT COUNT(*) INTO cnt FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'teachers' AND INDEX_NAME = 'idx_teachers_college';
  IF cnt = 0 THEN
    ALTER TABLE `teachers` ADD INDEX `idx_teachers_college` (`college`);
  END IF;

  SELECT COUNT(*) INTO cnt FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'schedules' AND INDEX_NAME = 'idx_schedules_college';
  IF cnt = 0 THEN
    ALTER TABLE `schedules` ADD INDEX `idx_schedules_college` (`college`);
  END IF;

END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `accounts`
--

CREATE TABLE `accounts` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(32) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','teacher','admin','superadmin') NOT NULL DEFAULT 'student',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `accounts`
--

INSERT INTO `accounts` (`id`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$10$DPxxdHrJaoEbfdwVCvZ6Qe1PWmsaNJViDXuDwRmcHscC70ot/KX9O', 'superadmin', '2025-11-07 01:15:51'),
(7, '222222222222', '$2y$10$Q2RvQJ7fp.ODhoky7NxfMexJZTAJA44zVZfG1rg2Msdn.2/PJAmBe', 'teacher', '2025-11-07 02:18:31'),
(10, '999999999999', '$2y$10$DJKCuRnJdTe7kisHvZkRGePBxFA8o4YOO29tZR0gYsCwigQP7DO6e', 'student', '2025-11-07 15:54:51'),
(11, '100000000000', '$2y$10$CsRrUTGDkN1sLAHmrW.iXOMUv2.sLNO76k7O.Ek2KZZK1FaAyh.m6', 'student', '2025-11-07 16:41:15'),
(19, '123456789999', '$2y$10$lTqYMhVeX1Qzm/b1CzSASeN2nEu4i0FKyBgiIIDGl1Marn4O3mWZe', 'teacher', '2025-11-08 04:55:30');

-- --------------------------------------------------------

--
-- Table structure for table `admin_actions`
--

CREATE TABLE `admin_actions` (
  `id` int(10) UNSIGNED NOT NULL,
  `admin_username` varchar(64) NOT NULL,
  `action` varchar(200) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_actions`
--

INSERT INTO `admin_actions` (`id`, `admin_username`, `action`, `details`, `created_at`) VALUES
(1, 'admin', 'Superadmin admin updated teacher id=3, new_username=222222222222', 'Superadmin admin updated teacher id=3, new_username=222222222222', '2025-11-07 02:19:45'),
(2, 'admin', 'Superadmin admin updated admin id=1, new_username=admin', 'Superadmin admin updated admin id=1, new_username=admin', '2025-11-07 15:44:41'),
(3, 'admin', 'Superadmin admin updated teacher id=3, new_username=222222222222', 'Superadmin admin updated teacher id=3, new_username=222222222222', '2025-11-07 15:45:23'),
(4, 'admin', 'Superadmin admin updated student id=1, new_username=1111111111111', 'Superadmin admin updated student id=1, new_username=1111111111111', '2025-11-07 15:52:15'),
(5, 'admin', 'Superadmin admin updated student id=1, new_username=111111111111', 'Superadmin admin updated student id=1, new_username=111111111111', '2025-11-07 15:52:25'),
(6, 'admin', 'Superadmin admin updated student id=1, new_username=111111111111', 'Superadmin admin updated student id=1, new_username=111111111111', '2025-11-07 15:53:17'),
(7, 'admin', 'Superadmin admin deleted student id=1, username=111111111111', 'Superadmin admin deleted student id=1, username=111111111111', '2025-11-07 16:18:07'),
(8, 'admin', 'Superadmin admin updated student id=3, new_username=999999999999', 'Superadmin admin updated student id=3, new_username=999999999999', '2025-11-07 16:19:34'),
(9, 'admin', 'Superadmin admin updated student id=3, new_username=999999999999', 'Superadmin admin updated student id=3, new_username=999999999999', '2025-11-07 16:19:50'),
(10, 'admin', 'Superadmin admin updated student id=2, new_username=333333333333', 'Superadmin admin updated student id=2, new_username=333333333333', '2025-11-07 16:21:39'),
(11, 'admin', 'Superadmin admin updated teacher id=1, new_username=admin', 'Superadmin admin updated teacher id=1, new_username=admin', '2025-11-07 16:21:55'),
(12, 'admin', 'Superadmin admin updated student id=2, new_username=333333333333', 'Superadmin admin updated student id=2, new_username=333333333333', '2025-11-07 16:30:27'),
(13, 'admin', 'Superadmin admin updated student id=2, new_username=333333333333', 'Superadmin admin updated student id=2, new_username=333333333333', '2025-11-07 16:35:25'),
(14, 'admin', 'Superadmin admin updated student id=2, new_username=333333333333', 'Superadmin admin updated student id=2, new_username=333333333333', '2025-11-07 16:35:38'),
(15, 'admin', 'Superadmin admin deleted student id=2, username=333333333333', 'Superadmin admin deleted student id=2, username=333333333333', '2025-11-07 17:16:21');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(10) UNSIGNED NOT NULL,
  `student_id` varchar(12) NOT NULL,
  `section` varchar(64) DEFAULT NULL,
  `status` varchar(16) NOT NULL,
  `scan_time` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `colleges`
--

CREATE TABLE `colleges` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `colleges`
--

INSERT INTO `colleges` (`id`, `name`, `created_at`) VALUES
(1, 'College of Computer Studies', '2025-11-07 08:21:04'),
(2, 'College of Human Environment and Food Studies', '2025-11-07 08:21:04'),
(3, 'College of Accounting and Business Education', '2025-11-07 08:21:04'),
(4, 'College of Engineering and Architecture', '2025-11-07 08:21:04'),
(5, 'College of Medical and Biological Sciences', '2025-11-07 08:21:04'),
(6, 'College of Music', '2025-11-07 08:21:04'),
(7, 'College of Nursing', '2025-11-07 08:21:04'),
(8, 'College of Art and Humanities', '2025-11-07 08:21:04'),
(9, 'College of Teacher Education', '2025-11-07 08:21:04'),
(10, 'College of Pharmacy and Chemistry', '2025-11-07 08:21:04');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `created_at`) VALUES
(1, 'Administration', '2025-11-07 01:15:51'),
(2, 'Information Technology', '2025-11-07 01:15:51'),
(3, 'Computer Science', '2025-11-07 01:15:51');

-- --------------------------------------------------------

--
-- Table structure for table `invitation_codes`
--

CREATE TABLE `invitation_codes` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(64) NOT NULL,
  `is_used` tinyint(1) NOT NULL DEFAULT 0,
  `used_by` varchar(12) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invitation_codes`
--

INSERT INTO `invitation_codes` (`id`, `code`, `is_used`, `used_by`, `created_at`, `expires_at`) VALUES
(1, 'MANUAL-TEACHER-2025-01', 0, NULL, '2025-11-07 01:39:49', '2025-12-07 09:39:49'),
(4, 'AA-2025-11', 1, '222222222222', '2025-11-07 02:17:45', '2025-12-07 03:17:45'),
(5, 'GOSURF50', 1, '555555555555', '2025-11-07 07:41:28', '2025-12-07 08:41:28'),
(6, 'a7cfbe49dbc6ba91', 1, '123456789999', '2025-11-07 17:17:29', '2025-12-07 18:17:29'),
(7, '36bc6496c35b9cf4', 0, NULL, '2025-11-08 04:37:17', '2025-12-08 05:37:17'),
(8, 'd506cbb086869cf4', 0, NULL, '2025-11-08 05:39:43', '2025-12-08 06:39:43');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(128) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rules`
--

CREATE TABLE `rules` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `content` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rules`
--

INSERT INTO `rules` (`id`, `name`, `content`, `updated_at`) VALUES
(1, 'grace_period', '15', '2025-11-07 01:15:51');

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `id` int(10) UNSIGNED NOT NULL,
  `course_name` varchar(200) NOT NULL,
  `section` varchar(64) NOT NULL,
  `instructor` varchar(200) DEFAULT NULL,
  `college` varchar(120) DEFAULT NULL,
  `day_of_week` varchar(20) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `announcement` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `schedules`
--

INSERT INTO `schedules` (`id`, `course_name`, `section`, `instructor`, `college`, `day_of_week`, `start_time`, `end_time`, `announcement`, `created_at`) VALUES
(1, 'PATH-FIT 2', 'BSIT2A', 'System Administrator', 'Information Technology', 'Tuesday', '11:01:00', '23:02:00', '', '2025-11-07 15:01:59'),
(2, 'PATH-FIT 1', 'BSIT2A', 'Monkey Luffy', 'Computer Science', 'Monday', '03:55:00', '02:55:00', '', '2025-11-07 17:56:05'),
(3, 'PATH-FIT 1', 'BSIT2A', 'Monkey Luffy', 'College of Accounting and Business Education', 'Wednesday', '11:09:00', '11:09:00', '', '2025-11-08 03:10:00'),
(4, 'PATH-FIT 1', 'BSCS1A', 'System Administrator', 'College of Computer Studies', 'Monday', '11:18:00', '11:19:00', '', '2025-11-08 03:18:24');

-- --------------------------------------------------------

--
-- Table structure for table `sections`
--

CREATE TABLE `sections` (
  `id` int(10) UNSIGNED NOT NULL,
  `college_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(64) NOT NULL,
  `year_level` varchar(32) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sections`
--

INSERT INTO `sections` (`id`, `college_id`, `name`, `year_level`, `created_at`) VALUES
(1, 1, 'BSIT1A', '1st Year', '2025-11-07 08:21:04'),
(2, 1, 'BSCS1A', '1st Year', '2025-11-07 08:21:04'),
(3, 1, 'BSIT2A', '2nd Year', '2025-11-07 08:21:04'),
(4, 1, 'BSCS2A', '2nd Year', '2025-11-07 08:21:04'),
(6, 2, 'BSHES1A', '1st Year', '2025-11-08 05:50:14'),
(7, 2, 'BSHES1B', '1st Year', '2025-11-08 05:50:14'),
(8, 2, 'BSHES1C', '1st Year', '2025-11-08 05:50:14'),
(9, 2, 'BSHES2A', '2nd Year', '2025-11-08 05:50:14'),
(10, 2, 'BSHES2B', '2nd Year', '2025-11-08 05:50:14'),
(11, 2, 'BSHES2C', '2nd Year', '2025-11-08 05:50:14'),
(12, 3, 'BSA1A', '1st Year', '2025-11-08 05:50:14'),
(13, 3, 'BSA1B', '1st Year', '2025-11-08 05:50:14'),
(14, 3, 'BSA1C', '1st Year', '2025-11-08 05:50:14'),
(15, 3, 'BSA2A', '2nd Year', '2025-11-08 05:50:14'),
(16, 3, 'BSA2B', '2nd Year', '2025-11-08 05:50:14'),
(17, 3, 'BSA2C', '2nd Year', '2025-11-08 05:50:14'),
(18, 4, 'BSE1A', '1st Year', '2025-11-08 05:50:14'),
(19, 4, 'BSE1B', '1st Year', '2025-11-08 05:50:14'),
(20, 4, 'BSE1C', '1st Year', '2025-11-08 05:50:14'),
(21, 4, 'BSE2A', '2nd Year', '2025-11-08 05:50:14'),
(22, 4, 'BSE2B', '2nd Year', '2025-11-08 05:50:14'),
(23, 4, 'BSE2C', '2nd Year', '2025-11-08 05:50:14'),
(24, 5, 'BSMS1A', '1st Year', '2025-11-08 05:50:14'),
(25, 5, 'BSMS1B', '1st Year', '2025-11-08 05:50:14'),
(26, 5, 'BSMS1C', '1st Year', '2025-11-08 05:50:14'),
(27, 5, 'BSMS2A', '2nd Year', '2025-11-08 05:50:14'),
(28, 5, 'BSMS2B', '2nd Year', '2025-11-08 05:50:14'),
(29, 5, 'BSMS2C', '2nd Year', '2025-11-08 05:50:14'),
(30, 6, 'BM1A', '1st Year', '2025-11-08 05:50:14'),
(31, 6, 'BM1B', '1st Year', '2025-11-08 05:50:14'),
(32, 6, 'BM1C', '1st Year', '2025-11-08 05:50:14'),
(33, 6, 'BM2A', '2nd Year', '2025-11-08 05:50:14'),
(34, 6, 'BM2B', '2nd Year', '2025-11-08 05:50:14'),
(35, 6, 'BM2C', '2nd Year', '2025-11-08 05:50:14'),
(36, 7, 'BSN1A', '1st Year', '2025-11-08 05:50:14'),
(37, 7, 'BSN1B', '1st Year', '2025-11-08 05:50:14'),
(38, 7, 'BSN1C', '1st Year', '2025-11-08 05:50:14'),
(39, 7, 'BSN2A', '2nd Year', '2025-11-08 05:50:14'),
(40, 7, 'BSN2B', '2nd Year', '2025-11-08 05:50:14'),
(41, 7, 'BSN2C', '2nd Year', '2025-11-08 05:50:14'),
(42, 8, 'BA1A', '1st Year', '2025-11-08 05:50:14'),
(43, 8, 'BA1B', '1st Year', '2025-11-08 05:50:14'),
(44, 8, 'BA1C', '1st Year', '2025-11-08 05:50:14'),
(45, 8, 'BA2A', '2nd Year', '2025-11-08 05:50:14'),
(46, 8, 'BA2B', '2nd Year', '2025-11-08 05:50:14'),
(47, 8, 'BA2C', '2nd Year', '2025-11-08 05:50:14'),
(48, 9, 'BSEd1A', '1st Year', '2025-11-08 05:50:14'),
(49, 9, 'BSEd1B', '1st Year', '2025-11-08 05:50:14'),
(50, 9, 'BSEd1C', '1st Year', '2025-11-08 05:50:14'),
(51, 9, 'BSEd2A', '2nd Year', '2025-11-08 05:50:14'),
(52, 9, 'BSEd2B', '2nd Year', '2025-11-08 05:50:14'),
(53, 9, 'BSEd2C', '2nd Year', '2025-11-08 05:50:14'),
(54, 10, 'BSP1A', '1st Year', '2025-11-08 05:50:14'),
(55, 10, 'BSP1B', '1st Year', '2025-11-08 05:50:14'),
(56, 10, 'BSP1C', '1st Year', '2025-11-08 05:50:14'),
(57, 10, 'BSP2A', '2nd Year', '2025-11-08 05:50:14'),
(58, 10, 'BSP2B', '2nd Year', '2025-11-08 05:50:14'),
(59, 10, 'BSP2C', '2nd Year', '2025-11-08 05:50:14');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(10) UNSIGNED NOT NULL,
  `student_id` varchar(12) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `gender` varchar(16) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `college` varchar(120) DEFAULT NULL,
  `year_level` varchar(50) DEFAULT NULL,
  `section` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `student_id`, `first_name`, `last_name`, `gender`, `email`, `college`, `year_level`, `section`, `created_at`) VALUES
(3, '999999999999', 'Student8', 'Student8', 'Male', 'porschool@gmail.com', 'College of Computer Studies', '2nd Year', 'BSIT2A', '2025-11-07 15:54:51'),
(4, '100000000000', 'Naruto', 'Dela Cruz', '', 'poool@gmail.com', 'College of Computer Studies', '2nd Year', 'BSIT2A', '2025-11-07 16:41:15');

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `id` int(10) UNSIGNED NOT NULL,
  `teacher_id` varchar(12) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `gender` varchar(16) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `college` varchar(120) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`id`, `teacher_id`, `first_name`, `last_name`, `gender`, `email`, `college`, `created_at`) VALUES
(1, 'admin', 'System', 'Administrator', 'Male', 'admin@example.com', 'Administrator', '2025-11-07 02:01:19'),
(3, '222222222222', 'Monkey', 'Luffy', 'Male', 'pancitcantonn9@gmail.com', '', '2025-11-07 02:18:31'),
(5, '123456789999', 'Beplop', 'Cornbep', 'Male', 'Hatdog@gmail.com', NULL, '2025-11-08 04:55:30');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_accounts_username` (`username`),
  ADD KEY `idx_accounts_role` (`role`);

--
-- Indexes for table `admin_actions`
--
ALTER TABLE `admin_actions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_admin_actions_admin` (`admin_username`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_attendance_student_date` (`student_id`,`scan_time`),
  ADD KEY `idx_attendance_section_scan` (`section`,`scan_time`),
  ADD KEY `idx_attendance_scan_time` (`scan_time`);

--
-- Indexes for table `colleges`
--
ALTER TABLE `colleges`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_colleges_name` (`name`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_departments_name` (`name`);

--
-- Indexes for table `invitation_codes`
--
ALTER TABLE `invitation_codes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_invitation_codes_code` (`code`),
  ADD KEY `idx_invitation_codes_is_used` (`is_used`),
  ADD KEY `idx_invitation_codes_expires_at` (`expires_at`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_password_resets_token` (`token`),
  ADD KEY `idx_password_resets_email` (`email`),
  ADD KEY `idx_password_resets_expires_at` (`expires_at`);

--
-- Indexes for table `rules`
--
ALTER TABLE `rules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rules_name` (`name`);

--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_schedules_section` (`section`),
  ADD KEY `idx_schedules_day` (`day_of_week`),
  ADD KEY `idx_schedules_instructor` (`instructor`),
  ADD KEY `idx_schedules_college` (`college`);

--
-- Indexes for table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sections_college_name` (`college_id`,`name`),
  ADD KEY `idx_sections_college` (`college_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_students_student_id` (`student_id`),
  ADD UNIQUE KEY `uq_students_email` (`email`),
  ADD KEY `idx_students_department` (`college`),
  ADD KEY `idx_students_section` (`section`),
  ADD KEY `idx_students_college` (`college`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_teachers_teacher_id` (`teacher_id`),
  ADD UNIQUE KEY `uq_teachers_email` (`email`),
  ADD KEY `idx_teachers_department` (`college`),
  ADD KEY `idx_teachers_college` (`college`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `admin_actions`
--
ALTER TABLE `admin_actions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `colleges`
--
ALTER TABLE `colleges`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `invitation_codes`
--
ALTER TABLE `invitation_codes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `rules`
--
ALTER TABLE `rules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `sections`
--
ALTER TABLE `sections`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `sections`
--
ALTER TABLE `sections`
  ADD CONSTRAINT `fk_sections_college` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
