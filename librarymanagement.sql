-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 03, 2026 at 04:39 PM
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
-- Database: `librarymanagement`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `subject_type` varchar(255) DEFAULT NULL,
  `subject_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `ip_address` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `subject_type`, `subject_id`, `description`, `ip_address`, `created_at`, `updated_at`) VALUES
(1, 1, 'book.issued', 'App\\Models\\Loan', 1, 'Copy #1 issued to user #2.', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(2, 1, 'book.issued', 'App\\Models\\Loan', 2, 'Copy #29 issued to user #2.', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(3, 1, 'fine.charged', 'App\\Models\\Fine', 1, '35.00 Tk fine charged to user #2 (5 days late).', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(4, 1, 'book.issued', 'App\\Models\\Loan', 3, 'Copy #6 issued to user #2.', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(5, 1, 'book.issued', 'App\\Models\\Loan', 4, 'Copy #36 issued to user #3.', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(6, 1, 'fine.charged', 'App\\Models\\Fine', 2, '25.00 Tk fine charged to user #3 (4 days late).', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(7, 1, 'book.issued', 'App\\Models\\Loan', 5, 'Copy #39 issued to user #3.', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(8, 1, 'book.issued', 'App\\Models\\Loan', 6, 'Copy #44 issued to user #4.', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(9, 1, 'book.issued', 'App\\Models\\Loan', 7, 'Copy #70 issued to user #4.', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(10, 1, 'book.issued', 'App\\Models\\Loan', 8, 'Copy #59 issued to user #4.', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(11, 1, 'lost_book.reported', 'App\\Models\\LostBook', 1, 'Copy #59 reported lost by user #4.', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(12, 1, 'book.reported_lost', 'App\\Models\\Loan', 8, 'Copy #59 reported lost by user #4.', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(13, 1, 'lost_book.resolved', 'App\\Models\\LostBook', 1, 'Case resolved via payment for user #4.', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(14, 1, 'reservation.requested', 'App\\Models\\Reservation', 1, 'User #3 requested a reservation for book #17 (awaiting approval).', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(15, 1, 'reservation.approved', 'App\\Models\\Reservation', 1, 'Request approved; user #3 joined the queue at position 1.', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(16, 1, 'reservation.requested', 'App\\Models\\Reservation', 2, 'User #5 requested a reservation for book #17 (awaiting approval).', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(17, 1, 'reservation.approved', 'App\\Models\\Reservation', 2, 'Request approved; user #5 joined the queue at position 2.', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(18, 1, 'reservation.requested', 'App\\Models\\Reservation', 3, 'User #2 requested a reservation for book #17 (awaiting approval).', '127.0.0.1', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(19, 3, 'reservation.requested', 'App\\Models\\Reservation', 4, 'User #3 requested a reservation for book #1 (awaiting approval).', '127.0.0.1', '2026-07-02 03:47:45', '2026-07-02 03:47:45'),
(20, 1, 'reservation.ready', 'App\\Models\\Reservation', 4, 'Copy held for user #3, pickup deadline 2026-07-03 09:48:20.', '127.0.0.1', '2026-07-02 03:48:20', '2026-07-02 03:48:20'),
(21, 1, 'reservation.approved', 'App\\Models\\Reservation', 3, 'Request approved; user #2 joined the queue at position 3.', '127.0.0.1', '2026-07-02 03:48:47', '2026-07-02 03:48:47'),
(22, NULL, 'reservation.requested', 'App\\Models\\Reservation', 5, 'User #4 requested a reservation for book #17 (awaiting approval).', '127.0.0.1', '2026-07-02 03:48:49', '2026-07-02 03:48:49'),
(23, 1, 'reservation.rejected', 'App\\Models\\Reservation', 5, 'Request from user #4 rejected.', '127.0.0.1', '2026-07-02 03:48:50', '2026-07-02 03:48:50'),
(24, 1, 'book.issued', 'App\\Models\\Loan', 9, 'Copy #1 issued to user #3.', '127.0.0.1', '2026-07-02 03:49:16', '2026-07-02 03:49:16'),
(25, 1, 'reservation.fulfilled', 'App\\Models\\Reservation', 4, 'User #3 picked up their reserved copy.', '127.0.0.1', '2026-07-02 03:49:16', '2026-07-02 03:49:16'),
(26, 10, 'reservation.requested', 'App\\Models\\Reservation', 6, 'User #10 requested a reservation for book #10 (awaiting approval).', '127.0.0.1', '2026-07-02 03:55:12', '2026-07-02 03:55:12'),
(27, 1, 'reservation.ready', 'App\\Models\\Reservation', 6, 'Copy held for user #10, pickup deadline 2026-07-03 10:19:11.', '127.0.0.1', '2026-07-02 04:19:11', '2026-07-02 04:19:11'),
(28, 1, 'book.issued', 'App\\Models\\Loan', 10, 'Copy #24 issued to user #10.', '127.0.0.1', '2026-07-02 04:19:34', '2026-07-02 04:19:34'),
(29, 1, 'reservation.fulfilled', 'App\\Models\\Reservation', 6, 'User #10 picked up their reserved copy.', '127.0.0.1', '2026-07-02 04:19:34', '2026-07-02 04:19:34'),
(30, 1, 'book.issued', 'App\\Models\\Loan', 11, 'Copy #73 issued to user #13.', '127.0.0.1', '2026-07-05 22:22:43', '2026-07-05 22:22:43'),
(31, 1, 'lost_book.reported', 'App\\Models\\LostBook', 2, 'Copy #36 reported lost by user #3.', '127.0.0.1', '2026-07-05 22:28:33', '2026-07-05 22:28:33'),
(32, 1, 'book.reported_lost', 'App\\Models\\Loan', 4, 'Copy #36 reported lost by user #3.', '127.0.0.1', '2026-07-05 22:28:33', '2026-07-05 22:28:33'),
(33, 1, 'lost_book.reported', 'App\\Models\\LostBook', 3, 'Copy #24 reported lost by user #10.', '127.0.0.1', '2026-07-05 22:33:06', '2026-07-05 22:33:06'),
(34, 1, 'book.reported_lost', 'App\\Models\\Loan', 10, 'Copy #24 reported lost by user #10.', '127.0.0.1', '2026-07-05 22:33:06', '2026-07-05 22:33:06'),
(35, 1, 'lost_book.resolved', 'App\\Models\\LostBook', 3, 'Case resolved via payment for user #10.', '127.0.0.1', '2026-07-05 22:33:30', '2026-07-05 22:33:30'),
(36, 1, 'lost_book.reported', 'App\\Models\\LostBook', 4, 'Copy #73 reported lost by user #13.', '127.0.0.1', '2026-07-05 22:47:47', '2026-07-05 22:47:47'),
(37, 1, 'book.reported_lost', 'App\\Models\\Loan', 11, 'Copy #73 reported lost by user #13.', '127.0.0.1', '2026-07-05 22:47:47', '2026-07-05 22:47:47'),
(38, 1, 'book.returned', 'App\\Models\\Loan', 3, 'Copy #6 returned by user #2.', '127.0.0.1', '2026-07-05 22:49:07', '2026-07-05 22:49:07'),
(39, 1, 'book.issued', 'App\\Models\\Loan', 12, 'Copy #82 issued to user #13.', '127.0.0.1', '2026-07-05 22:57:58', '2026-07-05 22:57:58'),
(40, 1, 'book.issued', 'App\\Models\\Loan', 13, 'Copy #66 issued to user #10.', '127.0.0.1', '2026-07-05 22:59:58', '2026-07-05 22:59:58'),
(41, 14, 'reservation.requested', 'App\\Models\\Reservation', 7, 'User #14 requested a reservation for book #33 (awaiting approval).', '127.0.0.1', '2026-07-06 00:05:20', '2026-07-06 00:05:20'),
(42, 14, 'reservation.cancelled', 'App\\Models\\Reservation', 7, 'Reservation for user #14 cancelled.', '127.0.0.1', '2026-07-06 00:05:35', '2026-07-06 00:05:35'),
(43, 14, 'reservation.requested', 'App\\Models\\Reservation', 8, 'User #14 requested a reservation for book #13 (awaiting approval).', '127.0.0.1', '2026-07-06 00:06:14', '2026-07-06 00:06:14'),
(44, 1, 'reservation.ready', 'App\\Models\\Reservation', 8, 'Copy held for user #14, pickup deadline 2026-07-07 06:06:49.', '127.0.0.1', '2026-07-06 00:06:49', '2026-07-06 00:06:49'),
(45, 1, 'book.issued', 'App\\Models\\Loan', 14, 'Copy #34 issued to user #14.', '127.0.0.1', '2026-07-06 00:07:36', '2026-07-06 00:07:36'),
(46, 1, 'book.issued', 'App\\Models\\Loan', 15, 'Copy #62 issued to user #13.', '127.0.0.1', '2026-07-06 00:21:43', '2026-07-06 00:21:43'),
(47, 1, 'book.returned', 'App\\Models\\Loan', 15, 'Copy #62 returned by user #13.', '127.0.0.1', '2026-07-06 00:21:52', '2026-07-06 00:21:52'),
(48, 15, 'reservation.requested', 'App\\Models\\Reservation', 9, 'User #15 requested a reservation for book #35 (awaiting approval).', '127.0.0.1', '2026-07-06 00:41:02', '2026-07-06 00:41:02'),
(49, 1, 'reservation.ready', 'App\\Models\\Reservation', 9, 'Copy held for user #15, pickup deadline 2026-07-07 06:41:21.', '127.0.0.1', '2026-07-06 00:41:21', '2026-07-06 00:41:21'),
(50, 1, 'book.issued', 'App\\Models\\Loan', 16, 'Copy #90 issued to user #15.', '127.0.0.1', '2026-07-06 00:45:24', '2026-07-06 00:45:24'),
(51, 1, 'reservation.fulfilled', 'App\\Models\\Reservation', 9, 'User #15 picked up their reserved copy.', '127.0.0.1', '2026-07-06 00:45:24', '2026-07-06 00:45:24'),
(52, 1, 'book.issued', 'App\\Models\\Loan', 17, 'Copy #33 issued to user #14.', '127.0.0.1', '2026-07-06 00:47:15', '2026-07-06 00:47:15'),
(53, 1, 'reservation.fulfilled', 'App\\Models\\Reservation', 8, 'User #14 picked up their reserved copy.', '127.0.0.1', '2026-07-06 00:47:15', '2026-07-06 00:47:15'),
(54, 1, 'lost_book.reported', 'App\\Models\\LostBook', 5, 'Copy #90 reported lost by user #15.', '127.0.0.1', '2026-07-06 00:49:23', '2026-07-06 00:49:23'),
(55, 1, 'book.reported_lost', 'App\\Models\\Loan', 16, 'Copy #90 reported lost by user #15.', '127.0.0.1', '2026-07-06 00:49:23', '2026-07-06 00:49:23'),
(56, 1, 'book.returned', 'App\\Models\\Loan', 7, 'Copy #70 returned by user #4.', '127.0.0.1', '2026-07-06 00:53:50', '2026-07-06 00:53:50'),
(57, 1, 'fine.charged', 'App\\Models\\Fine', 3, '10.00 Tk fine charged to user #4 (2 days late).', '127.0.0.1', '2026-07-06 00:53:50', '2026-07-06 00:53:50'),
(58, 1, 'book.returned', 'App\\Models\\Loan', 14, 'Copy #34 returned by user #14.', '127.0.0.1', '2026-07-06 00:54:55', '2026-07-06 00:54:55'),
(59, 1, 'fine.charged', 'App\\Models\\Fine', 4, '5.00 Tk fine charged to user #14 (1 days late).', '127.0.0.1', '2026-07-06 00:54:55', '2026-07-06 00:54:55'),
(60, NULL, 'membership.upgrade_requested', 'App\\Models\\MembershipRequest', 1, 'User #16 requested the Standard plan (200.00 Tk payable at the desk).', '127.0.0.1', '2026-07-06 02:23:09', '2026-07-06 02:23:09'),
(61, 1, 'membership.upgrade_approved', 'App\\Models\\MembershipRequest', 1, 'Payment received; user #16 activated on the Standard plan.', '127.0.0.1', '2026-07-06 02:23:31', '2026-07-06 02:23:31'),
(62, 14, 'membership.upgrade_requested', 'App\\Models\\MembershipRequest', 2, 'User #14 requested the Standard plan (200.00 Tk payable at the desk).', '127.0.0.1', '2026-07-06 02:26:29', '2026-07-06 02:26:29'),
(63, 1, 'membership.upgrade_approved', 'App\\Models\\MembershipRequest', 2, 'Payment received; user #14 activated on the Standard plan.', '127.0.0.1', '2026-07-06 02:27:06', '2026-07-06 02:27:06'),
(64, NULL, 'membership.auto_downgraded', 'App\\Models\\Membership', 19, 'Premium plan renewal fee not paid by 04 Jul 2026; user #17 automatically moved to the free Basic plan.', '127.0.0.1', '2026-07-06 02:33:48', '2026-07-06 02:33:48'),
(65, 18, 'membership.upgrade_requested', 'App\\Models\\MembershipRequest', 3, 'User #18 requested the Standard plan (200.00 Tk payable at the desk).', '127.0.0.1', '2026-07-06 02:54:38', '2026-07-06 02:54:38'),
(66, 1, 'membership.upgrade_approved', 'App\\Models\\MembershipRequest', 3, 'Payment received; user #18 activated on the Standard plan.', '127.0.0.1', '2026-07-06 02:54:58', '2026-07-06 02:54:58'),
(67, 19, 'reservation.requested', 'App\\Models\\Reservation', 10, 'User #19 requested a reservation for book #34 (awaiting approval).', '127.0.0.1', '2026-07-07 01:18:47', '2026-07-07 01:18:47'),
(68, 19, 'membership.upgrade_requested', 'App\\Models\\MembershipRequest', 4, 'User #19 requested the Standard plan (200.00 Tk payable at the desk).', '127.0.0.1', '2026-07-07 01:19:13', '2026-07-07 01:19:13'),
(69, 1, 'reservation.ready', 'App\\Models\\Reservation', 10, 'Copy held for user #19, pickup deadline 2026-07-08 07:20:07.', '127.0.0.1', '2026-07-07 01:20:07', '2026-07-07 01:20:07'),
(70, 1, 'membership.upgrade_approved', 'App\\Models\\MembershipRequest', 4, 'Payment received; user #19 activated on the Standard plan.', '127.0.0.1', '2026-07-07 01:20:34', '2026-07-07 01:20:34'),
(71, 1, 'book.issued', 'App\\Models\\Loan', 18, 'Copy #84 issued to user #19.', '127.0.0.1', '2026-07-07 02:03:23', '2026-07-07 02:03:23'),
(72, 1, 'book.returned', 'App\\Models\\Loan', 18, 'Copy #84 returned by user #19.', '127.0.0.1', '2026-07-07 02:46:14', '2026-07-07 02:46:14'),
(73, 1, 'fine.charged', 'App\\Models\\Fine', 5, '5.00 Tk fine charged to user #19 (1 days late).', '127.0.0.1', '2026-07-07 02:46:14', '2026-07-07 02:46:14'),
(74, 1, 'fine.paid', 'App\\Models\\Fine', 3, '10.00 Tk fine paid by user #4.', '127.0.0.1', '2026-07-07 02:46:26', '2026-07-07 02:46:26'),
(75, 1, 'fine.waived', 'App\\Models\\Fine', 4, '5.00 Tk fine waived for user #14.', '127.0.0.1', '2026-07-07 02:46:37', '2026-07-07 02:46:37'),
(76, 1, 'lost_book.reported', 'App\\Models\\LostBook', 6, 'Copy #33 reported lost by user #14.', '127.0.0.1', '2026-07-07 02:50:52', '2026-07-07 02:50:52'),
(77, 1, 'book.reported_lost', 'App\\Models\\Loan', 17, 'Copy #33 reported lost by user #14.', '127.0.0.1', '2026-07-07 02:50:52', '2026-07-07 02:50:52'),
(78, 1, 'lost_book.resolved', 'App\\Models\\LostBook', 4, 'Case resolved via replacement for user #13.', '127.0.0.1', '2026-07-07 02:52:15', '2026-07-07 02:52:15'),
(79, 13, 'lost_book.reported', 'App\\Models\\LostBook', 7, 'Copy #82 reported lost by user #13.', '127.0.0.1', '2026-07-07 22:50:01', '2026-07-07 22:50:01'),
(80, 13, 'book.reported_lost', 'App\\Models\\Loan', 12, 'Copy #82 reported lost by user #13.', '127.0.0.1', '2026-07-07 22:50:01', '2026-07-07 22:50:01');

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `isbn` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `genre` varchar(255) DEFAULT NULL,
  `publisher` varchar(255) DEFAULT NULL,
  `published_year` smallint(5) UNSIGNED DEFAULT NULL,
  `description` text DEFAULT NULL,
  `cover_image_path` varchar(255) DEFAULT NULL,
  `market_price` decimal(8,2) NOT NULL DEFAULT 0.00,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`id`, `isbn`, `title`, `author`, `genre`, `publisher`, `published_year`, `description`, `cover_image_path`, `market_price`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, '9780132350884', 'Clean Code', 'Robert C. Martin', 'Computer Science', 'Prentice Hall', 2008, '\"Clean Code\" by Robert C. Martin - a Computer Science title in the library\'s collection.', NULL, 1450.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(2, '9780201616224', 'The Pragmatic Programmer', 'Andrew Hunt & David Thomas', 'Computer Science', 'Addison-Wesley', 1999, '\"The Pragmatic Programmer\" by Andrew Hunt & David Thomas - a Computer Science title in the library\'s collection.', NULL, 1350.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(3, '9780262033848', 'Introduction to Algorithms', 'Thomas H. Cormen', 'Computer Science', 'MIT Press', 2009, '\"Introduction to Algorithms\" by Thomas H. Cormen - a Computer Science title in the library\'s collection.', NULL, 2200.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(4, '9780201633610', 'Design Patterns', 'Erich Gamma et al.', 'Computer Science', 'Addison-Wesley', 1994, '\"Design Patterns\" by Erich Gamma et al. - a Computer Science title in the library\'s collection.', NULL, 1600.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(5, '9780262510875', 'Structure and Interpretation of Computer Programs', 'Harold Abelson', 'Computer Science', 'MIT Press', 1996, '\"Structure and Interpretation of Computer Programs\" by Harold Abelson - a Computer Science title in the library\'s collection.', NULL, 1750.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(6, '9781285741550', 'Calculus', 'James Stewart', 'Mathematics', 'Cengage', 2015, '\"Calculus\" by James Stewart - a Mathematics title in the library\'s collection.', NULL, 1900.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(7, '9780980232714', 'Linear Algebra and Its Applications', 'Gilbert Strang', 'Mathematics', 'Wellesley-Cambridge', 2016, '\"Linear Algebra and Its Applications\" by Gilbert Strang - a Mathematics title in the library\'s collection.', NULL, 1700.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(8, '9780321794772', 'A First Course in Probability', 'Sheldon Ross', 'Mathematics', 'Pearson', 2012, '\"A First Course in Probability\" by Sheldon Ross - a Mathematics title in the library\'s collection.', NULL, 1550.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(9, '9781118230718', 'Fundamentals of Physics', 'David Halliday', 'Physics', 'Wiley', 2013, '\"Fundamentals of Physics\" by David Halliday - a Physics title in the library\'s collection.', NULL, 2100.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(10, '9780553380163', 'A Brief History of Time', 'Stephen Hawking', 'Physics', 'Bantam Books', 1998, '\"A Brief History of Time\" by Stephen Hawking - a Physics title in the library\'s collection.', NULL, 900.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(11, '9780465025275', 'The Feynman Lectures on Physics', 'Richard P. Feynman', 'Physics', 'Basic Books', 2011, '\"The Feynman Lectures on Physics\" by Richard P. Feynman - a Physics title in the library\'s collection.', NULL, 2400.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(12, '9780451524935', '1984', 'George Orwell', 'Literature', 'Signet Classic', 1950, '\"1984\" by George Orwell - a Literature title in the library\'s collection.', NULL, 450.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(13, '9780061120084', 'To Kill a Mockingbird', 'Harper Lee', 'Literature', 'Harper Perennial', 1960, '\"To Kill a Mockingbird\" by Harper Lee - a Literature title in the library\'s collection.', NULL, 500.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(14, '9781503290563', 'Pride and Prejudice', 'Jane Austen', 'Literature', 'Independently Published', 1813, '\"Pride and Prejudice\" by Jane Austen - a Literature title in the library\'s collection.', NULL, 400.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(15, '9780743273565', 'The Great Gatsby', 'F. Scott Fitzgerald', 'Literature', 'Scribner', 1925, '\"The Great Gatsby\" by F. Scott Fitzgerald - a Literature title in the library\'s collection.', NULL, 480.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(16, '9780060883287', 'One Hundred Years of Solitude', 'Gabriel Garcia Marquez', 'Literature', 'Harper Perennial', 1967, '\"One Hundred Years of Solitude\" by Gabriel Garcia Marquez - a Literature title in the library\'s collection.', NULL, 550.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(17, '9780062316097', 'Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', 'History', 'Harper', 2015, '\"Sapiens: A Brief History of Humankind\" by Yuval Noah Harari - a History title in the library\'s collection.', NULL, 850.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(18, '9780393317558', 'Guns, Germs, and Steel', 'Jared Diamond', 'History', 'W. W. Norton', 1997, '\"Guns, Germs, and Steel\" by Jared Diamond - a History title in the library\'s collection.', NULL, 800.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(19, '9780062397347', 'A People\'s History of the United States', 'Howard Zinn', 'History', 'Harper Perennial', 1980, '\"A People\'s History of the United States\" by Howard Zinn - a History title in the library\'s collection.', NULL, 750.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(20, '9780307887894', 'The Lean Startup', 'Eric Ries', 'Business', 'Crown Business', 2011, '\"The Lean Startup\" by Eric Ries - a Business title in the library\'s collection.', NULL, 700.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(21, '9780066620992', 'Good to Great', 'Jim Collins', 'Business', 'HarperBusiness', 2001, '\"Good to Great\" by Jim Collins - a Business title in the library\'s collection.', NULL, 650.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(22, '9780804139298', 'Zero to One', 'Peter Thiel', 'Business', 'Crown Business', 2014, '\"Zero to One\" by Peter Thiel - a Business title in the library\'s collection.', NULL, 600.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(23, '9780140449334', 'Meditations', 'Marcus Aurelius', 'Philosophy', 'Penguin Classics', 2006, '\"Meditations\" by Marcus Aurelius - a Philosophy title in the library\'s collection.', NULL, 400.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(24, '9780872201361', 'The Republic', 'Plato', 'Philosophy', 'Hackett', 1992, '\"The Republic\" by Plato - a Philosophy title in the library\'s collection.', NULL, 450.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(25, '9780140441185', 'Thus Spoke Zarathustra', 'Friedrich Nietzsche', 'Philosophy', 'Penguin Classics', 1961, '\"Thus Spoke Zarathustra\" by Friedrich Nietzsche - a Philosophy title in the library\'s collection.', NULL, 480.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(26, '9780199291151', 'The Selfish Gene', 'Richard Dawkins', 'Biology', 'Oxford University Press', 1976, '\"The Selfish Gene\" by Richard Dawkins - a Biology title in the library\'s collection.', NULL, 700.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(27, '9781590180528', 'On the Origin of Species', 'Charles Darwin', 'Biology', 'Signet Classics', 1859, '\"On the Origin of Species\" by Charles Darwin - a Biology title in the library\'s collection.', NULL, 550.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(28, '9781118885840', 'Engineering Mechanics: Statics', 'J. L. Meriam', 'Engineering', 'Wiley', 2015, '\"Engineering Mechanics: Statics\" by J. L. Meriam - a Engineering title in the library\'s collection.', NULL, 1900.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(29, '9780190078864', 'Fundamentals of Engineering Economics', 'Chan S. Park', 'Engineering', 'Pearson', 2018, '\"Fundamentals of Engineering Economics\" by Chan S. Park - a Engineering title in the library\'s collection.', NULL, 1450.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(30, '9780062301239', 'Freakonomics', 'Steven D. Levitt & Stephen J. Dubner', 'Economics', 'William Morrow', 2005, '\"Freakonomics\" by Steven D. Levitt & Stephen J. Dubner - a Economics title in the library\'s collection.', NULL, 600.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(31, '9780486408955', 'The Wealth of Nations', 'Adam Smith', 'Economics', 'Dover Publications', 1776, '\"The Wealth of Nations\" by Adam Smith - a Economics title in the library\'s collection.', NULL, 500.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(32, '9781305585126', 'Principles of Economics', 'N. Gregory Mankiw', 'Economics', 'Cengage', 2017, '\"Principles of Economics\" by N. Gregory Mankiw - a Economics title in the library\'s collection.', NULL, 1850.00, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(33, '97804515249388', 'opekkha', 'Humayun Ahmed', 'Literature', 'Onnokothon', 1998, NULL, NULL, 250.00, NULL, '2026-07-05 22:52:53', '2026-07-05 22:52:53'),
(34, '9780451524936', 'Matal hawa', 'Humayun Ahmed', 'Literature', 'Onnokothon', 2002, NULL, NULL, 369.99, NULL, '2026-07-05 22:56:22', '2026-07-05 22:56:22'),
(35, '9781118230717', 'Days At The Toranaqo Cafe', 'Wasi Ahmed', 'Literature', 'premium publication', 2024, NULL, NULL, 400.00, NULL, '2026-07-06 00:35:01', '2026-07-06 00:35:01'),
(36, '97811182307165', 'kothao keu nei', 'Humayun Ahmed', 'Literature', 'Kakoli prokashoni', 2003, NULL, NULL, 400.00, NULL, '2026-07-07 01:22:38', '2026-07-07 01:22:38');

-- --------------------------------------------------------

--
-- Table structure for table `book_copies`
--

CREATE TABLE `book_copies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `book_id` bigint(20) UNSIGNED NOT NULL,
  `copy_code` varchar(255) NOT NULL,
  `status` enum('available','on_loan','reserved','lost','damaged','withdrawn') NOT NULL DEFAULT 'available',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `book_copies`
