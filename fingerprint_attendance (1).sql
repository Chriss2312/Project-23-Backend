-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: May 14, 2025 at 01:34 PM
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
-- Database: `fingerprint_attendance`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendances`
--

CREATE TABLE `attendances` (
  `id` char(40) NOT NULL,
  `student_id` char(40) NOT NULL,
  `timetable_id` char(40) NOT NULL,
  `date` date NOT NULL,
  `time_in` time NOT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `timezone` varchar(255) NOT NULL DEFAULT 'Africa/Nairobi',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendances`
--

INSERT INTO `attendances` (`id`, `student_id`, `timetable_id`, `date`, `time_in`, `is_approved`, `timezone`, `created_at`, `updated_at`) VALUES
('25a6ab78-1463-409c-9b9b-3437210666e1', '83ff4315-3b98-4863-a601-3fe4d41edf33', '0196c3fb-c924-738d-86f0-879b8b560fb5', '2025-05-12', '13:24:12', 0, 'Africa/Nairobi', '2025-05-12 10:24:12', '2025-05-12 10:24:12'),
('371b20f4-bab8-4bdd-910a-7a25c382b842', '83ff4315-3b98-4863-a601-3fe4d41edf33', '0196c008-822f-7094-9dab-3b813072e6a8', '2025-05-11', '19:15:07', 0, 'Africa/Nairobi', '2025-05-11 16:15:07', '2025-05-11 16:15:07'),
('3849b46d-657d-4629-b11f-9115f3b27d28', '3e0d5e83-acde-4584-9c7c-2f316d165758', '0196c008-822f-7094-9dab-3b813072e6a8', '2025-05-11', '18:52:33', 0, 'Africa/Nairobi', '2025-05-11 15:52:33', '2025-05-11 15:52:33'),
('95b63787-25d4-4a91-a916-8ed7369e32c4', '3e0d5e83-acde-4584-9c7c-2f316d165758', '0196c3fb-c924-738d-86f0-879b8b560fb5', '2025-05-12', '13:23:36', 0, 'Africa/Nairobi', '2025-05-12 10:23:36', '2025-05-12 10:23:36'),
('e2915d2e-4516-4dca-bdc6-2d5a3c106dfb', '54d072cf-01ba-44de-907a-cc79dfc58adb', '0196c3fb-c924-738d-86f0-879b8b560fb5', '2025-05-12', '13:16:57', 0, 'Africa/Nairobi', '2025-05-12 10:16:57', '2025-05-12 10:16:57');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` char(40) NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `created_at`, `updated_at`) VALUES
('2536449b-b31c-4ba6-8f41-271d4795980e', 'Information Technology', '2025-05-12 16:27:00', '2025-05-12 16:27:00'),
('371218f3-51b8-4aed-8fa2-e96f55e5c59b', 'Business Administration', '2025-05-12 16:27:00', '2025-05-12 16:27:00'),
('3c5eee17-3a67-44ab-87bc-7c9130469022', 'Mechanical Engineering', '2025-05-12 16:27:00', '2025-05-12 16:27:00'),
('447465e2-d6c1-4130-b5db-ec3b7b556c57', 'Electrical Engineering', '2025-05-12 16:27:00', '2025-05-12 16:27:00'),
('49243d2e-2847-4055-8d31-817a7a5b94ac', 'Computer Science', '2025-05-12 16:27:00', '2025-05-12 16:27:00'),
('b948b4f0-e324-4014-9e53-dd1949efdb07', 'Data Science', '2025-05-12 16:27:00', '2025-05-12 16:27:00'),
('bbc117d6-330d-4887-a254-38b6ac95b5a5', 'Software Engineering', '2025-05-12 16:27:00', '2025-05-12 16:27:00'),
('f4209c1d-0651-4e41-8e6c-2f897db1bcc6', 'Civil Engineering', '2025-05-12 16:27:00', '2025-05-12 16:27:00');

-- --------------------------------------------------------

--
-- Table structure for table `fingerprints`
--

CREATE TABLE `fingerprints` (
  `id` char(40) NOT NULL,
  `student_id` char(40) NOT NULL,
  `fingerprint_data` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fingerprints`
--

