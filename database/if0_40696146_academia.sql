-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql300.infinityfree.com
-- Generation Time: Dec 21, 2025 at 07:37 AM
-- Server version: 11.4.7-MariaDB
-- PHP Version: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_40696146_academia`
--

-- --------------------------------------------------------

--
-- Table structure for table `advisory_suggestions`
--

CREATE TABLE `advisory_suggestions` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `student_id` varchar(36) NOT NULL,
  `adviser_id` varchar(36) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `status` enum('active','completed','dismissed') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `student_id` varchar(36) NOT NULL,
  `section_id` varchar(36) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('PRESENT','ABSENT','LATE','EXCUSED') NOT NULL,
  `quarter` enum('Q1','Q2','Q3','Q4') NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `section_id`, `attendance_date`, `status`, `quarter`, `remarks`, `created_at`, `updated_at`) VALUES
('0fdc3b63-d962-11f0-9afe-80ce62229686', '299177a3-e675-44d2-8bfd-6ca55dea0b17', 'c096edd9-cf0f-41dc-b09c-09de1b7566e4', '2025-12-15', 'PRESENT', 'Q1', '', '2025-12-15 02:59:24', '2025-12-15 13:41:29'),
('54463b74-d962-11f0-9afe-80ce62229686', '3223d01f-d962-11f0-9afe-80ce62229686', 'c096edd9-cf0f-41dc-b09c-09de1b7566e4', '2025-12-15', 'PRESENT', 'Q1', '', '2025-12-15 03:01:19', '2025-12-15 13:41:29');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `admin_id` varchar(36) NOT NULL,
  `action` varchar(100) NOT NULL,
  `target_type` varchar(50) DEFAULT NULL,
  `target_id` varchar(36) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `class_enrollments`
--

CREATE TABLE `class_enrollments` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `student_id` varchar(36) NOT NULL,
  `section_id` varchar(36) NOT NULL,
  `school_year` varchar(255) DEFAULT NULL,
  `quarter` enum('Q1','Q2','Q3','Q4') DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class_enrollments`
--

INSERT INTO `class_enrollments` (`id`, `student_id`, `section_id`, `school_year`, `quarter`, `is_active`, `enrolled_at`) VALUES
('219e44e4-da8e-11f0-a3bd-a5dc604d5ff4', 'ed2e4a6b-da8c-11f0-a3bd-a5dc604d5ff4', '780d704d-5b7c-4ffa-9a03-17f235f15b3d', NULL, NULL, 1, '2025-12-16 14:47:22'),
('2463ef30-d961-11f0-9afe-80ce62229686', '299177a3-e675-44d2-8bfd-6ca55dea0b17', 'c096edd9-cf0f-41dc-b09c-09de1b7566e4', NULL, NULL, 1, '2025-12-15 02:52:49'),
('3ca559be-d962-11f0-9afe-80ce62229686', '3223d01f-d962-11f0-9afe-80ce62229686', 'c096edd9-cf0f-41dc-b09c-09de1b7566e4', NULL, NULL, 1, '2025-12-15 03:00:39');

-- --------------------------------------------------------

--
-- Table structure for table `grades`
--

