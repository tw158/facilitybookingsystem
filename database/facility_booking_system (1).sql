-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 01:48 PM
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
-- Database: `facility_booking_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `facility_id` bigint(20) UNSIGNED NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `purpose` varchar(500) NOT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `unit_number` smallint(5) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `facility_id`, `starts_at`, `ends_at`, `purpose`, `status`, `created_at`, `updated_at`, `unit_number`) VALUES
(1, 3, 1, '2026-12-04 18:51:00', '2026-12-04 20:51:00', 'badminton', 'cancelled', '2026-12-04 02:51:58', '2026-12-04 02:53:28', 1),
(2, 5, 2, '2026-12-14 02:00:00', '2026-12-14 03:00:00', '', 'pending', '2026-12-10 09:42:38', '2026-12-10 09:42:38', 1);

-- --------------------------------------------------------

--
-- Table structure for table `booking_notifications`
--

CREATE TABLE `booking_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `message` varchar(500) NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booking_notifications`
--

INSERT INTO `booking_notifications` (`id`, `user_id`, `booking_id`, `message`, `read_at`, `created_at`, `updated_at`) VALUES
(1, 3, 1, 'Your booking #1 has been approved.', NULL, '2026-12-04 02:52:30', '2026-12-04 02:52:30');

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
('laravel-cache-52885e5edb93e974f70bd23ba7112a8f', 'i:1;', 1796995171),
('laravel-cache-52885e5edb93e974f70bd23ba7112a8f:timer', 'i:1796995171;', 1796995171),
('laravel-cache-booking-history-request:206e8fc2e47b314431da91b129e5383f1ce6c0a0cd27b9fb7603783c780f61e8', 'b:1;', 1796979738),
('laravel-cache-booking-history-request:53d3d2074943d8f8116a8d91424e6bb0c05383b952483c62029abc8d81515e41', 'b:1;', 1796924856),
('laravel-cache-booking-history-request:60aecef347a45f707ced168726e2a79ed946b93b2aa5fbc04c4b7a545ec936bc', 'b:1;', 1796924733),
('laravel-cache-booking-history-request:613b1bcefaa8166bbcbf6560434a538378b789a78dce3926545fd662af79105e', 'b:1;', 1796993324),
('laravel-cache-booking-history-request:774ed8c9e782427db749baa00298b9245f68c7f063d0c59a7b47359ce9c3e0c6', 'b:1;', 1796979678),
('laravel-cache-booking-history-request:94d5a2497523a31174800efb360253af3edd7f262a6919b4a2547cff7a2588a7', 'b:1;', 1796979677),
('laravel-cache-booking-history-request:b2b81e87a30942e0f5fc1823de99759cca28e8812c4f53b050e4f595e4ada2c5', 'b:1;', 1796994806),
('laravel-cache-booking-history-request:c3560ffd5c54f99b88ba9fed2a0dd7b0f01783718623a5a0aba2cda8f6e3a18c', 'b:1;', 1796924738),
('laravel-cache-booking-history-request:c485ac9b41457ae5364f224a4fbf8c08c4e790229a16ace1ebb062d00592c98b', 'b:1;', 1796994914),
('laravel-cache-booking-history-request:c76da8e5826884aa3d88e3982c02a8341eefe9d17171a0a6625678c6ed016d47', 'b:1;', 1796978859),
('laravel-cache-password-reset:email:54f1d8f4c54145cfbe8c5595cbd6a0125836b02da6c78af77fda44922d29d4fe', 'i:1;', 1796993465),
('laravel-cache-password-reset:email:54f1d8f4c54145cfbe8c5595cbd6a0125836b02da6c78af77fda44922d29d4fe:timer', 'i:1796993465;', 1796993465),
('laravel-cache-password-reset:ip:eff8e7ca506627fe15dda5e0e512fcaad70b6d520f37cc76597fdb4f2d83a1a3', 'i:1;', 1796993465),
('laravel-cache-password-reset:ip:eff8e7ca506627fe15dda5e0e512fcaad70b6d520f37cc76597fdb4f2d83a1a3:timer', 'i:1796993465;', 1796993465);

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
-- Table structure for table `facilities`
--

CREATE TABLE `facilities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL,
  `sport_type` varchar(40) DEFAULT NULL,
  `booking_mode` varchar(24) NOT NULL DEFAULT 'exclusive',
  `capacity` smallint(5) UNSIGNED NOT NULL,
  `location` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `archive_reason` varchar(500) DEFAULT NULL,
  `archived_by` bigint(20) UNSIGNED DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `unit_count` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `operating_days` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`operating_days`)),
  `opening_time` time DEFAULT NULL,
  `closing_time` time DEFAULT NULL,
  `slot_minutes` smallint(5) UNSIGNED DEFAULT NULL,
  `amenities` text DEFAULT NULL,
  `booking_rules` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `facilities`
