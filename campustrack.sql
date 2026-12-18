-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 14, 2026 at 04:22 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `campustrack`
--
CREATE DATABASE IF NOT EXISTS `campustrack` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `campustrack`;

-- --------------------------------------------------------

--
-- Table structure for table `branches`
--

CREATE TABLE `branches` (
  `id` int(11) NOT NULL,
  `branch_code` varchar(20) NOT NULL,
  `branch_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `branches`
--

INSERT INTO `branches` (`id`, `branch_code`, `branch_name`) VALUES
(1, 'CSE', 'Computer Science and Engineering'),
(2, 'IT', 'Information Technology'),
(3, 'ME', 'Mechanical Engineering'),
(4, 'ECE', 'Electronics and Communication Engineering'),
(5, 'EE', 'Electrical Engineering'),
(6, 'MCA', 'Master of Computer Applications'),
(7, 'AU', 'Automobile Engineering'),
(8, 'AIML', 'Artificial Intelligence and Machine Learning'),
(9, 'DS', 'Data Science');

-- --------------------------------------------------------

--
-- Table structure for table `branch_hods`
--

CREATE TABLE `branch_hods` (
  `id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `faculty_user_id` int(11) NOT NULL,
  `assigned_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `branch_hods`
--

INSERT INTO `branch_hods` (`id`, `branch_id`, `faculty_user_id`, `assigned_at`) VALUES
(1, 1, 3, '2026-12-13 09:45:39'),
(2, 2, 2, '2026-12-18 04:00:00'),
(3, 3, 4, '2026-12-18 04:00:00'),
(4, 4, 5, '2026-12-18 04:00:00'),
(5, 5, 6, '2026-12-18 04:00:00'),
(6, 6, 7, '2026-12-18 04:00:00'),
(7, 7, 8, '2026-12-18 04:00:00'),
(8, 8, 9, '2026-12-18 04:00:00'),
(9, 9, 10, '2026-12-18 04:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

CREATE TABLE `complaints` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(150) NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `department_id` int(11) NOT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `status` enum('Pending','Seen','Completed') DEFAULT 'Pending',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `complaints`
--

INSERT INTO `complaints` (`id`, `student_id`, `title`, `category`, `description`, `location`, `photo`, `department_id`, `assigned_to`, `status`, `created_at`) VALUES
(1, 1, 'fan', 'Academic / Classroom', 'not work', '101', NULL, 1, 3, 'Pending', '2026-12-13 15:30:02'),
(2, 1, 'smart bord classroom', 'Academic / Classroom', 'problem', 'sl12', NULL, 1, 3, 'Pending', '2026-12-14 10:58:36');

-- --------------------------------------------------------

--
-- Table structure for table `complaint_remarks`
--

CREATE TABLE `complaint_remarks` (
  `id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `remark` text NOT NULL,
  `status_snapshot` varchar(30) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `department_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `department_name`) VALUES
(1, 'Academic'),
(6, 'Administration'),
(3, 'Hostel'),
(2, 'IT'),
(5, 'Maintenance'),
(4, 'Mess');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','faculty','admin') NOT NULL,
  `enrollment_number` varchar(50) DEFAULT NULL,
  `faculty_id` varchar(50) DEFAULT NULL,
  `branch` varchar(50) DEFAULT NULL,
  `semester` varchar(20) DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `branch_id` int(11) DEFAULT NULL,
  `faculty_type` enum('faculty','hod') DEFAULT 'faculty',
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `verified_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `enrollment_number`, `faculty_id`, `branch`, `semester`, `designation`, `department_id`, `created_at`, `branch_id`, `faculty_type`, `is_verified`, `verified_at`) VALUES
(1, 'VISHAL SINGH JODHANA', '0902cs241154@rjit.ac.in', '$2y$12$PnSOUaaOqwG7hcUTywzsC.hBN2IkbIvgZ0ID//v/9NtP5nPBBfHPa', 'student', '0902cs241154', NULL, 'CSE', '5', NULL, NULL, '2026-12-13 07:27:27', 1, NULL, 1, '2026-12-13 07:27:27'),
(2, 'ram', 'ram@rjit.ac.in', '$2y$12$yaSfPa15hiBqVCk3gO5mx.gpqlWHVH5Fa.kkM4WpuFgRFdt7USXwC', 'faculty', NULL, '0011', 'IT', NULL, 'hod', 1, '2026-12-13 07:30:43', 2, 'hod', 1, '2026-12-13 07:30:43'),
(3, 'Yograj Sharma', 'yograj.sharma@rjit.ac.in', '$2y$12$jT/KbNpUd6RhgVhDCIWqQuWB6znygiSuYzJvMol4xJQZsD1ycf.0m', 'faculty', NULL, '01', 'CSE', NULL, 'hod', 1, '2026-12-13 09:45:39', 1, 'hod', 1, '2026-12-13 09:45:39'),
(4, 'ME HOD', 'hod.me@rjit.ac.in', '$2y$12$jT/KbNpUd6RhgVhDCIWqQuWB6znygiSuYzJvMol4xJQZsD1ycf.0m', 'faculty', NULL, '03', 'ME', NULL, 'HOD', 1, '2026-12-18 04:00:00', 3, 'hod', 1, '2026-12-18 04:00:00'),
(5, 'ECE HOD', 'hod.ece@rjit.ac.in', '$2y$12$jT/KbNpUd6RhgVhDCIWqQuWB6znygiSuYzJvMol4xJQZsD1ycf.0m', 'faculty', NULL, '04', 'ECE', NULL, 'HOD', 1, '2026-12-18 04:00:00', 4, 'hod', 1, '2026-12-18 04:00:00'),
(6, 'EE HOD', 'hod.ee@rjit.ac.in', '$2y$12$jT/KbNpUd6RhgVhDCIWqQuWB6znygiSuYzJvMol4xJQZsD1ycf.0m', 'faculty', NULL, '05', 'EE', NULL, 'HOD', 1, '2026-12-18 04:00:00', 5, 'hod', 1, '2026-12-18 04:00:00'),
(7, 'MCA HOD', 'hod.mca@rjit.ac.in', '$2y$12$jT/KbNpUd6RhgVhDCIWqQuWB6znygiSuYzJvMol4xJQZsD1ycf.0m', 'faculty', NULL, '06', 'MCA', NULL, 'HOD', 1, '2026-12-18 04:00:00', 6, 'hod', 1, '2026-12-18 04:00:00'),
(8, 'AU HOD', 'hod.au@rjit.ac.in', '$2y$12$jT/KbNpUd6RhgVhDCIWqQuWB6znygiSuYzJvMol4xJQZsD1ycf.0m', 'faculty', NULL, '07', 'AU', NULL, 'HOD', 1, '2026-12-18 04:00:00', 7, 'hod', 1, '2026-12-18 04:00:00'),
(9, 'AIML HOD', 'hod.aiml@rjit.ac.in', '$2y$12$jT/KbNpUd6RhgVhDCIWqQuWB6znygiSuYzJvMol4xJQZsD1ycf.0m', 'faculty', NULL, '08', 'AIML', NULL, 'HOD', 1, '2026-12-18 04:00:00', 8, 'hod', 1, '2026-12-18 04:00:00'),
(10, 'DS HOD', 'hod.ds@rjit.ac.in', '$2y$12$jT/KbNpUd6RhgVhDCIWqQuWB6znygiSuYzJvMol4xJQZsD1ycf.0m', 'faculty', NULL, '09', 'DS', NULL, 'HOD', 1, '2026-12-18 04:00:00', 9, 'hod', 1, '2026-12-18 04:00:00'),
(11, 'Campus Admin', 'admin@campustrack.local', '$2y$12$jT/KbNpUd6RhgVhDCIWqQuWB6znygiSuYzJvMol4xJQZsD1ycf.0m', 'admin', NULL, NULL, NULL, NULL, 'Administrator', 6, '2026-12-18 04:00:00', NULL, NULL, 1, '2026-12-18 04:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `email_otps`
--

CREATE TABLE `email_otps` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_code` (`branch_code`);

--
-- Indexes for table `branch_hods`
--
ALTER TABLE `branch_hods`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_id` (`branch_id`),
  ADD UNIQUE KEY `faculty_user_id` (`faculty_user_id`);

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `idx_assigned_to` (`assigned_to`);

--
-- Indexes for table `complaint_remarks`
--
ALTER TABLE `complaint_remarks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_complaint_remarks_complaint` (`complaint_id`),
  ADD KEY `idx_complaint_remarks_user` (`user_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `department_name` (`department_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `enrollment_number` (`enrollment_number`),
  ADD UNIQUE KEY `faculty_id` (`faculty_id`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `fk_users_branch` (`branch_id`);

--
-- Indexes for table `email_otps`
--
ALTER TABLE `email_otps`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_otps_user` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `branches`
--
ALTER TABLE `branches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `branch_hods`
--
ALTER TABLE `branch_hods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `complaints`
--
ALTER TABLE `complaints`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `complaint_remarks`
--
ALTER TABLE `complaint_remarks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `email_otps`
--
ALTER TABLE `email_otps`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `branch_hods`
--
ALTER TABLE `branch_hods`
  ADD CONSTRAINT `branch_hods_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `branch_hods_ibfk_2` FOREIGN KEY (`faculty_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `complaints_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `fk_complaint_assigned_to` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `complaint_remarks`
--
ALTER TABLE `complaint_remarks`
  ADD CONSTRAINT `fk_complaint_remarks_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_complaint_remarks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`);

--
-- Constraints for table `email_otps`
--
ALTER TABLE `email_otps`
  ADD CONSTRAINT `fk_email_otps_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
