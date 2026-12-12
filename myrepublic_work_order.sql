-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 01:43 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `myrepublic_work_order`
--

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `customer_code` varchar(40) NOT NULL,
  `service_number` varchar(80) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` text NOT NULL,
  `city` varchar(100) DEFAULT NULL,
  `region` varchar(100) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `customer_code`, `service_number`, `name`, `email`, `phone`, `address`, `city`, `region`, `status`, `notes`, `created_at`, `updated_at`, `deleted_at`) VALUES
(4, 'CUS-000004', '1100001', 'Jodi Setiawan', 'jodi.setiawan@gmail.com', '085174311189', 'Serpong', 'Serpong', 'Banten', 'active', NULL, '2026-12-11 11:25:57', '2026-12-11 12:18:54', NULL);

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
(1, '0001_01_01_000001_create_cache_table', 1),
(2, '0001_01_01_000002_create_jobs_table', 1),
(3, '2026_12_02_115900_create_roles_table', 1),
(4, '2026_12_02_120000_create_users_table', 1),
(5, '2026_12_02_120100_create_customers_table', 1),
(6, '2026_12_02_120200_create_technicians_table', 1),
(7, '2026_12_02_120300_create_work_orders_table', 1),
(8, '2026_12_02_120400_create_work_order_assignments_table', 1),
(9, '2026_12_02_120500_create_work_order_reports_table', 1),
(10, '2026_12_02_120600_create_work_order_attachments_table', 1),
(11, '2026_12_02_120700_create_work_order_histories_table', 1),
(12, '2026_12_02_120800_create_notifications_table', 1),
(13, '2026_12_02_121000_create_service_types_table', 1),
(14, '2026_12_02_121100_add_service_number_to_customers_table', 1),
(15, '2026_12_02_121200_create_whatsapp_complaints_table', 1),
(16, '2026_12_02_122000_repair_whatsapp_complaints_table', 1);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) UNSIGNED NOT NULL,
  `work_order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `type`, `notifiable_type`, `notifiable_id`, `work_order_id`, `data`, `read_at`, `created_at`, `updated_at`) VALUES
