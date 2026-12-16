-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 15, 2026 at 06:16 AM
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
-- Database: `libra_desk_db`
--

-- --------------------------------------------------------

--
-- Stand-in structure for view `active_borrowings_list`
-- (See below for the actual view)
--
CREATE TABLE `active_borrowings_list` (
`id` bigint(20) unsigned
,`transactionId` varchar(24)
,`userId` bigint(20) unsigned
,`borrowerId` varchar(30)
,`borrowerName` varchar(255)
,`username` varchar(255)
,`contact` varchar(20)
,`bookId` bigint(20) unsigned
,`bookTitle` varchar(255)
,`borrowedDate` datetime
,`dueDate` date
,`remainingDays` int(8)
,`overdueDays` int(8)
,`status` varchar(9)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `active_borrowings_summary`
-- (See below for the actual view)
--
CREATE TABLE `active_borrowings_summary` (
`activeBorrowings` bigint(21)
,`dueToday` bigint(21)
,`dueSoon` bigint(21)
,`overdue` bigint(21)
);

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `description`, `created_at`, `metadata`) VALUES
(1, 2, 'Book deleted', 'Removed \"College Mathematics\" from the catalog.', '2026-12-10 22:12:07', NULL),
(2, 2, 'Book added', 'Added \"Leo Tolstoy\" to the catalog.', '2026-12-10 22:14:43', NULL),
(3, 2, 'Book deleted', 'Removed \"Database Systems\" from the catalog.', '2026-12-10 22:15:13', NULL),
(4, 2, 'Book deleted', 'Removed \"General Science\" from the catalog.', '2026-12-10 22:18:32', NULL),
(5, 2, 'Book updated', 'Updated \"Introduction to IT\" in the catalog.', '2026-12-10 22:28:32', NULL),
(6, 2, 'Book updated', 'Updated \"Introduction to IT\" in the catalog.', '2026-12-10 22:28:33', NULL),
(7, 2, 'Book updated', 'Updated \"Introduction to IT\" in the catalog.', '2026-12-10 22:29:45', NULL),
(8, 1, 'Borrowing request submitted', 'Submitted request #1 for \"Introduction to IT\".', '2026-12-10 23:28:01', NULL),
(9, 2, 'Borrowing request approved', 'Approved request #1 and reserved a copy of \"Introduction to IT\".', '2026-12-10 23:28:53', NULL),
(10, 2, 'Book released to borrower', 'Released \"Introduction to IT\" to borrower LD-2026-0001; transaction #1.', '2026-12-10 23:29:03', NULL),
(11, 1, 'Return request submitted', 'Submitted return request #1 for borrowing #1.', '2026-12-10 23:29:53', NULL),
(12, 2, 'Return confirmed', 'Confirmed return #1 for \"Introduction to IT\" as Destroyed; overdue fee PHP 0.00, condition fee PHP 100.00.', '2026-12-10 23:31:09', NULL),
(13, 2, 'Book updated', 'Updated \"Leo Tolstoy\" in the catalog.', '2026-12-10 23:35:39', NULL),
(14, 2, 'Book updated', 'Updated \"Philippine Literature\" in the catalog.', '2026-12-10 23:36:50', NULL),
(15, 2, 'Book updated', 'Updated \"Philippine Literature\" in the catalog.', '2026-12-10 23:36:52', NULL),
(16, 1, 'Borrowing request submitted', 'Submitted request #2 for \"Leo Tolstoy\".', '2026-12-10 23:39:27', NULL),
(17, 2, 'Book added', 'Added \"Jhamir D\' Great\" (LD-BK-C40B979B39F74A7EB247F4BC19E8CDB8) to the catalog.', '2026-12-14 01:46:54', NULL),
(18, 4, 'Borrower account registered', 'Created borrower account LD-2026-0003.', '2026-12-14 03:53:44', NULL),
(19, 2, 'Appearance updated', 'Updated personal appearance preference.', '2026-12-14 05:05:39', '{\"category\":\"Appearance\",\"previous_value\":{\"appearance\":\"light\"},\"new_value\":{\"appearance\":\"dark\"}}'),
(20, 2, 'Appearance updated', 'Updated personal appearance preference.', '2026-12-14 05:05:45', '{\"category\":\"Appearance\",\"previous_value\":{\"appearance\":\"dark\"},\"new_value\":{\"appearance\":\"light\"}}'),
(21, 2, 'Appearance updated', 'Updated personal appearance preference.', '2026-12-14 05:05:52', '{\"category\":\"Appearance\",\"previous_value\":{\"appearance\":\"light\"},\"new_value\":{\"appearance\":\"dark\"}}'),
(22, 2, 'Appearance updated', 'Updated personal appearance preference.', '2026-12-14 05:06:03', '{\"category\":\"Appearance\",\"previous_value\":{\"appearance\":\"dark\"},\"new_value\":{\"appearance\":\"light\"}}'),
(23, 2, 'Appearance updated', 'Updated personal appearance preference.', '2026-12-14 05:06:22', '{\"category\":\"Appearance\",\"previous_value\":{\"appearance\":\"light\"},\"new_value\":{\"appearance\":\"dark\"}}'),
(24, 2, 'Appearance updated', 'Updated personal appearance preference.', '2026-12-14 05:06:27', '{\"category\":\"Appearance\",\"previous_value\":{\"appearance\":\"dark\"},\"new_value\":{\"appearance\":\"light\"}}'),
(25, 2, 'Appearance updated', 'Updated personal appearance preference.', '2026-12-14 05:06:34', '{\"category\":\"Appearance\",\"previous_value\":{\"appearance\":\"light\"},\"new_value\":{\"appearance\":\"dark\"}}'),
(26, 2, 'Appearance updated', 'Updated personal appearance preference.', '2026-12-14 05:08:50', '{\"category\":\"Appearance\",\"previous_value\":{\"appearance\":\"dark\"},\"new_value\":{\"appearance\":\"light\"}}'),
(27, 2, 'Appearance updated', 'Updated personal appearance preference.', '2026-12-14 05:09:18', '{\"category\":\"Appearance\",\"previous_value\":{\"appearance\":\"light\"},\"new_value\":{\"appearance\":\"dark\"}}'),
(28, 2, 'Appearance updated', 'Updated personal appearance preference.', '2026-12-14 05:09:34', '{\"category\":\"Appearance\",\"previous_value\":{\"appearance\":\"dark\"},\"new_value\":{\"appearance\":\"light\"}}'),
(29, 2, 'Borrower deactivated', 'Set borrower LD-2026-0002 status to Inactive.', '2026-12-14 05:10:13', NULL),
(30, 2, 'Borrower deactivated', 'Set borrower LD-2026-0001 status to Inactive.', '2026-12-14 05:10:16', NULL),
(31, 2, 'Borrower activated', 'Set borrower LD-2026-0001 status to Active.', '2026-12-14 05:15:19', NULL),
(32, 2, 'Borrowing request approved', 'Approved request #2 and reserved a copy of \"Leo Tolstoy\".', '2026-12-14 05:38:28', NULL),
(33, 2, 'Book released to borrower', 'Released \"Leo Tolstoy\" to borrower LD-2026-0001; transaction #2.', '2026-12-14 05:38:42', NULL),
(34, 1, 'Return request submitted', 'Submitted return request #2 for borrowing #2.', '2026-12-14 05:56:21', NULL),
(35, 1, 'Successful login', 'Successful Borrower login. Username: Daenerys; IP address: 127.0.0.1', '2026-12-14 06:18:34', NULL),
(36, 1, 'Successful login', 'Successful Borrower login. Username: Daenerys; IP address: 127.0.0.1', '2026-12-14 06:19:30', NULL),
(37, NULL, 'Failed login attempt', 'A login attempt failed. Username: Daenerys; IP address: 127.0.0.1; Account Attempt: 1', '2026-12-14 06:24:24', NULL),
(38, NULL, 'Failed login attempt', 'A login attempt failed. Username: Daenerys; IP address: 127.0.0.1; Account Attempt: 2', '2026-12-14 06:24:32', NULL),
(39, 2, 'Successful login', 'Successful Admin login. Username: administrator; IP address: 127.0.0.1', '2026-12-14 06:24:55', NULL),
(40, 1, 'Successful login', 'Successful Borrower login. Username: Daenerys; IP address: 127.0.0.1', '2026-12-14 06:25:35', NULL),
(41, 1, 'Successful login', 'Successful Borrower login. Username: Daenerys; IP address: 127.0.0.1', '2026-12-14 06:30:31', NULL),
(42, 1, 'Successful login', 'Successful Borrower login. Username: Daenerys; IP address: 127.0.0.1', '2026-12-14 06:35:31', NULL),
(43, 1, 'Successful login', 'Successful Borrower login. Username: Daenerys; IP address: 127.0.0.1', '2026-12-14 06:43:54', NULL),
(44, 2, 'Successful login', 'Successful Admin login. Username: administrator; IP address: 127.0.0.1', '2026-12-14 07:01:37', NULL),
(45, 2, 'Return confirmed', 'Confirmed return #2 for \"Leo Tolstoy\" as Damaged; overdue fee PHP 0.00, condition fee PHP 0.00.', '2026-12-14 07:04:07', NULL),
(46, NULL, 'Failed login attempt', 'A login attempt failed. Username: administrator; IP address: 127.0.0.1; Account Attempt: 1', '2026-12-14 07:47:06', NULL),
(47, NULL, 'Failed login attempt', 'A login attempt failed. Username: administrator; IP address: 127.0.0.1; Account Attempt: 2', '2026-12-14 07:47:13', NULL),
(48, 2, 'Successful login', 'Successful Admin login. Username: administrator; IP address: 127.0.0.1', '2026-12-14 07:47:24', NULL),
(49, 2, 'Fine payment recorded', 'Recorded payment of PHP 100.00 for fine #1.', '2026-12-14 07:47:36', NULL),
(50, 1, 'Successful login', 'Successful Borrower login. Username: Daenerys; IP address: 127.0.0.1', '2026-12-14 07:48:05', NULL),
(51, 1, 'Borrowing request submitted', 'Submitted request #3 for \"Jhamir D\' Great\".', '2026-12-14 07:48:20', NULL),
(52, 2, 'Successful login', 'Successful Admin login. Username: administrator; IP address: 192.168.202.102', '2026-12-14 07:48:49', NULL),
(53, 2, 'Borrowing request approved', 'Approved request #3 and reserved a copy of \"Jhamir D\' Great\".', '2026-12-14 07:48:58', NULL),
(54, 2, 'Book released to borrower', 'Released \"Jhamir D\' Great\" to borrower LD-2026-0001; transaction #3.', '2026-12-14 07:49:03', NULL),
(55, 1, 'Return request submitted', 'Submitted return request #3 for borrowing #3.', '2026-12-14 07:50:17', NULL),
(56, NULL, 'Failed login attempt', 'A login attempt failed. Username: administrator; IP address: 127.0.0.1; Account Attempt: 1', '2026-12-14 07:50:40', NULL),
(57, 2, 'Successful login', 'Successful Admin login. Username: administrator; IP address: 127.0.0.1', '2026-12-14 07:50:46', NULL),
(58, 2, 'Return confirmed', 'Confirmed return #3 for \"Jhamir D\' Great\" as Destroyed; overdue fine PHP 0.00 calculated / PHP 0.00 assessed; condition fine PHP 1,500.00 calculated / PHP 1,500.00 assessed; total PHP 1,500.00.', '2026-12-14 07:51:10', '{\"return_request_id\":3,\"borrowing_id\":3,\"book_id\":7,\"book_title\":\"Jhamir D\' Great\",\"isbn\":\"83105864337\",\"assessed_by\":2,\"fine_assessments\":{\"Overdue\":{\"policy_calculated_amount\":0,\"assessed_amount\":0,\"adjusted\":false},\"Destroyed\":{\"policy_calculated_amount\":1500,\"assessed_amount\":1500,\"adjusted\":false}},\"fine_override_reason\":null}'),
(59, 1, 'Successful login', 'Successful Borrower login. Username: Daenerys; IP address: 127.0.0.1', '2026-12-14 07:51:28', NULL),
(60, 1, 'Successful login', 'Successful Borrower login. Username: Daenerys; IP address: 192.168.203.5', '2026-12-14 23:10:24', NULL),
(61, 2, 'Successful login', 'Successful Admin login. Username: administrator; IP address: 192.168.203.5', '2026-12-14 23:10:57', NULL),
(62, 1, 'Borrowing request submitted', 'Submitted request #4 for \"Jhamir D\' Great\".', '2026-12-14 23:12:57', NULL),
(63, 2, 'Borrowing request approved', 'Approved request #4 and reserved a copy of \"Jhamir D\' Great\".', '2026-12-14 23:13:13', NULL),
(64, 2, 'Book released to borrower', 'Released \"Jhamir D\' Great\" to borrower LD-2026-0001; transaction #4.', '2026-12-14 23:13:19', NULL),
(65, 1, 'Return request submitted', 'Submitted return request #4 for borrowing #4.', '2026-12-14 23:13:36', NULL),
(66, 2, 'Return confirmed', 'Confirmed return #4 for \"Jhamir D\' Great\" as Good Condition; overdue fine PHP 0.00 calculated / PHP 0.00 assessed; condition fine PHP 0.00 calculated / PHP 0.00 assessed; total PHP 0.00.', '2026-12-14 23:13:52', '{\"return_request_id\":4,\"borrowing_id\":4,\"book_id\":7,\"book_title\":\"Jhamir D\' Great\",\"isbn\":\"83105864337\",\"assessed_by\":2,\"fine_assessments\":{\"Overdue\":{\"policy_calculated_amount\":0,\"assessed_amount\":0,\"adjusted\":false}},\"fine_override_reason\":null}'),
(67, 1, 'Borrowing request submitted', 'Submitted request #5 for \"Jhamir D\' Great\".', '2026-12-14 23:14:09', NULL),
(68, 2, 'Borrowing request approved', 'Approved request #5 and reserved a copy of \"Jhamir D\' Great\".', '2026-12-14 23:14:46', NULL),
(69, NULL, 'Borrower account registered', 'Created borrower account LD-2026-0004.', '2026-12-14 23:16:48', NULL),
(70, NULL, 'Failed login attempt', 'A login attempt failed. Username: Test; IP address: 192.168.203.5; Account Attempt: 1', '2026-12-14 23:16:58', NULL),
(71, NULL, 'Failed login attempt', 'A login attempt failed. Username: Test; IP address: 192.168.203.5; Account Attempt: 2', '2026-12-14 23:17:09', NULL),
(72, NULL, 'Successful login', 'Successful Borrower login. Username: Test; IP address: 192.168.203.5', '2026-12-14 23:17:14', NULL),
(73, 1, 'Successful login', 'Successful Borrower login. Username: Daenerys; IP address: 192.168.203.5', '2026-12-14 23:21:56', NULL),
(74, 2, 'Borrowing request rejected', 'Rejected request #5. Reason: Banned due to returning more books with damage', '2026-12-14 23:25:25', NULL),
(75, 1, 'Borrowing request submitted', 'Submitted request #6 for \"Philippine Literature\".', '2026-12-14 23:39:12', NULL),
(76, 1, 'Borrowing request submitted', 'Submitted request #7 for \"Jhamir D\' Great\".', '2026-12-14 23:39:18', NULL),
(77, 1, 'Borrowing request submitted', 'Submitted request #8 for \"Introduction to IT\".', '2026-12-14 23:39:23', NULL),
(78, 2, 'Borrowing request approved', 'Approved request #8 and reserved a copy of \"Introduction to IT\".', '2026-12-14 23:40:03', NULL),
(79, 2, 'Book released to borrower', 'Released \"Introduction to IT\" to borrower LD-2026-0001; transaction #5.', '2026-12-14 23:40:48', NULL),
(80, 2, 'Borrowing request approved', 'Approved request #7 and reserved a copy of \"Jhamir D\' Great\".', '2026-12-14 23:40:52', NULL),
(81, 2, 'Book released to borrower', 'Released \"Jhamir D\' Great\" to borrower LD-2026-0001; transaction #6.', '2026-12-14 23:40:56', NULL),
(82, 2, 'Borrowing request approved', 'Approved request #6 and reserved a copy of \"Philippine Literature\".', '2026-12-14 23:40:58', NULL),
(83, 2, 'Book released to borrower', 'Released \"Philippine Literature\" to borrower LD-2026-0001; transaction #7.', '2026-12-14 23:42:12', NULL),
(84, 2, 'Fine payment recorded', 'Recorded payment of PHP 1,500.00 for fine #2.', '2026-12-14 23:47:35', NULL),
(85, 1, 'Return request submitted', 'Submitted return request #5 for borrowing #5.', '2026-12-14 23:50:05', NULL),
(86, 2, 'Return confirmed', 'Confirmed return #5 for \"Introduction to IT\" as Damaged; overdue fine PHP 0.00 calculated / PHP 0.00 assessed; condition fine PHP 0.00 calculated / PHP 150.00 assessed; total PHP 150.00.', '2026-12-14 23:50:55', '{\"return_request_id\":5,\"borrowing_id\":5,\"book_id\":1,\"book_title\":\"Introduction to IT\",\"isbn\":\"LD-0001\",\"assessed_by\":2,\"fine_assessments\":{\"Overdue\":{\"policy_calculated_amount\":0,\"assessed_amount\":0,\"adjusted\":false},\"Damaged\":{\"policy_calculated_amount\":0,\"assessed_amount\":150,\"adjusted\":true}},\"fine_override_reason\":\"Book damage\"}'),
(87, 2, 'Book updated', 'Updated \"Jhamir D\' Great\" in the catalog.', '2026-12-15 00:42:51', NULL),
(88, 4, 'Successful login', 'Successful Borrower login. Username: Paolo; IP address: 192.168.202.103', '2026-12-15 01:03:21', NULL),
(89, 2, 'Successful login', 'Successful Admin login. Username: administrator; IP address: 192.168.203.5', '2026-12-15 01:07:18', NULL),
(90, 2, 'Fine payment recorded', 'Recorded payment of PHP 150.00 for fine #3.', '2026-12-15 01:37:08', NULL),
(91, 1, 'Profile updated', 'Updated account profile details.', '2026-12-15 01:40:39', NULL),
(92, 1, 'Profile updated', 'Updated account profile details.', '2026-12-15 01:41:31', NULL),
(93, 1, 'Password changed', 'Changed account password.', '2026-12-15 01:50:35', '{\"category\":\"Security\"}'),
(94, NULL, 'Failed login attempt', 'A login attempt failed. Username: Daenerys; IP address: 192.168.203.5; Account Attempt: 1', '2026-12-15 01:51:06', NULL),
(95, 1, 'Successful login', 'Successful Borrower login. Username: Daenerys; IP address: 192.168.203.5', '2026-12-15 01:51:11', NULL),
(96, NULL, 'Failed login attempt', 'A login attempt failed. Username: Daenerys; IP address: 192.168.203.5; Account Attempt: 1', '2026-12-15 02:00:48', NULL),
(97, NULL, 'Failed login attempt', 'A login attempt failed. Username: Daenerys; IP address: 192.168.203.5; Account Attempt: 2', '2026-12-15 02:00:53', NULL),
(98, NULL, 'Failed login attempt', 'A login attempt failed. Username: Daenerys; IP address: 192.168.203.5; Account Attempt: 3', '2026-12-15 02:00:57', NULL),
(99, NULL, 'Login temporarily locked', 'Login attempts were temporarily locked at the account level. Username: Daenerys; IP address: 192.168.203.5; Lockout Scope: account; Lockout Seconds: 60', '2026-12-15 02:00:57', NULL),
(100, 1, 'Successful login', 'Successful Borrower login. Username: Daenerys; IP address: 192.168.203.5', '2026-12-15 02:02:47', NULL),
(101, NULL, 'Failed login attempt', 'A login attempt failed. Username: Test; IP address: 192.168.203.5; Account Attempt: 1', '2026-12-15 02:07:39', NULL),
(102, NULL, 'Failed login attempt', 'A login attempt failed. Username: Test; IP address: 192.168.203.5; Account Attempt: 2', '2026-12-15 02:07:48', NULL),
(103, NULL, 'Failed login attempt', 'A login attempt failed. Username: Test; IP address: 192.168.203.5; Account Attempt: 1', '2026-12-15 02:12:09', NULL),
(104, NULL, 'Failed login attempt', 'A login attempt failed. Username: Test; IP address: 192.168.203.5; Account Attempt: 2', '2026-12-15 02:12:18', NULL),
(105, NULL, 'Failed login attempt', 'A login attempt failed. Username: Test; IP address: 192.168.203.5; Account Attempt: 3', '2026-12-15 02:12:28', NULL),
(106, NULL, 'Login temporarily locked', 'Login attempts were temporarily locked at the account level. Username: Test; IP address: 192.168.203.5; Lockout Scope: account; Lockout Seconds: 60', '2026-12-15 02:12:28', NULL),
(107, NULL, 'Failed login attempt', 'A login attempt failed. Username: Daenerys; IP address: 192.168.203.5; Account Attempt: 1', '2026-12-15 02:16:55', NULL),
(108, NULL, 'Failed login attempt', 'A login attempt failed. Username: Daenerys; IP address: 192.168.203.5; Account Attempt: 2', '2026-12-15 02:17:01', NULL),
(109, 1, 'Successful login', 'Successful Borrower login. Username: Daenerys; IP address: 192.168.203.5', '2026-12-15 02:17:13', NULL),
(110, 2, 'Successful login', 'Successful Admin login. Username: administrator; IP address: 192.168.203.5', '2026-12-15 02:17:48', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) DEFAULT 'admin',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'administrator', '$2y$12$ScQc8LoyOtNx4yvm2vFQjet4SKhuYt6Dx7RLxU4jew2BBJrApHa/m', 'admin', '2026-12-11 03:52:18');

