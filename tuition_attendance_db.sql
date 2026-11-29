-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2026 at 12:07 PM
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
-- Database: `tuition_attendance_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_calendar_overrides`
--

CREATE TABLE `academic_calendar_overrides` (
  `override_id` varchar(12) NOT NULL,
  `date` date NOT NULL,
  `day_type` varchar(60) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_tuition_day` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `academic_calendar_overrides`
--

INSERT INTO `academic_calendar_overrides` (`override_id`, `date`, `day_type`, `description`, `is_tuition_day`) VALUES
('HOL001', '2027-02-05', 'Public Holiday', 'chinese new year', 0),
('HOL002', '2026-12-25', 'Public Holiday', 'Christmas Day', 0),
('HOL003', '2026-12-31', 'Centre Closure', 'Year-end centre closure', 0);

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` varchar(12) NOT NULL,
  `admin_name` varchar(120) NOT NULL,
  `admin_email` varchar(180) DEFAULT NULL,
  `admin_phone_number` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `admin_name`, `admin_email`, `admin_phone_number`) VALUES
('ADM001', 'Ahmad Hakim', 'ahmad.hakim.adm001@gmail.com', '010-000-1001'),
('ADM002', 'Tan Wei Ming', 'tan.weiming.adm002@yahoo.com', '011-0000-1002'),
('ADM003', 'Nur Aisyah', 'nur.aisyah.adm003@outlook.com', '012-000-1003'),
('ADM004', 'Lim Jia Hui', 'lim.jiahui.adm004@gmail.com', '013-000-1004'),
('ADM005', 'Muhammad Danish', 'danish.adm005@yahoo.com', '014-000-1005'),
('ADM006', 'Lee Xin Yi', 'lee.xinyi.adm006@outlook.com', '016-000-1006'),
('ADM007', 'Siti Nurul', 'siti.nurul.adm007@gmail.com', '017-000-1007'),
('ADM008', 'Wong Jun Hao', 'wong.junhao.adm008@yahoo.com', '018-000-1008'),
('ADM009', 'Chong Mei Ling', 'chong.meiling.adm009@outlook.com', '019-000-1009');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `announcement_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `body` text NOT NULL,
  `audience` enum('all','staff','student') DEFAULT 'all',
  `class_id` varchar(12) DEFAULT NULL,
  `created_by_admin_id` varchar(12) DEFAULT NULL,
  `created_by_staff_id` varchar(12) DEFAULT NULL,
  `published_at` datetime DEFAULT current_timestamp(),
  `expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`announcement_id`, `title`, `body`, `audience`, `class_id`, `created_by_admin_id`, `created_by_staff_id`, `published_at`, `expires_at`) VALUES