--

INSERT INTO `facilities` (`id`, `name`, `type`, `sport_type`, `booking_mode`, `capacity`, `location`, `description`, `is_active`, `created_at`, `updated_at`, `deleted_at`, `archive_reason`, `archived_by`, `photo_path`, `unit_count`, `operating_days`, `opening_time`, `closing_time`, `slot_minutes`, `amenities`, `booking_rules`) VALUES
(1, 'Sport complex', 'sport', NULL, 'exclusive', 5, 'TARUMT', 'adadad', 1, '2026-12-04 02:49:42', '2026-12-04 02:49:42', NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL),
(2, 'Discussion Room A', 'Discussion room', NULL, 'exclusive', 8, 'Block A Level 2', NULL, 1, '2026-12-08 09:06:47', '2026-12-08 09:06:47', NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL),
(3, 'Seminar Room 1', 'Seminar room', NULL, 'exclusive', 40, 'Block B Level 1', NULL, 1, '2026-12-08 09:06:47', '2026-12-08 09:06:47', NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 'Sports Hall', 'Sports facility', NULL, 'exclusive', 120, 'Sports Complex', NULL, 1, '2026-12-08 09:06:47', '2026-12-08 09:06:47', NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `facility_closures`
--

CREATE TABLE `facility_closures` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `facility_id` bigint(20) UNSIGNED NOT NULL,
  `unit_number` smallint(5) UNSIGNED DEFAULT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime DEFAULT NULL,
  `reason` varchar(500) NOT NULL,
  `closed_by` bigint(20) UNSIGNED NOT NULL,
  `reopened_at` datetime DEFAULT NULL,
  `reopened_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `facility_maintenance_periods`
--

CREATE TABLE `facility_maintenance_periods` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `facility_id` bigint(20) UNSIGNED NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `reason` varchar(500) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(4, '2026_11_28_035130_add_profile_fields_to_users_table', 2),
(5, '2026_12_04_000000_create_bookings_table', 3),
(6, '2026_12_04_000001_create_facilities_and_booking_notifications_tables', 3),
(7, '2026_12_04_000002_add_facility_maintenance_and_archiving', 4),
(8, '2026_12_05_000001_add_facility_archive_audit', 4),
(9, '2026_12_07_000001_add_photo_path_to_facilities', 4),
(10, '2026_12_07_000002_add_reservable_units', 4),
(11, '2026_12_07_000003_add_facility_classification', 4),
(12, '2026_12_07_000004_add_facility_hours', 4),
(13, '2026_12_07_000005_create_facility_closures', 4),
(14, '2026_12_10_000001_add_facility_booking_mode', 5);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_reset_tokens`
--

INSERT INTO `password_reset_tokens` (`email`, `token`, `created_at`) VALUES
('twtessrt@gmail.com', '$2y$12$5wCKe2mrZEdLvrBr2MA6luJsju34jiDH0fegORjXWb4yo0RTe0OK.', '2026-12-11 04:50:05');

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
('7IoHIsrIBwcoD3SgRsUeJ4ce8OCLw2HOd1fwJerh', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoidHRISWdNZERmbDVrdjFEak11ZTJVcTBDYlhlTEk0ZVk3SjBFYnNUbyI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzk6Imh0dHA6Ly9sb2NhbGhvc3QvYXNzL3B1YmxpYy9teS1ib29raW5ncyI7czo1OiJyb3V0ZSI7czoxMzoiYm9va2luZ3MubWluZSI7fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjU7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImZhYjVjOTk5YzVlMWEyNWFkYmQ0ZGVlOTE4MGY3N2NhOTdhNjQzZjQzM2FhNGMzZjhkZDg1ODcxMjU0MDAzMTIiO30=', 1796994734),
('cZO4Cgu93eVhyGFb7uyX5qpnnIotUCAmaPcjNJMq', 5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiWGVxMzhZMGFLZEh3bFY1M0VUZlhaTWlZUnZ0NG85dTlkc0NVY2xXaSI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjM3OiJodHRwOi8vbG9jYWxob3N0L2Fzcy9wdWJsaWMvZGFzaGJvYXJkIjtzOjU6InJvdXRlIjtzOjk6ImRhc2hib2FyZCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjU7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImZhYjVjOTk5YzVlMWEyNWFkYmQ0ZGVlOTE4MGY3N2NhOTdhNjQzZjQzM2FhNGMzZjhkZDg1ODcxMjU0MDAzMTIiO30=', 1796979558),
('IutpDgZaKkxgOqC34AheJByN0kIQjMjBGObIRuIs', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiR1dIWDlOcVVwZjR3enAybHg2NWk3Y2dGblE0Y2Ntbm85dXlueTluMSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MTM0OiJodHRwOi8vbG9jYWxob3N0L2Fzcy9wdWJsaWMvcmVzZXQtcGFzc3dvcmQvNjQ4NDM1NjM5NWFkOWMwYmVhMzFkMjViY2M5YTJkZTliYWQ0YWM1NWFmOGFhMWQxZjIyNzY3ZDdkNjM1MTRiMz9lbWFpbD10d3Rlc3NydCU0MGdtYWlsLmNvbSI7czo1OiJyb3V0ZSI7czoxNDoicGFzc3dvcmQucmVzZXQiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1796993470),
('oNdwe7rEwTZr2rvp8Rew6M2bvUt3Rg3URFgifTKU', 5, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiUTFkaElXYUFLRHUweThHS2l4dDYzU240WVYzMkFxVDUwN0ZoTmNzUSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzM6Imh0dHA6Ly8xMjcuMC4wLjE6ODA5MS9teS1ib29raW5ncyI7czo1OiJyb3V0ZSI7czoxMzoiYm9va2luZ3MubWluZSI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjU7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImZhYjVjOTk5YzVlMWEyNWFkYmQ0ZGVlOTE4MGY3N2NhOTdhNjQzZjQzM2FhNGMzZjhkZDg1ODcxMjU0MDAzMTIiO30=', 1796979498);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `university_id` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'student',
  `status` varchar(255) NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`, `university_id`, `phone`, `role`, `status`) VALUES
(1, 'WONG TONG WEI12', 'tongweiwong64@gmail.com', NULL, '$2y$12$EU2L/IzyN6bG06EBRBoPBOjPJTEhBJe.qZrsTl/b.NW3yFa9xVQ4G', '9eCM7JehKMWlrAnwdqo20okdoVhv8jUAzAFajbOZek5DeZJyjtLQnCwAx3YQ', '2026-12-02 07:44:20', '2026-12-07 16:36:20', '25WMR09875', '0192063975', 'admin', 'active'),
(2, 'LIM ZHAN LI', 'spexialwong@gmail.com', NULL, '$2y$12$rceX7tf.kM1XibDFley4suYthIIzdeT1w1HWH/uG9WdR9gsCoNlwy', 'Xis5EbFrvDp9PhbEHk0BJRubmrXGWjDfqKFFXewooiwDFn4rd0PDfoOtyyBH', '2026-12-02 08:58:46', '2026-12-07 16:51:55', '24SHA5060', '0192073957', 'lecturer', 'active'),
(3, 'NG HEE LEE', 'wongtongwei0@gmail.com', NULL, '$2y$12$.KaUimWnK5ESqaJDpI9g.e3y9ZEWVOLaan3ljM7DbajI.x/09p15K', NULL, '2026-12-04 02:51:19', '2026-12-04 02:51:19', '25WMR0887', '0192084957', 'student', 'active'),
(4, 'System Administrator', 'admin@tarumt.edu.my', NULL, '$2y$12$mk7AUJmV8O2Tb/Sp8Jd/ueH3NSitjt.QwxK9qpxCWrPdW5PqHIBIS', NULL, '2026-12-08 09:06:47', '2026-12-08 09:06:47', 'ADMIN001', '0000000000', 'admin', 'active'),
(5, 'Yang Ji Yuan 12', 'twtessrt@gmail.com', NULL, '$2y$12$wRwtI/O6VTgjxqakI.FD0OmjEXstIldp.FJ0pTFIBaiWKUus1jjem', 'UoUIpTBOTpAHmRK8IbInF78rFmbkX7EdiuTbU5Q6ZYBwEvMmNbr23Hbw6t0D', '2026-12-10 07:36:49', '2026-12-10 07:41:44', '25WMR07999', '+60341450123', 'student', 'active');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bookings_user_id_foreign` (`user_id`),
  ADD KEY `booking_conflict_lookup` (`facility_id`,`status`,`starts_at`,`ends_at`),
  ADD KEY `bookings_facility_id_index` (`facility_id`),
  ADD KEY `bookings_status_index` (`status`);

--
-- Indexes for table `booking_notifications`
--
ALTER TABLE `booking_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_notifications_user_id_foreign` (`user_id`),
  ADD KEY `booking_notifications_booking_id_foreign` (`booking_id`);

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
-- Indexes for table `facilities`
--
ALTER TABLE `facilities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `facilities_name_unique` (`name`),
  ADD KEY `facilities_archived_by_foreign` (`archived_by`);

--
-- Indexes for table `facility_closures`
--
ALTER TABLE `facility_closures`
  ADD PRIMARY KEY (`id`),
  ADD KEY `facility_closures_closed_by_foreign` (`closed_by`),
  ADD KEY `facility_closures_reopened_by_foreign` (`reopened_by`),
  ADD KEY `facility_closure_lookup` (`facility_id`,`unit_number`,`starts_at`,`ends_at`);

--
-- Indexes for table `facility_maintenance_periods`
--
ALTER TABLE `facility_maintenance_periods`
  ADD PRIMARY KEY (`id`),
  ADD KEY `facility_maintenance_overlap` (`facility_id`,`starts_at`,`ends_at`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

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
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_university_id_unique` (`university_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `booking_notifications`
--
ALTER TABLE `booking_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `facilities`
--
ALTER TABLE `facilities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `facility_closures`
--
ALTER TABLE `facility_closures`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `facility_maintenance_periods`
--
ALTER TABLE `facility_maintenance_periods`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `booking_notifications`
--
ALTER TABLE `booking_notifications`
  ADD CONSTRAINT `booking_notifications_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `facilities`
--
ALTER TABLE `facilities`
  ADD CONSTRAINT `facilities_archived_by_foreign` FOREIGN KEY (`archived_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `facility_closures`
--
ALTER TABLE `facility_closures`
  ADD CONSTRAINT `facility_closures_closed_by_foreign` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `facility_closures_facility_id_foreign` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`),
  ADD CONSTRAINT `facility_closures_reopened_by_foreign` FOREIGN KEY (`reopened_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `facility_maintenance_periods`
--
ALTER TABLE `facility_maintenance_periods`
  ADD CONSTRAINT `facility_maintenance_periods_facility_id_foreign` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