INSERT INTO `fingerprints` (`id`, `student_id`, `fingerprint_data`, `created_at`, `updated_at`) VALUES
('0f540401-4ff9-480b-aa21-f2199bcd2a38', '3e0d5e83-acde-4584-9c7c-2f316d165758', '17469787169481746978716948032', '2025-05-11 15:51:56', '2025-05-11 15:51:56'),
('199f136a-c7ca-4b9b-854d-e091c0dbf878', '83ff4315-3b98-4863-a601-3fe4d41edf33', '17469792816861746979281686043', '2025-05-11 16:01:20', '2025-05-11 16:01:20'),
('b55877e0-f349-4350-812b-f2693fcbf4ed', '54d072cf-01ba-44de-907a-cc79dfc58adb', '17470449063141747044906314338', '2025-05-12 10:15:05', '2025-05-12 10:15:05');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2025_05_11_081339_create_users_table', 1),
(2, '2025_05_11_081340_000001_create_students_table', 1),
(3, '2025_05_11_081340_000002_create_timetables_table', 1),
(4, '2025_05_11_081340_000003_create_attendances_table', 1),
(5, '2025_05_11_081340_000004_create_fingerprints_table', 1),
(6, '2025_05_11_103617_add_fields_to_timetables_table', 1),
(7, '2025_05_11_104617_add_timezone_to_timetables_table', 1),
(8, '2025_05_11_104618_add_timezone_to_attendances_table', 1),
(9, '2025_05_11_111401_create_personal_access_tokens_table', 1),
(10, '2025_05_12_192417_create_departments_table', 2),
(11, '2025_05_12_194304_create_student_timetable_table', 3);

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` char(40) NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `personal_access_tokens`
--

INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(1, 'App\\Models\\User', '99c2bfed-f284-4024-91b0-9a9a6d056a09', 'staff-token', 'c07de73df7e9a57a29cde77f9382c51340e8d906e49fb9d2e11c610de4f5753f', '[\"*\"]', NULL, NULL, '2025-05-12 10:12:27', '2025-05-12 10:12:27');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` char(40) NOT NULL,
  `user_id` char(40) NOT NULL,
  `student_id` varchar(255) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `department_id` char(40) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `user_id`, `student_id`, `full_name`, `department_id`, `created_at`, `updated_at`) VALUES
('3e0d5e83-acde-4584-9c7c-2f316d165758', '99c2bfed-f284-4024-91b0-9a9a6d056a09', '2022-04-02746', 'ashrafu issa', '2536449b-b31c-4ba6-8f41-271d4795980e', '2025-05-11 15:51:52', '2025-05-11 15:51:52'),
('54d072cf-01ba-44de-907a-cc79dfc58adb', '8037db6e-37ce-4c00-9564-af8e00ec4347', '2022-04-0777', 'john', '49243d2e-2847-4055-8d31-817a7a5b94ac', '2025-05-12 10:15:02', '2025-05-12 10:15:02'),
('72811c0d-8f4c-462e-ba0f-2f190af5014d', 'ad708b78-175f-4831-b8c6-ec6d634f0ef6', '223344115', 'edson', 'bbc117d6-330d-4887-a254-38b6ac95b5a5', '2025-05-12 10:04:35', '2025-05-12 10:04:35'),
('83ff4315-3b98-4863-a601-3fe4d41edf33', 'c3c73b6f-e28d-44fc-93c9-aa99de287284', 'hhsha', 'wambura', '49243d2e-2847-4055-8d31-817a7a5b94ac', '2025-05-11 16:01:13', '2025-05-11 16:01:13');

-- --------------------------------------------------------

--
-- Table structure for table `student_timetable`
--