('1b8d30ce-fbcd-42b1-990c-f36fbadc96ce', 'App\\Notifications\\WorkOrderUpdateNotification', 'App\\Models\\User', 19, NULL, '{\"title\":\"Penugasan Work Order diperbarui\",\"message\":\"Anda ditugaskan ke WO-261211-5SOWHC \\u2014 Komplain: Gangguan Layanan.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/my-tasks\",\"work_order_id\":4}', NULL, '2026-12-11 11:43:33', '2026-12-11 11:43:33'),
('1fbffada-251e-49c5-bfa5-b7fcc1ce54ff', 'App\\Notifications\\WorkOrderUpdateNotification', 'App\\Models\\User', 19, NULL, '{\"title\":\"Penugasan Work Order diperbarui\",\"message\":\"Anda ditugaskan ke WO-261211-X0Z3X0 \\u2014 Komplain: Gangguan Layanan.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/my-tasks\",\"work_order_id\":5}', NULL, '2026-12-11 12:00:21', '2026-12-11 12:00:21'),
('2245df90-944c-457d-8fe5-db287400d87d', 'App\\Notifications\\WorkOrderUpdateNotification', 'App\\Models\\User', 18, NULL, '{\"title\":\"Laporan teknisi menunggu verifikasi\",\"message\":\"Work Order WO-261211-H3EBV2 menunggu pemeriksaan Anda.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/supervisor\\/reviews\",\"work_order_id\":6}', NULL, '2026-12-11 12:07:37', '2026-12-11 12:07:37'),
('2a417512-9f42-44ca-9685-850015ae308a', 'App\\Notifications\\WorkOrderUpdateNotification', 'App\\Models\\User', 18, NULL, '{\"title\":\"Laporan teknisi menunggu verifikasi\",\"message\":\"Work Order WO-261211-EIHASO menunggu pemeriksaan Anda.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/supervisor\\/reviews\",\"work_order_id\":7}', NULL, '2026-12-11 12:11:31', '2026-12-11 12:11:31'),
('361f96b9-f788-488c-80e0-41a7ef7fde29', 'App\\Notifications\\WorkOrderUpdateNotification', 'App\\Models\\User', 18, NULL, '{\"title\":\"Laporan teknisi menunggu verifikasi\",\"message\":\"Work Order WO-261211-5SOWHC menunggu pemeriksaan Anda.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/supervisor\\/reviews\",\"work_order_id\":4}', NULL, '2026-12-11 11:48:49', '2026-12-11 11:48:49'),
('629b117e-5e77-4e4f-8f2e-d6c391894933', 'App\\Notifications\\WorkOrderUpdateNotification', 'App\\Models\\User', 19, NULL, '{\"title\":\"Penugasan Work Order diperbarui\",\"message\":\"Anda ditugaskan ke WO-261211-EIHASO \\u2014 Komplain: Gangguan Layanan.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/my-tasks\",\"work_order_id\":7}', NULL, '2026-12-11 12:10:44', '2026-12-11 12:10:44'),
('7e26a2b7-3492-4432-93f3-150fde78cdb2', 'App\\Notifications\\WorkOrderUpdateNotification', 'App\\Models\\User', 19, NULL, '{\"title\":\"Penugasan Work Order diperbarui\",\"message\":\"Anda ditugaskan ke WO-261211-H3EBV2 \\u2014 Komplain: Gangguan Layanan.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/my-tasks\",\"work_order_id\":6}', NULL, '2026-12-11 12:06:45', '2026-12-11 12:06:45'),
('7e9e74f1-0db9-4ff6-9ace-6348423865ef', 'App\\Notifications\\WorkOrderUpdateNotification', 'App\\Models\\User', 19, NULL, '{\"title\":\"Laporan disetujui\",\"message\":\"Laporan Work Order WO-261211-X0Z3X0 disetujui Supervisor.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/my-tasks\",\"work_order_id\":5}', NULL, '2026-12-11 12:01:56', '2026-12-11 12:01:56'),
('81463063-e406-4e95-b00b-87ef51b5b00f', 'App\\Notifications\\WorkOrderUpdateNotification', 'App\\Models\\User', 18, NULL, '{\"title\":\"Laporan teknisi menunggu verifikasi\",\"message\":\"Work Order WO-261211-X0Z3X0 menunggu pemeriksaan Anda.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/supervisor\\/reviews\",\"work_order_id\":5}', NULL, '2026-12-11 12:01:07', '2026-12-11 12:01:07'),
('9e496696-02c5-49a1-8138-299adc960e6a', 'App\\Notifications\\WorkOrderUpdateNotification', 'App\\Models\\User', 19, NULL, '{\"title\":\"Laporan disetujui\",\"message\":\"Laporan Work Order WO-261211-EIHASO disetujui Supervisor.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/my-tasks\",\"work_order_id\":7}', NULL, '2026-12-11 12:11:56', '2026-12-11 12:11:56'),
('c83872bc-c9ae-4f8f-ab6d-37c5f5490795', 'App\\Notifications\\WorkOrderUpdateNotification', 'App\\Models\\User', 19, NULL, '{\"title\":\"Laporan disetujui\",\"message\":\"Laporan Work Order WO-261211-5SOWHC disetujui Supervisor.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/my-tasks\",\"work_order_id\":4}', NULL, '2026-12-11 11:49:25', '2026-12-11 11:49:25'),
('ca52b7a3-890b-4446-98db-519dba355410', 'App\\Notifications\\WorkOrderUpdateNotification', 'App\\Models\\User', 19, NULL, '{\"title\":\"Laporan disetujui\",\"message\":\"Laporan Work Order WO-261211-H3EBV2 disetujui Supervisor.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/my-tasks\",\"work_order_id\":6}', NULL, '2026-12-11 12:07:56', '2026-12-11 12:07:56');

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
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(60) NOT NULL,
  `label` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `label`, `description`, `created_at`, `updated_at`) VALUES
(25, 'administrator', 'Administrator', 'Mengelola pengguna dan data sistem.', '2026-12-11 11:23:27', '2026-12-11 11:23:27'),
(26, 'dispatcher', 'Dispatcher', 'Mengatur Work Order, pelanggan, jadwal, dan penugasan teknisi.', '2026-12-11 11:23:27', '2026-12-11 11:23:27'),
(27, 'technician', 'Teknisi', 'Menjalankan tugas dan membuat laporan pekerjaan.', '2026-12-11 11:23:27', '2026-12-11 11:23:27'),
(28, 'supervisor', 'Supervisor', 'Memantau dan memverifikasi pekerjaan.', '2026-12-11 11:23:27', '2026-12-11 11:23:27');