(1, 'Welcome to EDUVEX Academy', 'Welcome to the new semester. Please check your timetable.', 'all', NULL, 'ADM001', NULL, '2026-11-20 09:00:00', NULL),
(2, 'Class Schedule Reminder', 'Year 1 A: Monday class starts at 8:00 AM in room DKABA.', 'student', 'CLS001', NULL, 'STF001', '2026-11-21 10:00:00', NULL),
(3, 'Staff Meeting', 'All staff meeting this Friday at 3:00 PM.', 'staff', NULL, 'ADM001', NULL, '2026-11-22 08:30:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `announcement_reads`
--

CREATE TABLE `announcement_reads` (
  `announcement_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `announcement_reads`
--

INSERT INTO `announcement_reads` (`announcement_id`, `user_id`, `read_at`) VALUES
(1, 1, '2026-11-26 13:50:00'),
(1, 2, '2026-11-26 13:50:00'),
(1, 3, '2026-11-26 13:50:00');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `attendance_id` int(11) NOT NULL,
  `student_id` varchar(12) NOT NULL,
  `class_id` varchar(12) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Present',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`attendance_id`, `student_id`, `class_id`, `attendance_date`, `status`, `created_at`) VALUES
(1, 'STU001', 'CLS001', '2026-11-23', 'Present', '2026-11-26 13:50:00'),
(2, 'STU002', 'CLS001', '2026-11-23', 'Late', '2026-11-26 13:50:00'),
(3, 'STU003', 'CLS001', '2026-11-23', 'Excused', '2026-11-26 13:50:00');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_attempts`
--

CREATE TABLE `attendance_attempts` (
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `student_id` varchar(12) NOT NULL,
  `session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `attendance_method` enum('code') NOT NULL DEFAULT 'code',
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_attempts`
--

INSERT INTO `attendance_attempts` (`attempt_id`, `student_id`, `session_id`, `attendance_method`, `attempted_at`) VALUES
(1, 'STU001', 1, 'code', '2026-11-26 13:50:00'),
(2, 'STU002', 1, 'code', '2026-11-26 13:50:00'),
(3, 'STU003', 1, 'code', '2026-11-26 13:50:00'),
(4, 'STU001', 5, 'code', '2026-11-28 10:55:44'),
(5, 'STU001', 6, 'code', '2026-11-28 15:31:23'),
(6, 'STU001', 6, 'code', '2026-11-28 15:31:35'),
(7, 'STU001', 6, 'code', '2026-11-28 15:33:46'),
(8, 'STU001', 6, 'code', '2026-11-28 15:34:53'),
(9, 'STU001', NULL, 'code', '2026-11-28 16:59:38'),
(10, 'STU001', NULL, 'code', '2026-11-28 17:01:49'),
(11, 'STU001', 8, 'code', '2026-11-28 17:01:56');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_audit_log`
--

CREATE TABLE `attendance_audit_log` (
  `log_id` bigint(20) UNSIGNED NOT NULL,
  `action` enum('mark','update','delete','override','qr_sync') NOT NULL,
  `attendance_id` varchar(12) DEFAULT NULL,
  `student_id` varchar(12) NOT NULL,
  `class_id` varchar(12) NOT NULL,
  `date` date NOT NULL,
  `old_status` varchar(20) DEFAULT NULL,
  `new_status` varchar(20) DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `acted_by_user_id` bigint(20) UNSIGNED NOT NULL,
  `acted_by_role` varchar(20) NOT NULL,
  `acted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_audit_log`
--

INSERT INTO `attendance_audit_log` (`log_id`, `action`, `attendance_id`, `student_id`, `class_id`, `date`, `old_status`, `new_status`, `reason`, `acted_by_user_id`, `acted_by_role`, `acted_at`) VALUES
(1, 'mark', 'ATT001', 'STU001', 'CLS001', '2026-11-23', NULL, 'Present', 'Marked present', 2, 'staff', '2026-11-26 13:50:00'),
(2, 'update', 'ATT002', 'STU002', 'CLS001', '2026-11-23', 'Absent', 'Late', 'Student arrived late', 2, 'staff', '2026-11-26 13:50:00'),
(3, 'override', 'ATT003', 'STU003', 'CLS001', '2026-11-23', 'Absent', 'Excused', 'Approved medical leave', 1, 'admin', '2026-11-26 13:50:00'),
(4, 'delete', 'ATT001', 'STU001', 'CLS001', '2026-11-23', 'Present', NULL, NULL, 1, 'admin', '2026-11-28 09:28:12'),
(5, 'mark', 'ATT2BB1B3D91', 'STU007', 'CLS011', '2026-11-28', NULL, 'Present', NULL, 2, 'staff', '2026-11-28 10:56:27'),
(6, 'mark', 'ATT5187D66C1', 'STU005', 'CLS011', '2026-11-28', NULL, 'Present', NULL, 2, 'staff', '2026-11-28 10:56:27'),
(7, 'mark', 'ATTDB36732E7', 'STU004', 'CLS011', '2026-11-28', NULL, 'Present', NULL, 2, 'staff', '2026-11-28 10:56:27'),
(8, 'mark', 'ATT92A315FE1', 'STU001', 'CLS011', '2026-11-28', NULL, 'Present', NULL, 2, 'staff', '2026-11-28 10:56:27');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_lessons`
--

CREATE TABLE `attendance_lessons` (
  `lesson_id` bigint(20) UNSIGNED NOT NULL,
  `schedule_id` varchar(12) NOT NULL,
  `class_id` varchar(12) NOT NULL,
  `teacher_id` varchar(12) NOT NULL,
  `lesson_date` date NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `topic` varchar(200) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_lessons`
--

INSERT INTO `attendance_lessons` (`lesson_id`, `schedule_id`, `class_id`, `teacher_id`, `lesson_date`, `starts_at`, `ends_at`, `topic`, `created_at`) VALUES
(1, 'SCH001', 'CLS001', 'STF001', '2026-11-23', '2026-11-23 08:00:00', '2026-11-23 10:00:00', 'Introduction to IT', '2026-11-26 13:50:00'),
(2, 'SCH002', 'CLS002', 'STF002', '2026-11-24', '2026-11-24 10:00:00', '2026-11-24 12:00:00', 'HTML Basics', '2026-11-26 13:50:00'),
(3, 'SCH003', 'CLS003', 'STF003', '2026-11-25', '2026-11-25 09:00:00', '2026-11-25 11:00:00', 'Database Keys', '2026-11-26 13:50:00'),
(4, 'SCH011', 'CLS011', 'STF001', '2026-11-28', '2026-11-28 19:00:00', '2026-11-28 21:00:00', 'Regular Class Session', '2026-11-28 10:11:57'),
(5, 'SCH012', 'CLS011', 'STAFF001', '2026-11-28', '2026-11-28 19:30:00', '2026-11-28 21:00:00', 'Regular Class Session', '2026-11-28 10:50:45'),
(6, 'SCH013', 'CLS011', 'STAFF001', '2026-11-28', '2026-11-28 22:00:00', '2026-11-28 23:45:00', 'Regular Class Session', '2026-11-28 15:23:39'),
(7, 'SCH015', 'CLS011', 'STAFF001', '2026-11-28', '2026-11-28 22:00:00', '2026-11-28 23:45:00', 'Regular Class Session', '2026-11-28 15:40:30'),
(8, 'SCH016', 'CLS010', 'STAFF001', '2026-11-29', '2026-11-29 00:45:00', '2026-11-29 02:45:00', 'Regular Class Session', '2026-11-28 16:54:28');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_records`
--

CREATE TABLE `attendance_records` (
  `attendance_id` varchar(12) NOT NULL,
  `student_id` varchar(12) NOT NULL,
  `class_id` varchar(12) NOT NULL,
  `date` date NOT NULL,
  `status` enum('Present','Absent','Late','Excused') NOT NULL,
  `schedule_id` varchar(12) DEFAULT NULL,
  `marked_by_staff_id` varchar(12) DEFAULT NULL,
  `marked_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_records`
--

INSERT INTO `attendance_records` (`attendance_id`, `student_id`, `class_id`, `date`, `status`, `schedule_id`, `marked_by_staff_id`, `marked_at`) VALUES
('ATT002', 'STU002', 'CLS001', '2026-11-23', 'Late', 'SCH001', 'STF001', '2026-11-26 13:50:00'),
('ATT003', 'STU003', 'CLS001', '2026-11-23', 'Excused', 'SCH001', 'STF001', '2026-11-26 13:50:00'),
('ATT1C4B97810', 'STU005', 'CLS010', '2026-11-29', 'Absent', 'SCH016', 'STAFF001', '2026-11-28 16:56:46'),
('ATT820FAEA3F', 'STU001', 'CLS010', '2026-11-29', 'Present', 'SCH016', 'STAFF001', '2026-11-28 17:01:56'),
('ATT8FBA79123', 'STU007', 'CLS011', '2026-11-28', 'Absent', 'SCH013', 'STAFF001', '2026-11-28 15:30:31'),
('ATT9418825A5', 'STU005', 'CLS011', '2026-11-28', 'Absent', 'SCH013', 'STAFF001', '2026-11-28 15:30:31'),
('ATTA0301148D', 'STU001', 'CLS011', '2026-11-28', 'Present', 'SCH013', 'STAFF001', '2026-11-28 15:34:53'),
('ATTBCF25E36B', 'STU007', 'CLS010', '2026-11-29', 'Absent', 'SCH016', 'STAFF001', '2026-11-28 16:56:46'),
('ATTD8070EA9F', 'STU004', 'CLS011', '2026-11-28', 'Absent', 'SCH013', 'STAFF001', '2026-11-28 15:30:31'),
('ATTEE16C9D61', 'STU006', 'CLS010', '2026-11-29', 'Absent', 'SCH016', 'STAFF001', '2026-11-28 16:56:46');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_sessions`
--

CREATE TABLE `attendance_sessions` (
  `session_id` bigint(20) UNSIGNED NOT NULL,
  `lesson_id` bigint(20) UNSIGNED NOT NULL,
  `attendance_code` char(6) NOT NULL,
  `status` enum('draft','open','closed') NOT NULL DEFAULT 'draft',
  `generated_by_staff_id` varchar(12) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `opened_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_sessions`
--

INSERT INTO `attendance_sessions` (`session_id`, `lesson_id`, `attendance_code`, `status`, `generated_by_staff_id`, `created_at`, `opened_at`, `closed_at`) VALUES
(1, 1, 'A1B2C3', 'closed', 'STF001', '2026-11-26 13:50:00', '2026-11-23 08:00:00', '2026-11-23 08:30:00'),
(2, 2, 'D4E5F6', 'closed', 'STF002', '2026-11-26 13:50:00', '2026-11-24 10:00:00', '2026-11-24 10:30:00'),
(3, 3, 'G7H8J9', 'closed', 'STF003', '2026-11-26 13:50:00', '2026-11-25 09:00:00', '2026-11-25 09:30:00'),
(4, 4, '133512', 'open', 'STF001', '2026-11-28 10:12:09', '2026-11-28 18:12:19', NULL),
(5, 5, '995072', 'open', 'STAFF001', '2026-11-28 10:50:46', '2026-11-28 18:52:11', NULL),
(6, 6, '245622', 'closed', 'STAFF001', '2026-11-28 15:23:47', '2026-11-28 23:30:32', '2026-11-28 23:37:23'),
(7, 7, '403302', 'open', 'STAFF001', '2026-11-28 15:40:31', '2026-11-28 23:40:32', NULL),
(8, 8, '591129', 'open', 'STAFF001', '2026-11-28 16:54:29', '2026-11-29 01:01:20', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `attendance_submissions`
--

CREATE TABLE `attendance_submissions` (
  `submission_id` bigint(20) UNSIGNED NOT NULL,
  `session_id` bigint(20) UNSIGNED NOT NULL,
  `student_id` varchar(12) NOT NULL,
  `attendance_status` enum('Present','Late') NOT NULL DEFAULT 'Present',
  `attendance_method` enum('code') NOT NULL DEFAULT 'code',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_submissions`
--

INSERT INTO `attendance_submissions` (`submission_id`, `session_id`, `student_id`, `attendance_status`, `attendance_method`, `submitted_at`) VALUES
(1, 1, 'STU001', 'Present', 'code', '2026-11-26 13:50:00'),
(2, 1, 'STU002', 'Late', 'code', '2026-11-26 13:50:00'),
(3, 1, 'STU003', 'Present', 'code', '2026-11-26 13:50:00'),
(4, 5, 'STU001', 'Present', 'code', '2026-11-28 10:55:44'),
(5, 6, 'STU001', 'Present', 'code', '2026-11-28 15:31:23'),
(9, 8, 'STU001', 'Present', 'code', '2026-11-28 17:01:56');

-- --------------------------------------------------------

--
-- Table structure for table `calendar_overrides`
--

CREATE TABLE `calendar_overrides` (
  `override_id` int(10) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `day_type` varchar(50) NOT NULL DEFAULT 'Public Holiday',
  `description` varchar(255) NOT NULL,
  `is_tuition_day` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `class_id` varchar(12) NOT NULL,
  `grade_level` varchar(60) DEFAULT NULL,
  `section` varchar(30) DEFAULT NULL,
  `academic_year` smallint(6) DEFAULT NULL,
  `class_teacher_id` varchar(12) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`class_id`, `grade_level`, `section`, `academic_year`, `class_teacher_id`) VALUES
('CLS001', 'Year 1', 'A', 2026, 'STF001'),
('CLS002', 'Year 1', 'B', 2026, 'STF002'),
('CLS003', 'Year 1', 'C', 2026, 'STF003'),
('CLS004', 'Year 2', 'A', 2026, 'STF004'),
('CLS005', 'Year 2', 'B', 2026, 'STF005'),
('CLS006', 'Year 2', 'C', 2026, 'STF006'),
('CLS007', 'Year 3', 'A', 2026, 'STF007'),
('CLS008', 'Year 3', 'B', 2026, 'STF008'),
('CLS009', 'Year 3', 'C', 2026, 'STF009'),
('CLS010', 'Year 3', 'D', 2026, 'STAFF001'),
('CLS011', 'Year 3', 'E', 2026, 'STF006');

-- --------------------------------------------------------

--
-- Table structure for table `leave_applications`
--

CREATE TABLE `leave_applications` (
  `leave_id` varchar(12) NOT NULL,
  `applicant_id` varchar(12) NOT NULL,
  `applicant_type` enum('Student','Staff') NOT NULL,
  `leave_type` varchar(80) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `approved_by_id` varchar(12) DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_applications`
--

INSERT INTO `leave_applications` (`leave_id`, `applicant_id`, `applicant_type`, `leave_type`, `start_date`, `end_date`, `reason`, `status`, `approved_by_id`, `attachment_path`, `created_at`) VALUES
('LEA001', 'STU003', 'Student', 'Medical Leave', '2026-11-23', '2026-11-23', 'Fever', 'Approved', 'STF001', 'uploads/leave/mc_stu003.pdf', '2026-11-26 13:50:00'),
('LEA002', 'STU004', 'Student', 'Medical Leave', '2026-12-01', '2026-12-02', 'Dental appointment', 'Approved', 'ADM001', 'uploads/leave/mc_stu004.pdf', '2026-11-26 13:50:00'),
('LEA003', 'STU005', 'Student', 'Personal Leave', '2026-11-30', '2026-11-30', 'Family event', 'Rejected', 'ADM001', NULL, '2026-11-26 13:50:00'),
('LV46CFF39733', 'STAFF001', 'Staff', 'Sick Leave', '2026-11-29', '2026-11-29', 'dfwddddddddddd', 'Pending', NULL, 'uploads/medical_certificates/mc_LV46CFF39733_a8122bd60c999a29.pdf', '2026-11-29 02:39:18'),
('LVF402C6D2D9', 'STU001', 'Student', 'Sick Leave', '2026-11-29', '2026-11-29', 'reeeeeeeeeeee', 'Approved', 'ADM001', 'uploads/medical_certificates/mc_LVF402C6D2D9_51376da9c56a0e94.pdf', '2026-11-29 02:26:28');

-- --------------------------------------------------------

--
-- Table structure for table `leave_application_log`
--

CREATE TABLE `leave_application_log` (
  `log_id` bigint(20) UNSIGNED NOT NULL,
  `leave_id` varchar(12) NOT NULL,
  `action` enum('submit','update','cancel','mc_upload','approve','reject','pre_approve','attendance_sync') NOT NULL,
  `applicant_id` varchar(12) NOT NULL,
  `applicant_type` enum('Student','Staff') NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `acted_by_user_id` bigint(20) UNSIGNED NOT NULL,
  `acted_by_role` varchar(20) NOT NULL,
  `acted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_application_log`
--

INSERT INTO `leave_application_log` (`log_id`, `leave_id`, `action`, `applicant_id`, `applicant_type`, `start_date`, `end_date`, `note`, `acted_by_user_id`, `acted_by_role`, `acted_at`) VALUES
(1, 'LEA001', 'submit', 'STU003', 'Student', '2026-11-23', '2026-11-23', 'Leave submitted with MC', 3, 'student', '2026-11-26 13:50:00'),
(2, 'LEA001', 'approve', 'STU003', 'Student', '2026-11-23', '2026-11-23', 'MC verified', 2, 'staff', '2026-11-26 13:50:00'),
(3, 'LEA003', 'reject', 'STU005', 'Student', '2026-11-30', '2026-11-30', 'No supporting document', 1, 'admin', '2026-11-26 13:50:00'),
(4, 'LVF402C6D2D9', 'submit', 'STU001', 'Student', '2026-11-29', '2026-11-29', NULL, 3, 'student', '2026-11-29 02:26:28'),
(5, 'LVF402C6D2D9', 'mc_upload', 'STU001', 'Student', '2026-11-29', '2026-11-29', NULL, 3, 'student', '2026-11-29 02:26:28'),
(6, 'LVF402C6D2D9', 'approve', 'STU001', 'Student', '2026-11-29', '2026-11-29', NULL, 1, 'admin', '2026-11-29 02:26:44'),
(7, 'LEA002', 'approve', 'STU004', 'Student', '2026-12-01', '2026-12-02', NULL, 1, 'admin', '2026-11-29 02:26:59'),
(8, 'LV46CFF39733', 'submit', 'STAFF001', 'Staff', '2026-11-29', '2026-11-29', NULL, 2, 'staff', '2026-11-29 02:39:18'),
(9, 'LV46CFF39733', 'mc_upload', 'STAFF001', 'Staff', '2026-11-29', '2026-11-29', NULL, 2, 'staff', '2026-11-29 02:39:18');

-- --------------------------------------------------------

--
-- Table structure for table `material_attachments`
--

CREATE TABLE `material_attachments` (
  `attachment_id` varchar(16) NOT NULL,
  `material_id` varchar(12) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_type` varchar(30) DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `material_attachments`
--

INSERT INTO `material_attachments` (`attachment_id`, `material_id`, `file_name`, `file_type`, `file_path`, `uploaded_at`) VALUES
('', '0', 'NE_Final_Notes (1).pdf', 'PDF', 'uploads/materials/mat_6b0bb81f279014.10171590.pdf', '2026-11-29 05:29:03'),
('AT05314C93B7', 'MTEFB34D1495', 'NE_Final_Notes.pdf', 'PDF', 'uploads/materials/mat_6b0c03e76fbfa3.53801422.pdf', '2026-11-29 10:52:23');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_reset_tokens`
--

INSERT INTO `password_reset_tokens` (`id`, `user_id`, `token_hash`, `expires_at`, `used_at`) VALUES
(1, 1, 'ed436d48bb6b6b14cdcf99c32eae5c39ca76227960daa5c1f787027b7827bd9b', '2026-12-31 23:59:59', NULL),
(2, 2, 'e5be2aabdeedf8fca8de7439cf144adefc4393d4df4a5a0d7feb45eae4d4aefe', '2026-12-31 23:59:59', NULL),
(3, 3, '9222c49631d599ca07bfd79166b0635664395694904ce1627f2c6ed647b61041', '2026-11-20 23:59:59', '2026-11-20 10:30:00'),
(4, 4, '3aa32165ab8265b0aedf03c22e5fcfc3461e730ddb68bc16cef4a701607b637b', '2026-11-26 23:49:20', NULL),
(5, 4, 'd91204d7b062a418d407f31ddf2a3899a09a07656e8228f45263d0667bd9b9aa', '2026-11-26 23:49:26', NULL),
(6, 4, 'd51d1745a0e8a548315e00d822a18537b8b10cc451a35b604c97bd5cb838867c', '2026-11-26 23:50:25', NULL),
(7, 4, '4d805c6952e22397b0ba9f5c0af48b8f98a4a6984072184bf639a268ecae7744', '2026-11-26 23:51:42', NULL),
(8, 4, '3aaba149752eb33954973f6122a9aaa11b2d8cf362bcbe16fdb8e5ab478c91df', '2026-11-26 23:52:50', NULL),
(9, 4, 'f7dfaa95c4cfe0f5d9a69eb34f04ecac7cea29df44440881db331c844deb2451', '2026-11-26 23:55:43', NULL),
(10, 4, '5ca122cbf680f5fd98484545abc1c15909daf68489f1eac8c9631f559831acaf', '2026-11-26 23:59:59', NULL),
(11, 4, '7531916bff8626ad65bcc5831ed765606306006e43b1e8f790e64cb284237704', '2026-11-27 00:01:06', NULL),
(12, 4, 'c6aa5c86e80efd080500318fcea0b20d6bdedc3a1d57afa1f5496ef09c8c08dd', '2026-11-27 00:01:12', NULL),
(13, 4, '40b83cbb13462f893858f0266a58d8b54365841fd1a0e04c06ae6b09d522a7d0', '2026-11-27 00:01:23', NULL),
(14, 4, '53c9bab8aa919f1c957c78921d503d989487f9d3963404b9dd06b7e624ef8c5f', '2026-11-27 00:04:03', NULL),
(15, 4, 'bb8a23a7c3f887813be7fcdd774086b175b6dd9b11fd7bba4a4943899d58e831', '2026-11-27 00:05:11', NULL),
(16, 4, '283342', '2026-11-26 23:22:47', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `staff_id` varchar(12) NOT NULL,
  `staff_name` varchar(120) NOT NULL,
  `staff_email` varchar(180) DEFAULT NULL,
  `staff_phone_number` varchar(30) DEFAULT NULL,
  `staff_role` varchar(60) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`staff_id`, `staff_name`, `staff_email`, `staff_phone_number`, `staff_role`) VALUES
('STAFF001', 'Hongz', 'staff123@eduvex.test', '012-000-2001', 'Tutor'),
('STF001', 'Ahmad Faizs', 'ahmad.faiz.staff001@gmail.com', '012-000-2001', 'Lecturer'),
('STF002', 'Tan Wei Jian', 'tan.weijian.staff002@yahoo.com', '011-0000-2002', 'Tutor'),
('STF003', 'Nur Amirah', 'nur.amirah.staff003@outlook.com', '013-000-2003', 'Lecturer'),
('STF004', 'Lim Kok Leong', 'lim.kokleong.staff004@gmail.com', '016-000-2004', 'Supervisor'),
('STF005', 'Siti Hajar', 'siti.hajar.staff005@yahoo.com', '017-000-2005', 'Tutor'),
('STF006', 'Wong Jia Wen', 'wong.jiawen.staff006@outlook.com', '018-000-2006', 'Lecturer'),
('STF007', 'Muhammad Hafiz', 'muhammad.hafiz.staff007@gmail.com', '019-000-2007', 'Tutor'),
('STF008', 'Lee Mei Xin', 'lee.meixin.staff008@yahoo.com', '014-000-2008', 'Supervisor'),
('STF009', 'Farah Izzati', 'farah.izzati.staff009@outlook.com', '012-000-2009', 'Lecturer');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` varchar(12) NOT NULL,
  `student_name` varchar(120) NOT NULL,
  `student_email` varchar(180) DEFAULT NULL,
  `student_phone_number` varchar(30) DEFAULT NULL,
  `student_class` varchar(12) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `student_name`, `student_email`, `student_phone_number`, `student_class`) VALUES
('STU001', 'Wong Jun Jie', 'wong.junjie.stu001@gmail.com', '012-000-3003', 'CLS001'),
('STU002', 'Tan Jia Hao', 'tan.jiahao.stu002@yahoo.com', '011-0000-3002', NULL),
('STU003', 'Nur Aina', 'nur.aina.stu003@outlook.com', '013-000-3003', 'CLS001'),
('STU004', 'Lim Wei Sheng', 'lim.weisheng.stu004@gmail.com', '016-000-3004', 'CLS002'),
('STU005', 'Lee Xin Rou', 'lee.xinrou.stu005@yahoo.com', '017-000-3005', 'CLS002'),
('STU006', 'Muhammad Amir', 'muhammad.amir.stu006@outlook.com', '018-000-3006', 'CLS002'),
('STU007', 'Chong Jia Yi', 'chong.jiayi.stu007@gmail.com', '019-000-3007', 'CLS003'),
('STU008', 'Siti Aisyah', 'siti.aisyah.stu008@yahoo.com', '014-000-3008', 'CLS003');

-- --------------------------------------------------------

--
-- Table structure for table `student_enrolments`
--

CREATE TABLE `student_enrolments` (
  `enrolment_id` bigint(20) UNSIGNED NOT NULL,
  `student_id` varchar(12) NOT NULL,
  `class_id` varchar(12) NOT NULL,
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_enrolments`
--

INSERT INTO `student_enrolments` (`enrolment_id`, `student_id`, `class_id`, `enrolled_at`) VALUES
(1, 'STU001', 'CLS001', '2026-11-26 13:50:00'),
(3, 'STU004', 'CLS002', '2026-11-26 13:50:00'),
(5, 'toby007', 'CLS008', '2026-11-27 15:50:41'),
(6, 'STU007', 'CLS011', '2026-11-28 10:10:45'),
(7, 'STU005', 'CLS011', '2026-11-28 10:10:45'),
(8, 'STU004', 'CLS011', '2026-11-28 10:10:45'),
(9, 'STU001', 'CLS011', '2026-11-28 10:55:14'),
(10, 'STU007', 'CLS010', '2026-11-28 16:11:53'),
(11, 'STU001', 'CLS010', '2026-11-28 16:11:58'),
(12, 'STU005', 'CLS010', '2026-11-28 16:12:01'),
(13, 'STU006', 'CLS010', '2026-11-28 16:12:03');

-- --------------------------------------------------------

--
-- Table structure for table `study_materials`
--

CREATE TABLE `study_materials` (
  `material_id` varchar(12) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `subject_id` varchar(12) DEFAULT NULL,
  `class_id` varchar(12) DEFAULT NULL,
  `created_by_staff_id` varchar(12) DEFAULT NULL,
  `content_type` varchar(60) DEFAULT NULL,
  `rich_text_content` longtext DEFAULT NULL,
  `is_published` tinyint(1) DEFAULT 0,
  `release_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `study_materials`
--

INSERT INTO `study_materials` (`material_id`, `title`, `description`, `subject_id`, `class_id`, `created_by_staff_id`, `content_type`, `rich_text_content`, `is_published`, `release_date`) VALUES
('MTEFB34D1495', 'NE Final Notes', 'Easy', 'SUB004', 'CLS011', NULL, 'Lecture Notes', '', 1, '2026-11-29');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `subject_id` varchar(12) NOT NULL,
  `subject_name` varchar(180) NOT NULL,
  `subject_code` varchar(30) DEFAULT NULL,
  `department` varchar(120) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`subject_id`, `subject_name`, `subject_code`, `department`) VALUES
('SUB001', 'Introduction to Information Technology', 'IT101', 'Information Technology'),
('SUB002', 'Web Application Development', 'IT102', 'Information Technology'),
('SUB003', 'Database Management Systems', 'IT103', 'Information Technology'),
('SUB004', 'Computer Networkings', 'IT104', 'Information Technology'),
('SUB005', 'Software Engineering', 'IT105', 'Information Technology'),
('SUB006', 'Object-Oriented Programming', 'IT106', 'Information Technology'),
('SUB007', 'Operating Systems', 'IT107', 'Information Technology'),
('SUB008', 'Data Structures and Algorithms', 'IT108', 'Computer Science'),
('SUB009', 'Cybersecurity Fundamentals', 'IT109', 'Information Security'),
('SUB010', 'System Analysis and Design', 'IT110', 'Information Technology');

-- --------------------------------------------------------

--
-- Table structure for table `timetable_schedules`
--

CREATE TABLE `timetable_schedules` (
  `schedule_id` varchar(12) NOT NULL,
  `class_id` varchar(12) NOT NULL,
  `subject_id` varchar(12) NOT NULL,
  `assigned_staff_id` varchar(12) DEFAULT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `room_number` varchar(50) DEFAULT NULL,
  `room_type` varchar(60) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `timetable_schedules`
--

INSERT INTO `timetable_schedules` (`schedule_id`, `class_id`, `subject_id`, `assigned_staff_id`, `day_of_week`, `start_time`, `end_time`, `room_number`, `room_type`) VALUES
('SCH001', 'CLS001', 'SUB001', 'STF001', 'Monday', '08:00:00', '10:00:00', 'DKABA', 'Lecture'),
('SCH002', 'CLS002', 'SUB002', 'STF002', 'Tuesday', '10:00:00', '12:00:00', 'DKZ', 'Lecture'),
('SCH003', 'CLS003', 'SUB003', 'STF003', 'Wednesday', '09:00:00', '11:00:00', 'B101', 'Tutorial'),
('SCH004', 'CLS004', 'SUB003', 'STF004', 'Thursday', '11:00:00', '13:00:00', 'B102', 'Practical'),
('SCH005', 'CLS005', 'SUB004', 'STF005', 'Friday', '08:00:00', '10:00:00', 'C201', 'Practical'),
('SCH006', 'CLS006', 'SUB005', 'STF006', 'Monday', '14:00:00', '16:00:00', 'C202', 'Tutorial'),
('SCH007', 'CLS007', 'SUB002', 'STF007', 'Tuesday', '13:00:00', '15:00:00', 'D301', 'Practical'),
('SCH008', 'CLS008', 'SUB005', 'STF008', 'Wednesday', '15:00:00', '17:00:00', 'D302', 'Tutorial'),
('SCH009', 'CLS009', 'SUB004', 'STF009', 'Thursday', '09:00:00', '11:00:00', 'E101', 'Lecture'),
('SCH010', 'CLS010', 'SUB005', 'STF010', 'Friday', '14:00:00', '16:00:00', 'E102', 'Practical'),
('SCH016', 'CLS010', 'SUB002', 'STAFF001', 'Sunday', '00:45:00', '02:45:00', 'DKABA', 'Lecture Hall');

-- --------------------------------------------------------

--
-- Table structure for table `user_accounts`
--

CREATE TABLE `user_accounts` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(180) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','staff','student') NOT NULL,
  `admin_id` varchar(12) DEFAULT NULL,
  `staff_id` varchar(12) DEFAULT NULL,
  `student_id` varchar(12) DEFAULT NULL,
  `preferred_language` varchar(10) DEFAULT 'en',
  `profile_image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_accounts`
--

INSERT INTO `user_accounts` (`user_id`, `username`, `email`, `password_hash`, `role`, `admin_id`, `staff_id`, `student_id`, `preferred_language`, `profile_image`, `is_active`, `created_at`, `password`) VALUES
(1, 'admin123', 'ahmad.hakim.adm001@gmail.com', '$2y$12$cJjOHhSLCfUZZBKaVR4yvOpCWHRdOBF0/2owOeJwmaPeEkN/hNhXm', 'admin', 'ADM001', NULL, NULL, 'en', 'uploads/admin_ADM001_1795773977.jpeg', 1, '2026-11-26 13:50:00', ''),
(2, 'staff123', 'staff123@eduvex.test', '$2y$12$zRBEwr0jzjlhe4p6vm28I.sIYwjG9fJ6Vorskjw5.ZpPTW7HiFRUi', 'staff', NULL, 'STAFF001', NULL, 'en', 'uploads/staff_STF001_1795859628.jpeg', 1, '2026-11-26 13:50:00', ''),
(3, 'student123', 'student123@eduvex.test', '$2y$12$ODC.0efobva31e.URuQuWud48U6Gk5AmMwDRw5IjnA.nwi4MIJFyq', 'student', NULL, NULL, 'STU001', 'en', NULL, 1, '2026-11-26 13:50:00', ''),
(4, 'Hoong007', 'ongsirhoong931@gmail.com', '$2y$10$Yxu0J15zIuvMODjbghVgDeVWfdc20OEAYINOCA6lGtuQ/GkUIq4y.', 'student', NULL, NULL, NULL, 'en', NULL, 1, '2026-11-26 14:22:11', ''),
(7, 'sirhoong007', 'ongsirhoong180@gmail.com', '$2y$10$1rLFfXhq2xKnKVps/7ufSuOiNlAOEYf/T35JaaxG/t8BuYAhTsNhK', 'staff', NULL, 'YOUR_STAFF_I', NULL, 'en', NULL, 1, '2026-11-28 10:36:25', '');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_calendar_overrides`
--
ALTER TABLE `academic_calendar_overrides`
  ADD PRIMARY KEY (`override_id`),
  ADD UNIQUE KEY `date` (`date`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `admin_email` (`admin_email`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`announcement_id`);

--
-- Indexes for table `announcement_reads`
--
ALTER TABLE `announcement_reads`
  ADD PRIMARY KEY (`announcement_id`,`user_id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`attendance_id`);

--
-- Indexes for table `attendance_attempts`
--
ALTER TABLE `attendance_attempts`
  ADD PRIMARY KEY (`attempt_id`),
  ADD KEY `idx_att_attempt_student_time` (`student_id`,`attempted_at`),
  ADD KEY `idx_att_attempt_session` (`session_id`);

--
-- Indexes for table `attendance_audit_log`
--
ALTER TABLE `attendance_audit_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_audit_student` (`student_id`,`date`),
  ADD KEY `idx_audit_class` (`class_id`,`date`),
  ADD KEY `idx_audit_action` (`action`,`acted_at`);

--
-- Indexes for table `attendance_lessons`
--
ALTER TABLE `attendance_lessons`
  ADD PRIMARY KEY (`lesson_id`),
  ADD UNIQUE KEY `uq_schedule_lesson_date` (`schedule_id`,`lesson_date`),
  ADD KEY `idx_lesson_teacher` (`teacher_id`,`starts_at`),
  ADD KEY `idx_lesson_class` (`class_id`,`starts_at`);

--
-- Indexes for table `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD PRIMARY KEY (`attendance_id`),
  ADD UNIQUE KEY `uq_student_class_date` (`student_id`,`class_id`,`date`),
  ADD KEY `idx_attendance_date` (`date`);

--
-- Indexes for table `attendance_sessions`
--
ALTER TABLE `attendance_sessions`
  ADD PRIMARY KEY (`session_id`),
  ADD UNIQUE KEY `uq_att_session_lesson` (`lesson_id`),
  ADD UNIQUE KEY `uq_attendance_code` (`attendance_code`),
  ADD KEY `idx_att_session_status` (`status`);

--
-- Indexes for table `attendance_submissions`
--
ALTER TABLE `attendance_submissions`
  ADD PRIMARY KEY (`submission_id`),
  ADD UNIQUE KEY `uq_att_student_session` (`session_id`,`student_id`),
  ADD KEY `idx_att_submission_student` (`student_id`),
  ADD KEY `idx_att_submission_time` (`submitted_at`);

--
-- Indexes for table `calendar_overrides`
--
ALTER TABLE `calendar_overrides`
  ADD PRIMARY KEY (`override_id`),
  ADD UNIQUE KEY `uq_calendar_date` (`date`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`class_id`);

--
-- Indexes for table `leave_applications`
--
ALTER TABLE `leave_applications`
  ADD PRIMARY KEY (`leave_id`),
  ADD KEY `idx_leave_applicant` (`applicant_id`,`applicant_type`);

--
-- Indexes for table `leave_application_log`
--
ALTER TABLE `leave_application_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_leave_log_leave` (`leave_id`,`acted_at`),
  ADD KEY `idx_leave_log_applicant` (`applicant_id`,`applicant_type`);

--
-- Indexes for table `material_attachments`
--
ALTER TABLE `material_attachments`
  ADD PRIMARY KEY (`attachment_id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token_hash` (`token_hash`),
  ADD KEY `idx_password_reset_user` (`user_id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`staff_id`),
  ADD UNIQUE KEY `staff_email` (`staff_email`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `student_email` (`student_email`);

--
-- Indexes for table `student_enrolments`
--
ALTER TABLE `student_enrolments`
  ADD PRIMARY KEY (`enrolment_id`),
  ADD UNIQUE KEY `uq_student_class` (`student_id`,`class_id`);

--
-- Indexes for table `study_materials`
--
ALTER TABLE `study_materials`
  ADD PRIMARY KEY (`material_id`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`subject_id`),
  ADD UNIQUE KEY `subject_code` (`subject_code`);

--
-- Indexes for table `timetable_schedules`
--
ALTER TABLE `timetable_schedules`
  ADD PRIMARY KEY (`schedule_id`);

--
-- Indexes for table `user_accounts`
--
ALTER TABLE `user_accounts`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `admin_id` (`admin_id`),
  ADD UNIQUE KEY `staff_id` (`staff_id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `announcement_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `attendance_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `attendance_attempts`
--
ALTER TABLE `attendance_attempts`
  MODIFY `attempt_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `attendance_audit_log`
--
ALTER TABLE `attendance_audit_log`
  MODIFY `log_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `attendance_lessons`
--
ALTER TABLE `attendance_lessons`
  MODIFY `lesson_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `attendance_sessions`
--
ALTER TABLE `attendance_sessions`
  MODIFY `session_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `attendance_submissions`
--
ALTER TABLE `attendance_submissions`
  MODIFY `submission_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `calendar_overrides`
--
ALTER TABLE `calendar_overrides`
  MODIFY `override_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leave_application_log`
--
ALTER TABLE `leave_application_log`
  MODIFY `log_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `student_enrolments`
--
ALTER TABLE `student_enrolments`
  MODIFY `enrolment_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `user_accounts`
--
ALTER TABLE `user_accounts`
  MODIFY `user_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