CREATE TABLE `student_timetable` (
  `student_id` char(36) NOT NULL,
  `timetable_id` char(36) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_timetable`
--

INSERT INTO `student_timetable` (`student_id`, `timetable_id`, `created_at`, `updated_at`) VALUES
('3e0d5e83-acde-4584-9c7c-2f316d165758', '0196c008-822f-7094-9dab-3b813072e6a8', NULL, NULL),
('3e0d5e83-acde-4584-9c7c-2f316d165758', '0196c3fb-c924-738d-86f0-879b8b560fb5', NULL, NULL),
('54d072cf-01ba-44de-907a-cc79dfc58adb', '0196c008-8249-72a2-a04b-af448056b1c2', NULL, NULL),
('54d072cf-01ba-44de-907a-cc79dfc58adb', '0196c3fb-c924-738d-86f0-879b8b560fb5', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `timetables`
--

CREATE TABLE `timetables` (
  `id` char(40) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `instructor_name` varchar(255) NOT NULL,
  `subject_code` varchar(255) NOT NULL,
  `department_id` char(40) DEFAULT NULL,
  `day_of_week` varchar(255) NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `room` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `semester` varchar(255) DEFAULT NULL,
  `academic_year` varchar(255) DEFAULT NULL,
  `tolerance_minutes` int(11) NOT NULL DEFAULT 15,
  `timezone` varchar(255) NOT NULL DEFAULT 'Africa/Nairobi',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `timetables`
--

INSERT INTO `timetables` (`id`, `subject`, `instructor_name`, `subject_code`, `department_id`, `day_of_week`, `start_time`, `end_time`, `room`, `is_active`, `semester`, `academic_year`, `tolerance_minutes`, `timezone`, `created_at`, `updated_at`) VALUES
('0196c008-822f-7094-9dab-3b813072e6a8', 'Current Test Class', 'Juma Lungo', '', '49243d2e-2847-4055-8d31-817a7a5b94ac', '1', '22:00:00', '00:00:00', 'Current Room', 1, 'Current Semester 2025', '2025', 40, 'Africa/Nairobi', '2025-05-11 15:48:25', '2025-05-11 15:48:25'),
('0196c008-8249-72a2-a04b-af448056b1c2', 'Evening Class', 'David Chambuso', '', '447465e2-d6c1-4130-b5db-ec3b7b556c57', '2', '18:00:00', '21:00:00', 'Room 101', 1, 'Current Semester 2025', '2025', 40, 'Africa/Nairobi', '2025-05-11 15:48:25', '2025-05-11 15:48:25'),
('0196c3fb-c924-738d-86f0-879b8b560fb5', 'pe', 'Mr Jimmy Mbelwa', 'PE 125', '2536449b-b31c-4ba6-8f41-271d4795980e', '1', '13:12:00', '15:12:00', 'D03', 1, NULL, NULL, 30, 'Africa/Nairobi', '2025-05-12 10:13:00', '2025-05-12 10:13:00'),
('0196c7bd-f934-73fb-a5c0-aba8f153d7fb', 'Data Science', 'DR masoud', 'CS335', '371218f3-51b8-4aed-8fa2-e96f55e5c59b', '1', '06:43:00', '08:43:00', 'D007', 1, 'Fall 2024', '2024-2025', 30, 'UTC', '2025-05-13 03:43:58', '2025-05-13 03:43:58');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` char(40) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('staff','student') NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `remember_token`, `created_at`, `updated_at`) VALUES
('8037db6e-37ce-4c00-9564-af8e00ec4347', 'john', 'john@g.c', '$2y$12$i6fTLSG7SMtctYmgoVD8uu6jy81UYJjzWFp49AEqoU2/4qFnd7A1K', 'student', NULL, '2025-05-12 10:15:02', '2025-05-12 10:15:02'),
('99c2bfed-f284-4024-91b0-9a9a6d056a09', 'ashrafu issa', 'ashrafbakariissa@gmail.com', '$2y$12$MWmwrNbhjadRQP6hfwyMju0Skt.OfYl9C43IFhFg.oOxL0MssWR.e', 'staff', NULL, '2025-05-11 15:51:52', '2025-05-11 15:51:52'),
('ad708b78-175f-4831-b8c6-ec6d634f0ef6', 'edson', 'ed@g.c', '$2y$12$nmMESX0sK3KJvPjkpn.a1uHUDfHz5bJgU/VSuz./Ae0cyAPtq2vRG', 'student', NULL, '2025-05-12 10:04:35', '2025-05-12 10:04:35'),
('c3c73b6f-e28d-44fc-93c9-aa99de287284', 'wambura', 'george@c.m', '$2y$12$wW0qSP6AKUh43GcpEUGChONP90.jKGCQuDgO.n5azQ3moMBFh3ptu', 'student', NULL, '2025-05-11 16:01:13', '2025-05-11 16:01:13');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendances`
--
ALTER TABLE `attendances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `attendances_student_id_foreign` (`student_id`),
  ADD KEY `attendances_timetable_id_foreign` (`timetable_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `fingerprints`
--
ALTER TABLE `fingerprints`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fingerprints_student_id_foreign` (`student_id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `students_student_id_unique` (`student_id`),
  ADD KEY `students_user_id_foreign` (`user_id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `student_timetable`
--
ALTER TABLE `student_timetable`
  ADD PRIMARY KEY (`student_id`,`timetable_id`),
  ADD KEY `student_timetable_timetable_id_foreign` (`timetable_id`);

--
-- Indexes for table `timetables`
--
ALTER TABLE `timetables`
  ADD PRIMARY KEY (`id`),
  ADD KEY `timetables_day_of_week_index` (`day_of_week`),
  ADD KEY `timetables_is_active_index` (`is_active`),
  ADD KEY `timetables_day_is_active_index` (`day_of_week`,`is_active`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendances`
--
ALTER TABLE `attendances`
  ADD CONSTRAINT `attendances_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendances_timetable_id_foreign` FOREIGN KEY (`timetable_id`) REFERENCES `timetables` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `fingerprints`
--
ALTER TABLE `fingerprints`
  ADD CONSTRAINT `fingerprints_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `students_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_timetable`
--
ALTER TABLE `student_timetable`
  ADD CONSTRAINT `student_timetable_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_timetable_timetable_id_foreign` FOREIGN KEY (`timetable_id`) REFERENCES `timetables` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `timetables`
--
ALTER TABLE `timetables`
  ADD CONSTRAINT `timetables_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