-- --------------------------------------------------------

--
-- Table structure for table `service_types`
--

CREATE TABLE `service_types` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_types`
--

INSERT INTO `service_types` (`id`, `name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Instalasi Internet', NULL, 1, '2026-12-11 10:52:50', '2026-12-11 10:52:50'),
(2, 'Perbaikan Jaringan', NULL, 1, '2026-12-11 10:52:50', '2026-12-11 10:52:50'),
(3, 'Gangguan Layanan', NULL, 1, '2026-12-11 10:52:50', '2026-12-11 10:52:50'),
(4, 'Pemindahan ONT', NULL, 1, '2026-12-11 10:52:50', '2026-12-11 10:52:50'),
(5, 'Aktivasi Layanan', NULL, 1, '2026-12-11 10:52:50', '2026-12-11 10:52:50'),
(6, 'Perbaikan Kabel Drop', NULL, 1, '2026-12-11 10:52:50', '2026-12-11 10:52:50'),
(7, 'Optimasi Sinyal', NULL, 1, '2026-12-11 10:52:50', '2026-12-11 10:52:50');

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

-- --------------------------------------------------------

--
-- Table structure for table `technicians`
--

CREATE TABLE `technicians` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `employee_code` varchar(40) NOT NULL,
  `service_area` varchar(120) DEFAULT NULL,
  `availability` varchar(30) NOT NULL DEFAULT 'available',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `technicians`
--

INSERT INTO `technicians` (`id`, `user_id`, `employee_code`, `service_area`, `availability`, `notes`, `created_at`, `updated_at`) VALUES
(6, 19, 'TKN-00006', 'Jakarta', 'available', NULL, '2026-12-11 11:23:28', '2026-12-11 11:23:28');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role_id`, `name`, `email`, `phone`, `email_verified_at`, `password`, `is_active`, `remember_token`, `created_at`, `updated_at`) VALUES
(16, 25, 'Administrator MyRepublic', 'admin@myrepublic.local', NULL, NULL, '$2y$12$v1M.ZkZx64HQguDTQ/PjwO9E00FQftdNFW4Y2Rsg.clEwCF.mvKh6', 1, NULL, '2026-12-11 11:23:28', '2026-12-11 11:23:28'),
(17, 26, 'Dispatcher MyRepublic', 'dispatcher@myrepublic.local', NULL, NULL, '$2y$12$6ABxqm2cZ6SCs2u9jyzdSO1GnPtOVCnxLYhI7eRmVXDgapZLqBx0K', 1, NULL, '2026-12-11 11:23:28', '2026-12-11 11:23:28'),
(18, 28, 'Supervisor MyRepublic', 'supervisor@myrepublic.local', NULL, NULL, '$2y$12$ZiEvxCRMPJ9gZ6KYMLORNuF4oP7xhZTqG1KlZ.8UZuBit/JmS/GW2', 1, NULL, '2026-12-11 11:23:28', '2026-12-11 11:23:28'),
(19, 27, 'UCUP', 'teknisi@myrepublic.local', '081380278631', NULL, '$2y$12$62TElU83wtFQh/9j5MchQej6e3/IBrnq.XKPH6f0WhI1u1JmWcXoC', 1, NULL, '2026-12-11 11:23:28', '2026-12-11 12:24:52');

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_complaints`
--