CREATE TABLE `grades` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `student_id` varchar(36) NOT NULL,
  `subject_id` varchar(36) NOT NULL,
  `teacher_id` varchar(36) NOT NULL,
  `section_id` varchar(36) NOT NULL,
  `quarter_package_id` varchar(36) DEFAULT NULL,
  `grade_type` enum('QUIZ','ASSIGNMENT','PROJECT','EXAM','FINAL') NOT NULL,
  `score` decimal(5,2) NOT NULL,
  `total_score` decimal(5,2) DEFAULT NULL,
  `grade` decimal(5,2) NOT NULL,
  `quarter` enum('Q1','Q2','Q3','Q4') NOT NULL,
  `remarks` text DEFAULT NULL,
  `graded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `grades`
--

INSERT INTO `grades` (`id`, `student_id`, `subject_id`, `teacher_id`, `section_id`, `quarter_package_id`, `grade_type`, `score`, `total_score`, `grade`, `quarter`, `remarks`, `graded_at`, `created_at`, `updated_at`) VALUES
('17d8e0b0-d962-11f0-9afe-80ce62229686', '299177a3-e675-44d2-8bfd-6ca55dea0b17', '8c20c8ba-416f-4957-96d0-1bffd0a2fbcb', 'b66cd9ab-d961-11f0-9afe-80ce62229686', 'c096edd9-cf0f-41dc-b09c-09de1b7566e4', '17d88cf3-d962-11f0-9afe-80ce62229686', 'FINAL', '0.00', NULL, '93.00', 'Q1', 'Great', '2025-12-15 02:59:37', '2025-12-15 02:59:37', '2025-12-15 03:27:13'),
('3927b771-d964-11f0-9afe-80ce62229686', '3223d01f-d962-11f0-9afe-80ce62229686', '8c20c8ba-416f-4957-96d0-1bffd0a2fbcb', 'b66cd9ab-d961-11f0-9afe-80ce62229686', 'c096edd9-cf0f-41dc-b09c-09de1b7566e4', '17d88cf3-d962-11f0-9afe-80ce62229686', 'FINAL', '0.00', NULL, '95.00', 'Q1', 'Very Good.', '2025-12-15 03:14:52', '2025-12-15 03:14:52', '2025-12-15 03:27:13'),
('d281ff3a-d9bb-11f0-8d43-80ce62229686', '299177a3-e675-44d2-8bfd-6ca55dea0b17', '4f56b011-a900-4151-b745-319c457f9b48', '6a7f8a5c-f371-4d23-86d4-5a7d10289331', 'c096edd9-cf0f-41dc-b09c-09de1b7566e4', 'd281ac35-d9bb-11f0-8d43-80ce62229686', 'FINAL', '0.00', NULL, '95.00', 'Q1', 'Great Job', '2025-12-15 13:41:56', '2025-12-15 13:41:56', '2025-12-15 13:41:56'),
('d28247e1-d9bb-11f0-8d43-80ce62229686', '3223d01f-d962-11f0-9afe-80ce62229686', '4f56b011-a900-4151-b745-319c457f9b48', '6a7f8a5c-f371-4d23-86d4-5a7d10289331', 'c096edd9-cf0f-41dc-b09c-09de1b7566e4', 'd281ac35-d9bb-11f0-8d43-80ce62229686', 'FINAL', '0.00', NULL, '93.00', 'Q1', 'Good', '2025-12-15 13:41:56', '2025-12-15 13:41:56', '2025-12-15 13:41:56');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `user_id` varchar(36) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `is_read`, `created_at`) VALUES
('3bfef2fc-d9bd-11f0-8d43-80ce62229686', '299177a3-e675-44d2-8bfd-6ca55dea0b17', 'Grades Released', 'Your Q1 grades for Filipino have been released and are now available for viewing.', 0, '2025-12-15 13:52:02'),
('3bff6d07-d9bd-11f0-8d43-80ce62229686', '3223d01f-d962-11f0-9afe-80ce62229686', 'Grades Released', 'Your Q1 grades for Filipino have been released and are now available for viewing.', 0, '2025-12-15 13:52:02');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_log`
--

CREATE TABLE `password_reset_log` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `user_id` varchar(36) NOT NULL,
  `reset_by` varchar(36) NOT NULL,
  `reset_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quarter_packages`
--

