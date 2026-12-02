-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- مضيف: localhost:8889
-- وقت الجيل: 02 ديسمبر 2026 الساعة 20:31
-- إصدار الخادم: 8.0.46
-- نسخة PHP: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- قاعدة بيانات: `study_portal`
--

-- --------------------------------------------------------

--
-- بنية الجدول `announcements`
--

CREATE TABLE `announcements` (
  `announcement_id` int UNSIGNED NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `group_id` int UNSIGNED NOT NULL,
  `author_username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `announcements`
--

INSERT INTO `announcements` (`announcement_id`, `title`, `content`, `group_id`, `author_username`, `created_at`) VALUES
(1, 'First Study Session', 'We are meeting Sunday at 5 PM to review prepared statements!', 1, 'Sara1', '2026-11-27 17:01:03'),
(2, 'Practice Sheet 1', 'Please finish questions 1 to 4 before our Tuesday meeting.', 2, 'Ali4', '2026-11-27 17:01:03');

-- --------------------------------------------------------

--
-- بنية الجدول `memberships`
--

CREATE TABLE `memberships` (
  `membership_id` int UNSIGNED NOT NULL,
  `group_id` int UNSIGNED NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `requested_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `memberships`
--

INSERT INTO `memberships` (`membership_id`, `group_id`, `username`, `status`, `requested_at`) VALUES
(1, 1, 'Ali4', 'approved', '2026-11-27 17:01:03'),
(2, 1, 'Lujain3', 'pending', '2026-11-27 17:01:03'),
(3, 2, 'Sara1', 'approved', '2026-11-27 17:01:03'),
(4, 2, 'Lina2', 'rejected', '2026-11-27 17:01:03');

-- --------------------------------------------------------

--
-- بنية الجدول `study_groups`
--

CREATE TABLE `study_groups` (
  `group_id` int UNSIGNED NOT NULL,
  `group_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `creator_username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_members` int UNSIGNED NOT NULL DEFAULT '5',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `study_groups`
--

INSERT INTO `study_groups` (`group_id`, `group_name`, `subject_code`, `creator_username`, `description`, `max_members`, `created_at`) VALUES
(1, 'Web Wizards', 'CIT1303', 'Sara1', 'Weekly PHP, HTML, CSS, and MySQL revision sessions.', 5, '2026-11-27 17:01:03'),
(2, 'Algo Solvers', 'CSC1302', 'Ali4', 'Practicing sorting algorithms and recursion sheets.', 5, '2026-11-27 17:01:03'),
(3, 'Prob & Stats Prep', 'STAT1252', 'Lujain3', 'Solving probability problems before the midterm.', 5, '2026-11-27 17:01:03'),
(4, 'Dody', 'CIT1303', 'Sara1', 'Dody', 5, '2026-12-01 15:29:07'),
(6, 'Dody1', 'CSC1302', 'Sara1', '1111', 5, '2026-12-01 15:32:21');

-- --------------------------------------------------------

--
-- بنية الجدول `subjects`
--

CREATE TABLE `subjects` (
  `subject_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `subjects`
--

INSERT INTO `subjects` (`subject_code`, `subject_name`) VALUES
('CIT1303', 'Web Design'),
('CSC1302', 'Algo Design'),
('STAT1252', 'Probability Theory');

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `first_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_role` enum('student','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'student'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`username`, `password`, `first_name`, `last_name`, `user_role`) VALUES
('admin', 'admin1234', 'Admin', 'User', 'admin'),
('Ali4', 'ali1234', 'Ali', 'Alghamdi', 'student'),
('Doaa5', 'doaa1234', 'Doaa', 'Alhejaili', 'student'),
('Layali6', 'layali1234', 'Layali', 'Alawartani', 'student'),
('Lina2', 'lina1234', 'Lina', 'Alanazi', 'student'),
('Lujain3', 'lujain1234', 'Lujain', 'Alqarni', 'student'),
('Sara1', 'sara1234', 'Sara', 'Alharbi', 'student');

--
-- Indexes for dumped tables
--

--
-- فهارس للجدول `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`announcement_id`),
  ADD KEY `group_id` (`group_id`),
  ADD KEY `author_username` (`author_username`);

--
-- فهارس للجدول `memberships`
--
ALTER TABLE `memberships`
  ADD PRIMARY KEY (`membership_id`),
  ADD UNIQUE KEY `group_id` (`group_id`,`username`),
  ADD KEY `username` (`username`);

--
-- فهارس للجدول `study_groups`
--
ALTER TABLE `study_groups`
  ADD PRIMARY KEY (`group_id`),
  ADD KEY `subject_code` (`subject_code`),
  ADD KEY `creator_username` (`creator_username`);

--
-- فهارس للجدول `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`subject_code`);

--
-- فهارس للجدول `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `announcement_id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `memberships`
--
ALTER TABLE `memberships`
  MODIFY `membership_id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `study_groups`
--
ALTER TABLE `study_groups`
  MODIFY `group_id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- القيود المفروضة على الجداول الملقاة
--

--
-- قيود الجداول `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`group_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `announcements_ibfk_2` FOREIGN KEY (`author_username`) REFERENCES `users` (`username`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- قيود الجداول `memberships`
--
ALTER TABLE `memberships`
  ADD CONSTRAINT `memberships_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`group_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `memberships_ibfk_2` FOREIGN KEY (`username`) REFERENCES `users` (`username`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- قيود الجداول `study_groups`
--
ALTER TABLE `study_groups`
  ADD CONSTRAINT `study_groups_ibfk_1` FOREIGN KEY (`subject_code`) REFERENCES `subjects` (`subject_code`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `study_groups_ibfk_2` FOREIGN KEY (`creator_username`) REFERENCES `users` (`username`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