CREATE TABLE `whatsapp_complaints` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `external_reference` varchar(100) NOT NULL,
  `sender_phone` varchar(30) NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `work_order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`payload`)),
  `photo_path` varchar(255) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'received',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `whatsapp_complaints`
--

INSERT INTO `whatsapp_complaints` (`id`, `external_reference`, `sender_phone`, `customer_id`, `work_order_id`, `payload`, `photo_path`, `status`, `created_at`, `updated_at`) VALUES
(1, '59ff58c5-c45a-4ddd-a443-4412788144d1', '103740992450583', 4, 4, '{\"external_reference\":\"59ff58c5-c45a-4ddd-a443-4412788144d1\",\"sender_phone\":\"103740992450583\",\"customer_name\":\"Jodi Setiawan\",\"service_number\":\"1100001\",\"service_address\":\"Serpong, Banten\",\"issue_type\":\"Gangguan Layanan\",\"description\":\"Lampu modem merah dan tidak ada koneksi\",\"photo_mime\":null}', NULL, 'created', '2026-12-11 11:40:59', '2026-12-11 11:40:59'),
(2, '4a5e6e1d-580a-4f0b-86cf-cc562b94a878', '103740992450583', 4, 5, '{\"external_reference\":\"4a5e6e1d-580a-4f0b-86cf-cc562b94a878\",\"sender_phone\":\"103740992450583\",\"customer_name\":\"Jodi Setiawan\",\"service_number\":\"1100001\",\"service_address\":\"Serpong, Banten\",\"issue_type\":\"Gangguan Layanan\",\"description\":\"Internet tiba tiba loss, lampudi modem merah\",\"photo_mime\":null}', NULL, 'created', '2026-12-11 11:59:46', '2026-12-11 11:59:46'),
(3, '39ded374-dad8-48c5-86ed-f1f8cebaa717', '103740992450583', 4, 6, '{\"external_reference\":\"39ded374-dad8-48c5-86ed-f1f8cebaa717\",\"sender_phone\":\"103740992450583\",\"customer_name\":\"Jodi Setiawan\",\"service_number\":\"1100001\",\"service_address\":\"Serpong, Banten\",\"issue_type\":\"Gangguan Layanan\",\"description\":\"Internet modem lampu merah\",\"photo_mime\":null}', NULL, 'created', '2026-12-11 12:06:34', '2026-12-11 12:06:34'),
(4, '3e9600fd-98ba-447f-922f-782a31383a08', '103740992450583', 4, 7, '{\"external_reference\":\"3e9600fd-98ba-447f-922f-782a31383a08\",\"sender_phone\":\"103740992450583\",\"customer_name\":\"Jodi Setiawan\",\"service_number\":\"1100001\",\"service_address\":\"Serpong, Banten\",\"issue_type\":\"Gangguan Layanan\",\"description\":\"Mati internet\",\"photo_mime\":null}', NULL, 'created', '2026-12-11 12:10:13', '2026-12-11 12:10:13'),
(5, 'ab5271a5-66db-4147-b200-1d5bfc251ace', '155164736499722', 4, 8, '{\"external_reference\":\"ab5271a5-66db-4147-b200-1d5bfc251ace\",\"sender_phone\":\"155164736499722\",\"customer_name\":\"Jodi Setiawan\",\"service_number\":\"1100001\",\"service_address\":\"Serpong, Banten\",\"issue_type\":\"Perbaikan Kabel Drop\",\"description\":\"Kabel pada tiang putus\",\"photo_mime\":\"image\\/jpeg\"}', 'whatsapp-complaints/8/c174ef0a-1a51-4f43-9fcc-df272375713c.jpg', 'created', '2026-12-11 12:23:00', '2026-12-11 12:23:00');

-- --------------------------------------------------------

--
-- Table structure for table `work_orders`
--

CREATE TABLE `work_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `wo_number` varchar(40) NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `work_type` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `service_address` text NOT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'normal',
  `status` varchar(30) NOT NULL DEFAULT 'pending_assignment',
  `scheduled_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `work_orders`
--

INSERT INTO `work_orders` (`id`, `wo_number`, `customer_id`, `created_by`, `title`, `work_type`, `description`, `service_address`, `priority`, `status`, `scheduled_at`, `completed_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(4, 'WO-261211-5SOWHC', 4, 17, 'Komplain: Gangguan Layanan', 'Gangguan Layanan', 'Lampu modem merah dan tidak ada koneksi', 'Serpong, Banten', 'normal', 'completed', '2026-12-11 13:00:00', '2026-12-11 11:49:25', '2026-12-11 11:40:59', '2026-12-11 11:49:25', NULL),
(5, 'WO-261211-X0Z3X0', 4, 17, 'Komplain: Gangguan Layanan', 'Gangguan Layanan', 'Internet tiba tiba loss, lampudi modem merah', 'Serpong, Banten', 'normal', 'completed', '2026-12-11 13:00:00', '2026-12-11 12:01:56', '2026-12-11 11:59:46', '2026-12-11 12:01:56', NULL),
(6, 'WO-261211-H3EBV2', 4, 17, 'Komplain: Gangguan Layanan', 'Gangguan Layanan', 'Internet modem lampu merah', 'Serpong, Banten', 'normal', 'completed', '2026-12-11 13:06:00', '2026-12-11 12:07:56', '2026-12-11 12:06:34', '2026-12-11 12:07:56', NULL),
(7, 'WO-261211-EIHASO', 4, 17, 'Komplain: Gangguan Layanan', 'Gangguan Layanan', 'Mati internet', 'Serpong, Banten', 'normal', 'completed', '2026-12-11 14:00:00', '2026-12-11 12:11:55', '2026-12-11 12:10:13', '2026-12-11 12:11:55', NULL),
(8, 'WO-261211-78XATE', 4, 17, 'Komplain: Perbaikan Kabel Drop', 'Perbaikan Kabel Drop', 'Kabel pada tiang putus', 'Serpong, Banten', 'normal', 'pending_assignment', NULL, NULL, '2026-12-11 12:23:00', '2026-12-11 12:23:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `work_order_assignments`
--

CREATE TABLE `work_order_assignments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `work_order_id` bigint(20) UNSIGNED NOT NULL,
  `technician_id` bigint(20) UNSIGNED NOT NULL,
  `assigned_by` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'assigned',
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `accepted_at` timestamp NULL DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `finished_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `work_order_assignments`
--

INSERT INTO `work_order_assignments` (`id`, `work_order_id`, `technician_id`, `assigned_by`, `status`, `assigned_at`, `accepted_at`, `started_at`, `finished_at`, `created_at`, `updated_at`) VALUES
(4, 4, 6, 16, 'completed', '2026-12-11 11:43:33', '2026-12-11 11:44:16', '2026-12-11 11:44:22', '2026-12-11 11:48:49', '2026-12-11 11:43:33', '2026-12-11 11:48:49'),
(5, 5, 6, 17, 'completed', '2026-12-11 12:00:21', '2026-12-11 12:00:40', '2026-12-11 12:00:47', '2026-12-11 12:01:06', '2026-12-11 12:00:21', '2026-12-11 12:01:06'),
(6, 6, 6, 16, 'completed', '2026-12-11 12:06:45', '2026-12-11 12:07:15', '2026-12-11 12:07:21', '2026-12-11 12:07:37', '2026-12-11 12:06:45', '2026-12-11 12:07:37'),
(7, 7, 6, 16, 'completed', '2026-12-11 12:10:44', '2026-12-11 12:11:17', '2026-12-11 12:11:22', '2026-12-11 12:11:30', '2026-12-11 12:10:44', '2026-12-11 12:11:30');

-- --------------------------------------------------------

--
-- Table structure for table `work_order_attachments`
--

CREATE TABLE `work_order_attachments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `work_order_id` bigint(20) UNSIGNED NOT NULL,
  `uploaded_by` bigint(20) UNSIGNED NOT NULL,
  `report_id` bigint(20) UNSIGNED DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime_type` varchar(120) DEFAULT NULL,
  `file_size` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `work_order_attachments`
--

INSERT INTO `work_order_attachments` (`id`, `work_order_id`, `uploaded_by`, `report_id`, `file_path`, `original_name`, `mime_type`, `file_size`, `created_at`, `updated_at`) VALUES
(2, 4, 19, 3, 'work-order-reports/3/mhYcrYtqN0xKjim8qAAEbI2ubP1MGhKvvXbxzEop.png', 'Poster ServiceFlow (ID EN).png', 'image/png', 1228892, '2026-12-11 11:48:49', '2026-12-11 11:48:49'),
(3, 5, 19, 4, 'work-order-reports/4/6jmmH7VwzaEHjV3XBHUzgDdAMMETGxHVe5aZLlN2.png', 'Poster ServiceFlow (ID EN).png', 'image/png', 1228892, '2026-12-11 12:01:06', '2026-12-11 12:01:06'),
(4, 6, 19, 5, 'work-order-reports/5/zJHAIHPLOWjLPe6ZlAq5HiNCpqACFRwPzR8v7nWM.png', 'Poster ServiceFlow (ID EN).png', 'image/png', 1228892, '2026-12-11 12:07:37', '2026-12-11 12:07:37'),
(5, 8, 17, NULL, 'whatsapp-complaints/8/c174ef0a-1a51-4f43-9fcc-df272375713c.jpg', 'foto-komplain.jpg', 'image/jpeg', 191566, '2026-12-11 12:23:00', '2026-12-11 12:23:00');

-- --------------------------------------------------------

--
-- Table structure for table `work_order_histories`
--

CREATE TABLE `work_order_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `work_order_id` bigint(20) UNSIGNED NOT NULL,
  `changed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `from_status` varchar(30) DEFAULT NULL,
  `to_status` varchar(30) NOT NULL,
  `notes` text DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `work_order_histories`
--

INSERT INTO `work_order_histories` (`id`, `work_order_id`, `changed_by`, `from_status`, `to_status`, `notes`, `changed_at`, `created_at`, `updated_at`) VALUES
(8, 4, 17, NULL, 'pending_assignment', 'Work Order dibuat dari komplain WhatsApp oleh bot lokal.', '2026-12-11 11:40:59', '2026-12-11 11:40:59', '2026-12-11 11:40:59'),
(9, 4, 16, 'pending_assignment', 'assigned', 'Teknisi Work Order diperbarui.', '2026-12-11 11:43:33', '2026-12-11 11:43:33', '2026-12-11 11:43:33'),
(10, 4, 19, 'assigned', 'assigned', 'Teknisi menerima penugasan.', '2026-12-11 11:44:16', '2026-12-11 11:44:16', '2026-12-11 11:44:16'),
(11, 4, 19, 'assigned', 'in_progress', 'Teknisi mulai mengerjakan Work Order.', '2026-12-11 11:44:22', '2026-12-11 11:44:22', '2026-12-11 11:44:22'),
(12, 4, 19, 'in_progress', 'pending_verification', 'Teknisi mengirim laporan pekerjaan untuk diverifikasi supervisor.', '2026-12-11 11:48:49', '2026-12-11 11:48:49', '2026-12-11 11:48:49'),
(13, 4, 18, 'pending_verification', 'completed', 'Laporan teknisi disetujui Supervisor.', '2026-12-11 11:49:25', '2026-12-11 11:49:25', '2026-12-11 11:49:25'),
(14, 5, 17, NULL, 'pending_assignment', 'Work Order dibuat dari komplain WhatsApp oleh bot lokal.', '2026-12-11 11:59:46', '2026-12-11 11:59:46', '2026-12-11 11:59:46'),
(15, 5, 17, 'pending_assignment', 'assigned', 'Teknisi Work Order diperbarui.', '2026-12-11 12:00:21', '2026-12-11 12:00:21', '2026-12-11 12:00:21'),
(16, 5, 19, 'assigned', 'assigned', 'Teknisi menerima penugasan.', '2026-12-11 12:00:40', '2026-12-11 12:00:40', '2026-12-11 12:00:40'),
(17, 5, 19, 'assigned', 'in_progress', 'Teknisi mulai mengerjakan Work Order.', '2026-12-11 12:00:47', '2026-12-11 12:00:47', '2026-12-11 12:00:47'),
(18, 5, 19, 'in_progress', 'pending_verification', 'Teknisi mengirim laporan pekerjaan untuk diverifikasi supervisor.', '2026-12-11 12:01:07', '2026-12-11 12:01:07', '2026-12-11 12:01:07'),
(19, 5, 18, 'pending_verification', 'completed', 'Laporan teknisi disetujui Supervisor.', '2026-12-11 12:01:56', '2026-12-11 12:01:56', '2026-12-11 12:01:56'),
(20, 6, 17, NULL, 'pending_assignment', 'Work Order dibuat dari komplain WhatsApp oleh bot lokal.', '2026-12-11 12:06:34', '2026-12-11 12:06:34', '2026-12-11 12:06:34'),
(21, 6, 16, 'pending_assignment', 'assigned', 'Teknisi Work Order diperbarui.', '2026-12-11 12:06:45', '2026-12-11 12:06:45', '2026-12-11 12:06:45'),
(22, 6, 19, 'assigned', 'assigned', 'Teknisi menerima penugasan.', '2026-12-11 12:07:15', '2026-12-11 12:07:15', '2026-12-11 12:07:15'),
(23, 6, 19, 'assigned', 'in_progress', 'Teknisi mulai mengerjakan Work Order.', '2026-12-11 12:07:21', '2026-12-11 12:07:21', '2026-12-11 12:07:21'),
(24, 6, 19, 'in_progress', 'pending_verification', 'Teknisi mengirim laporan pekerjaan untuk diverifikasi supervisor.', '2026-12-11 12:07:37', '2026-12-11 12:07:37', '2026-12-11 12:07:37'),
(25, 6, 18, 'pending_verification', 'completed', 'Laporan teknisi disetujui Supervisor.', '2026-12-11 12:07:56', '2026-12-11 12:07:56', '2026-12-11 12:07:56'),
(26, 7, 17, NULL, 'pending_assignment', 'Work Order dibuat dari komplain WhatsApp oleh bot lokal.', '2026-12-11 12:10:13', '2026-12-11 12:10:13', '2026-12-11 12:10:13'),
(27, 7, 16, 'pending_assignment', 'assigned', 'Teknisi Work Order diperbarui.', '2026-12-11 12:10:44', '2026-12-11 12:10:44', '2026-12-11 12:10:44'),
(28, 7, 19, 'assigned', 'assigned', 'Teknisi menerima penugasan.', '2026-12-11 12:11:17', '2026-12-11 12:11:17', '2026-12-11 12:11:17'),
(29, 7, 19, 'assigned', 'in_progress', 'Teknisi mulai mengerjakan Work Order.', '2026-12-11 12:11:22', '2026-12-11 12:11:22', '2026-12-11 12:11:22'),
(30, 7, 19, 'in_progress', 'pending_verification', 'Teknisi mengirim laporan pekerjaan untuk diverifikasi supervisor.', '2026-12-11 12:11:30', '2026-12-11 12:11:30', '2026-12-11 12:11:30'),
(31, 7, 18, 'pending_verification', 'completed', 'Laporan teknisi disetujui Supervisor.', '2026-12-11 12:11:55', '2026-12-11 12:11:55', '2026-12-11 12:11:55'),
(32, 8, 17, NULL, 'pending_assignment', 'Work Order dibuat dari komplain WhatsApp oleh bot lokal.', '2026-12-11 12:23:00', '2026-12-11 12:23:00', '2026-12-11 12:23:00');

-- --------------------------------------------------------

--
-- Table structure for table `work_order_reports`
--

CREATE TABLE `work_order_reports` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `work_order_id` bigint(20) UNSIGNED NOT NULL,
  `technician_id` bigint(20) UNSIGNED NOT NULL,
  `work_summary` text NOT NULL,
  `resolution` text DEFAULT NULL,
  `follow_up` text DEFAULT NULL,
  `duration_minutes` smallint(5) UNSIGNED DEFAULT NULL,
  `verification_status` varchar(30) NOT NULL DEFAULT 'pending',
  `verified_by` bigint(20) UNSIGNED DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `work_order_reports`
--

INSERT INTO `work_order_reports` (`id`, `work_order_id`, `technician_id`, `work_summary`, `resolution`, `follow_up`, `duration_minutes`, `verification_status`, `verified_by`, `verified_at`, `created_at`, `updated_at`) VALUES
(3, 4, 6, 'Sudah bantu restart', 'berhasil jalan kembali internet', 'pantau', 60, 'approved', 18, '2026-12-11 11:49:25', '2026-12-11 11:48:49', '2026-12-11 11:49:25'),
(4, 5, 6, 'Restart', 'Restart', 'Restart', NULL, 'approved', 18, '2026-12-11 12:01:56', '2026-12-11 12:01:06', '2026-12-11 12:01:56'),
(5, 6, 6, 'Done', 'Done', 'done', NULL, 'approved', 18, '2026-12-11 12:07:56', '2026-12-11 12:07:37', '2026-12-11 12:07:56'),
(6, 7, 6, 'done', 'done', 'done', NULL, 'approved', 18, '2026-12-11 12:11:55', '2026-12-11 12:11:30', '2026-12-11 12:11:55');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `customers_customer_code_unique` (`customer_code`),
  ADD UNIQUE KEY `customers_service_number_unique` (`service_number`);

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
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`),
  ADD KEY `notifications_work_order_id_foreign` (`work_order_id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roles_name_unique` (`name`);

--
-- Indexes for table `service_types`
--
ALTER TABLE `service_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `service_types_name_unique` (`name`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `technicians`
--
ALTER TABLE `technicians`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `technicians_user_id_unique` (`user_id`),
  ADD UNIQUE KEY `technicians_employee_code_unique` (`employee_code`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `users_role_id_foreign` (`role_id`);

--
-- Indexes for table `whatsapp_complaints`
--
ALTER TABLE `whatsapp_complaints`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `whatsapp_complaints_external_reference_unique` (`external_reference`),
  ADD KEY `whatsapp_complaints_customer_id_foreign` (`customer_id`),
  ADD KEY `whatsapp_complaints_work_order_id_foreign` (`work_order_id`),
  ADD KEY `whatsapp_complaints_sender_phone_index` (`sender_phone`),
  ADD KEY `whatsapp_complaints_status_index` (`status`);

--
-- Indexes for table `work_orders`
--
ALTER TABLE `work_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `work_orders_wo_number_unique` (`wo_number`),
  ADD KEY `work_orders_customer_id_foreign` (`customer_id`),
  ADD KEY `work_orders_created_by_foreign` (`created_by`),
  ADD KEY `work_orders_status_index` (`status`),
  ADD KEY `work_orders_scheduled_at_index` (`scheduled_at`);

--
-- Indexes for table `work_order_assignments`
--
ALTER TABLE `work_order_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `work_order_assignments_technician_id_foreign` (`technician_id`),
  ADD KEY `work_order_assignments_assigned_by_foreign` (`assigned_by`),
  ADD KEY `work_order_assignments_work_order_id_technician_id_index` (`work_order_id`,`technician_id`);

--
-- Indexes for table `work_order_attachments`
--
ALTER TABLE `work_order_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `work_order_attachments_work_order_id_foreign` (`work_order_id`),
  ADD KEY `work_order_attachments_uploaded_by_foreign` (`uploaded_by`),
  ADD KEY `work_order_attachments_report_id_foreign` (`report_id`);

--
-- Indexes for table `work_order_histories`
--
ALTER TABLE `work_order_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `work_order_histories_work_order_id_foreign` (`work_order_id`),
  ADD KEY `work_order_histories_changed_by_foreign` (`changed_by`);

--
-- Indexes for table `work_order_reports`
--
ALTER TABLE `work_order_reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `work_order_reports_work_order_id_foreign` (`work_order_id`),
  ADD KEY `work_order_reports_technician_id_foreign` (`technician_id`),
  ADD KEY `work_order_reports_verified_by_foreign` (`verified_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `service_types`
--
ALTER TABLE `service_types`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `technicians`
--
ALTER TABLE `technicians`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `whatsapp_complaints`
--
ALTER TABLE `whatsapp_complaints`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `work_orders`
--
ALTER TABLE `work_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `work_order_assignments`
--
ALTER TABLE `work_order_assignments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `work_order_attachments`
--
ALTER TABLE `work_order_attachments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `work_order_histories`
--
ALTER TABLE `work_order_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `work_order_reports`
--
ALTER TABLE `work_order_reports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_work_order_id_foreign` FOREIGN KEY (`work_order_id`) REFERENCES `work_orders` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `technicians`
--
ALTER TABLE `technicians`
  ADD CONSTRAINT `technicians_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Constraints for table `whatsapp_complaints`
--
ALTER TABLE `whatsapp_complaints`
  ADD CONSTRAINT `whatsapp_complaints_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `whatsapp_complaints_work_order_id_foreign` FOREIGN KEY (`work_order_id`) REFERENCES `work_orders` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `work_orders`
--
ALTER TABLE `work_orders`
  ADD CONSTRAINT `work_orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `work_orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`);

--
-- Constraints for table `work_order_assignments`
--
ALTER TABLE `work_order_assignments`
  ADD CONSTRAINT `work_order_assignments_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `work_order_assignments_technician_id_foreign` FOREIGN KEY (`technician_id`) REFERENCES `technicians` (`id`),
  ADD CONSTRAINT `work_order_assignments_work_order_id_foreign` FOREIGN KEY (`work_order_id`) REFERENCES `work_orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `work_order_attachments`
--
ALTER TABLE `work_order_attachments`
  ADD CONSTRAINT `work_order_attachments_report_id_foreign` FOREIGN KEY (`report_id`) REFERENCES `work_order_reports` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `work_order_attachments_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `work_order_attachments_work_order_id_foreign` FOREIGN KEY (`work_order_id`) REFERENCES `work_orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `work_order_histories`
--
ALTER TABLE `work_order_histories`
  ADD CONSTRAINT `work_order_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `work_order_histories_work_order_id_foreign` FOREIGN KEY (`work_order_id`) REFERENCES `work_orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `work_order_reports`
--
ALTER TABLE `work_order_reports`
  ADD CONSTRAINT `work_order_reports_technician_id_foreign` FOREIGN KEY (`technician_id`) REFERENCES `technicians` (`id`),
  ADD CONSTRAINT `work_order_reports_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `work_order_reports_work_order_id_foreign` FOREIGN KEY (`work_order_id`) REFERENCES `work_orders` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