CREATE TABLE `quarter_packages` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `teacher_id` varchar(36) NOT NULL,
  `subject_id` varchar(36) NOT NULL,
  `section_id` varchar(36) NOT NULL,
  `quarter` enum('Q1','Q2','Q3','Q4') NOT NULL,
  `status` enum('Draft','Submitted','Adviser Approved','Returned','Approved','Released') DEFAULT 'Draft',
  `submitted_at` timestamp NULL DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `released_at` timestamp NULL DEFAULT NULL,
  `adviser_remarks` text DEFAULT NULL,
  `admin_remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `quarter_packages`
--

INSERT INTO `quarter_packages` (`id`, `teacher_id`, `subject_id`, `section_id`, `quarter`, `status`, `submitted_at`, `approved_at`, `released_at`, `adviser_remarks`, `admin_remarks`, `created_at`, `updated_at`) VALUES
('17d88cf3-d962-11f0-9afe-80ce62229686', 'b66cd9ab-d961-11f0-9afe-80ce62229686', '8c20c8ba-416f-4957-96d0-1bffd0a2fbcb', 'c096edd9-cf0f-41dc-b09c-09de1b7566e4', 'Q1', 'Draft', NULL, NULL, NULL, NULL, NULL, '2025-12-15 02:59:37', '2025-12-15 03:27:13'),
('d281ac35-d9bb-11f0-8d43-80ce62229686', '6a7f8a5c-f371-4d23-86d4-5a7d10289331', '4f56b011-a900-4151-b745-319c457f9b48', 'c096edd9-cf0f-41dc-b09c-09de1b7566e4', 'Q1', 'Released', '2025-12-15 13:42:09', '2025-12-15 13:52:02', '2025-12-15 13:52:02', NULL, 'Missing ', '2025-12-15 13:41:56', '2025-12-15 13:52:02');

-- --------------------------------------------------------

--
-- Table structure for table `school_profile`
--

CREATE TABLE `school_profile` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL DEFAULT 'Academia de San Martin',
  `address` varchar(255) DEFAULT 'Daanbantayan, Cebu',
  `contact_info` varchar(255) DEFAULT 'info@adsm.com',
  `email` varchar(255) DEFAULT NULL,
  `office_hours` varchar(255) DEFAULT NULL,
  `logo_url` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `school_profile`
--

INSERT INTO `school_profile` (`id`, `name`, `address`, `contact_info`, `email`, `office_hours`, `logo_url`, `updated_at`) VALUES
(1, 'Academia de San Martin', 'Daanbantayan, Cebu', 'info@adsm.com', NULL, NULL, NULL, '2025-12-15 01:02:27');

-- --------------------------------------------------------

--
-- Table structure for table `sections`
--

CREATE TABLE `sections` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `name` varchar(255) NOT NULL,
  `grade_level` varchar(255) NOT NULL,
  `adviser_id` varchar(36) DEFAULT NULL,
  `capacity` int(11) DEFAULT 30,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sections`
--

INSERT INTO `sections` (`id`, `name`, `grade_level`, `adviser_id`, `capacity`, `created_at`, `updated_at`) VALUES
('780d704d-5b7c-4ffa-9a03-17f235f15b3d', 'Pisces', '8', 'b66cd9ab-d961-11f0-9afe-80ce62229686', 30, '2025-12-15 01:02:27', '2025-12-16 14:46:45'),
('c096edd9-cf0f-41dc-b09c-09de1b7566e4', 'Aries', '7', '6a7f8a5c-f371-4d23-86d4-5a7d10289331', 30, '2025-12-15 01:02:27', '2025-12-15 01:02:27'),
('ee6e8be9-2e5c-42dd-920c-b9fefec68c53', 'Virgo', '9', NULL, 30, '2025-12-15 01:02:27', '2025-12-15 01:02:27');

-- --------------------------------------------------------

--
-- Table structure for table `sms_log`
--