--

INSERT INTO `book_copies` (`id`, `book_id`, `copy_code`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, '9780132350884-0001', 'on_loan', '2026-07-02 03:42:41', '2026-07-02 03:49:16'),
(2, 1, '9780132350884-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(3, 1, '9780132350884-0003', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(4, 2, '9780201616224-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(5, 2, '9780201616224-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(6, 3, '9780262033848-0001', 'available', '2026-07-02 03:42:41', '2026-07-05 22:49:07'),
(7, 3, '9780262033848-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(8, 3, '9780262033848-0003', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(9, 3, '9780262033848-0004', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(10, 4, '9780201633610-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(11, 4, '9780201633610-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(12, 5, '9780262510875-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(13, 5, '9780262510875-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(14, 6, '9781285741550-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(15, 6, '9781285741550-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(16, 6, '9781285741550-0003', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(17, 7, '9780980232714-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(18, 7, '9780980232714-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(19, 8, '9780321794772-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(20, 8, '9780321794772-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(21, 9, '9781118230718-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(22, 9, '9781118230718-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(23, 9, '9781118230718-0003', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(24, 10, '9780553380163-0001', 'lost', '2026-07-02 03:42:41', '2026-07-05 22:33:06'),
(25, 10, '9780553380163-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(26, 10, '9780553380163-0003', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(27, 11, '9780465025275-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(28, 11, '9780465025275-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(29, 12, '9780451524935-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(30, 12, '9780451524935-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(31, 12, '9780451524935-0003', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(32, 12, '9780451524935-0004', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(33, 13, '9780061120084-0001', 'lost', '2026-07-02 03:42:41', '2026-07-07 02:50:52'),
(34, 13, '9780061120084-0002', 'available', '2026-07-02 03:42:41', '2026-07-06 00:54:55'),
(35, 13, '9780061120084-0003', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(36, 14, '9781503290563-0001', 'lost', '2026-07-02 03:42:41', '2026-07-05 22:28:33'),
(37, 14, '9781503290563-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(38, 14, '9781503290563-0003', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(39, 15, '9780743273565-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(40, 15, '9780743273565-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(41, 15, '9780743273565-0003', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(42, 16, '9780060883287-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(43, 16, '9780060883287-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(44, 17, '9780062316097-0001', 'on_loan', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(45, 18, '9780393317558-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(46, 18, '9780393317558-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(47, 19, '9780062397347-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(48, 19, '9780062397347-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(49, 20, '9780307887894-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(50, 20, '9780307887894-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(51, 20, '9780307887894-0003', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(52, 21, '9780066620992-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(53, 21, '9780066620992-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(54, 22, '9780804139298-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(55, 22, '9780804139298-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(56, 22, '9780804139298-0003', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(57, 23, '9780140449334-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(58, 23, '9780140449334-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(59, 24, '9780872201361-0001', 'lost', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(60, 25, '9780140441185-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(61, 25, '9780140441185-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(62, 26, '9780199291151-0001', 'available', '2026-07-02 03:42:41', '2026-07-06 00:21:52'),
(63, 26, '9780199291151-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(64, 27, '9781590180528-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(65, 27, '9781590180528-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(66, 28, '9781118885840-0001', 'on_loan', '2026-07-02 03:42:41', '2026-07-05 22:59:58'),
(67, 28, '9781118885840-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(68, 29, '9780190078864-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(69, 29, '9780190078864-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(70, 30, '9780062301239-0001', 'available', '2026-07-02 03:42:41', '2026-07-06 00:53:50'),
(71, 30, '9780062301239-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(72, 30, '9780062301239-0003', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(73, 31, '9780486408955-0001', 'lost', '2026-07-02 03:42:41', '2026-07-05 22:47:47'),
(74, 32, '9781305585126-0001', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(75, 32, '9781305585126-0002', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(76, 32, '9781305585126-0003', 'available', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(77, 33, '97804515249388-0001', 'available', '2026-07-05 22:52:53', '2026-07-05 22:52:53'),
(78, 33, '97804515249388-0002', 'available', '2026-07-05 22:52:53', '2026-07-05 22:52:53'),
(79, 33, '97804515249388-0003', 'available', '2026-07-05 22:52:53', '2026-07-05 22:52:53'),
(80, 33, '97804515249388-0004', 'available', '2026-07-05 22:52:53', '2026-07-05 22:52:53'),
(81, 33, '97804515249388-0005', 'available', '2026-07-05 22:52:53', '2026-07-05 22:52:53'),
(82, 34, '9780451524936-0001', 'lost', '2026-07-05 22:56:22', '2026-07-07 22:50:02'),
(83, 34, '9780451524936-0002', 'reserved', '2026-07-05 22:56:22', '2026-07-07 01:20:07'),
(84, 34, '9780451524936-0003', 'available', '2026-07-05 22:56:22', '2026-07-07 02:46:14'),
(85, 34, '9780451524936-0004', 'available', '2026-07-05 22:56:22', '2026-07-05 22:56:22'),
(86, 34, '9780451524936-0005', 'available', '2026-07-05 22:56:22', '2026-07-05 22:56:22'),
(87, 34, '9780451524936-0006', 'available', '2026-07-05 22:56:22', '2026-07-05 22:56:22'),
(88, 34, '9780451524936-0007', 'available', '2026-07-05 22:56:22', '2026-07-05 22:56:22'),
(89, 34, '9780451524936-0008', 'available', '2026-07-05 22:56:22', '2026-07-05 22:56:22'),
(90, 35, '9781118230717-0001', 'lost', '2026-07-06 00:35:01', '2026-07-06 00:49:23'),
(91, 35, '9781118230717-0002', 'available', '2026-07-06 00:35:01', '2026-07-06 00:35:01'),
(92, 35, '9781118230717-0003', 'available', '2026-07-06 00:35:01', '2026-07-06 00:35:01'),
(93, 35, '9781118230717-0004', 'available', '2026-07-06 00:35:01', '2026-07-06 00:35:01'),
(94, 35, '9781118230717-0005', 'available', '2026-07-06 00:35:01', '2026-07-06 00:35:01'),
(95, 35, '9781118230717-0006', 'available', '2026-07-06 00:35:01', '2026-07-06 00:35:01'),
(96, 35, '9781118230717-0007', 'available', '2026-07-06 00:35:01', '2026-07-06 00:35:01'),
(97, 36, '97811182307165-0001', 'available', '2026-07-07 01:22:38', '2026-07-07 01:22:38'),
(98, 36, '97811182307165-0002', 'available', '2026-07-07 01:22:38', '2026-07-07 01:22:38'),
(99, 36, '97811182307165-0003', 'available', '2026-07-07 01:22:38', '2026-07-07 01:22:38'),
(100, 36, '97811182307165-0004', 'available', '2026-07-07 01:22:38', '2026-07-07 01:22:38'),
(101, 36, '97811182307165-0005', 'available', '2026-07-07 01:22:38', '2026-07-07 01:22:38'),
(102, 31, '9780486408955-0002', 'available', '2026-07-07 02:52:15', '2026-07-07 02:52:15');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('smart-library-cache-mimtania328@gmail.com|127.0.0.1', 'i:1;', 1783324944),
('smart-library-cache-mimtania328@gmail.com|127.0.0.1:timer', 'i:1783324943;', 1783324944);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chatbot_logs`
--

CREATE TABLE `chatbot_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `message` text NOT NULL,
  `matched_intent` varchar(255) DEFAULT NULL,
  `response` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chatbot_logs`
--

INSERT INTO `chatbot_logs` (`id`, `user_id`, `message`, `matched_intent`, `response`, `created_at`, `updated_at`) VALUES
(1, 1, 'suggest me a book related about cooding', 'unrecognized', 'I\'m not sure how to help with that yet. You can ask me about: your due dates, fines, reservations, reputation score, membership limits, how to reserve a book, how to report a lost book, or whether a title is available.', '2026-07-06 00:30:22', '2026-07-06 00:30:22'),
(2, 14, 'suggest me a scifi book', 'unrecognized', 'I\'m not sure how to help with that yet. You can ask me about: your due dates, fines, reservations, reputation score, membership limits, how to reserve a book, how to report a lost book, or whether a title is available.', '2026-07-06 00:57:35', '2026-07-06 00:57:35'),
(3, 3, 'recommend me some physics books to learn from', 'unrecognized', 'I\'m not sure how to help with that yet. You can ask me about: your due dates, fines, reservations, reputation score, membership limits, how to reserve a book, how to report a lost book, or whether a title is available.', '2026-07-06 01:26:06', '2026-07-06 01:26:06'),
(4, 3, 'do i have any fines', 'fine_lookup', 'You have 1 unpaid fine(s) totalling 25.00 Tk. Fines are 5 Tk/day for days 1-3 late, 10 Tk/day for days 4-10, and 20 Tk/day from day 11 onward. Please settle these at the library desk.', '2026-07-06 01:26:06', '2026-07-06 01:26:06'),
(5, 1, 'hi', 'greeting', 'Hello! I\'m your AI Librarian. Ask me about your due dates, fines, reservations, reputation score, membership limits - or for book recommendations and learning advice.', '2026-07-06 01:46:35', '2026-07-06 01:46:35'),
(6, 14, 'hi', 'greeting', 'Hello! I\'m your AI Librarian. Ask me about your due dates, fines, reservations, reputation score, membership limits - or for book recommendations and learning advice.', '2026-07-06 01:46:59', '2026-07-06 01:46:59'),
(7, 14, 'I want to learn python, do you have any book for that?', 'ai_generated', '<think>\nOkay, the user wants to learn Python. Let me check the catalog. Hmm, the available books are listed, but I don\'t see any Python-specific titles. The Computer Science section has books like Clean Code, The Pragmatic Programmer, Introduction to Algorithms, Design Patterns, and Structure and Interpretation of Computer Programs. None of these are specifically about Python. \n\nWait, maybe the user is looking for programming books in general. Even though they mentioned Python, the available resources might not have Python books. I should inform them that we don\'t have Python books in the catalog but suggest the available CS books that could help with programming concepts.\n\nAlso, the user is on the Basic plan, so they can borrow up to two books. Maybe recommend some of the CS books that are more foundational. The Pragmatic Programmer is a good one for general programming practices. Clean Code is about writing good code, which applies to any language. Introduction to Algorithms is more about algorithms, which is essential for programming.\n\nI should mention that while these aren\'t Python-specific, they can still be helpful. Additionally, offer to help with reservations if they want to check out any of these books. Maybe suggest they look into online resources for Python since the library doesn\'t have the specific books. But since I can\'t provide external links, just a general suggestion would work. Make sure to keep the tone friendly and helpful.\n</think>\n\nI currently don\'t see Python-specific books in our catalog, but we have excellent foundational programming/CS books that will help you learn coding concepts applicable to Python! For example:  \n- **\"Clean Code\" by Robert C. Martin** (in our catalog) teaches clear, maintainable coding practices.  \n- **\"The Pragmatic Programmer\"** (catalog) offers practical programming wisdom.  \n\nWhile not Python-focused, these books build strong programming fundamentals. If you\'d like, I can help you reserve either of these (since you’re on the Basic plan, you can borrow 2 books at a time). For Python-specific resources, you might also explore free online tutorials (e.g., official Python docs, Codecademy), and let me know if you want study tips for combining books with online learning! 😊', '2026-07-06 01:47:23', '2026-07-06 01:47:23'),
(8, 14, 'keep the answer short', 'ai_generated', '<think>\nOkay, the user wants me to keep the answer short. Let me see. They mentioned they\'re on the Basic plan with 2 books at a time for 7 days. I should acknowledge their request and maybe offer help. Maybe something like, \"Sure! Let me know what you need.\" That\'s concise and friendly. No need for extra details unless they ask more. Just make sure to stay polite and open for further questions.\n</think>\n\nSure! Let me know what you need. 😊', '2026-07-06 01:48:04', '2026-07-06 01:48:04'),
(9, 3, 'recommend me some books to learn physics', 'ai_generated', '- Fundamentals of Physics by David Halliday - core textbook for foundational concepts  \n- A Brief History of Time by Stephen Hawking - accessible overview of cosmic phenomena  \n- The Feynman Lectures on Physics by Richard P. Feynman - deep insights from a Nobel-winning physicist', '2026-07-06 01:52:50', '2026-07-06 01:52:50'),
(10, 3, 'is the library good for learning programming?', 'ai_generated', 'We have several programming books in our catalog:  \n- *Clean Code* by Robert C. Martin - practical coding practices  \n- *The Pragmatic Programmer* by Andrew Hunt - timeless development principles  \n- *Design Patterns* by Erich Gamma et al. - essential OOP patterns  \n- *Introduction to Algorithms* by Thomas H. Cormen - foundational algorithms  \n\nWould you like help prioritizing which to read first?', '2026-07-06 01:53:11', '2026-07-06 01:53:11'),
(11, 3, 'what books do you have for learning programming?', 'ai_generated', 'We have these programming books in our catalog:  \n- Clean Code by Robert C. Martin - practical code quality tips  \n- The Pragmatic Programmer by Andrew Hunt & David Thomas - timeless programming philosophy  \n- Introduction to Algorithms by Thomas H. Cormen - core algorithms textbook  \n- Design Patterns by Erich Gamma et al. - classic patterns for software design  \n- Structure and Interpretation of Computer Programs by Harold Abelson - foundational CS text  \n\nWant me to suggest a starting point based on your experience level?', '2026-07-06 01:53:52', '2026-07-06 01:53:52'),
(12, 14, 'hi', 'greeting', 'Hello! I\'m your AI Librarian. Ask me about your due dates, fines, reservations, reputation score, membership limits - or for book recommendations and learning advice.', '2026-07-06 01:54:20', '2026-07-06 01:54:20'),
(13, 14, 'do you have any python books', 'ai_generated', 'We don\'t have Python-specific books in our catalog, but here\'s a programming recommendation:  \n- The Pragmatic Programmer by Andrew Hunt & David Thomas - practical coding principles.  \n\nWould you like to explore other programming languages or general computer science books?', '2026-07-06 01:54:37', '2026-07-06 01:54:37'),
(14, 13, 'hi man', 'greeting', 'Hello! I\'m your AI Librarian. Ask me about your due dates, fines, reservations, reputation score, membership limits - or for book recommendations and learning advice.', '2026-07-06 02:01:34', '2026-07-06 02:01:34'),
(15, 13, 'do you have python book', 'ai_generated', 'We don’t have Python-specific books in our catalog, but here are programming/CS titles that might help:  \n- Clean Code by Robert C. Martin – practical coding practices  \n- The Pragmatic Programmer by Andrew Hunt – software development principles  \n\nWould you like me to check for other programming resources or suggest alternatives?', '2026-07-06 02:01:52', '2026-07-06 02:01:52'),
(16, 13, 'suggest me more', 'ai_generated', 'Sure! Are you looking for more books in a specific subject, like science, history, or literature?', '2026-07-06 02:02:12', '2026-07-06 02:02:12'),
(17, 13, 'history', 'ai_generated', '- Sapiens: A Brief History of Humankind by Yuval Noah Harari - in our catalog  \n- Guns, Germs, and Steel by Jared Diamond - in our catalog  \nWant more specific time periods or regions?', '2026-07-06 02:02:23', '2026-07-06 02:02:23'),
(18, 13, 'do you know bangla', 'ai_generated', 'I can help with Bangla books in our catalog! We have:  \n- opekkha by Humayun Ahmed  \n- Matal hawa by Humayun Ahmed', '2026-07-06 02:02:43', '2026-07-06 02:02:43'),
(19, 13, 'you chatith me in bangla', 'ai_generated', 'হ্যালো বর্ণন উদ্দিন! আপনি কি কিছু বই নিতে চাচ্ছেন, বা লাইব্রেরির নীতি নিয়ে জানতে চাচ্ছেন? আমি সাহায্য করতে পারি।', '2026-07-06 02:03:02', '2026-07-06 02:03:02'),
(20, 13, 'what isthe fining policy?', 'ai_generated', 'Late fines: 5 Tk/day for days 1-3, 10 Tk/day for days 4-10, 20 Tk/day from day 11. Basic plan loans last 7 days.', '2026-07-06 02:03:34', '2026-07-06 02:03:34'),
(21, 18, 'hi', 'greeting', 'Hello! I\'m your AI Librarian. Ask me about your due dates, fines, reservations, reputation score, membership limits - or for book recommendations and learning advice.', '2026-07-06 02:56:25', '2026-07-06 02:56:25'),
(22, 18, 'sugggest m some literature book', 'unrecognized', 'I\'m not sure how to help with that yet. You can ask me about: your due dates, fines, reservations, reputation score, membership limits, how to reserve a book, how to report a lost book, or whether a title is available.', '2026-07-06 02:57:05', '2026-07-06 02:57:05'),
(23, 18, 'i asked you to suggest books', 'ai_generated', 'What genre or topic are you interested in? Here are a few options from our catalog:  \n- 1984 by George Orwell – a classic dystopian novel  \n- Sapiens by Yuval Noah Harari – explores human history  \n- The Selfish Gene by Richard Dawkins – evolutionary biology  \n- The Lean Startup by Eric Ries – business strategy  \n- Clean Code by Robert C. Martin – programming best practices', '2026-07-06 02:57:53', '2026-07-06 02:57:53'),
(24, 18, 'about history', 'ai_generated', '- Sapiens: A Brief History of Humankind by Yuval Noah Harari - explores human history from prehistoric times to modernity.  \n- Guns, Germs, and Steel by Jared Diamond - analyzes how geography shaped civilization.  \n- A People\'s History of the United States by Howard Zinn - offers a grassroots perspective on American history.  \nAll three are in our catalog. Let me know if you\'d like help reserving them.', '2026-07-06 02:58:26', '2026-07-06 02:58:26'),
(25, 18, 'hi i am nilima', 'greeting', 'Hello! I\'m your AI Librarian. Ask me about your due dates, fines, reservations, reputation score, membership limits - or for book recommendations and learning advice.', '2026-07-07 01:16:20', '2026-07-07 01:16:20'),
(26, 18, 'can we talk in bangla', 'ai_generated', 'হ্যাঁ, আমরা বাংলায় কথা বলতে পারি। আপনার কী সাহায্যের দরকার?', '2026-07-07 01:16:39', '2026-07-07 01:16:39'),
(27, 18, 'amake ekta code related boi suggest koro', 'ai_generated', '- Clean Code by Robert C. Martin - practical coding standards and best practices (in our catalog)  \n- The Pragmatic Programmer by Andrew Hunt & David Thomas - timeless software development wisdom (in our catalog)  \n- Introduction to Algorithms by Thomas H. Cormen - core algorithms textbook (in our catalog)', '2026-07-07 01:17:10', '2026-07-07 01:17:10');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fines`
--

CREATE TABLE `fines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `loan_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `days_late` int(10) UNSIGNED NOT NULL,
  `amount` decimal(8,2) NOT NULL,
  `status` enum('unpaid','paid','waived') NOT NULL DEFAULT 'unpaid',
  `paid_at` timestamp NULL DEFAULT NULL,
  `waived_by` bigint(20) UNSIGNED DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fines`
--

INSERT INTO `fines` (`id`, `loan_id`, `user_id`, `days_late`, `amount`, `status`, `paid_at`, `waived_by`, `notes`, `created_at`, `updated_at`) VALUES
(1, 2, 2, 5, 35.00, 'unpaid', NULL, NULL, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(2, 4, 3, 4, 25.00, 'unpaid', NULL, NULL, NULL, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(3, 7, 4, 2, 10.00, 'paid', '2026-07-07 02:46:26', NULL, NULL, '2026-07-06 00:53:50', '2026-07-07 02:46:26'),
(4, 14, 14, 1, 5.00, 'waived', NULL, 1, NULL, '2026-07-06 00:54:55', '2026-07-07 02:46:37'),
(5, 18, 19, 1, 5.00, 'unpaid', NULL, NULL, NULL, '2026-07-07 02:46:14', '2026-07-07 02:46:14');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loans`
--

CREATE TABLE `loans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `book_copy_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `issued_by` bigint(20) UNSIGNED DEFAULT NULL,
  `received_by` bigint(20) UNSIGNED DEFAULT NULL,
  `issued_at` date NOT NULL,
  `due_at` date NOT NULL,
  `returned_at` date DEFAULT NULL,
  `handover_requested_at` timestamp NULL DEFAULT NULL,
  `status` enum('active','returned','lost','overdue') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loans`
--

INSERT INTO `loans` (`id`, `book_copy_id`, `user_id`, `issued_by`, `received_by`, `issued_at`, `due_at`, `returned_at`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 1, 1, '2026-07-01', '2026-07-06', '2026-07-05', 'returned', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(2, 29, 2, 1, 1, '2026-06-07', '2026-06-21', '2026-06-26', 'returned', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(3, 6, 2, 1, 1, '2026-06-30', '2026-07-14', '2026-07-06', 'returned', '2026-07-02 03:42:41', '2026-07-05 22:49:07'),
(4, 36, 3, 1, NULL, '2026-06-21', '2026-06-28', NULL, 'lost', '2026-07-02 03:42:41', '2026-07-05 22:28:33'),
(5, 39, 3, 1, 1, '2026-06-30', '2026-07-05', '2026-07-04', 'returned', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(6, 44, 4, 1, NULL, '2026-06-22', '2026-07-22', NULL, 'active', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(7, 70, 4, 1, 1, '2026-06-04', '2026-07-04', '2026-07-06', 'returned', '2026-07-02 03:42:41', '2026-07-06 00:53:50'),
(8, 59, 4, 1, NULL, '2026-06-17', '2026-07-17', NULL, 'lost', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(9, 1, 3, 1, NULL, '2026-07-02', '2026-07-09', NULL, 'active', '2026-07-02 03:49:16', '2026-07-02 03:49:16'),
(10, 24, 10, 1, NULL, '2026-07-02', '2026-07-09', NULL, 'lost', '2026-07-02 04:19:34', '2026-07-05 22:33:06'),
(11, 73, 13, 1, NULL, '2026-07-06', '2026-07-13', NULL, 'lost', '2026-07-05 22:22:43', '2026-07-05 22:47:47'),
(12, 82, 13, 1, NULL, '2026-07-06', '2026-07-13', NULL, 'lost', '2026-07-05 22:57:58', '2026-07-07 22:50:01'),
(13, 66, 10, 1, NULL, '2026-07-06', '2026-07-13', NULL, 'active', '2026-07-05 22:59:58', '2026-07-05 22:59:58'),
(14, 34, 14, 1, 1, '2026-07-01', '2026-07-05', '2026-07-06', 'returned', '2026-07-06 00:07:36', '2026-07-06 00:54:55'),
(15, 62, 13, 1, 1, '2026-07-06', '2026-07-13', '2026-07-06', 'returned', '2026-07-06 00:21:43', '2026-07-06 00:21:52'),
(16, 90, 15, 1, NULL, '2026-07-01', '2026-07-05', NULL, 'lost', '2026-07-06 00:45:24', '2026-07-06 00:49:23'),
(17, 33, 14, 1, NULL, '2026-07-06', '2026-07-13', NULL, 'lost', '2026-07-06 00:47:15', '2026-07-07 02:50:52'),
(18, 84, 19, 1, 1, '2026-07-01', '2026-07-07', '2026-07-08', 'returned', '2026-07-07 02:03:23', '2026-07-07 02:46:14');

-- --------------------------------------------------------

--
-- Table structure for table `lost_books`
--

CREATE TABLE `lost_books` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `loan_id` bigint(20) UNSIGNED NOT NULL,
  `book_copy_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `resolution_type` enum('replacement','payment') DEFAULT NULL,
  `market_price_snapshot` decimal(8,2) DEFAULT NULL,
  `processing_charge` decimal(8,2) DEFAULT NULL,
  `total_payable` decimal(8,2) DEFAULT NULL,
  `replacement_copy_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('reported','resolved') NOT NULL DEFAULT 'reported',
  `reported_by` bigint(20) UNSIGNED DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lost_books`
--

INSERT INTO `lost_books` (`id`, `loan_id`, `book_copy_id`, `user_id`, `resolution_type`, `market_price_snapshot`, `processing_charge`, `total_payable`, `replacement_copy_id`, `status`, `reported_by`, `resolved_at`, `created_at`, `updated_at`) VALUES
(1, 8, 59, 4, 'payment', 450.00, 90.00, 540.00, NULL, 'resolved', 1, '2026-07-02 03:42:41', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(2, 4, 36, 3, NULL, NULL, NULL, NULL, NULL, 'reported', 1, NULL, '2026-07-05 22:28:33', '2026-07-05 22:28:33'),
(3, 10, 24, 10, 'payment', 900.00, 180.00, 1080.00, NULL, 'resolved', 1, '2026-07-05 22:33:30', '2026-07-05 22:33:06', '2026-07-05 22:33:30'),
(4, 11, 73, 13, 'replacement', NULL, NULL, NULL, 102, 'resolved', 1, '2026-07-07 02:52:15', '2026-07-05 22:47:47', '2026-07-07 02:52:15'),
(5, 16, 90, 15, NULL, NULL, NULL, NULL, NULL, 'reported', 1, NULL, '2026-07-06 00:49:23', '2026-07-06 00:49:23'),
(6, 17, 33, 14, NULL, NULL, NULL, NULL, NULL, 'reported', 1, NULL, '2026-07-07 02:50:52', '2026-07-07 02:50:52'),
(7, 12, 82, 13, NULL, NULL, NULL, NULL, NULL, 'reported', 13, NULL, '2026-07-07 22:50:01', '2026-07-07 22:50:01');

-- --------------------------------------------------------

--
-- Table structure for table `memberships`
--

CREATE TABLE `memberships` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `membership_tier_id` bigint(20) UNSIGNED NOT NULL,
  `starts_at` date NOT NULL,
  `expires_at` date DEFAULT NULL,
  `status` enum('active','expired','cancelled') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `memberships`
--

INSERT INTO `memberships` (`id`, `user_id`, `membership_tier_id`, `starts_at`, `expires_at`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 2, '2026-06-27', '2027-07-02', 'active', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(2, 3, 1, '2026-06-27', NULL, 'active', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(3, 4, 3, '2026-06-27', '2027-07-02', 'active', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(4, 5, 1, '2026-06-02', NULL, 'active', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(5, 6, 2, '2026-06-02', '2027-07-02', 'active', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(6, 7, 1, '2026-06-02', NULL, 'active', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(9, 12, 1, '2026-07-02', '2027-07-02', 'cancelled', '2026-07-02 04:09:06', '2026-07-02 04:10:20'),
(10, 12, 2, '2026-07-02', '2027-07-02', 'cancelled', '2026-07-02 04:10:20', '2026-07-02 04:11:03'),
(11, 12, 1, '2026-07-02', NULL, 'active', '2026-07-02 04:11:03', '2026-07-02 04:11:03'),
(12, 10, 1, '2026-07-02', NULL, 'active', '2026-07-02 04:18:54', '2026-07-02 04:18:54'),
(13, 13, 1, '2026-07-06', NULL, 'active', '2026-07-05 22:15:53', '2026-07-05 22:15:53'),
(14, 14, 1, '2026-07-06', '2027-07-06', 'cancelled', '2026-07-06 00:00:42', '2026-07-06 02:27:06'),
(15, 15, 1, '2026-07-06', NULL, 'active', '2026-07-06 00:40:32', '2026-07-06 00:40:32'),
(18, 14, 2, '2026-07-06', '2027-07-06', 'active', '2026-07-06 02:27:06', '2026-07-06 02:27:06'),
(21, 18, 1, '2026-07-06', '2027-07-06', 'cancelled', '2026-07-06 02:54:17', '2026-07-06 02:54:58'),
(22, 18, 2, '2026-07-06', '2027-07-06', 'active', '2026-07-06 02:54:58', '2026-07-06 02:54:58'),
(23, 19, 1, '2026-07-07', '2027-07-07', 'cancelled', '2026-07-07 01:18:21', '2026-07-07 01:20:34'),
(24, 19, 2, '2026-07-07', '2027-07-07', 'active', '2026-07-07 01:20:34', '2026-07-07 01:20:34');

-- --------------------------------------------------------

--
-- Table structure for table `membership_requests`
--

CREATE TABLE `membership_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `membership_tier_id` bigint(20) UNSIGNED NOT NULL,
  `months` tinyint(3) UNSIGNED NOT NULL DEFAULT 12,
  `fee_amount` decimal(8,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `decided_by` bigint(20) UNSIGNED DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `membership_requests`
--

INSERT INTO `membership_requests` (`id`, `user_id`, `membership_tier_id`, `months`, `fee_amount`, `status`, `decided_by`, `decided_at`, `created_at`, `updated_at`) VALUES
(2, 14, 2, 12, 200.00, 'approved', 1, '2026-07-06 02:27:06', '2026-07-06 02:26:29', '2026-07-06 02:27:06'),
(3, 18, 2, 12, 200.00, 'approved', 1, '2026-07-06 02:54:58', '2026-07-06 02:54:38', '2026-07-06 02:54:58'),
(4, 19, 2, 12, 200.00, 'approved', 1, '2026-07-07 01:20:34', '2026-07-07 01:19:13', '2026-07-07 01:20:34');

-- --------------------------------------------------------

--
-- Table structure for table `membership_tiers`
--

CREATE TABLE `membership_tiers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `max_books` tinyint(3) UNSIGNED NOT NULL,
  `loan_period_days` tinyint(3) UNSIGNED NOT NULL,
  `price` decimal(8,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `membership_tiers`
--

INSERT INTO `membership_tiers` (`id`, `name`, `max_books`, `loan_period_days`, `price`, `created_at`, `updated_at`) VALUES
(1, 'Basic', 2, 7, 0.00, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(2, 'Standard', 5, 14, 200.00, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(3, 'Premium', 10, 30, 500.00, '2026-07-02 03:42:41', '2026-07-02 03:42:41');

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
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2025_01_01_000001_add_role_and_profile_fields_to_users_table', 1),
(5, '2025_01_01_000002_create_membership_tiers_table', 1),
(6, '2025_01_01_000003_create_memberships_table', 1),
(7, '2025_01_01_000004_create_books_table', 1),
(8, '2025_01_01_000005_create_book_copies_table', 1),
(9, '2025_01_01_000006_create_loans_table', 1),
(10, '2025_01_01_000007_create_fines_table', 1),
(11, '2025_01_01_000008_create_lost_books_table', 1),
(12, '2025_01_01_000009_create_reservations_table', 1),
(13, '2025_01_01_000010_create_reputation_logs_table', 1),
(14, '2025_01_01_000011_create_reviews_table', 1),
(15, '2025_01_01_000012_create_audit_logs_table', 1),
(16, '2025_01_01_000013_create_notification_logs_table', 1),
(17, '2025_01_01_000014_create_chatbot_logs_table', 1),
(18, '2026_07_02_000001_create_settings_table', 2),
(19, '2026_07_06_000001_create_membership_requests_table', 3);

-- --------------------------------------------------------

--
-- Table structure for table `notification_logs`
--

CREATE TABLE `notification_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `type` enum('due_reminder','overdue_alert','fine_notice','reservation_ready','membership_expiry') NOT NULL,
  `related_type` varchar(255) DEFAULT NULL,
  `related_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payload`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reputation_logs`
--

CREATE TABLE `reputation_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `points` int(11) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `related_type` varchar(255) DEFAULT NULL,
  `related_id` bigint(20) UNSIGNED DEFAULT NULL,
  `balance_after` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reputation_logs`
--

INSERT INTO `reputation_logs` (`id`, `user_id`, `points`, `reason`, `related_type`, `related_id`, `balance_after`, `created_at`, `updated_at`) VALUES
(1, 2, 5, 'on_time_return', 'App\\Models\\Loan', 1, 5, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(2, 2, -10, 'late_return', 'App\\Models\\Loan', 2, 0, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(3, 2, 2, 'review_submitted', 'App\\Models\\Review', 1, 2, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(4, 3, 5, 'on_time_return', 'App\\Models\\Loan', 5, 5, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(5, 4, -20, 'lost_book', 'App\\Models\\LostBook', 1, 0, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(6, 4, 2, 'review_submitted', 'App\\Models\\Review', 2, 2, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(7, 6, 100, 'demo_seed_bonus', NULL, NULL, 100, '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(8, 3, -20, 'lost_book', 'App\\Models\\LostBook', 2, 0, '2026-07-05 22:28:33', '2026-07-05 22:28:33'),
(9, 10, -20, 'lost_book', 'App\\Models\\LostBook', 3, 0, '2026-07-05 22:33:06', '2026-07-05 22:33:06'),
(10, 13, -20, 'lost_book', 'App\\Models\\LostBook', 4, 0, '2026-07-05 22:47:47', '2026-07-05 22:47:47'),
(11, 2, 5, 'on_time_return', 'App\\Models\\Loan', 3, 7, '2026-07-05 22:49:07', '2026-07-05 22:49:07'),
(12, 13, 5, 'on_time_return', 'App\\Models\\Loan', 15, 5, '2026-07-06 00:21:52', '2026-07-06 00:21:52'),
(13, 15, -20, 'lost_book', 'App\\Models\\LostBook', 5, 0, '2026-07-06 00:49:23', '2026-07-06 00:49:23'),
(14, 4, -7, 'late_return', 'App\\Models\\Loan', 7, 0, '2026-07-06 00:53:50', '2026-07-06 00:53:50'),
(15, 14, -6, 'late_return', 'App\\Models\\Loan', 14, 0, '2026-07-06 00:54:55', '2026-07-06 00:54:55'),
(16, 19, -6, 'late_return', 'App\\Models\\Loan', 18, 0, '2026-07-07 02:46:14', '2026-07-07 02:46:14'),
(17, 14, -20, 'lost_book', 'App\\Models\\LostBook', 6, 0, '2026-07-07 02:50:52', '2026-07-07 02:50:52'),
(18, 13, -20, 'lost_book', 'App\\Models\\LostBook', 7, 0, '2026-07-07 22:50:02', '2026-07-07 22:50:02');

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `book_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `request_timezone` varchar(64) DEFAULT NULL,
  `queue_position` tinyint(3) UNSIGNED DEFAULT NULL,
  `status` enum('pending','waiting','ready','fulfilled','expired','cancelled','rejected') NOT NULL DEFAULT 'pending',
  `approval_deadline_at` datetime DEFAULT NULL,
  `notified_at` timestamp NULL DEFAULT NULL,
  `pickup_deadline` timestamp NULL DEFAULT NULL,
  `held_copy_id` bigint(20) UNSIGNED DEFAULT NULL,
  `decided_by` bigint(20) UNSIGNED DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`id`, `book_id`, `user_id`, `queue_position`, `status`, `notified_at`, `pickup_deadline`, `held_copy_id`, `decided_by`, `decided_at`, `created_at`, `updated_at`) VALUES
(1, 17, 3, 1, 'waiting', NULL, NULL, NULL, 1, '2026-07-02 03:42:41', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(2, 17, 5, 2, 'waiting', NULL, NULL, NULL, 1, '2026-07-02 03:42:41', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(3, 17, 2, 3, 'waiting', NULL, NULL, NULL, 1, '2026-07-02 03:48:47', '2026-07-02 03:42:41', '2026-07-02 03:48:47'),
(4, 1, 3, NULL, 'fulfilled', '2026-07-02 03:48:20', '2026-07-03 03:48:20', 1, 1, '2026-07-02 03:48:20', '2026-07-02 03:47:45', '2026-07-02 03:49:16'),
(5, 17, 4, NULL, 'rejected', NULL, NULL, NULL, 1, '2026-07-02 03:48:50', '2026-07-02 03:48:49', '2026-07-02 03:48:50'),
(6, 10, 10, NULL, 'fulfilled', '2026-07-02 04:19:11', '2026-07-03 04:19:11', 24, 1, '2026-07-02 04:19:11', '2026-07-02 03:55:12', '2026-07-02 04:19:34'),
(7, 33, 14, NULL, 'cancelled', NULL, NULL, NULL, NULL, NULL, '2026-07-06 00:05:20', '2026-07-06 00:05:35'),
(8, 13, 14, NULL, 'fulfilled', '2026-07-06 00:06:49', '2026-07-07 00:06:49', 33, 1, '2026-07-06 00:06:49', '2026-07-06 00:06:14', '2026-07-06 00:47:15'),
(9, 35, 15, NULL, 'fulfilled', '2026-07-06 00:41:21', '2026-07-07 00:41:21', 90, 1, '2026-07-06 00:41:21', '2026-07-06 00:41:02', '2026-07-06 00:45:24'),
(10, 34, 19, NULL, 'ready', '2026-07-07 01:20:07', '2026-07-08 01:20:07', 83, 1, '2026-07-07 01:20:07', '2026-07-07 01:18:47', '2026-07-07 01:20:07');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `book_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `loan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `book_id`, `user_id`, `loan_id`, `rating`, `comment`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 1, 5, 'Completely changed how I write code. A must-read for every CS student.', '2026-07-02 03:42:41', '2026-07-02 03:42:41'),
(2, 17, 4, 6, 4, 'Fascinating perspective on human history, a bit long though.', '2026-07-02 03:42:41', '2026-07-02 03:42:41');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('77qhKaxuRZfE8eaYEwaJyTNvKtGjgo0Q3bkCAuoX', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.127.0 Chrome/148.0.7778.97 Electron/42.2.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiU2NYV0xQTURRZ3psOXhsM0o0d0J4blp6dklLeGlCVlI2bU9jQVFFVyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1783489264),
('IH8Sy8501nHjRjXmjMzrHyPeCNm2mCUdC5HEiLvJ', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoia056d2kxY1dCVld4dGczVW1qaVNjNEJrQ1NXV2FJOHV0VEdwMVBEeCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbi9ib29rcz9wYWdlPTIiO3M6NToicm91dGUiO3M6MTc6ImFkbWluLmJvb2tzLmluZGV4Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTt9', 1783575835),
('sd58IvP6fNQ1wHCKGut6jR1Hk0T01VFhY2uf4VKZ', 10, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoieWc4eXNZTmNrRjhqM1VEOGp5azdlM1FoSUQzcFNUN1hSUWRvN0c3UyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9kYXNoYm9hcmQiO3M6NToicm91dGUiO3M6OToiZGFzaGJvYXJkIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTA7fQ==', 1783506618),
('UrFO0mvdL8wCGEI4o2oSVGdmZK7lXicn6thS1tQ3', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiT1hUOUJkUXUzWlVGRzdxUElHWTZDWFlETkhHb3F5d3JRalhmdHA4SSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9fQ==', 1783489292),
('UvlZWVbv4Yr2Dkr5pI3jdJVvO20QjbhWhxIVeJT0', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.127.0 Chrome/148.0.7778.97 Electron/42.2.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoibHJ4WUVaSDNXYWdBV3J4RTM2TmEyN0RwZ3MwVVZzbGZPbWVWSlZGYiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1783506333);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `key` varchar(255) NOT NULL,
  `value` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `key`, `value`, `created_at`, `updated_at`) VALUES
(4, 'groq_api_key', 'eyJpdiI6ImJmdWIvbVFqY3VZcmwwV090NlQ4VFE9PSIsInZhbHVlIjoiMG9ZZDZDV2xTZ3UvRFBZaldReUJSSmtWa1ZYeGJ2RStQYjlPZ2JXTXVIMDlyaS9wTEFWWkErR01UVmxNOGxzQWh3UVJEeFVaaCtiT3BPSnVqb1NwcGc9PSIsIm1hYyI6ImQ0ZTI4NWEwOGZlMzEzMjk0ZDI4NWZjYTQyNzlmNWQ4ODEwZDBhMmQwNzM5OThjZjM2ZTdjOGFiNmFhZDcxOTciLCJ0YWciOiIifQ==', '2026-07-06 01:45:23', '2026-07-06 01:45:23'),
(5, 'groq_model', 'qwen/qwen3-32b', '2026-07-06 01:45:23', '2026-07-06 01:45:28'),
(6, 'ai_enabled', '1', '2026-07-06 01:45:23', '2026-07-06 01:45:23');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `role` enum('admin','member') NOT NULL DEFAULT 'member',
  `phone` varchar(255) DEFAULT NULL,
  `student_id` varchar(255) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `reputation_score` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `role`, `phone`, `student_id`, `reputation_score`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Head Librarian', 'admin@library.test', 'admin', '1-281-847-7722', NULL, 0, '2026-07-02 03:42:41', '$2y$12$0hitaTPiyRQQ4QTdVE/Vtu..XATucGjM9Zp3K5tbqTVMiQjI3dcJO', 'iaTlpK0IwKRc20AgY8BbFdXsONsLHerUEjVm23VqfT4SQIXr51kR96vsIKpf', '2026-07-02 03:42:41', '2026-07-02 03:42:41', NULL),
(2, 'Ayesha Rahman', 'ayesha@library.test', 'member', '214.926.6958', 'STU-27422', 7, '2026-07-02 03:42:41', '$2y$12$0hitaTPiyRQQ4QTdVE/Vtu..XATucGjM9Zp3K5tbqTVMiQjI3dcJO', 'FoFW7gQ0l8', '2026-07-02 03:42:41', '2026-07-05 22:49:07', NULL),
(3, 'Karim Uddin', 'karim@library.test', 'member', '+1-276-660-0079', 'STU-57097', 0, '2026-07-02 03:42:41', '$2y$12$0hitaTPiyRQQ4QTdVE/Vtu..XATucGjM9Zp3K5tbqTVMiQjI3dcJO', 'mR6Kmqrrgm', '2026-07-02 03:42:41', '2026-07-05 22:28:33', NULL),
(4, 'Nusrat Jahan', 'nusrat@library.test', 'member', '240.496.0118', 'STU-42214', 0, '2026-07-02 03:42:41', '$2y$12$0hitaTPiyRQQ4QTdVE/Vtu..XATucGjM9Zp3K5tbqTVMiQjI3dcJO', 'PqiAy2SpgX', '2026-07-02 03:42:41', '2026-07-06 00:53:50', NULL),
(5, 'Justine Dooley', 'zwilliamson@example.org', 'member', '+12396987752', 'STU-61609', 0, '2026-07-02 03:42:41', '$2y$12$0hitaTPiyRQQ4QTdVE/Vtu..XATucGjM9Zp3K5tbqTVMiQjI3dcJO', 'xLx8vHym8W', '2026-07-02 03:42:41', '2026-07-02 03:42:41', NULL),
(6, 'Jedediah Daniel', 'laurence.bashirian@example.com', 'member', '870.324.2317', 'STU-54654', 100, '2026-07-02 03:42:41', '$2y$12$0hitaTPiyRQQ4QTdVE/Vtu..XATucGjM9Zp3K5tbqTVMiQjI3dcJO', 'Trhrvppci6', '2026-07-02 03:42:41', '2026-07-02 03:42:41', NULL),
(7, 'Henriette Heller', 'raina41@example.net', 'member', '857.694.3981', 'STU-97425', 0, '2026-07-02 03:42:41', '$2y$12$0hitaTPiyRQQ4QTdVE/Vtu..XATucGjM9Zp3K5tbqTVMiQjI3dcJO', '9F8IHyl18a', '2026-07-02 03:42:41', '2026-07-02 03:42:41', NULL),
(8, 'Mckenna Heller', 'gregoria.huels@example.net', 'member', '+1-762-299-5331', 'STU-47453', 0, '2026-07-02 03:42:41', '$2y$12$0hitaTPiyRQQ4QTdVE/Vtu..XATucGjM9Zp3K5tbqTVMiQjI3dcJO', '0DNDbc95iC', '2026-07-02 03:42:41', '2026-07-02 03:42:41', NULL),
(9, 'Veda Jacobson', 'xpacocha@example.org', 'member', '628.403.7293', 'STU-15010', 0, '2026-07-02 03:42:41', '$2y$12$0hitaTPiyRQQ4QTdVE/Vtu..XATucGjM9Zp3K5tbqTVMiQjI3dcJO', 'PaeiWXBmIy', '2026-07-02 03:42:41', '2026-07-02 03:42:41', NULL),
(10, 'Tania', 'taniajannatul15@gmail.com', 'member', NULL, NULL, 0, NULL, '$2y$12$rw1WhZpcT5xSzoeuA1XX4eeU5h28XZnewMW05ntkrRVadlkQfsPWe', NULL, '2026-07-02 03:53:41', '2026-07-02 03:53:41', NULL),
(12, 'ruyhan', 'ruyhan.marketorr@gmail.com', 'member', NULL, NULL, 0, NULL, '$2y$12$gnj8eY70PgN0D3FwQwFZ9O/0wl7bG.y7.b1URj12Hyp0iOvS.UDoO', NULL, '2026-07-02 04:09:06', '2026-07-02 04:09:06', NULL),
(13, 'Borhan uddin', 'mmonir191055@bseee.uiu.ac.bd', 'member', NULL, NULL, 0, NULL, '$2y$12$xnjnX.asDw1zAg1cwhKkw.uBxTZlwn67v6zRc3C0RuplJbc2pCEry', NULL, '2026-07-05 22:15:52', '2026-07-07 22:50:02', NULL),
(14, 'Afsana', 'mim293160@gmail.com', 'member', NULL, NULL, 0, NULL, '$2y$12$PGhfzua9pY1lqc5H3XixiOWOV98xGxZhSW.KhOfHWVOAqMR0vA9/e', NULL, '2026-07-06 00:00:42', '2026-07-06 00:00:42', NULL),
(15, 'mimo', 'mim41839@gmail.com', 'member', NULL, NULL, 0, NULL, '$2y$12$5lkrLSNA9yOMdHv3m97.5uxHDc7Yku19xv2h0HKbaqAyLI41jhaJO', NULL, '2026-07-06 00:40:32', '2026-07-06 00:40:32', NULL),
(18, 'nilima', 'nilimanilima014@gmail.com', 'member', NULL, NULL, 0, NULL, '$2y$12$HS4LLrTZiMZ/CgiK9Q9foevs4UynNqHND/VjLA0aIqjjC0qd64V9O', NULL, '2026-07-06 02:54:17', '2026-07-06 02:54:17', NULL),
(19, 'khadija', 'khadija26@gmail.com', 'member', NULL, NULL, 0, NULL, '$2y$12$nSc08YJjjabIaAkCwbAYg.IBuvfRCT1S7eC6zu1gtRLbOYWLYzZPi', NULL, '2026-07-07 01:18:21', '2026-07-07 01:18:21', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audit_logs_user_id_foreign` (`user_id`),
  ADD KEY `audit_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`);

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `books_isbn_unique` (`isbn`),
  ADD KEY `books_title_author_genre_index` (`title`,`author`,`genre`);
ALTER TABLE `books` ADD FULLTEXT KEY `books_search_fulltext` (`title`,`author`,`genre`);

--
-- Indexes for table `book_copies`
--
ALTER TABLE `book_copies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `book_copies_copy_code_unique` (`copy_code`),
  ADD KEY `book_copies_book_id_foreign` (`book_id`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `chatbot_logs`
--
ALTER TABLE `chatbot_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `chatbot_logs_user_id_foreign` (`user_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `fines`
--
ALTER TABLE `fines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fines_loan_id_foreign` (`loan_id`),
  ADD KEY `fines_user_id_foreign` (`user_id`),
  ADD KEY `fines_waived_by_foreign` (`waived_by`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `loans`
--
ALTER TABLE `loans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `loans_book_copy_id_foreign` (`book_copy_id`),
  ADD KEY `loans_issued_by_foreign` (`issued_by`),
  ADD KEY `loans_received_by_foreign` (`received_by`),
  ADD KEY `loans_user_id_status_index` (`user_id`,`status`);

--
-- Indexes for table `lost_books`
--
ALTER TABLE `lost_books`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lost_books_loan_id_foreign` (`loan_id`),
  ADD KEY `lost_books_book_copy_id_foreign` (`book_copy_id`),
  ADD KEY `lost_books_user_id_foreign` (`user_id`),
  ADD KEY `lost_books_replacement_copy_id_foreign` (`replacement_copy_id`),
  ADD KEY `lost_books_reported_by_foreign` (`reported_by`);

--
-- Indexes for table `memberships`
--
ALTER TABLE `memberships`
  ADD PRIMARY KEY (`id`),
  ADD KEY `memberships_user_id_foreign` (`user_id`),
  ADD KEY `memberships_membership_tier_id_foreign` (`membership_tier_id`);

--
-- Indexes for table `membership_requests`
--
ALTER TABLE `membership_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `membership_requests_membership_tier_id_foreign` (`membership_tier_id`),
  ADD KEY `membership_requests_decided_by_foreign` (`decided_by`),
  ADD KEY `membership_requests_user_id_status_index` (`user_id`,`status`);

--
-- Indexes for table `membership_tiers`
--
ALTER TABLE `membership_tiers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `membership_tiers_name_unique` (`name`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notification_logs`
--
ALTER TABLE `notification_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notification_logs_user_id_foreign` (`user_id`),
  ADD KEY `notification_logs_related_type_related_id_index` (`related_type`,`related_id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `reputation_logs`
--
ALTER TABLE `reputation_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reputation_logs_user_id_foreign` (`user_id`),
  ADD KEY `reputation_logs_related_type_related_id_index` (`related_type`,`related_id`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reservations_user_id_foreign` (`user_id`),
  ADD KEY `reservations_held_copy_id_foreign` (`held_copy_id`),
  ADD KEY `reservations_decided_by_foreign` (`decided_by`),
  ADD KEY `reservations_book_id_status_queue_position_index` (`book_id`,`status`,`queue_position`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reviews_book_id_user_id_unique` (`book_id`,`user_id`),
  ADD KEY `reviews_user_id_foreign` (`user_id`),
  ADD KEY `reviews_loan_id_foreign` (`loan_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `settings_key_unique` (`key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_student_id_unique` (`student_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `book_copies`
--
ALTER TABLE `book_copies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=103;

--
-- AUTO_INCREMENT for table `chatbot_logs`
--
ALTER TABLE `chatbot_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fines`
--
ALTER TABLE `fines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loans`
--
ALTER TABLE `loans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `lost_books`
--
ALTER TABLE `lost_books`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `memberships`
--
ALTER TABLE `memberships`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `membership_requests`
--
ALTER TABLE `membership_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `membership_tiers`
--
ALTER TABLE `membership_tiers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `notification_logs`
--
ALTER TABLE `notification_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reputation_logs`
--
ALTER TABLE `reputation_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `book_copies`
--
ALTER TABLE `book_copies`
  ADD CONSTRAINT `book_copies_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chatbot_logs`
--
ALTER TABLE `chatbot_logs`
  ADD CONSTRAINT `chatbot_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `fines`
--
ALTER TABLE `fines`
  ADD CONSTRAINT `fines_loan_id_foreign` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fines_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fines_waived_by_foreign` FOREIGN KEY (`waived_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `loans`
--
ALTER TABLE `loans`
  ADD CONSTRAINT `loans_book_copy_id_foreign` FOREIGN KEY (`book_copy_id`) REFERENCES `book_copies` (`id`),
  ADD CONSTRAINT `loans_issued_by_foreign` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `loans_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `loans_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lost_books`
--
ALTER TABLE `lost_books`
  ADD CONSTRAINT `lost_books_book_copy_id_foreign` FOREIGN KEY (`book_copy_id`) REFERENCES `book_copies` (`id`),
  ADD CONSTRAINT `lost_books_loan_id_foreign` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`),
  ADD CONSTRAINT `lost_books_replacement_copy_id_foreign` FOREIGN KEY (`replacement_copy_id`) REFERENCES `book_copies` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `lost_books_reported_by_foreign` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `lost_books_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `memberships`
--
ALTER TABLE `memberships`
  ADD CONSTRAINT `memberships_membership_tier_id_foreign` FOREIGN KEY (`membership_tier_id`) REFERENCES `membership_tiers` (`id`),
  ADD CONSTRAINT `memberships_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `membership_requests`
--
ALTER TABLE `membership_requests`
  ADD CONSTRAINT `membership_requests_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `membership_requests_membership_tier_id_foreign` FOREIGN KEY (`membership_tier_id`) REFERENCES `membership_tiers` (`id`),
  ADD CONSTRAINT `membership_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notification_logs`
--
ALTER TABLE `notification_logs`
  ADD CONSTRAINT `notification_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reputation_logs`
--
ALTER TABLE `reputation_logs`
  ADD CONSTRAINT `reputation_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservations_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reservations_held_copy_id_foreign` FOREIGN KEY (`held_copy_id`) REFERENCES `book_copies` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reservations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_loan_id_foreign` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reviews_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