-- --------------------------------------------------------

--
-- Stand-in structure for view `admin_dashboard_summary`
-- (See below for the actual view)
--
CREATE TABLE `admin_dashboard_summary` (
`totalBooks` decimal(32,0)
,`availableBooks` decimal(32,0)
,`borrowedBooks` bigint(21)
,`overdueBooks` bigint(21)
,`totalBorrowers` bigint(21)
,`pendingBorrowingRequests` bigint(21)
,`pendingReturnRequests` bigint(21)
,`outstandingFines` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Table structure for table `backup_logs`
--

CREATE TABLE `backup_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `operation` varchar(20) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `checksum` varchar(64) DEFAULT NULL,
  `status` varchar(20) NOT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `isbn` varchar(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `publication_year` year(4) DEFAULT NULL,
  `total_copies` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `available_copies` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `cover_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `damaged_copies` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `destroyed_copies` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `replacement_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `book_code` varchar(64) DEFAULT NULL,
  `lost_copies` int(10) UNSIGNED NOT NULL DEFAULT 0
) ;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`id`, `category_id`, `title`, `author`, `isbn`, `description`, `publication_year`, `total_copies`, `available_copies`, `cover_image`, `created_at`, `updated_at`, `damaged_copies`, `destroyed_copies`, `replacement_cost`, `book_code`, `lost_copies`) VALUES
(1, 1, 'Introduction to IT', 'Sample Author', 'LD-0001', 'Introduction to IT provides a comprehensive overview of information technology, covering computer hardware, software, networking, databases, cybersecurity, and basic programming concepts. It helps students understand the fundamentals of technology and its applications in everyday life, education, and business.', NULL, 14, 13, 'books/gO5ETlv8hgBIWMwaIxP93GSBAiwFKv8vOE9Ysq2E.jpg', '2026-12-11 05:46:04', '2026-12-14 23:50:55', 1, 1, 0.00, 'LD-BK-000001', 0),
(5, 4, 'Philippine Literature', 'Sample Author', 'LD-0005', NULL, NULL, 10, 9, 'books/4wj3hEgB65Th0goY8JjkBQS5a2boJWLBO1XkdKoh.jpg', '2026-12-11 05:46:04', '2026-12-14 23:40:58', 0, 0, 0.00, 'LD-BK-000005', 0),
(6, 8, 'Leo Tolstoy', 'Ana Baker', 'LD-0006', 'New Book limited only', '2023', 10, 9, 'books/tLeZjC0bVVuVQ5BC6s3vS11ByX5nhTAfnoy2FYWB.jpg', '2026-12-10 22:14:43', '2026-12-14 07:04:07', 1, 0, 0.00, 'LD-BK-000006', 0),
(7, 5, 'Jhamir D\' Great', 'Angelo Cu', '83105864337', NULL, '2025', 9, 8, 'books/pEoLOWrYijXLLX5xgZcyvPKICsXxDzwn6IPeE4tc.jpg', '2026-12-14 01:46:54', '2026-12-15 00:42:51', 0, 1, 1500.00, 'LD-BK-C40B979B39F74A7EB247F4BC19E8CDB8', 0);

-- --------------------------------------------------------

--
-- Stand-in structure for view `borrower_borrowing_history`
-- (See below for the actual view)
--
CREATE TABLE `borrower_borrowing_history` (
`id` bigint(20) unsigned
,`userId` bigint(20) unsigned
,`borrowerId` varchar(30)
,`borrowerName` varchar(255)
,`username` varchar(255)
,`bookTitle` varchar(255)
,`borrowedDate` datetime
,`dueDate` date
,`returnedDate` datetime
,`status` varchar(8)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `borrower_fines_details`
-- (See below for the actual view)
--
CREATE TABLE `borrower_fines_details` (
`id` bigint(20) unsigned
,`userId` bigint(20) unsigned
,`borrowerId` varchar(30)
,`borrowerName` varchar(255)
,`username` varchar(255)
,`bookTitle` varchar(255)
,`amount` decimal(10,2)
,`reason` varchar(255)
,`status` enum('Unpaid','Pending Verification','Paid','Rejected','Waived')
,`createdAt` timestamp
,`paidAt` datetime
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `borrower_management_list`
-- (See below for the actual view)
--
CREATE TABLE `borrower_management_list` (
`id` bigint(20) unsigned
,`borrowerId` varchar(30)
,`fullName` varchar(255)
,`username` varchar(255)
,`contact` varchar(20)
,`registeredDate` date
,`activeBorrowings` bigint(21)
,`overdueBooks` bigint(21)
,`fines` decimal(32,2)
,`status` enum('Active','Inactive')
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `borrower_management_summary`
-- (See below for the actual view)
--
CREATE TABLE `borrower_management_summary` (
`totalBorrowers` bigint(21)
,`activeBorrowers` bigint(21)
,`inactiveBorrowers` bigint(21)
,`borrowersWithOverdueBooks` bigint(21)
);

-- --------------------------------------------------------

--
-- Table structure for table `borrowings`
--

CREATE TABLE `borrowings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `request_id` bigint(20) UNSIGNED DEFAULT NULL,
  `borrower_id` bigint(20) UNSIGNED NOT NULL,
  `book_id` bigint(20) UNSIGNED NOT NULL,
  `borrowed_date` datetime NOT NULL DEFAULT current_timestamp(),
  `due_date` date NOT NULL,
  `returned_date` datetime DEFAULT NULL,
  `status` enum('Borrowed','Returned','Overdue') DEFAULT 'Borrowed',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `borrowings`
--

INSERT INTO `borrowings` (`id`, `request_id`, `borrower_id`, `book_id`, `borrowed_date`, `due_date`, `returned_date`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, '2026-12-11 07:29:03', '2026-12-18', '2026-12-11 07:31:09', 'Returned', '2026-12-10 23:29:03', '2026-12-10 23:31:09'),
(2, 2, 1, 6, '2026-12-14 13:38:42', '2026-12-17', '2026-12-14 15:04:07', 'Returned', '2026-12-14 05:38:42', '2026-12-14 07:04:07'),
(3, 3, 1, 7, '2026-12-14 15:49:03', '2026-12-17', '2026-12-14 15:51:09', 'Returned', '2026-12-14 07:49:03', '2026-12-14 07:51:09'),
(4, 4, 1, 7, '2026-12-15 07:13:19', '2026-12-18', '2026-12-15 07:13:52', 'Returned', '2026-12-14 23:13:19', '2026-12-14 23:13:52'),
(5, 8, 1, 1, '2026-12-15 07:40:48', '2026-12-18', '2026-12-15 07:50:55', 'Returned', '2026-12-14 23:40:48', '2026-12-14 23:50:55'),
(6, 7, 1, 7, '2026-12-15 07:40:56', '2026-12-18', NULL, 'Borrowed', '2026-12-14 23:40:56', '2026-12-14 23:40:56'),
(7, 6, 1, 5, '2026-12-15 07:42:12', '2026-12-18', NULL, 'Borrowed', '2026-12-14 23:42:12', '2026-12-14 23:42:12');

-- --------------------------------------------------------

--
-- Table structure for table `borrowing_requests`
--

CREATE TABLE `borrowing_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `borrower_id` bigint(20) UNSIGNED NOT NULL,
  `book_id` bigint(20) UNSIGNED NOT NULL,
  `request_date` datetime DEFAULT current_timestamp(),
  `requested_borrowing_date` date DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Released','Cancelled') DEFAULT 'Pending',
  `notes` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `released_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `borrowing_requests`
--

INSERT INTO `borrowing_requests` (`id`, `borrower_id`, `book_id`, `request_date`, `requested_borrowing_date`, `status`, `notes`, `rejection_reason`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`, `released_at`) VALUES
(1, 1, 1, '2026-12-11 07:28:01', NULL, 'Released', NULL, NULL, 2, '2026-12-11 07:28:53', '2026-12-10 23:28:01', '2026-12-10 23:29:03', '2026-12-11 07:29:03'),
(2, 1, 6, '2026-12-11 07:39:27', NULL, 'Released', NULL, NULL, 2, '2026-12-14 13:38:28', '2026-12-10 23:39:27', '2026-12-14 05:38:42', '2026-12-14 13:38:42'),
(3, 1, 7, '2026-12-14 15:48:20', NULL, 'Released', NULL, NULL, 2, '2026-12-14 15:48:58', '2026-12-14 07:48:20', '2026-12-14 07:49:03', '2026-12-14 15:49:03'),
(4, 1, 7, '2026-12-15 07:12:57', NULL, 'Released', NULL, NULL, 2, '2026-12-15 07:13:13', '2026-12-14 23:12:57', '2026-12-14 23:13:19', '2026-12-15 07:13:19'),
(5, 1, 7, '2026-12-15 07:14:09', NULL, 'Rejected', NULL, 'Banned due to returning more books with damage', 2, '2026-12-15 07:25:25', '2026-12-14 23:14:09', '2026-12-14 23:25:25', NULL),
(6, 1, 5, '2026-12-15 07:39:12', NULL, 'Released', NULL, NULL, 2, '2026-12-15 07:40:58', '2026-12-14 23:39:12', '2026-12-14 23:42:12', '2026-12-15 07:42:12'),
(7, 1, 7, '2026-12-15 07:39:18', NULL, 'Released', NULL, NULL, 2, '2026-12-15 07:40:52', '2026-12-14 23:39:18', '2026-12-14 23:40:56', '2026-12-15 07:40:56'),
(8, 1, 1, '2026-12-15 07:39:23', NULL, 'Released', NULL, NULL, 2, '2026-12-15 07:40:03', '2026-12-14 23:39:23', '2026-12-14 23:40:48', '2026-12-15 07:40:48');

-- --------------------------------------------------------

--
-- Stand-in structure for view `borrowing_requests_list`
-- (See below for the actual view)
--
CREATE TABLE `borrowing_requests_list` (
`id` bigint(20) unsigned
,`requestId` varchar(24)
,`userId` bigint(20) unsigned
,`borrowerId` varchar(30)
,`borrowerName` varchar(255)
,`username` varchar(255)
,`bookId` bigint(20) unsigned
,`bookTitle` varchar(255)
,`requestDate` date
,`availableCopies` int(10) unsigned
,`activeBorrowings` bigint(21)
,`reservedBorrowings` bigint(21)
,`borrowingLimit` int(10) unsigned
,`status` enum('Pending','Approved','Rejected','Released','Cancelled')
,`notes` text
,`rejectionReason` text
,`releasedAt` datetime
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `borrowing_requests_summary`
-- (See below for the actual view)
--
CREATE TABLE `borrowing_requests_summary` (
`totalRequests` bigint(21)
,`pendingRequests` bigint(21)
,`approvedRequests` bigint(21)
,`rejectedRequests` bigint(21)
,`releasedRequests` bigint(21)
);

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Information Technology', 'Computer and technology books', '2026-12-11 05:45:39', '2026-12-11 05:45:39'),
(2, 'Science', 'Scientific and research books', '2026-12-11 05:45:39', '2026-12-11 05:45:39'),
(3, 'Mathematics', 'Mathematics and statistics books', '2026-12-11 05:45:39', '2026-12-11 05:45:39'),
(4, 'Literature', 'Novels and literary works', '2026-12-11 05:45:39', '2026-12-11 05:45:39'),
(5, 'History', 'Historical and cultural books', '2026-12-11 05:45:39', '2026-12-11 05:45:39'),
(6, 'Business', 'Business and management books', '2026-12-11 05:45:39', '2026-12-11 05:45:39'),
(7, 'Education', 'Educational reference materials', '2026-12-11 05:45:39', '2026-12-11 05:45:39'),
(8, 'General Reference', 'General reference books', '2026-12-11 05:45:39', '2026-12-11 05:45:39');

-- --------------------------------------------------------

--
-- Table structure for table `circulation_settings`
--

CREATE TABLE `circulation_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `borrowing_limit` int(10) UNSIGNED NOT NULL DEFAULT 3,
  `borrowing_days` int(10) UNSIGNED NOT NULL DEFAULT 7,
  `overdue_rate` decimal(10,2) NOT NULL DEFAULT 15.00,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `require_borrowing_approval` tinyint(1) NOT NULL DEFAULT 1,
  `require_return_confirmation` tinyint(1) NOT NULL DEFAULT 1,
  `exclude_weekends` tinyint(1) NOT NULL DEFAULT 1,
  `block_unpaid_fines` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `circulation_settings`
--

INSERT INTO `circulation_settings` (`id`, `borrowing_limit`, `borrowing_days`, `overdue_rate`, `updated_at`, `require_borrowing_approval`, `require_return_confirmation`, `exclude_weekends`, `block_unpaid_fines`) VALUES
(1, 3, 3, 5.00, '2026-12-14 03:19:44', 1, 1, 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

CREATE TABLE `conversations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `borrower_id` bigint(20) UNSIGNED NOT NULL,
  `admin_id` bigint(20) UNSIGNED DEFAULT NULL,
  `fine_id` bigint(20) UNSIGNED DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `conversations`
--

INSERT INTO `conversations` (`id`, `borrower_id`, `admin_id`, `fine_id`, `subject`, `created_at`, `updated_at`) VALUES
(2, 1, 2, NULL, 'Message to Library', '2026-12-15 02:05:09', '2026-12-15 02:05:31');

-- --------------------------------------------------------

--
-- Table structure for table `conversation_messages`
--

CREATE TABLE `conversation_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` bigint(20) UNSIGNED NOT NULL,
  `sender_id` bigint(20) UNSIGNED NOT NULL,
  `message` text NOT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `conversation_messages`
--

INSERT INTO `conversation_messages` (`id`, `conversation_id`, `sender_id`, `message`, `attachment_path`, `created_at`, `updated_at`) VALUES
(2, 2, 1, 'asdasdasdsa', NULL, '2026-12-15 02:05:12', '2026-12-15 02:05:12'),
(3, 2, 2, 'asdsadsadsadsd', NULL, '2026-12-15 02:05:32', '2026-12-15 02:05:32'),
(4, 2, 2, 'asd', 'chat-attachments/ugW0GlkNbDsbbT9TTA5p6zSmznxOgecC4KeYneuW.jpg', '2026-12-15 02:18:13', '2026-12-15 02:18:13'),
(5, 2, 2, 'ddasasdasds', NULL, '2026-12-15 02:43:16', '2026-12-15 02:43:16');

-- --------------------------------------------------------

--
-- Stand-in structure for view `damaged_destroyed_books_list`
-- (See below for the actual view)
--
CREATE TABLE `damaged_destroyed_books_list` (
`id` bigint(20) unsigned
,`title` varchar(255)
,`author` varchar(255)
,`totalCopies` int(10) unsigned
,`availableCopies` int(10) unsigned
,`damagedCopies` int(10) unsigned
,`destroyedCopies` int(10) unsigned
,`replacementCost` decimal(10,2)
);

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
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
  `borrowing_id` bigint(20) UNSIGNED NOT NULL,
  `borrower_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `reason` varchar(255) NOT NULL,
  `status` enum('Unpaid','Pending Verification','Paid','Rejected','Waived') NOT NULL DEFAULT 'Unpaid',
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `fine_type` enum('Overdue','Damaged','Destroyed','Lost','Other') DEFAULT NULL,
  `overdue_days` int(10) UNSIGNED DEFAULT NULL,
  `paid_to` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fines`
--

INSERT INTO `fines` (`id`, `borrowing_id`, `borrower_id`, `amount`, `reason`, `status`, `paid_at`, `created_at`, `updated_at`, `fine_type`, `overdue_days`, `paid_to`) VALUES
(1, 1, 1, 100.00, 'Destroyed book: Tear on many page', 'Paid', '2026-12-14 15:47:36', '2026-12-10 23:31:09', '2026-12-14 07:47:36', 'Destroyed', NULL, 2),
(2, 3, 1, 1500.00, 'Destroyed book: Burn', 'Paid', '2026-12-15 07:47:35', '2026-12-14 07:51:10', '2026-12-14 23:47:35', 'Destroyed', NULL, 2),
(3, 5, 1, 150.00, 'Damaged book: small damage Fine adjusted from PHP 0.00 to PHP 150.00. Reason: Book damage', 'Paid', '2026-12-15 09:37:08', '2026-12-14 23:50:55', '2026-12-15 01:37:08', 'Damaged', NULL, 2);

-- --------------------------------------------------------

--
-- Stand-in structure for view `fines_management_list`
-- (See below for the actual view)
--
CREATE TABLE `fines_management_list` (
`id` bigint(20) unsigned
,`fineId` varchar(25)
,`userId` bigint(20) unsigned
,`borrowingId` bigint(20) unsigned
,`borrowerId` varchar(30)
,`borrowerName` varchar(255)
,`username` varchar(255)
,`bookTitle` varchar(255)
,`fineType` enum('Overdue','Damaged','Destroyed','Lost','Other')
,`reason` varchar(255)
,`overdueDays` int(10) unsigned
,`amount` decimal(10,2)
,`status` enum('Unpaid','Pending Verification','Paid','Rejected','Waived')
,`assessedDate` timestamp
,`paidDate` datetime
,`paidTo` bigint(20) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `fines_management_summary`
-- (See below for the actual view)
--
CREATE TABLE `fines_management_summary` (
`totalAssessedFines` decimal(32,2)
,`totalPaidFines` decimal(32,2)
,`totalUnpaidFines` decimal(32,2)
,`totalWaivedFines` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Table structure for table `fine_payments`
--

CREATE TABLE `fine_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `fine_id` bigint(20) UNSIGNED NOT NULL,
  `borrower_id` bigint(20) UNSIGNED NOT NULL,
  `payment_method` varchar(20) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `reference_number` varchar(255) DEFAULT NULL,
  `proof_path` varchar(255) DEFAULT NULL,
  `status` varchar(30) NOT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `verified_by` bigint(20) UNSIGNED DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fine_settings`
--

CREATE TABLE `fine_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `damaged_book_fine` decimal(10,2) NOT NULL DEFAULT 0.00,
  `destroyed_book_fine` decimal(10,2) NOT NULL DEFAULT 0.00,
  `lost_book_fine` decimal(10,2) NOT NULL DEFAULT 0.00,
  `use_replacement_cost_for_destroyed` tinyint(1) NOT NULL DEFAULT 1,
  `use_replacement_cost_for_lost` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fine_settings`
--

INSERT INTO `fine_settings` (`id`, `damaged_book_fine`, `destroyed_book_fine`, `lost_book_fine`, `use_replacement_cost_for_destroyed`, `use_replacement_cost_for_lost`, `created_at`, `updated_at`) VALUES
(1, 0.00, 0.00, 0.00, 1, 1, '2026-12-14 03:19:44', '2026-12-14 03:19:44');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) UNSIGNED NOT NULL,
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
-- Table structure for table `library_settings`
--

CREATE TABLE `library_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `library_name` varchar(255) NOT NULL DEFAULT 'Libra Desk Library Management System',
  `logo_path` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `contact_number` varchar(40) DEFAULT NULL,
  `email_address` varchar(255) DEFAULT NULL,
  `librarian_name` varchar(255) DEFAULT NULL,
  `opening_time` time DEFAULT NULL,
  `closing_time` time DEFAULT NULL,
  `operating_days` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`operating_days`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `gcash_account_name` varchar(255) DEFAULT NULL,
  `gcash_account_number` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `library_settings`
--

INSERT INTO `library_settings` (`id`, `library_name`, `logo_path`, `address`, `contact_number`, `email_address`, `librarian_name`, `opening_time`, `closing_time`, `operating_days`, `created_at`, `updated_at`, `gcash_account_name`, `gcash_account_number`) VALUES
(1, 'Libra Desk Library Management System', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[\"Monday\",\"Tuesday\",\"Wednesday\",\"Thursday\",\"Friday\"]', '2026-12-14 03:19:44', '2026-12-14 03:19:44', NULL, NULL);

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
(4, '2026_12_14_000000_add_account_notification_storage', 2),
(5, '2026_12_14_000001_add_book_code_to_books_table', 3),
(6, '2026_12_14_000002_shorten_book_isbn_to_11_digits', 4),
(7, '2026_12_14_000003_add_extended_settings', 5),
(8, '2026_12_15_000000_add_borrower_payment_and_chat_features', 6);

-- --------------------------------------------------------

--
-- Stand-in structure for view `overdue_books_list`
-- (See below for the actual view)
--
CREATE TABLE `overdue_books_list` (
`id` bigint(20) unsigned
,`transactionId` varchar(24)
,`userId` bigint(20) unsigned
,`borrowerId` varchar(30)
,`borrowerName` varchar(255)
,`username` varchar(255)
,`contact` varchar(20)
,`bookId` bigint(20) unsigned
,`bookTitle` varchar(255)
,`borrowedDate` datetime
,`dueDate` date
,`remainingDays` int(8)
,`overdueDays` int(8)
,`status` varchar(9)
,`estimatedFine` decimal(20,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `overdue_books_summary`
-- (See below for the actual view)
--
CREATE TABLE `overdue_books_summary` (
`totalOverdueBooks` bigint(21)
,`affectedBorrowers` bigint(21)
,`estimatedOverdueFines` decimal(42,2)
);

-- --------------------------------------------------------

--
-- Table structure for table `report_settings`
--

CREATE TABLE `report_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `report_header` varchar(255) NOT NULL DEFAULT 'Libra Desk',
  `show_library_logo` tinyint(1) NOT NULL DEFAULT 1,
  `librarian_name` varchar(255) DEFAULT NULL,
  `show_signature_section` tinyint(1) NOT NULL DEFAULT 1,
  `paper_size` varchar(20) NOT NULL DEFAULT 'A4',
  `orientation` varchar(20) NOT NULL DEFAULT 'Portrait',
  `date_format` varchar(30) NOT NULL DEFAULT 'm/d/Y',
  `time_format` varchar(30) NOT NULL DEFAULT 'h:i:s A',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `report_settings`
--

INSERT INTO `report_settings` (`id`, `report_header`, `show_library_logo`, `librarian_name`, `show_signature_section`, `paper_size`, `orientation`, `date_format`, `time_format`, `created_at`, `updated_at`) VALUES
(1, 'Libra Desk', 1, NULL, 1, 'A4', 'Portrait', 'm/d/Y', 'h:i:s A', '2026-12-14 03:19:44', '2026-12-14 03:19:44');

-- --------------------------------------------------------

--
-- Table structure for table `return_requests`
--

CREATE TABLE `return_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `borrowing_id` bigint(20) UNSIGNED NOT NULL,
  `request_date` datetime DEFAULT current_timestamp(),
  `status` enum('Pending','Approved','Confirmed','Rejected') DEFAULT 'Pending',
  `book_condition` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `processed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `condition_notes` text DEFAULT NULL,
  `damage_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `overdue_fee` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `return_requests`
--

INSERT INTO `return_requests` (`id`, `borrowing_id`, `request_date`, `status`, `book_condition`, `notes`, `processed_by`, `processed_at`, `created_at`, `updated_at`, `condition_notes`, `damage_fee`, `overdue_fee`) VALUES
(1, 1, '2026-12-11 07:29:53', 'Confirmed', 'Destroyed', NULL, 2, '2026-12-11 07:31:09', '2026-12-10 23:29:53', '2026-12-10 23:31:09', 'Tear on many page', 100.00, 0.00),
(2, 2, '2026-12-14 13:56:21', 'Confirmed', 'Damaged', NULL, 2, '2026-12-14 15:04:07', '2026-12-14 05:56:21', '2026-12-14 07:04:07', 'Burns', 0.00, 0.00),
(3, 3, '2026-12-14 15:50:16', 'Confirmed', 'Destroyed', NULL, 2, '2026-12-14 15:51:09', '2026-12-14 07:50:16', '2026-12-14 07:51:09', 'Burn', 1500.00, 0.00),
(4, 4, '2026-12-15 07:13:36', 'Confirmed', 'Good Condition', NULL, 2, '2026-12-15 07:13:52', '2026-12-14 23:13:36', '2026-12-14 23:13:52', NULL, 0.00, 0.00),
(5, 5, '2026-12-15 07:50:05', 'Confirmed', 'Damaged', NULL, 2, '2026-12-15 07:50:55', '2026-12-14 23:50:05', '2026-12-14 23:50:55', 'small damage', 150.00, 0.00);

-- --------------------------------------------------------

--
-- Stand-in structure for view `return_requests_list`
-- (See below for the actual view)
--
CREATE TABLE `return_requests_list` (
`id` bigint(20) unsigned
,`returnId` varchar(24)
,`borrowingId` bigint(20) unsigned
,`userId` bigint(20) unsigned
,`borrowerName` varchar(255)
,`username` varchar(255)
,`bookTitle` varchar(255)
,`requestDate` date
,`dueDate` date
,`overdueDays` int(8)
,`estimatedFine` decimal(17,2)
,`bookCondition` varchar(100)
,`conditionNotes` text
,`damageFee` decimal(10,2)
,`overdueFee` decimal(10,2)
,`status` enum('Pending','Approved','Confirmed','Rejected')
,`processedAt` datetime
);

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('MegCleAUCaRdEyxsZpeTB9iouFn4S0FJ19p1w8oR', 2, '192.168.203.5', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', 'eyJfdG9rZW4iOiI5T3Zrb2hBUFlpTkhyV3llNUt6cjV5QkhETkJWZ3J5eFg5MWViNGNWIiwiX2ZsYXNoIjp7Im5ldyI6W10sIm9sZCI6W119LCJhdXRoIjp7ImxvZ2luIjpbXX0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwOlwvXC8xOTIuMTY4LjIwMy41OjgwMDBcL2FkbWluX2Rhc2hib2FyZFwvYWN0aXZpdHktbG9ncyIsInJvdXRlIjoiYWRtaW4ubG9ncyJ9LCJ1cmwiOnsiaW50ZW5kZWQiOiJodHRwOlwvXC8xOTIuMTY4LjIwMy41OjgwMDBcL2FkbWluX2Rhc2hib2FyZFwvYm9va3MifSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjIsInBhc3N3b3JkX2hhc2hfd2ViIjoiZjM0OWVlZGMzM2U4Yzg1OTA5NmQwZTE3OTljNDRkMjI1YjkyYTE2ZGEyOTJkZDY4MDgyNDBmYmFiNzA4MmJhNCJ9', 1797310639),
('WnInK0sdOVtbTtOWEBnhlDE7JFJ6OGlEqne4l3gT', 1, '192.168.203.5', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:162.0) Gecko/20100101 Firefox/162.0', 'eyJfdG9rZW4iOiJPTVp0OUFEQzk4ZzZpS3F1N0RORXRwQkp6S3REZXRJTG5MVHlMcHF3IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cDpcL1wvMTkyLjE2OC4yMDMuNTo4MDAwXC9ib3Jyb3dlclwvZGFzaGJvYXJkIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzE5Mi4xNjguMjAzLjU6ODAwMFwvYm9ycm93ZXJfZGFzaGJvYXJkIiwicm91dGUiOiJib3Jyb3dlci5kYXNoYm9hcmQubGVnYWN5In0sImF1dGgiOnsibG9naW4iOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjEsInBhc3N3b3JkX2hhc2hfd2ViIjoiMjY1YTY4M2Y2NDQxY2VjNGI3OWY5N2YzMjE3ZmM5Nzk4ODk1Y2FkM2YzMDVkZmU5NDkzMjk4MTdlZTRiNTFkMiJ9', 1797311778);

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `system_name` varchar(255) NOT NULL DEFAULT 'Libra Desk Library Management System',
  `timezone` varchar(64) NOT NULL DEFAULT 'Asia/Manila',
  `currency` varchar(8) NOT NULL DEFAULT 'PHP',
  `allow_borrower_registration` tinyint(1) NOT NULL DEFAULT 1,
  `default_borrower_status` varchar(20) NOT NULL DEFAULT 'Active',
  `maintenance_mode` tinyint(1) NOT NULL DEFAULT 0,
  `low_stock_threshold` smallint(5) UNSIGNED NOT NULL DEFAULT 5,
  `reminder_days_before` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`reminder_days_before`)),
  `reminder_send_time` time NOT NULL DEFAULT '08:00:00',
  `overdue_reminder_interval_days` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `admin_notification_preferences` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`admin_notification_preferences`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `system_name`, `timezone`, `currency`, `allow_borrower_registration`, `default_borrower_status`, `maintenance_mode`, `low_stock_threshold`, `reminder_days_before`, `reminder_send_time`, `overdue_reminder_interval_days`, `admin_notification_preferences`, `created_at`, `updated_at`) VALUES
(1, 'Libra Desk Library Management System', 'Asia/Manila', 'PHP', 1, 'Active', 0, 5, '[1]', '08:00:00', 1, '{\"new_borrowing_requests\":true,\"new_return_requests\":true,\"overdue_books\":true,\"low_book_inventory\":true,\"new_borrower_registration\":true,\"fine_payment_updates\":true,\"damaged_book_alerts\":true,\"destroyed_book_alerts\":true,\"lost_book_alerts\":true,\"automatic_due_date_reminders\":true}', '2026-12-14 03:19:44', '2026-12-14 03:19:44');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Admin','Borrower') NOT NULL DEFAULT 'Borrower',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `borrower_id` varchar(30) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `profile_photo_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `password`, `role`, `remember_token`, `created_at`, `updated_at`, `borrower_id`, `phone`, `address`, `email`, `status`, `profile_photo_path`) VALUES
(1, 'Jhamir Burdado', 'Daenerys', '$2y$12$WuBPnhXmE30LmV4WmTxUquL1PqdHAQKCKy9BqOb59FNV9S0qK5gVS', 'Borrower', 'HZ6i91kolcn7QqzGrn5Zg7so1YBFOrIFkLWLNdHKu5s3JojdyOC6sXFOggVu', '2026-12-10 19:08:45', '2026-12-15 01:50:35', 'LD-2026-0001', '09548951461', 'Mabalas-balas', 'jelocu6@gmail.com', 'Active', 'profiles/5SC5WcpfpJvwuGOq1tgQn5EWqp2u7Z5fEdnJ4VI4.jpg'),
(2, 'Administrator', 'administrator', '$2y$12$KoizDPHVqIxSCNBgByh14OErtTorjD/iDiMs6LWZ9idxckVmQGiyu', 'Admin', 'heHBUXllPKp0EYrcZ8ETL1rFKWPBmcrgEtTwd4TaYpHAnVgaresouKUfBKPH', '2026-12-10 21:18:29', '2026-12-10 21:18:29', NULL, NULL, NULL, NULL, 'Active', NULL),
(4, 'Juan Paolo I. Peralta', 'Paolo', '$2y$12$W/Kyz7jaydmJJPycn66bjOOjFZ4wejUyqYDjCh87/xIL4/wZvIljO', 'Borrower', NULL, '2026-12-14 03:53:44', '2026-12-14 03:53:44', 'LD-2026-0003', NULL, NULL, NULL, 'Active', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_notifications`
--

CREATE TABLE `user_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `event_key` varchar(255) NOT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_notifications`
--

INSERT INTO `user_notifications` (`id`, `user_id`, `event_key`, `type`, `title`, `message`, `read_at`, `created_at`, `updated_at`) VALUES
(1, 2, 'borrower-registered-4-admin-2', 'new_borrower_registration', 'New borrower registration', 'Juan Paolo I. Peralta registered as borrower LD-2026-0003.', '2026-12-14 05:08:45', '2026-12-14 03:53:44', '2026-12-14 05:08:45'),
(3, 1, 'borrower-status-1-31391435-d9db-4b40-b213-7551f6a4860d', 'account', 'Account status updated', 'An administrator set your account status to Inactive.', '2026-12-14 06:19:49', '2026-12-14 05:10:16', '2026-12-14 06:19:49'),
(4, 1, 'borrower-status-1-c986045d-7624-49c4-a0c9-89b7378f56c9', 'account', 'Account status updated', 'An administrator set your account status to Active.', '2026-12-14 06:19:45', '2026-12-14 05:15:19', '2026-12-14 06:19:45'),
(5, 1, 'borrowing-request-approved-2', 'borrowing', 'Borrowing request approved', 'Your request for \"Leo Tolstoy\" was approved.', '2026-12-14 06:19:36', '2026-12-14 05:38:28', '2026-12-14 06:19:36'),
(6, 1, 'borrowing-released-2', 'borrowing', 'Book ready for pickup', '\"Leo Tolstoy\" has been released for borrowing.', '2026-12-14 06:19:41', '2026-12-14 05:38:42', '2026-12-14 06:19:41'),
(7, 2, 'return-request-created-2-admin-2', 'returns', 'New return request', 'Jhamir Burdado submitted a return request for \"Leo Tolstoy\".', '2026-12-14 23:11:10', '2026-12-14 05:56:21', '2026-12-14 23:11:10'),
(8, 2, 'book-condition-Damaged-2-admin-2', 'damaged_book_alerts', 'Damaged book reported', '\"Leo Tolstoy\" was recorded as Damaged for borrower Jhamir Burdado.', '2026-12-14 23:11:10', '2026-12-14 07:04:07', '2026-12-14 23:11:10'),
(9, 1, 'return-confirmed-2', 'returns', 'Return confirmed', 'Your return of \"Leo Tolstoy\" was confirmed.', '2026-12-14 23:11:08', '2026-12-14 07:04:07', '2026-12-14 23:11:08'),
(10, 1, 'fine-paid-1', 'fines', 'Fine payment recorded', 'Your payment of PHP 100.00 was recorded.', '2026-12-14 23:11:08', '2026-12-14 07:47:36', '2026-12-14 23:11:08'),
(11, 2, 'admin-fine-paid-1-admin-2', 'fine_payment_updates', 'Fine payment recorded', 'Payment recorded for fine #1.', '2026-12-14 23:11:10', '2026-12-14 07:47:36', '2026-12-14 23:11:10'),
(12, 2, 'borrowing-request-created-3-admin-2', 'borrowing', 'New borrowing request', 'Jhamir Burdado requested \"Jhamir D\' Great\".', '2026-12-14 23:11:10', '2026-12-14 07:48:20', '2026-12-14 23:11:10'),
(13, 1, 'borrowing-request-approved-3', 'borrowing', 'Borrowing request approved', 'Your request for \"Jhamir D\' Great\" was approved.', '2026-12-14 23:11:08', '2026-12-14 07:48:58', '2026-12-14 23:11:08'),
(14, 1, 'borrowing-released-3', 'borrowing', 'Book ready for pickup', '\"Jhamir D\' Great\" has been released for borrowing.', '2026-12-14 07:50:09', '2026-12-14 07:49:03', '2026-12-14 07:50:09'),
(15, 2, 'return-request-created-3-admin-2', 'returns', 'New return request', 'Jhamir Burdado submitted a return request for \"Jhamir D\' Great\".', '2026-12-14 23:11:10', '2026-12-14 07:50:17', '2026-12-14 23:11:10'),
(16, 1, 'fine-assessed-2', 'fines', 'Fine assessed', 'A fine of PHP 1,500.00 was assessed. Destroyed book: Burn', '2026-12-14 23:11:08', '2026-12-14 07:51:10', '2026-12-14 23:11:08'),
(17, 2, 'book-condition-Destroyed-3-admin-2', 'destroyed_book_alerts', 'Destroyed book reported', '\"Jhamir D\' Great\" was recorded as Destroyed for borrower Jhamir Burdado.', '2026-12-14 23:11:10', '2026-12-14 07:51:10', '2026-12-14 23:11:10'),
(18, 1, 'return-confirmed-3', 'returns', 'Return confirmed', 'Your return of \"Jhamir D\' Great\" was confirmed.', '2026-12-14 23:11:08', '2026-12-14 07:51:10', '2026-12-14 23:11:08'),
(19, 2, 'borrowing-request-created-4-admin-2', 'borrowing', 'New borrowing request', 'Jhamir Burdado requested \"Jhamir D\' Great\".', '2026-12-14 23:29:29', '2026-12-14 23:12:57', '2026-12-14 23:29:29'),
(20, 1, 'borrowing-request-approved-4', 'borrowing', 'Borrowing request approved', 'Your request for \"Jhamir D\' Great\" was approved.', '2026-12-14 23:14:52', '2026-12-14 23:13:13', '2026-12-14 23:14:52'),
(21, 1, 'borrowing-released-4', 'borrowing', 'Book ready for pickup', '\"Jhamir D\' Great\" has been released for borrowing.', '2026-12-14 23:28:40', '2026-12-14 23:13:19', '2026-12-14 23:28:40'),
(22, 2, 'return-request-created-4-admin-2', 'returns', 'New return request', 'Jhamir Burdado submitted a return request for \"Jhamir D\' Great\".', '2026-12-14 23:14:16', '2026-12-14 23:13:36', '2026-12-14 23:14:16'),
(23, 1, 'return-confirmed-4', 'returns', 'Return confirmed', 'Your return of \"Jhamir D\' Great\" was confirmed.', '2026-12-14 23:28:38', '2026-12-14 23:13:52', '2026-12-14 23:28:38'),
(24, 2, 'borrowing-request-created-5-admin-2', 'borrowing', 'New borrowing request', 'Jhamir Burdado requested \"Jhamir D\' Great\".', '2026-12-14 23:29:27', '2026-12-14 23:14:09', '2026-12-14 23:29:27'),
(25, 1, 'borrowing-request-approved-5', 'borrowing', 'Borrowing request approved', 'Your request for \"Jhamir D\' Great\" was approved.', '2026-12-14 23:14:52', '2026-12-14 23:14:46', '2026-12-14 23:14:52'),
(26, 2, 'borrower-registered-5-admin-2', 'new_borrower_registration', 'New borrower registration', 'Retest Account registered as borrower LD-2026-0004.', '2026-12-14 23:29:24', '2026-12-14 23:16:48', '2026-12-14 23:29:24'),
(27, 1, 'borrowing-request-rejected-5', 'borrowing', 'Borrowing request rejected', 'Your borrowing request was rejected. Reason: Banned due to returning more books with damage', '2026-12-14 23:26:47', '2026-12-14 23:25:25', '2026-12-14 23:26:47'),
(28, 2, 'borrowing-request-created-6-admin-2', 'borrowing', 'New borrowing request', 'Jhamir Burdado requested \"Philippine Literature\".', '2026-12-15 00:02:17', '2026-12-14 23:39:12', '2026-12-15 00:02:17'),
(29, 2, 'borrowing-request-created-7-admin-2', 'borrowing', 'New borrowing request', 'Jhamir Burdado requested \"Jhamir D\' Great\".', '2026-12-15 00:02:17', '2026-12-14 23:39:18', '2026-12-15 00:02:17'),
(30, 2, 'borrowing-request-created-8-admin-2', 'borrowing', 'New borrowing request', 'Jhamir Burdado requested \"Introduction to IT\".', '2026-12-14 23:39:45', '2026-12-14 23:39:23', '2026-12-14 23:39:45'),
(31, 1, 'borrowing-request-approved-8', 'borrowing', 'Borrowing request approved', 'Your request for \"Introduction to IT\" was approved.', '2026-12-14 23:42:48', '2026-12-14 23:40:03', '2026-12-14 23:42:48'),
(32, 1, 'borrowing-released-8', 'borrowing', 'Book ready for pickup', '\"Introduction to IT\" has been released for borrowing.', '2026-12-14 23:42:48', '2026-12-14 23:40:48', '2026-12-14 23:42:48'),
(33, 1, 'borrowing-request-approved-7', 'borrowing', 'Borrowing request approved', 'Your request for \"Jhamir D\' Great\" was approved.', '2026-12-14 23:42:48', '2026-12-14 23:40:52', '2026-12-14 23:42:48'),
(34, 1, 'borrowing-released-7', 'borrowing', 'Book ready for pickup', '\"Jhamir D\' Great\" has been released for borrowing.', '2026-12-14 23:42:48', '2026-12-14 23:40:56', '2026-12-14 23:42:48'),
(35, 1, 'borrowing-request-approved-6', 'borrowing', 'Borrowing request approved', 'Your request for \"Philippine Literature\" was approved.', '2026-12-14 23:42:48', '2026-12-14 23:40:58', '2026-12-14 23:42:48'),
(36, 1, 'borrowing-released-6', 'borrowing', 'Book ready for pickup', '\"Philippine Literature\" has been released for borrowing.', '2026-12-14 23:42:48', '2026-12-14 23:42:12', '2026-12-14 23:42:48'),
(37, 1, 'fine-paid-2', 'fines', 'Fine payment recorded', 'Your payment of PHP 1,500.00 was recorded.', '2026-12-15 01:36:40', '2026-12-14 23:47:35', '2026-12-15 01:36:40'),
(38, 2, 'admin-fine-paid-2-admin-2', 'fine_payment_updates', 'Fine payment recorded', 'Payment recorded for fine #2.', '2026-12-15 02:21:51', '2026-12-14 23:47:35', '2026-12-15 02:21:51'),
(39, 2, 'return-request-created-5-admin-2', 'returns', 'New return request', 'Jhamir Burdado submitted a return request for \"Introduction to IT\".', '2026-12-15 02:21:45', '2026-12-14 23:50:05', '2026-12-15 02:21:45'),
(40, 1, 'fine-assessed-3', 'fines', 'Fine assessed', 'A fine of PHP 150.00 was assessed. Damaged book: small damage Fine adjusted from PHP 0.00 to PHP 150.00. Reason: Book damage', '2026-12-15 01:36:42', '2026-12-14 23:50:55', '2026-12-15 01:36:42'),
(41, 2, 'book-condition-Damaged-5-admin-2', 'damaged_book_alerts', 'Damaged book reported', '\"Introduction to IT\" was recorded as Damaged for borrower Jhamir Burdado.', '2026-12-15 02:21:38', '2026-12-14 23:50:55', '2026-12-15 02:21:38'),
(42, 1, 'return-confirmed-5', 'returns', 'Return confirmed', 'Your return of \"Introduction to IT\" was confirmed.', '2026-12-15 01:36:40', '2026-12-14 23:50:55', '2026-12-15 01:36:40'),
(45, 1, 'fine-paid-3', 'fines', 'Fine payment recorded', 'Your payment of PHP 150.00 was recorded.', '2026-12-15 02:03:56', '2026-12-15 01:37:08', '2026-12-15 02:03:56'),
(46, 2, 'admin-fine-paid-3-admin-2', 'fine_payment_updates', 'Fine payment recorded', 'Payment recorded for fine #3.', '2026-12-15 02:22:02', '2026-12-15 01:37:08', '2026-12-15 02:22:02'),
(47, 1, 'password-changed-1-1797299435', 'account_security', 'Password changed', 'Your account password was changed.', '2026-12-15 02:03:51', '2026-12-15 01:50:35', '2026-12-15 02:03:51'),
(48, 2, 'chat-message-2-admins-admin-2', 'chat', 'New borrower message', 'Jhamir Burdado: asdasdasdsa', '2026-12-15 02:21:31', '2026-12-15 02:05:12', '2026-12-15 02:21:31'),
(49, 1, 'chat-message-3-borrower-1', 'chat', 'New message from the library', 'asdsadsadsadsd', '2026-12-15 02:43:25', '2026-12-15 02:05:32', '2026-12-15 02:43:25'),
(50, 1, 'chat-message-4-borrower-1', 'chat', 'New message from the library', 'asd', '2026-12-15 02:42:55', '2026-12-15 02:18:13', '2026-12-15 02:42:55'),
(51, 1, 'chat-message-5-borrower-1', 'chat', 'New message from the library', 'ddasasdasds', '2026-12-15 02:43:25', '2026-12-15 02:43:16', '2026-12-15 02:43:25');

-- --------------------------------------------------------

--
-- Table structure for table `user_settings`
--

CREATE TABLE `user_settings` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `account_preferences` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`account_preferences`)),
  `notification_preferences` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`notification_preferences`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_settings`
--

INSERT INTO `user_settings` (`user_id`, `account_preferences`, `notification_preferences`, `created_at`, `updated_at`) VALUES
(2, '{\"compact_layout\":false,\"language\":\"en\",\"date_format\":\"m\\/d\\/Y\",\"time_format\":\"h:i:s A\",\"appearance\":\"light\"}', '{\"borrowing_request_updates\":true,\"return_request_updates\":true,\"due_date_reminders\":true,\"overdue_book_alerts\":true,\"fine_notifications\":true,\"library_announcements\":true}', '2026-12-14 05:05:39', '2026-12-14 05:09:34');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `backup_logs`
--
ALTER TABLE `backup_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `backup_logs_user_id_foreign` (`user_id`),
  ADD KEY `backup_logs_operation_created_at_index` (`operation`,`created_at`);

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `isbn` (`isbn`),
  ADD UNIQUE KEY `books_book_code_unique` (`book_code`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `borrowings`
--
ALTER TABLE `borrowings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_id` (`request_id`),
  ADD KEY `borrower_id` (`borrower_id`),
  ADD KEY `book_id` (`book_id`);

--
-- Indexes for table `borrowing_requests`
--
ALTER TABLE `borrowing_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `borrower_id` (`borrower_id`),
  ADD KEY `book_id` (`book_id`),
  ADD KEY `reviewed_by` (`reviewed_by`);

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
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `circulation_settings`
--
ALTER TABLE `circulation_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `conversations_borrower_id_fine_id_unique` (`borrower_id`,`fine_id`),
  ADD KEY `conversations_admin_id_foreign` (`admin_id`),
  ADD KEY `conversations_fine_id_foreign` (`fine_id`);

--
-- Indexes for table `conversation_messages`
--
ALTER TABLE `conversation_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `conversation_messages_sender_id_foreign` (`sender_id`),
  ADD KEY `conversation_messages_conversation_id_created_at_index` (`conversation_id`,`created_at`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`);

--
-- Indexes for table `fines`
--
ALTER TABLE `fines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `borrowing_id` (`borrowing_id`),
  ADD KEY `borrower_id` (`borrower_id`);

--
-- Indexes for table `fine_payments`
--
ALTER TABLE `fine_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fine_payments_fine_id_status_index` (`fine_id`,`status`),
  ADD KEY `fine_payments_borrower_id_status_index` (`borrower_id`,`status`),
  ADD KEY `fk_fine_payments_verified_by` (`verified_by`);

--
-- Indexes for table `fine_settings`
--
ALTER TABLE `fine_settings`
  ADD PRIMARY KEY (`id`);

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
-- Indexes for table `library_settings`
--
ALTER TABLE `library_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `report_settings`
--
ALTER TABLE `report_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `return_requests`
--
ALTER TABLE `return_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `borrowing_id` (`borrowing_id`),
  ADD KEY `processed_by` (`processed_by`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `last_activity` (`last_activity`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `borrower_id` (`borrower_id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_borrower_id_unique` (`borrower_id`);

--
-- Indexes for table `user_notifications`
--
ALTER TABLE `user_notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_notifications_event_key_unique` (`event_key`),
  ADD KEY `user_notifications_user_id_read_at_index` (`user_id`,`read_at`);

--
-- Indexes for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=111;

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `backup_logs`
--
ALTER TABLE `backup_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `borrowings`
--
ALTER TABLE `borrowings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `borrowing_requests`
--
ALTER TABLE `borrowing_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `conversation_messages`
--
ALTER TABLE `conversation_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fines`
--
ALTER TABLE `fines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `fine_payments`
--
ALTER TABLE `fine_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `return_requests`
--
ALTER TABLE `return_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_notifications`
--
ALTER TABLE `user_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

-- --------------------------------------------------------

--
-- Structure for view `active_borrowings_list`
--
DROP TABLE IF EXISTS `active_borrowings_list`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `active_borrowings_list`  AS SELECT `br`.`id` AS `id`, concat('BOR-',`br`.`id`) AS `transactionId`, `br`.`borrower_id` AS `userId`, `u`.`borrower_id` AS `borrowerId`, `u`.`name` AS `borrowerName`, `u`.`username` AS `username`, `u`.`phone` AS `contact`, `br`.`book_id` AS `bookId`, `b`.`title` AS `bookTitle`, `br`.`borrowed_date` AS `borrowedDate`, `br`.`due_date` AS `dueDate`, to_days(`br`.`due_date`) - to_days(curdate()) AS `remainingDays`, greatest(to_days(curdate()) - to_days(`br`.`due_date`),0) AS `overdueDays`, CASE WHEN `br`.`due_date` < curdate() THEN 'Overdue' WHEN `br`.`due_date` = curdate() THEN 'Due Today' WHEN `br`.`due_date` <= curdate() + interval 3 day THEN 'Due Soon' ELSE 'Borrowed' END AS `status` FROM ((`borrowings` `br` join `users` `u` on(`br`.`borrower_id` = `u`.`id`)) join `books` `b` on(`br`.`book_id` = `b`.`id`)) WHERE `br`.`returned_date` is null ;

-- --------------------------------------------------------

--
-- Structure for view `active_borrowings_summary`
--
DROP TABLE IF EXISTS `active_borrowings_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `active_borrowings_summary`  AS SELECT count(0) AS `activeBorrowings`, count(case when `active_borrowings_list`.`status` = 'Due Today' then 1 end) AS `dueToday`, count(case when `active_borrowings_list`.`status` = 'Due Soon' then 1 end) AS `dueSoon`, count(case when `active_borrowings_list`.`status` = 'Overdue' then 1 end) AS `overdue` FROM `active_borrowings_list` ;

-- --------------------------------------------------------

--
-- Structure for view `admin_dashboard_summary`
--
DROP TABLE IF EXISTS `admin_dashboard_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `admin_dashboard_summary`  AS SELECT (select coalesce(sum(`books`.`total_copies`),0) from `books`) AS `totalBooks`, (select coalesce(sum(`books`.`available_copies`),0) from `books`) AS `availableBooks`, (select count(0) from `borrowings` where `borrowings`.`returned_date` is null) AS `borrowedBooks`, (select count(0) from `borrowings` where `borrowings`.`returned_date` is null and `borrowings`.`due_date` < curdate()) AS `overdueBooks`, (select count(0) from `users` where `users`.`role` = 'borrower') AS `totalBorrowers`, (select count(0) from `borrowing_requests` where `borrowing_requests`.`status` = 'Pending') AS `pendingBorrowingRequests`, (select count(0) from `return_requests` where `return_requests`.`status` = 'Pending') AS `pendingReturnRequests`, (select coalesce(sum(`fines`.`amount`),0) from `fines` where `fines`.`status` = 'Unpaid') AS `outstandingFines` ;

-- --------------------------------------------------------

--
-- Structure for view `borrower_borrowing_history`
--
DROP TABLE IF EXISTS `borrower_borrowing_history`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `borrower_borrowing_history`  AS SELECT `br`.`id` AS `id`, `br`.`borrower_id` AS `userId`, `u`.`borrower_id` AS `borrowerId`, `u`.`name` AS `borrowerName`, `u`.`username` AS `username`, `b`.`title` AS `bookTitle`, `br`.`borrowed_date` AS `borrowedDate`, `br`.`due_date` AS `dueDate`, `br`.`returned_date` AS `returnedDate`, CASE WHEN `br`.`returned_date` is not null THEN 'Returned' WHEN `br`.`due_date` < curdate() THEN 'Overdue' ELSE 'Borrowed' END AS `status` FROM ((`borrowings` `br` join `users` `u` on(`br`.`borrower_id` = `u`.`id`)) join `books` `b` on(`br`.`book_id` = `b`.`id`)) WHERE `u`.`role` = 'Borrower' ;

-- --------------------------------------------------------

--
-- Structure for view `borrower_fines_details`
--
DROP TABLE IF EXISTS `borrower_fines_details`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `borrower_fines_details`  AS SELECT `f`.`id` AS `id`, `f`.`borrower_id` AS `userId`, `u`.`borrower_id` AS `borrowerId`, `u`.`name` AS `borrowerName`, `u`.`username` AS `username`, `b`.`title` AS `bookTitle`, `f`.`amount` AS `amount`, `f`.`reason` AS `reason`, `f`.`status` AS `status`, `f`.`created_at` AS `createdAt`, `f`.`paid_at` AS `paidAt` FROM (((`fines` `f` join `users` `u` on(`f`.`borrower_id` = `u`.`id`)) join `borrowings` `br` on(`f`.`borrowing_id` = `br`.`id`)) join `books` `b` on(`br`.`book_id` = `b`.`id`)) WHERE `u`.`role` = 'Borrower' ;

-- --------------------------------------------------------

--
-- Structure for view `borrower_management_list`
--
DROP TABLE IF EXISTS `borrower_management_list`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `borrower_management_list`  AS SELECT `u`.`id` AS `id`, `u`.`borrower_id` AS `borrowerId`, `u`.`name` AS `fullName`, `u`.`username` AS `username`, `u`.`phone` AS `contact`, cast(`u`.`created_at` as date) AS `registeredDate`, (select count(0) from `borrowings` `b` where `b`.`borrower_id` = `u`.`id` and `b`.`returned_date` is null) AS `activeBorrowings`, (select count(0) from `borrowings` `b` where `b`.`borrower_id` = `u`.`id` and `b`.`returned_date` is null and `b`.`due_date` < curdate()) AS `overdueBooks`, (select coalesce(sum(`f`.`amount`),0) from `fines` `f` where `f`.`borrower_id` = `u`.`id` and `f`.`status` = 'Unpaid') AS `fines`, `u`.`status` AS `status` FROM `users` AS `u` WHERE `u`.`role` = 'Borrower' ;

-- --------------------------------------------------------

--
-- Structure for view `borrower_management_summary`
--
DROP TABLE IF EXISTS `borrower_management_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `borrower_management_summary`  AS SELECT count(0) AS `totalBorrowers`, count(case when `borrower_management_list`.`status` = 'Active' then 1 end) AS `activeBorrowers`, count(case when `borrower_management_list`.`status` = 'Inactive' then 1 end) AS `inactiveBorrowers`, count(case when `borrower_management_list`.`overdueBooks` > 0 then 1 end) AS `borrowersWithOverdueBooks` FROM `borrower_management_list` ;

-- --------------------------------------------------------

--
-- Structure for view `borrowing_requests_list`
--
DROP TABLE IF EXISTS `borrowing_requests_list`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `borrowing_requests_list`  AS SELECT `br`.`id` AS `id`, concat('REQ-',`br`.`id`) AS `requestId`, `br`.`borrower_id` AS `userId`, `u`.`borrower_id` AS `borrowerId`, `u`.`name` AS `borrowerName`, `u`.`username` AS `username`, `br`.`book_id` AS `bookId`, `b`.`title` AS `bookTitle`, cast(`br`.`request_date` as date) AS `requestDate`, `b`.`available_copies` AS `availableCopies`, (select count(0) from `borrowings` `bo` where `bo`.`borrower_id` = `br`.`borrower_id` and `bo`.`returned_date` is null) AS `activeBorrowings`, (select count(0) from `borrowing_requests` `r` where `r`.`borrower_id` = `br`.`borrower_id` and `r`.`status` = 'Approved') AS `reservedBorrowings`, `cs`.`borrowing_limit` AS `borrowingLimit`, `br`.`status` AS `status`, `br`.`notes` AS `notes`, `br`.`rejection_reason` AS `rejectionReason`, `br`.`released_at` AS `releasedAt` FROM (((`borrowing_requests` `br` join `users` `u` on(`br`.`borrower_id` = `u`.`id`)) join `books` `b` on(`br`.`book_id` = `b`.`id`)) join `circulation_settings` `cs` on(`cs`.`id` = 1)) ;

-- --------------------------------------------------------

--
-- Structure for view `borrowing_requests_summary`
--
DROP TABLE IF EXISTS `borrowing_requests_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `borrowing_requests_summary`  AS SELECT count(0) AS `totalRequests`, count(case when `borrowing_requests`.`status` = 'Pending' then 1 end) AS `pendingRequests`, count(case when `borrowing_requests`.`status` = 'Approved' then 1 end) AS `approvedRequests`, count(case when `borrowing_requests`.`status` = 'Rejected' then 1 end) AS `rejectedRequests`, count(case when `borrowing_requests`.`status` = 'Released' then 1 end) AS `releasedRequests` FROM `borrowing_requests` ;

-- --------------------------------------------------------

--
-- Structure for view `damaged_destroyed_books_list`
--
DROP TABLE IF EXISTS `damaged_destroyed_books_list`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `damaged_destroyed_books_list`  AS SELECT `books`.`id` AS `id`, `books`.`title` AS `title`, `books`.`author` AS `author`, `books`.`total_copies` AS `totalCopies`, `books`.`available_copies` AS `availableCopies`, `books`.`damaged_copies` AS `damagedCopies`, `books`.`destroyed_copies` AS `destroyedCopies`, `books`.`replacement_cost` AS `replacementCost` FROM `books` WHERE `books`.`damaged_copies` > 0 OR `books`.`destroyed_copies` > 0 ;

-- --------------------------------------------------------

--
-- Structure for view `fines_management_list`
--
DROP TABLE IF EXISTS `fines_management_list`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `fines_management_list`  AS SELECT `f`.`id` AS `id`, concat('FINE-',`f`.`id`) AS `fineId`, `f`.`borrower_id` AS `userId`, `f`.`borrowing_id` AS `borrowingId`, `u`.`borrower_id` AS `borrowerId`, `u`.`name` AS `borrowerName`, `u`.`username` AS `username`, `b`.`title` AS `bookTitle`, `f`.`fine_type` AS `fineType`, `f`.`reason` AS `reason`, `f`.`overdue_days` AS `overdueDays`, `f`.`amount` AS `amount`, `f`.`status` AS `status`, `f`.`created_at` AS `assessedDate`, `f`.`paid_at` AS `paidDate`, `f`.`paid_to` AS `paidTo` FROM (((`fines` `f` join `users` `u` on(`f`.`borrower_id` = `u`.`id`)) join `borrowings` `br` on(`f`.`borrowing_id` = `br`.`id`)) join `books` `b` on(`br`.`book_id` = `b`.`id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `fines_management_summary`
--
DROP TABLE IF EXISTS `fines_management_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `fines_management_summary`  AS SELECT coalesce(sum(`fines`.`amount`),0) AS `totalAssessedFines`, coalesce(sum(case when `fines`.`status` = 'Paid' then `fines`.`amount` else 0 end),0) AS `totalPaidFines`, coalesce(sum(case when `fines`.`status` = 'Unpaid' then `fines`.`amount` else 0 end),0) AS `totalUnpaidFines`, coalesce(sum(case when `fines`.`status` = 'Waived' then `fines`.`amount` else 0 end),0) AS `totalWaivedFines` FROM `fines` ;

-- --------------------------------------------------------

--
-- Structure for view `overdue_books_list`
--
DROP TABLE IF EXISTS `overdue_books_list`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `overdue_books_list`  AS SELECT `ab`.`id` AS `id`, `ab`.`transactionId` AS `transactionId`, `ab`.`userId` AS `userId`, `ab`.`borrowerId` AS `borrowerId`, `ab`.`borrowerName` AS `borrowerName`, `ab`.`username` AS `username`, `ab`.`contact` AS `contact`, `ab`.`bookId` AS `bookId`, `ab`.`bookTitle` AS `bookTitle`, `ab`.`borrowedDate` AS `borrowedDate`, `ab`.`dueDate` AS `dueDate`, `ab`.`remainingDays` AS `remainingDays`, `ab`.`overdueDays` AS `overdueDays`, `ab`.`status` AS `status`, `ab`.`overdueDays`* `cs`.`overdue_rate` AS `estimatedFine` FROM (`active_borrowings_list` `ab` join `circulation_settings` `cs` on(`cs`.`id` = 1)) WHERE `ab`.`overdueDays` > 0 ;

-- --------------------------------------------------------

--
-- Structure for view `overdue_books_summary`
--
DROP TABLE IF EXISTS `overdue_books_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `overdue_books_summary`  AS SELECT count(0) AS `totalOverdueBooks`, count(distinct `overdue_books_list`.`userId`) AS `affectedBorrowers`, coalesce(sum(`overdue_books_list`.`estimatedFine`),0) AS `estimatedOverdueFines` FROM `overdue_books_list` ;

-- --------------------------------------------------------

--
-- Structure for view `return_requests_list`
--
DROP TABLE IF EXISTS `return_requests_list`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `return_requests_list`  AS SELECT `rr`.`id` AS `id`, concat('RET-',`rr`.`id`) AS `returnId`, `rr`.`borrowing_id` AS `borrowingId`, `br`.`borrower_id` AS `userId`, `u`.`name` AS `borrowerName`, `u`.`username` AS `username`, `b`.`title` AS `bookTitle`, cast(`rr`.`request_date` as date) AS `requestDate`, `br`.`due_date` AS `dueDate`, greatest(to_days(coalesce(`br`.`returned_date`,curdate())) - to_days(`br`.`due_date`),0) AS `overdueDays`, CASE WHEN `br`.`returned_date` is not null THEN `rr`.`overdue_fee` ELSE greatest(to_days(curdate()) - to_days(`br`.`due_date`),0) * `cs`.`overdue_rate` END AS `estimatedFine`, `rr`.`book_condition` AS `bookCondition`, `rr`.`condition_notes` AS `conditionNotes`, `rr`.`damage_fee` AS `damageFee`, `rr`.`overdue_fee` AS `overdueFee`, `rr`.`status` AS `status`, `rr`.`processed_at` AS `processedAt` FROM ((((`return_requests` `rr` join `borrowings` `br` on(`rr`.`borrowing_id` = `br`.`id`)) join `users` `u` on(`br`.`borrower_id` = `u`.`id`)) join `books` `b` on(`br`.`book_id` = `b`.`id`)) join `circulation_settings` `cs` on(`cs`.`id` = 1)) ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `backup_logs`
--
ALTER TABLE `backup_logs`
  ADD CONSTRAINT `backup_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `books`
--
ALTER TABLE `books`
  ADD CONSTRAINT `books_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `borrowings`
--
ALTER TABLE `borrowings`
  ADD CONSTRAINT `borrowings_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `borrowing_requests` (`id`),
  ADD CONSTRAINT `borrowings_ibfk_2` FOREIGN KEY (`borrower_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `borrowings_ibfk_3` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`);

--
-- Constraints for table `borrowing_requests`
--
ALTER TABLE `borrowing_requests`
  ADD CONSTRAINT `borrowing_requests_ibfk_1` FOREIGN KEY (`borrower_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `borrowing_requests_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`),
  ADD CONSTRAINT `borrowing_requests_ibfk_3` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `conversations_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `conversations_borrower_id_foreign` FOREIGN KEY (`borrower_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `conversations_fine_id_foreign` FOREIGN KEY (`fine_id`) REFERENCES `fines` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `conversation_messages`
--
ALTER TABLE `conversation_messages`
  ADD CONSTRAINT `conversation_messages_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `conversation_messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `fines`
--
ALTER TABLE `fines`
  ADD CONSTRAINT `fines_ibfk_1` FOREIGN KEY (`borrowing_id`) REFERENCES `borrowings` (`id`),
  ADD CONSTRAINT `fines_ibfk_2` FOREIGN KEY (`borrower_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `fine_payments`
--
ALTER TABLE `fine_payments`
  ADD CONSTRAINT `fine_payments_borrower_id_foreign` FOREIGN KEY (`borrower_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fine_payments_fine_id_foreign` FOREIGN KEY (`fine_id`) REFERENCES `fines` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fine_payments_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_fine_payments_borrower` FOREIGN KEY (`borrower_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_fine_payments_fine` FOREIGN KEY (`fine_id`) REFERENCES `fines` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_fine_payments_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `return_requests`
--
ALTER TABLE `return_requests`
  ADD CONSTRAINT `return_requests_ibfk_1` FOREIGN KEY (`borrowing_id`) REFERENCES `borrowings` (`id`),
  ADD CONSTRAINT `return_requests_ibfk_2` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `user_notifications`
--
ALTER TABLE `user_notifications`
  ADD CONSTRAINT `user_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD CONSTRAINT `user_settings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