CREATE TABLE `sms_log` (
  `id` int(11) NOT NULL,
  `to_number` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `status` enum('sent','failed','pending') DEFAULT 'pending',
  `sender_id` varchar(36) DEFAULT NULL,
  `context` varchar(50) DEFAULT 'general',
  `twilio_sid` varchar(50) DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_feedback`
--

CREATE TABLE `student_feedback` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `student_id` varchar(36) NOT NULL,
  `concern_type` enum('attendance','grade','behavior','general') NOT NULL,
  `subject_id` varchar(36) DEFAULT NULL,
  `description` text NOT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','reviewed','resolved') DEFAULT 'pending',
  `adviser_response` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_feedback_responses`
--

CREATE TABLE `student_feedback_responses` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `student_id` varchar(36) NOT NULL,
  `grade_id` varchar(36) NOT NULL,
  `response` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_feedback_responses`
--

INSERT INTO `student_feedback_responses` (`id`, `student_id`, `grade_id`, `response`, `created_at`) VALUES
('33f11b93-da8b-11f0-a3bd-a5dc604d5ff4', '299177a3-e675-44d2-8bfd-6ca55dea0b17', 'd281ff3a-d9bb-11f0-8d43-80ce62229686', 'Thank ypu teacher Dember', '2025-12-16 14:26:24'),
('42e0e980-da8b-11f0-a3bd-a5dc604d5ff4', '299177a3-e675-44d2-8bfd-6ca55dea0b17', 'd281ff3a-d9bb-11f0-8d43-80ce62229686', 'Salamat Teacher Dember', '2025-12-16 14:26:49');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `subject_code` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `subject_code`, `name`, `created_at`, `updated_at`) VALUES
('2064e5ee-fed6-4aaf-b27d-e035d02046cc', 'SCI09', 'Science', '2025-12-15 01:02:27', '2025-12-15 01:02:27'),
('42af04d9-ec20-45e8-9864-f979201584e6', 'ENG08', 'English', '2025-12-15 01:02:27', '2025-12-15 01:02:27'),
('4f56b011-a900-4151-b745-319c457f9b48', 'FIL07', 'Filipino', '2025-12-15 01:02:27', '2025-12-15 01:02:27'),
('8c20c8ba-416f-4957-96d0-1bffd0a2fbcb', 'MATH07', 'Mathematics', '2025-12-15 01:02:27', '2025-12-15 01:02:27');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_loads`
--

CREATE TABLE `teacher_loads` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `teacher_id` varchar(36) NOT NULL,
  `subject_id` varchar(36) NOT NULL,
  `section_id` varchar(36) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teacher_loads`
--

INSERT INTO `teacher_loads` (`id`, `teacher_id`, `subject_id`, `section_id`, `created_at`, `updated_at`) VALUES
('a0183d54-d9bb-11f0-8d43-80ce62229686', '6a7f8a5c-f371-4d23-86d4-5a7d10289331', '4f56b011-a900-4151-b745-319c457f9b48', 'c096edd9-cf0f-41dc-b09c-09de1b7566e4', '2025-12-15 13:40:31', '2025-12-15 13:40:31'),
('ebed3277-d961-11f0-9afe-80ce62229686', 'b66cd9ab-d961-11f0-9afe-80ce62229686', '8c20c8ba-416f-4957-96d0-1bffd0a2fbcb', 'c096edd9-cf0f-41dc-b09c-09de1b7566e4', '2025-12-15 02:58:24', '2025-12-15 02:58:24');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_notifications`
--

CREATE TABLE `teacher_notifications` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `teacher_id` varchar(36) NOT NULL,
  `student_id` varchar(36) NOT NULL,
  `subject_id` varchar(36) DEFAULT NULL,
  `feedback_id` varchar(36) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `is_addressed` tinyint(1) DEFAULT 0,
  `teacher_response` text DEFAULT NULL,
  `addressed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teacher_profiles`
--

CREATE TABLE `teacher_profiles` (
  `user_id` varchar(36) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` varchar(36) NOT NULL DEFAULT uuid(),
  `email` varchar(255) NOT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  `lrn` varchar(12) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `membership_code` varchar(255) DEFAULT NULL,
  `role` enum('ADMIN','TEACHER','STUDENT') NOT NULL,
  `status` enum('ACTIVE','INACTIVE') DEFAULT 'ACTIVE',
  `first_name` varchar(255) DEFAULT NULL,
  `last_name` varchar(255) DEFAULT NULL,
  `middle_name` varchar(255) DEFAULT NULL,
  `gender` enum('MALE','FEMALE') DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `parent_name` varchar(255) DEFAULT NULL,
  `parent_contact` varchar(255) DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `login_attempts` int(11) DEFAULT 0,
  `locked_until` timestamp NULL DEFAULT NULL,
  `password_changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `phone` varchar(20) DEFAULT NULL,
  `parent_phone` varchar(20) DEFAULT NULL,
  `parent_email` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `reset_token`, `reset_token_expiry`, `lrn`, `password`, `membership_code`, `role`, `status`, `first_name`, `last_name`, `middle_name`, `gender`, `birth_date`, `address`, `parent_name`, `parent_contact`, `last_login`, `login_attempts`, `locked_until`, `password_changed_at`, `created_at`, `updated_at`, `phone`, `parent_phone`, `parent_email`) VALUES
('299177a3-e675-44d2-8bfd-6ca55dea0b17', 'student@adsm.com', 'bd93f0a2ca9d496117714c3c32bf76b5', '2025-12-16 14:32:04', '447082150103', '$2y$10$ykmQkIBzXo3CQyAfKFP0NOS31jPdf8CC1Povp5i4bVPO4Gd6A9Cx.', 'ASM-0009', 'STUDENT', 'ACTIVE', 'John', 'Dela Rama', NULL, NULL, NULL, NULL, '', NULL, NULL, 0, NULL, '2025-12-15 01:02:27', '2025-12-15 01:02:27', '2025-12-16 14:35:44', NULL, '', ''),
('3223d01f-d962-11f0-9afe-80ce62229686', 'moses@adsm.com', NULL, NULL, NULL, '$2y$10$UktP7/mHINsYaoqOzlLrQ.Nd5ahQW6vJOYqDgeWfGZbOrfsPQDfYK', NULL, 'STUDENT', 'ACTIVE', 'John Moses', 'Puyot', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, '2025-12-15 03:00:21', '2025-12-15 03:00:21', '2025-12-15 03:00:21', NULL, NULL, NULL),
('6a7f8a5c-f371-4d23-86d4-5a7d10289331', 'teacher@adsm.com', NULL, NULL, NULL, '$2y$10$wjr6jvb65xo5ZVjjgrEIgu7MYlPmEgglXu.CDLk/93ti8xKT3P9Di', 'ASM-0007', 'TEACHER', 'ACTIVE', 'Dember', 'Pepito', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, '2025-12-15 01:02:27', '2025-12-15 01:02:27', '2025-12-15 02:52:21', NULL, NULL, NULL),
('b66cd9ab-d961-11f0-9afe-80ce62229686', 'clarence@adsm.com', NULL, NULL, NULL, '$2y$10$4ve2yPgmCdc5sPnPIKQNseRsqHB3AnVunJ6JGTQmAvzjMQ3I1UYSK', NULL, 'TEACHER', 'ACTIVE', 'Clarence', 'Simoran', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, '2025-12-15 02:56:54', '2025-12-15 02:56:54', '2025-12-16 14:49:39', NULL, NULL, NULL),
('ed2e4a6b-da8c-11f0-a3bd-a5dc604d5ff4', 'rolandolimajr963@gmail.com', NULL, NULL, NULL, '$2y$10$Rpu37kcPJSseg8qsjSVBq.8Ycpfk.ROhD8HjWNmRlc4Ws/BWuAZBG', NULL, 'STUDENT', 'ACTIVE', 'Rolando', 'Lima Jr.', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, '2025-12-16 14:38:45', '2025-12-16 14:38:45', '2025-12-16 14:38:45', NULL, NULL, NULL),
('f7509fed-37ac-498c-a9c1-81844fe2b7ce', 'admin@admin.com', NULL, NULL, NULL, '$2y$10$xV/6Xn7e5qAtp.o/0OFE9OmkpXI9P6isa4uLWZidCCvtzm9GNGvrG', 'ASM-0000', 'ADMIN', 'ACTIVE', 'Daphne', 'Mondejar', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, '2025-12-15 01:02:27', '2025-12-15 01:02:27', '2025-12-15 01:38:22', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_preferences`
--

CREATE TABLE `user_preferences` (
  `user_id` varchar(36) NOT NULL,
  `email_notifications` tinyint(1) DEFAULT 1,
  `sms_reminders` tinyint(1) DEFAULT 0,
  `weekly_reports` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_preferences`
--

INSERT INTO `user_preferences` (`user_id`, `email_notifications`, `sms_reminders`, `weekly_reports`) VALUES
('299177a3-e675-44d2-8bfd-6ca55dea0b17', 0, 0, 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `advisory_suggestions`
--
ALTER TABLE `advisory_suggestions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `adviser_id` (`adviser_id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attendance` (`student_id`,`section_id`,`attendance_date`),
  ADD KEY `section_id` (`section_id`),
  ADD KEY `idx_attendance_student_date` (`student_id`,`attendance_date`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `class_enrollments`
--
ALTER TABLE `class_enrollments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_enrollment` (`student_id`,`section_id`),
  ADD KEY `section_id` (`section_id`);

--
-- Indexes for table `grades`
--
ALTER TABLE `grades`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_final_grade` (`student_id`,`subject_id`,`section_id`,`grade_type`,`quarter`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `section_id` (`section_id`),
  ADD KEY `quarter_package_id` (`quarter_package_id`),
  ADD KEY `idx_grades_student_subject` (`student_id`,`subject_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`is_read`);

--
-- Indexes for table `password_reset_log`
--
ALTER TABLE `password_reset_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `reset_by` (`reset_by`);

--
-- Indexes for table `quarter_packages`
--
ALTER TABLE `quarter_packages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `section_id` (`section_id`);

--
-- Indexes for table `school_profile`
--
ALTER TABLE `school_profile`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `adviser_id` (`adviser_id`);

--
-- Indexes for table `sms_log`
--
ALTER TABLE `sms_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sender` (`sender_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_context` (`context`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `student_feedback`
--
ALTER TABLE `student_feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `idx_student_feedback_student` (`student_id`,`status`);

--
-- Indexes for table `student_feedback_responses`
--
ALTER TABLE `student_feedback_responses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subject_code` (`subject_code`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `teacher_loads`
--
ALTER TABLE `teacher_loads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_assignment` (`teacher_id`,`subject_id`,`section_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `section_id` (`section_id`);

--
-- Indexes for table `teacher_notifications`
--
ALTER TABLE `teacher_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `teacher_profiles`
--
ALTER TABLE `teacher_profiles`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `membership_code` (`membership_code`),
  ADD UNIQUE KEY `lrn` (`lrn`);

--
-- Indexes for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `school_profile`
--
ALTER TABLE `school_profile`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `sms_log`
--
ALTER TABLE `sms_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `advisory_suggestions`
--
ALTER TABLE `advisory_suggestions`
  ADD CONSTRAINT `advisory_suggestions_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `advisory_suggestions_ibfk_2` FOREIGN KEY (`adviser_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `class_enrollments`
--
ALTER TABLE `class_enrollments`
  ADD CONSTRAINT `class_enrollments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_enrollments_ibfk_2` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `grades`
--
ALTER TABLE `grades`
  ADD CONSTRAINT `grades_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `grades_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `grades_ibfk_3` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `grades_ibfk_4` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `grades_ibfk_5` FOREIGN KEY (`quarter_package_id`) REFERENCES `quarter_packages` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `password_reset_log`
--
ALTER TABLE `password_reset_log`
  ADD CONSTRAINT `password_reset_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `password_reset_log_ibfk_2` FOREIGN KEY (`reset_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quarter_packages`
--
ALTER TABLE `quarter_packages`
  ADD CONSTRAINT `quarter_packages_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `quarter_packages_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `quarter_packages_ibfk_3` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sections`
--
ALTER TABLE `sections`
  ADD CONSTRAINT `sections_ibfk_1` FOREIGN KEY (`adviser_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `student_feedback`
--
ALTER TABLE `student_feedback`
  ADD CONSTRAINT `student_feedback_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_feedback_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `student_feedback_responses`
--
ALTER TABLE `student_feedback_responses`
  ADD CONSTRAINT `student_feedback_responses_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teacher_loads`
--
ALTER TABLE `teacher_loads`
  ADD CONSTRAINT `teacher_loads_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teacher_loads_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teacher_loads_ibfk_3` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teacher_notifications`
--
ALTER TABLE `teacher_notifications`
  ADD CONSTRAINT `teacher_notifications_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teacher_notifications_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teacher_profiles`
--
ALTER TABLE `teacher_profiles`
  ADD CONSTRAINT `teacher_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD CONSTRAINT `user_preferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
