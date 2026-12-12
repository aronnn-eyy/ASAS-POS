-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 07:54 AM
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
-- Database: `asas_pos`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(60) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `main_label` varchar(40) DEFAULT NULL,
  `for_product_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `parent_id`, `main_label`, `for_product_id`) VALUES
(1, 'Beverages', NULL, NULL, NULL),
(2, 'Meals', NULL, NULL, NULL),
(3, 'Snacks', NULL, NULL, NULL),
(4, 'Desserts', NULL, NULL, NULL),
(5, 'Grocery', NULL, NULL, NULL),
(6, 'Personal Care', NULL, NULL, NULL),
(7, 'Types of coffee', 1, NULL, 95),
(8, 'Sides & add-ons', 2, NULL, NULL),
(9, 'Ice cream flavors', 4, NULL, NULL),
(10, 'Dips & sauces', 3, NULL, NULL),
(14, 'Types of milk tea', 1, NULL, 4),
(15, 'Types of donuts', 16, NULL, 96),
(16, 'Pastry', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `dining_tables`
--

CREATE TABLE `dining_tables` (
  `id` int(11) NOT NULL,
  `name` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dining_tables`
--

INSERT INTO `dining_tables` (`id`, `name`) VALUES
(1, 'T1'),
(2, 'T2'),
(3, 'T3'),
(4, 'T4'),
(5, 'T5'),
(6, 'T6'),
(7, 'Bar 1'),
(8, 'Bar 2');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_no` varchar(30) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `order_type` varchar(20) NOT NULL DEFAULT 'walkin',
  `table_id` int(11) DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `disc_type` enum('pct','amt') NOT NULL DEFAULT 'amt',
  `disc_val` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid` decimal(12,2) NOT NULL DEFAULT 0.00,
  `change_amt` decimal(12,2) NOT NULL DEFAULT 0.00,
  `method` varchar(20) DEFAULT NULL,
  `status` enum('paid','held','void','open') NOT NULL DEFAULT 'paid',
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `disc_code` varchar(16) DEFAULT NULL,
  `disc_id` varchar(60) DEFAULT NULL,
  `disc_name` varchar(80) DEFAULT NULL,
  `vat_exempt` decimal(12,2) NOT NULL DEFAULT 0.00,
  `disc_details` longtext DEFAULT NULL,
  `ordered_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  `voided_by` int(11) DEFAULT NULL,
  `print_count` int(11) NOT NULL DEFAULT 0,
  `last_printed_at` datetime DEFAULT NULL,
  `last_printed_by` int(11) DEFAULT NULL,
  `void_reason` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_no`, `user_id`, `order_type`, `table_id`, `subtotal`, `disc_type`, `disc_val`, `discount`, `tax`, `total`, `paid`, `change_amt`, `method`, `status`, `note`, `created_at`, `disc_code`, `disc_id`, `disc_name`, `vat_exempt`, `disc_details`, `ordered_at`, `paid_at`, `voided_at`, `voided_by`, `print_count`, `last_printed_at`, `last_printed_by`, `void_reason`) VALUES
(2, 'S261211-00002', 1, 'walkin', NULL, 482.00, 'amt', 0.00, 0.00, 51.64, 482.00, 500.00, 18.00, 'cash', 'paid', NULL, '2026-12-11 15:35:41', NULL, NULL, NULL, 0.00, NULL, '2026-12-11 15:35:41', '2026-12-11 15:35:41', NULL, NULL, 0, NULL, NULL, NULL),
(3, 'S261211-00003', 1, 'dine_in', NULL, 705.00, 'amt', 0.00, 0.00, 75.54, 705.00, 1000.00, 295.00, 'cash', 'paid', NULL, '2026-12-11 18:40:04', NULL, NULL, NULL, 0.00, NULL, '2026-12-11 18:40:04', '2026-12-11 18:40:04', NULL, NULL, 0, NULL, NULL, NULL),
(4, 'S261211-00004', 1, 'takeaway', NULL, 1285.00, 'amt', 0.00, 0.00, 137.68, 1285.00, 2000.00, 715.00, 'cash', 'paid', NULL, '2026-12-11 19:50:20', NULL, NULL, NULL, 0.00, NULL, '2026-12-11 19:50:20', '2026-12-11 19:50:20', NULL, NULL, 0, NULL, NULL, NULL),
(5, 'S261211-00005', 1, 'takeaway', NULL, 835.00, 'amt', 0.00, 0.00, 89.46, 835.00, 835.00, 0.00, 'multi', 'paid', NULL, '2026-12-11 20:22:52', NULL, NULL, NULL, 0.00, NULL, '2026-12-11 20:22:52', '2026-12-11 20:22:52', NULL, NULL, 0, NULL, NULL, NULL),
(6, 'S261211-00006', 1, 'takeaway', NULL, 455.00, 'pct', 20.00, 91.00, 39.00, 364.00, 364.00, 0.00, 'cash', 'paid', NULL, '2026-12-11 20:33:16', 'p20', NULL, NULL, 0.00, NULL, '2026-12-11 20:33:16', '2026-12-11 20:33:16', NULL, NULL, 0, NULL, NULL, NULL),
(7, 'S261211-00007', 1, 'takeaway', NULL, 1460.00, 'amt', 0.00, 0.00, 156.43, 1460.00, 1460.00, 0.00, 'ewallet', 'paid', NULL, '2026-12-11 20:42:58', NULL, NULL, NULL, 0.00, NULL, '2026-12-11 20:42:58', '2026-12-11 20:42:58', NULL, NULL, 0, NULL, NULL, NULL),
(8, 'S261211-00008', 1, 'takeaway', NULL, 585.00, 'amt', 0.00, 0.00, 62.68, 585.00, 585.00, 0.00, 'multi', 'paid', NULL, '2026-12-11 20:51:03', NULL, NULL, NULL, 0.00, NULL, '2026-12-11 20:51:03', '2026-12-11 20:51:03', NULL, NULL, 0, NULL, NULL, NULL),
(9, 'S261211-00009', 1, 'takeaway', NULL, 690.00, 'amt', 0.00, 0.00, 73.93, 690.00, 690.00, 0.00, 'cash', 'paid', NULL, '2026-12-11 20:55:51', NULL, NULL, NULL, 0.00, NULL, '2026-12-11 20:55:51', '2026-12-11 20:55:51', NULL, NULL, 0, NULL, NULL, NULL),
(10, 'S261211-00010', 1, 'takeaway', NULL, 910.00, 'amt', 0.00, 0.00, 97.50, 910.00, 910.00, 0.00, 'cash', 'paid', NULL, '2026-12-11 21:06:15', NULL, NULL, NULL, 0.00, NULL, '2026-12-11 21:06:15', '2026-12-11 21:06:15', NULL, NULL, 0, NULL, NULL, NULL),
(11, 'S261211-00011', 1, 'takeaway', NULL, 120.00, 'amt', 0.00, 0.00, 12.86, 120.00, 120.00, 0.00, 'cash', 'paid', NULL, '2026-12-11 21:06:27', NULL, NULL, NULL, 0.00, NULL, '2026-12-11 21:06:27', '2026-12-11 21:06:27', NULL, NULL, 0, NULL, NULL, NULL),
(12, 'S261211-00012', 1, 'takeaway', NULL, 520.00, 'amt', 0.00, 0.00, 55.71, 520.00, 520.00, 0.00, 'card', 'paid', NULL, '2026-12-11 21:06:40', NULL, NULL, NULL, 0.00, NULL, '2026-12-11 21:06:40', '2026-12-11 21:06:40', NULL, NULL, 0, NULL, NULL, NULL),
(13, 'S261211-00013', 1, 'takeaway', NULL, 284.00, 'amt', 0.00, 0.00, 30.43, 284.00, 284.00, 0.00, 'cash', 'void', NULL, '2026-12-11 21:14:25', NULL, NULL, NULL, 0.00, NULL, '2026-12-11 21:14:25', '2026-12-11 21:14:25', '2026-12-12 12:28:03', 1, 0, NULL, NULL, NULL),
(14, 'S261212-00014', 1, 'takeaway', NULL, 455.00, 'amt', 0.00, 0.00, 48.75, 455.00, 455.00, 0.00, 'foodpanda', 'paid', NULL, '2026-12-12 11:26:27', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 10:30:32', '2026-12-12 11:26:27', NULL, NULL, 0, NULL, NULL, NULL),
(15, 'S261212-00015', 1, 'takeaway', NULL, 455.00, 'amt', 0.00, 0.00, 48.75, 455.00, 455.00, 0.00, 'atome', 'paid', NULL, '2026-12-12 11:28:09', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 10:30:32', '2026-12-12 11:28:09', NULL, NULL, 0, NULL, NULL, NULL),
(16, 'S261212-00016', 1, 'takeaway', NULL, 455.00, 'amt', 0.00, 0.00, 48.75, 455.00, 455.00, 0.00, 'ewallet', 'paid', NULL, '2026-12-12 11:34:16', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 10:30:32', '2026-12-12 11:34:16', NULL, NULL, 0, NULL, NULL, NULL),
(17, 'S261212-00017', 1, 'takeaway', NULL, 159.00, 'amt', 0.00, 0.00, 17.04, 159.00, 159.00, 0.00, 'bdo', 'paid', NULL, '2026-12-12 11:41:18', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 11:34:32', '2026-12-12 11:41:18', NULL, NULL, 0, NULL, NULL, NULL),
(18, 'S261212-00018', 1, 'takeaway', NULL, 455.00, 'amt', 0.00, 0.00, 48.75, 455.00, 455.00, 0.00, 'atome', 'void', NULL, '2026-12-12 11:44:32', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 10:30:32', '2026-12-12 11:44:32', '2026-12-12 13:39:47', 1, 0, NULL, NULL, 'Customer cancelled'),
(19, 'S261212-00019', 1, 'takeaway', NULL, 455.00, 'amt', 0.00, 0.00, 48.75, 455.00, 455.00, 0.00, 'multi', 'paid', NULL, '2026-12-12 12:04:00', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 12:03:10', '2026-12-12 12:04:00', NULL, NULL, 0, NULL, NULL, NULL),
(20, 'H261212-00020', 1, 'takeaway', NULL, 595.00, 'amt', 0.00, 0.00, 63.75, 595.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 12:31:38', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 12:31:36', NULL, '2026-12-12 13:06:23', 1, 0, NULL, NULL, 'Wrong price'),
(22, 'H261212-00022', 1, 'takeaway', NULL, 120.00, 'amt', 0.00, 0.00, 12.86, 120.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 12:35:43', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 12:31:55', NULL, '2026-12-12 13:06:26', 1, 0, NULL, NULL, 'Customer cancelled'),
(23, 'S261212-00023', 1, 'dine_in', 1, 1453.00, 'amt', 0.00, 0.00, 155.68, 1453.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 12:54:48', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 12:48:06', NULL, '2026-12-12 13:06:20', 1, 0, NULL, NULL, 'Wrong price'),
(24, 'S261212-00024', 1, 'dine_in', NULL, 455.00, 'amt', 0.00, 0.00, 48.75, 455.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 12:57:36', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 12:57:34', NULL, '2026-12-12 13:06:17', 1, 0, NULL, NULL, 'Cashier error'),
(25, 'S261212-00025', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:14:24', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:22', NULL, '2026-12-12 13:27:10', 1, 0, NULL, NULL, 'Customer cancelled'),
(26, 'S261212-00026', 1, 'dine_in', NULL, 345.00, 'amt', 0.00, 0.00, 36.96, 345.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:27:21', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:27:20', NULL, '2026-12-12 13:30:32', 1, 0, NULL, NULL, 'Wrong price'),
(27, 'S261212-00027', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:31:07', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:23', NULL, '2026-12-12 13:31:07', 1, 0, NULL, NULL, 'Replaced by a newer open order'),
(28, 'S261212-00028', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:31:07', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:23', NULL, '2026-12-12 13:31:07', 1, 0, NULL, NULL, 'Replaced by a newer open order'),
(29, 'S261212-00029', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:31:07', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:22', NULL, '2026-12-12 13:37:12', 1, 0, NULL, NULL, 'Item unavailable'),
(30, 'S261212-00030', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:32:42', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:23', NULL, '2026-12-12 13:32:42', 1, 0, NULL, NULL, 'Replaced by a newer open order'),
(31, 'S261212-00031', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:32:42', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:22', NULL, '2026-12-12 13:32:43', 1, 0, NULL, NULL, 'Replaced by a newer open order'),
(32, 'S261212-00032', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:32:43', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:23', NULL, '2026-12-12 13:37:05', 1, 0, NULL, NULL, 'Wrong price'),
(33, 'S261212-00033', 1, 'takeaway', NULL, 455.00, 'amt', 0.00, 0.00, 48.75, 455.00, 455.00, 0.00, 'card', 'paid', NULL, '2026-12-12 13:32:58', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:32:57', '2026-12-12 13:33:01', NULL, NULL, 0, NULL, NULL, NULL),
(34, 'S261212-00034', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:34:19', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:22', NULL, '2026-12-12 13:34:20', 1, 0, NULL, NULL, 'Replaced by a newer open order'),
(35, 'S261212-00035', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:34:20', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:23', NULL, '2026-12-12 13:34:20', 1, 0, NULL, NULL, 'Replaced by a newer open order'),
(36, 'S261212-00036', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:34:20', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:23', NULL, '2026-12-12 13:34:20', 1, 0, NULL, NULL, 'Replaced by a newer open order'),
(37, 'S261212-00037', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:34:20', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:22', NULL, '2026-12-12 13:37:09', 1, 0, NULL, NULL, 'Item unavailable'),
(38, 'S261212-00038', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:35:52', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:22', NULL, '2026-12-12 13:37:14', 1, 0, NULL, NULL, 'Customer cancelled'),
(39, 'S261212-00039', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:37:35', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:22', NULL, '2026-12-12 13:37:36', 1, 0, NULL, NULL, 'Replaced by a newer open order'),
(40, 'S261212-00040', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:37:36', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:22', NULL, '2026-12-12 13:37:45', 1, 0, NULL, NULL, 'Order cleared before payment'),
(41, 'S261212-00041', 1, 'dine_in', NULL, 813.00, 'amt', 0.00, 0.00, 87.11, 813.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:39:06', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:14:22', NULL, '2026-12-12 13:39:17', 1, 0, NULL, NULL, 'Order cleared before payment'),
(42, 'S261212-00042', 1, 'delivery', NULL, 455.00, 'amt', 0.00, 0.00, 48.75, 455.00, 455.00, 0.00, 'maya', 'paid', NULL, '2026-12-12 13:39:59', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:39:57', '2026-12-12 13:40:04', NULL, NULL, 1, '2026-12-12 13:45:11', 1, NULL),
(43, 'S261212-00043', 1, 'dine_in', NULL, 455.00, 'amt', 0.00, 0.00, 48.75, 455.00, 455.00, 0.00, 'ewallet', 'paid', NULL, '2026-12-12 13:42:06', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:42:05', '2026-12-12 13:42:10', NULL, NULL, 1, '2026-12-12 13:49:12', 1, NULL),
(44, 'S261212-00044', 1, 'takeaway', NULL, 120.00, 'amt', 0.00, 0.00, 12.86, 120.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:50:55', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:50:54', NULL, '2026-12-12 13:50:58', 1, 0, NULL, NULL, 'Order cleared before payment'),
(45, 'S261212-00045', 1, 'takeaway', NULL, 335.00, 'amt', 0.00, 0.00, 35.89, 335.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:51:15', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:51:14', NULL, '2026-12-12 13:53:12', 1, 0, NULL, NULL, 'Item unavailable'),
(46, 'S261212-00046', 1, 'dine_in', NULL, 0.00, 'pct', 20.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:53:53', 'naac', NULL, NULL, 0.00, NULL, '2026-12-12 13:53:53', NULL, '2026-12-12 13:55:18', 1, 0, NULL, NULL, 'Abandoned: the unsettled order was not continued'),
(47, 'S261212-00047', 1, 'dine_in', NULL, 0.00, 'pct', 20.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:55:18', 'naac', NULL, NULL, 0.00, NULL, '2026-12-12 13:55:18', NULL, '2026-12-12 13:55:27', 1, 0, NULL, NULL, 'Receipt voided: Duplicate order'),
(48, 'S261212-00048', 1, 'delivery', NULL, 455.00, 'amt', 0.00, 0.00, 48.75, 455.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:56:23', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:56:23', NULL, '2026-12-12 14:35:23', 1, 0, NULL, NULL, 'Cashier error'),
(49, 'S261212-00049', 1, 'grabfood', NULL, 345.00, 'amt', 0.00, 0.00, 36.96, 345.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 13:56:30', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 13:56:30', NULL, '2026-12-12 14:35:19', 1, 0, NULL, NULL, 'Duplicate order'),
(50, 'S261212-00050', 1, 'takeaway', NULL, 0.00, 'amt', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 14:01:22', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:01:22', NULL, '2026-12-12 14:01:29', 1, 0, NULL, NULL, 'Empty transaction voided: Item unavailable'),
(51, 'S261212-00051', 1, 'delivery', NULL, 0.00, 'amt', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 14:03:46', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:03:46', NULL, '2026-12-12 14:03:50', 1, 0, NULL, NULL, 'Empty transaction voided: Item unavailable'),
(52, 'S261212-00052', 1, 'dine_in', NULL, 455.00, 'amt', 0.00, 0.00, 48.75, 455.00, 455.00, 0.00, 'card', 'paid', NULL, '2026-12-12 14:04:51', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:04:51', '2026-12-12 14:04:59', NULL, NULL, 0, NULL, NULL, NULL),
(53, 'S261212-00053', 1, 'takeaway', NULL, 430.00, 'amt', 0.00, 0.00, 46.07, 430.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 14:05:04', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:05:04', NULL, '2026-12-12 14:35:26', 1, 0, NULL, NULL, 'Cashier error'),
(54, 'S261212-00054', 1, 'delivery', NULL, 575.00, 'amt', 0.00, 0.00, 61.61, 575.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 14:07:53', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:07:53', NULL, '2026-12-12 14:35:16', 1, 0, NULL, NULL, 'Duplicate order'),
(55, 'S261212-00055', 1, 'dine_in', NULL, 0.00, 'amt', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 14:09:58', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:09:58', NULL, '2026-12-12 14:13:05', 1, 0, NULL, NULL, 'Abandoned: the unsettled order was not continued'),
(56, 'S261212-00056', 1, 'dine_in', NULL, 0.00, 'amt', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 14:13:06', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:13:06', NULL, '2026-12-12 14:13:06', 1, 0, NULL, NULL, 'Abandoned: the unsettled order was not continued'),
(57, 'S261212-00057', 1, 'dine_in', NULL, 0.00, 'amt', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 14:13:06', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:13:06', NULL, '2026-12-12 14:13:06', 1, 0, NULL, NULL, 'Abandoned: the unsettled order was not continued'),
(58, 'S261212-00058', 1, 'dine_in', NULL, 0.00, 'amt', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 14:13:06', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:13:06', NULL, '2026-12-12 14:13:06', 1, 0, NULL, NULL, 'Abandoned: the unsettled order was not continued'),
(59, 'S261212-00059', 1, 'dine_in', NULL, 0.00, 'amt', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 14:13:07', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:13:07', NULL, '2026-12-12 14:13:10', 1, 0, NULL, NULL, 'Abandoned: the unsettled order was not continued'),
(60, 'S261212-00060', 1, 'dine_in', NULL, 0.00, 'amt', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 14:13:11', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:13:11', NULL, '2026-12-12 14:13:15', 1, 0, NULL, NULL, 'Empty transaction voided: Item unavailable'),
(61, 'S261212-00061', 1, 'dine_in', NULL, 0.00, 'amt', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 14:13:19', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:13:19', NULL, '2026-12-12 14:15:30', 1, 0, NULL, NULL, 'Abandoned: the unsettled order was not continued'),
(62, 'S261212-00062', 1, 'dine_in', NULL, 0.00, 'amt', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 14:15:31', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:15:31', NULL, '2026-12-12 14:35:11', 1, 0, NULL, NULL, 'Empty transaction voided: Item unavailable'),
(63, 'S261212-00063', 1, 'dine_in', NULL, 0.00, 'amt', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 'void', NULL, '2026-12-12 14:35:50', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:16:51', NULL, '2026-12-12 14:40:22', 1, 0, NULL, NULL, 'Abandoned: the unsettled order was not continued'),
(64, 'S261212-00064', 1, 'dine_in', NULL, 535.00, 'amt', 0.00, 0.00, 57.32, 535.00, 0.00, 0.00, NULL, 'held', NULL, '2026-12-12 14:40:23', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:16:52', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(65, 'S261212-00065', 1, 'takeaway', NULL, 0.00, 'amt', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 'open', NULL, '2026-12-12 14:51:39', NULL, NULL, NULL, 0.00, NULL, '2026-12-12 14:51:39', NULL, NULL, NULL, 0, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `qty` int(11) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `mods` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `name`, `price`, `cost`, `qty`, `total`, `mods`) VALUES
(6, 2, 6, 'Beef Burger', 189.00, 85.00, 1, 189.00, NULL),
(7, 2, 15, 'Bottled Water 500ml', 20.00, 11.00, 1, 20.00, NULL),
(8, 2, 19, 'Cooking Oil 1L', 98.00, 80.00, 1, 98.00, NULL),
(9, 2, 8, 'Club Sandwich', 175.00, 72.00, 1, 175.00, NULL),
(10, 3, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(11, 3, 3, 'Mango Smoothie', 130.00, 42.00, 2, 260.00, NULL),
(12, 3, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(13, 3, 2, 'Caffe Latte', 120.00, 35.00, 2, 240.00, NULL),
(14, 4, 4, 'Milk Tea', 110.00, 30.00, 5, 550.00, NULL),
(15, 4, 1, 'Iced Americano', 95.00, 28.00, 3, 285.00, NULL),
(16, 4, 11, 'Nachos', 150.00, 50.00, 3, 450.00, NULL),
(17, 5, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(18, 5, 1, 'Iced Americano', 95.00, 28.00, 5, 475.00, NULL),
(19, 5, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(20, 5, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(21, 6, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(22, 6, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(23, 6, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(24, 6, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(25, 7, 24, 'Alcohol 500ml', 110.00, 72.00, 4, 440.00, NULL),
(26, 7, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(27, 7, 1, 'Iced Americano', 95.00, 28.00, 4, 380.00, NULL),
(28, 7, 3, 'Mango Smoothie', 130.00, 42.00, 4, 520.00, NULL),
(29, 8, 2, 'Caffe Latte', 120.00, 35.00, 3, 360.00, NULL),
(30, 8, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(31, 8, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(32, 9, 2, 'Caffe Latte', 120.00, 35.00, 2, 240.00, NULL),
(33, 9, 1, 'Iced Americano', 95.00, 28.00, 2, 190.00, NULL),
(34, 9, 3, 'Mango Smoothie', 130.00, 42.00, 2, 260.00, NULL),
(35, 10, 2, 'Caffe Latte', 120.00, 35.00, 2, 240.00, '[\"No ice\",\"No sugar\",\"Hot\",\"Extra shot\",\"Pack separately\"]'),
(36, 10, 1, 'Iced Americano', 95.00, 28.00, 2, 190.00, NULL),
(37, 10, 3, 'Mango Smoothie', 130.00, 42.00, 2, 260.00, NULL),
(38, 10, 4, 'Milk Tea', 110.00, 30.00, 2, 220.00, NULL),
(39, 11, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(40, 12, 3, 'Mango Smoothie', 130.00, 42.00, 4, 520.00, NULL),
(41, 13, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(42, 13, 13, 'Halo-Halo', 99.00, 32.00, 1, 99.00, NULL),
(43, 13, 14, 'Ice Cream Cup', 60.00, 18.00, 1, 60.00, NULL),
(44, 14, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(45, 14, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(46, 14, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(47, 14, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(48, 15, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(49, 15, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(50, 15, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(51, 15, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(52, 16, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(53, 16, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(54, 16, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(55, 16, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(56, 17, 13, 'Halo-Halo', 99.00, 32.00, 1, 99.00, NULL),
(57, 17, 14, 'Ice Cream Cup', 60.00, 18.00, 1, 60.00, NULL),
(58, 18, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(59, 18, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(60, 18, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(61, 18, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(62, 19, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(63, 19, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(64, 19, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(65, 19, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(66, 20, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(67, 20, 3, 'Mango Smoothie', 130.00, 42.00, 3, 390.00, NULL),
(68, 20, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(72, 22, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(149, 24, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(150, 24, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(151, 24, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(152, 24, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(185, 23, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(186, 23, 1, 'Iced Americano', 95.00, 28.00, 2, 190.00, NULL),
(187, 23, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(188, 23, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(189, 23, 7, 'Carbonara', 199.00, 80.00, 1, 199.00, NULL),
(190, 23, 6, 'Beef Burger', 189.00, 85.00, 1, 189.00, NULL),
(191, 23, 5, 'Chicken Adobo Rice', 165.00, 70.00, 1, 165.00, NULL),
(192, 23, 8, 'Club Sandwich', 175.00, 72.00, 2, 350.00, NULL),
(313, 25, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(314, 25, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(315, 25, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(316, 25, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(317, 25, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(318, 25, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(319, 25, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(359, 26, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(360, 26, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(361, 26, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(362, 27, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(363, 27, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(364, 27, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(365, 27, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(366, 27, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(367, 27, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(368, 27, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(369, 28, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(370, 28, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(371, 28, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(372, 28, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(373, 28, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(374, 28, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(375, 28, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(383, 29, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(384, 29, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(385, 29, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(386, 29, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(387, 29, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(388, 29, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(389, 29, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(390, 30, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(391, 30, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(392, 30, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(393, 30, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(394, 30, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(395, 30, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(396, 30, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(397, 31, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(398, 31, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(399, 31, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(400, 31, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(401, 31, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(402, 31, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(403, 31, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(411, 32, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(412, 32, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(413, 32, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(414, 32, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(415, 32, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(416, 32, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(417, 32, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(422, 33, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(423, 33, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(424, 33, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(425, 33, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(426, 34, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(427, 34, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(428, 34, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(429, 34, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(430, 34, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(431, 34, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(432, 34, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(433, 35, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(434, 35, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(435, 35, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(436, 35, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(437, 35, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(438, 35, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(439, 35, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(440, 36, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(441, 36, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(442, 36, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(443, 36, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(444, 36, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(445, 36, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(446, 36, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(454, 37, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(455, 37, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(456, 37, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(457, 37, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(458, 37, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(459, 37, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(460, 37, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(468, 38, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(469, 38, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(470, 38, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(471, 38, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(472, 38, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(473, 38, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(474, 38, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(475, 39, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(476, 39, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(477, 39, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(478, 39, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(479, 39, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(480, 39, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(481, 39, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(482, 40, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(483, 40, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(484, 40, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(485, 40, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(486, 40, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(487, 40, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(488, 40, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(489, 41, 23, 'Face Mask (50pc)', 120.00, 80.00, 1, 120.00, NULL),
(490, 41, 21, 'Bath Soap', 38.00, 26.00, 1, 38.00, NULL),
(491, 41, 22, 'Toothpaste 100ml', 85.00, 58.00, 1, 85.00, NULL),
(492, 41, 11, 'Nachos', 150.00, 50.00, 1, 150.00, NULL),
(493, 41, 9, 'French Fries', 85.00, 25.00, 1, 85.00, NULL),
(494, 41, 10, 'Chicken Wings (6pc)', 210.00, 95.00, 1, 210.00, NULL),
(495, 41, 12, 'Choco Lava Cake', 125.00, 40.00, 1, 125.00, NULL),
(500, 42, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(501, 42, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(502, 42, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(503, 42, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(508, 43, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(509, 43, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(510, 43, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(511, 43, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(512, 44, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(516, 45, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(517, 45, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(518, 45, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(523, 48, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(524, 48, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(525, 48, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(526, 48, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(530, 49, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(531, 49, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(532, 49, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(537, 52, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(538, 52, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(539, 52, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(540, 52, 2, 'Caffe Latte', 120.00, 35.00, 1, 120.00, NULL),
(544, 53, 1, 'Iced Americano', 95.00, 28.00, 2, 190.00, NULL),
(545, 53, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(546, 53, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(555, 54, 4, 'Milk Tea', 110.00, 30.00, 1, 110.00, NULL),
(556, 54, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(557, 54, 1, 'Iced Americano', 95.00, 28.00, 1, 95.00, NULL),
(558, 54, 2, 'Caffe Latte', 120.00, 35.00, 2, 240.00, NULL),
(831, 64, 3, 'Mango Smoothie', 130.00, 42.00, 1, 130.00, NULL),
(832, 64, 31, 'Cappuccino', 115.00, 33.00, 1, 115.00, NULL),
(833, 64, 27, 'Caramel Macchiato', 140.00, 42.00, 1, 140.00, NULL),
(834, 64, 34, 'Dirty Matcha', 150.00, 46.00, 1, 150.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_payments`
--

CREATE TABLE `order_payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `method` varchar(20) NOT NULL,
  `amount` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_payments`
--

INSERT INTO `order_payments` (`id`, `order_id`, `method`, `amount`) VALUES
(1, 5, 'cash', 300.00),
(2, 5, 'card', 400.00),
(3, 5, 'grab', 135.00),
(4, 8, 'cash', 400.00),
(5, 8, 'ewallet', 185.00),
(6, 19, 'cash', 100.00),
(7, 19, 'ewallet', 355.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `sku` varchar(40) DEFAULT NULL,
  `barcode` varchar(60) DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stock` int(11) NOT NULL DEFAULT 0,
  `track_stock` tinyint(1) NOT NULL DEFAULT 1,
  `icon` varchar(16) NOT NULL DEFAULT '?',
  `image` varchar(120) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `sku`, `barcode`, `name`, `price`, `cost`, `stock`, `track_stock`, `icon`, `image`, `active`, `created_at`) VALUES
(1, 7, 'BEV-001', NULL, 'Iced Americano', 95.00, 28.00, 0, 0, '🧊', NULL, 1, '2026-12-11 07:03:44'),
(2, 7, 'BEV-002', NULL, 'Caffe Latte', 120.00, 35.00, 0, 0, '☕', NULL, 1, '2026-12-11 07:03:44'),
(3, 1, 'BEV-003', NULL, 'Mango Smoothie', 130.00, 42.00, 0, 0, '🥭', NULL, 1, '2026-12-11 07:03:44'),
(4, 1, 'BEV-004', NULL, 'Milk Tea', 110.00, 30.00, 0, 0, '🧋', NULL, 1, '2026-12-11 07:03:44'),
(5, 2, 'MEA-001', NULL, 'Chicken Adobo Rice', 165.00, 70.00, 0, 0, '🍛', NULL, 1, '2026-12-11 07:03:44'),
(6, 2, 'MEA-002', NULL, 'Beef Burger', 189.00, 85.00, 0, 0, '🍔', NULL, 1, '2026-12-11 07:03:44'),
(7, 2, 'MEA-003', NULL, 'Carbonara', 199.00, 80.00, 0, 0, '🍝', NULL, 1, '2026-12-11 07:03:44'),
(8, 2, 'MEA-004', NULL, 'Club Sandwich', 175.00, 72.00, 0, 0, '🥪', NULL, 1, '2026-12-11 07:03:44'),
(9, 3, 'SNK-001', NULL, 'French Fries', 85.00, 25.00, 0, 0, '🍟', NULL, 1, '2026-12-11 07:03:44'),
(10, 3, 'SNK-002', NULL, 'Chicken Wings (6pc)', 210.00, 95.00, 0, 0, '🍗', NULL, 1, '2026-12-11 07:03:44'),
(11, 3, 'SNK-003', NULL, 'Nachos', 150.00, 50.00, 0, 0, '🌮', NULL, 1, '2026-12-11 07:03:44'),
(12, 4, 'DES-001', NULL, 'Choco Lava Cake', 125.00, 40.00, 0, 0, '🍰', NULL, 1, '2026-12-11 07:03:44'),
(13, 4, 'DES-002', NULL, 'Halo-Halo', 99.00, 32.00, 0, 0, '🍧', NULL, 1, '2026-12-11 07:03:44'),
(14, 4, 'DES-003', NULL, 'Ice Cream Cup', 60.00, 18.00, 0, 0, '🍨', NULL, 1, '2026-12-11 07:03:44'),
(15, 5, 'GRO-001', '4800000000011', 'Bottled Water 500ml', 20.00, 11.00, 119, 1, '💧', NULL, 1, '2026-12-11 07:03:44'),
(16, 5, 'GRO-002', '4800000000028', 'Instant Noodles', 18.00, 11.00, 200, 1, '🍜', NULL, 1, '2026-12-11 07:03:44'),
(17, 5, 'GRO-003', '4800000000035', 'Canned Tuna 155g', 45.00, 31.00, 80, 1, '🐟', NULL, 1, '2026-12-11 07:03:44'),
(18, 5, 'GRO-004', '4800000000042', 'Rice 1kg', 62.00, 50.00, 60, 1, '🍚', NULL, 1, '2026-12-11 07:03:44'),
(19, 5, 'GRO-005', '4800000000059', 'Cooking Oil 1L', 98.00, 80.00, 39, 1, '🛢️', NULL, 1, '2026-12-11 07:03:44'),
(20, 5, 'GRO-006', '4800000000066', 'Chocolate Bar', 35.00, 22.00, 90, 1, '🍫', NULL, 1, '2026-12-11 07:03:44'),
(21, 6, 'PCA-001', '4800000000073', 'Bath Soap', 38.00, 26.00, 70, 1, '🧼', NULL, 1, '2026-12-11 07:03:44'),
(22, 6, 'PCA-002', '4800000000080', 'Toothpaste 100ml', 85.00, 58.00, 50, 1, '🪥', NULL, 1, '2026-12-11 07:03:44'),
(23, 6, 'PCA-003', '4800000000097', 'Face Mask (50pc)', 120.00, 80.00, 30, 1, '😷', NULL, 1, '2026-12-11 07:03:44'),
(24, 6, 'PCA-004', '4800000000103', 'Alcohol 500ml', 110.00, 72.00, 0, 1, '🧴', NULL, 1, '2026-12-11 07:03:44'),
(25, 7, 'CFL-001', NULL, 'Vanilla Latte', 130.00, 38.00, 0, 0, '☕', NULL, 1, '2026-12-12 06:14:07'),
(26, 7, 'CFL-002', NULL, 'Hazelnut Latte', 130.00, 38.00, 0, 0, '☕', NULL, 1, '2026-12-12 06:14:07'),
(27, 7, 'CFL-003', NULL, 'Caramel Macchiato', 140.00, 42.00, 0, 0, '☕', NULL, 1, '2026-12-12 06:14:07'),
(28, 7, 'CFL-004', NULL, 'Spanish Latte', 135.00, 40.00, 0, 0, '☕', NULL, 1, '2026-12-12 06:14:07'),
(29, 7, 'CFL-005', NULL, 'Mocha', 135.00, 40.00, 0, 0, '☕', NULL, 1, '2026-12-12 06:14:07'),
(30, 7, 'CFL-006', NULL, 'White Mocha', 140.00, 42.00, 0, 0, '☕', NULL, 1, '2026-12-12 06:14:07'),
(31, 7, 'CFL-007', NULL, 'Cappuccino', 115.00, 33.00, 0, 0, '☕', NULL, 1, '2026-12-12 06:14:07'),
(32, 7, 'CFL-008', NULL, 'Flat White', 125.00, 36.00, 0, 0, '☕', NULL, 1, '2026-12-12 06:14:07'),
(33, 7, 'CFL-009', NULL, 'Salted Caramel', 140.00, 42.00, 0, 0, '☕', NULL, 1, '2026-12-12 06:14:07'),
(34, 7, 'CFL-010', NULL, 'Dirty Matcha', 150.00, 46.00, 0, 0, '☕', NULL, 1, '2026-12-12 06:14:07'),
(35, 8, 'SDA-001', NULL, 'Extra Rice', 25.00, 8.00, 0, 0, '🍚', NULL, 1, '2026-12-12 06:14:07'),
(36, 8, 'SDA-002', NULL, 'Fried Egg', 20.00, 7.00, 0, 0, '🍚', NULL, 1, '2026-12-12 06:14:07'),
(37, 8, 'SDA-003', NULL, 'Gravy', 15.00, 4.00, 0, 0, '🍚', NULL, 1, '2026-12-12 06:14:07'),
(38, 8, 'SDA-004', NULL, 'Cheese Sauce', 25.00, 9.00, 0, 0, '🍚', NULL, 1, '2026-12-12 06:14:07'),
(39, 8, 'SDA-005', NULL, 'Bacon Strips', 45.00, 20.00, 0, 0, '🍚', NULL, 1, '2026-12-12 06:14:07'),
(40, 8, 'SDA-006', NULL, 'Garlic Bread', 55.00, 18.00, 0, 0, '🍚', NULL, 1, '2026-12-12 06:14:07'),
(41, 8, 'SDA-007', NULL, 'Side Salad', 60.00, 20.00, 0, 0, '🍚', NULL, 1, '2026-12-12 06:14:07'),
(42, 8, 'SDA-008', NULL, 'Iced Tea Upgrade', 35.00, 10.00, 0, 0, '🍚', NULL, 1, '2026-12-12 06:14:07'),
(43, 9, 'ICE-001', NULL, 'Vanilla Scoop', 45.00, 14.00, 0, 0, '🍨', NULL, 1, '2026-12-12 06:14:07'),
(44, 9, 'ICE-002', NULL, 'Chocolate Scoop', 45.00, 14.00, 0, 0, '🍨', NULL, 1, '2026-12-12 06:14:07'),
(45, 9, 'ICE-003', NULL, 'Ube Scoop', 50.00, 16.00, 0, 0, '🍨', NULL, 1, '2026-12-12 06:14:07'),
(46, 9, 'ICE-004', NULL, 'Mango Scoop', 50.00, 16.00, 0, 0, '🍨', NULL, 1, '2026-12-12 06:14:07'),
(47, 9, 'ICE-005', NULL, 'Strawberry Scoop', 45.00, 14.00, 0, 0, '🍨', NULL, 1, '2026-12-12 06:14:07'),
(48, 9, 'ICE-006', NULL, 'Cookies & Cream Scoop', 50.00, 16.00, 0, 0, '🍨', NULL, 1, '2026-12-12 06:14:07'),
(49, 10, 'DIP-001', NULL, 'Cheese Dip', 20.00, 6.00, 0, 0, '🍟', NULL, 1, '2026-12-12 06:14:07'),
(50, 10, 'DIP-002', NULL, 'Garlic Mayo', 15.00, 4.00, 0, 0, '🍟', NULL, 1, '2026-12-12 06:14:07'),
(51, 10, 'DIP-003', NULL, 'BBQ Sauce', 15.00, 4.00, 0, 0, '🍟', NULL, 1, '2026-12-12 06:14:07'),
(52, 10, 'DIP-004', NULL, 'Sweet Chili', 15.00, 4.00, 0, 0, '🍟', NULL, 1, '2026-12-12 06:14:07'),
(53, 10, 'DIP-005', NULL, 'Ketchup', 10.00, 2.00, 0, 0, '🍟', NULL, 1, '2026-12-12 06:14:07'),
(54, 10, 'DIP-006', NULL, 'Spicy Mayo', 15.00, 4.00, 0, 0, '🍟', NULL, 1, '2026-12-12 06:14:07'),
(65, 14, 'MLK-001', NULL, 'Chocolate Tea', 110.00, 30.00, 0, 0, '🧋', NULL, 1, '2026-12-12 06:29:27'),
(66, 14, 'MLK-002', NULL, 'Buko Tea', 115.00, 32.00, 0, 0, '🧋', NULL, 1, '2026-12-12 06:29:27'),
(67, 14, 'MLK-003', NULL, 'Orange Tea', 105.00, 28.00, 0, 0, '🧋', NULL, 1, '2026-12-12 06:29:27'),
(68, 14, 'MLK-004', NULL, 'Wintermelon Milk Tea', 110.00, 30.00, 0, 0, '🧋', NULL, 1, '2026-12-12 06:29:27'),
(69, 14, 'MLK-005', NULL, 'Okinawa Milk Tea', 120.00, 34.00, 0, 0, '🧋', NULL, 1, '2026-12-12 06:29:27'),
(70, 14, 'MLK-006', NULL, 'Taro Milk Tea', 120.00, 34.00, 0, 0, '🧋', NULL, 1, '2026-12-12 06:29:27'),
(71, 14, 'MLK-007', NULL, 'Matcha Milk Tea', 130.00, 38.00, 0, 0, '🧋', NULL, 1, '2026-12-12 06:29:27'),
(72, 14, 'MLK-008', NULL, 'Brown Sugar Milk Tea', 125.00, 35.00, 0, 0, '🧋', NULL, 1, '2026-12-12 06:29:27'),
(80, 15, 'DNT-001', NULL, 'Bavarian', 45.00, 14.00, 0, 0, '🍩', NULL, 1, '2026-12-12 06:29:27'),
(81, 15, 'DNT-002', NULL, 'Caramel', 45.00, 14.00, 0, 0, '🍩', NULL, 1, '2026-12-12 06:29:27'),
(82, 15, 'DNT-003', NULL, 'Chocolate', 45.00, 14.00, 0, 0, '🍩', NULL, 1, '2026-12-12 06:29:27'),
(83, 15, 'DNT-004', NULL, 'Glazed', 40.00, 12.00, 0, 0, '🍩', NULL, 1, '2026-12-12 06:29:27'),
(84, 15, 'DNT-005', NULL, 'Strawberry', 45.00, 14.00, 0, 0, '🍩', NULL, 1, '2026-12-12 06:29:27'),
(85, 15, 'DNT-006', NULL, 'Ube', 50.00, 16.00, 0, 0, '🍩', NULL, 1, '2026-12-12 06:29:27'),
(86, 15, 'DNT-007', NULL, 'Cookies & Cream', 50.00, 16.00, 0, 0, '🍩', NULL, 1, '2026-12-12 06:29:27'),
(87, 15, 'DNT-008', NULL, 'Choco Nut', 50.00, 16.00, 0, 0, '🍩', NULL, 1, '2026-12-12 06:29:27'),
(95, 1, 'BEV-005', NULL, 'Coffee', 0.00, 0.00, 0, 0, '☕', NULL, 1, '2026-12-12 06:35:39'),
(96, 16, 'PST-001', NULL, 'Donuts', 0.00, 0.00, 0, 0, '🍩', NULL, 1, '2026-12-12 06:35:39');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `k` varchar(50) NOT NULL,
  `v` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`k`, `v`) VALUES
('address', '123 Main Street, Quezon City'),
('currency', '₱'),
('low_stock', '5'),
('mode', 'both'),
('phone', '+63 900 000 0000'),
('receipt_footer', 'Thank you! Please come again.'),
('store_name', 'My Store'),
('tax_inclusive', '1'),
('tax_label', 'VAT'),
('tax_rate', '12');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(80) NOT NULL,
  `username` varchar(40) NOT NULL,
  `password` varchar(255) NOT NULL,
  `pin` varchar(255) DEFAULT NULL,
  `role` enum('admin','manager','cashier') NOT NULL DEFAULT 'cashier',
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `password`, `pin`, `role`, `active`, `created_at`) VALUES
(1, 'ASAS Developer', 'sadmin', '$2y$10$kU4sjgD7rnOCgFwJj2vTDez2MqGSye82LvpXU90Jxob3lVgWwiAe.', '$2y$10$nDpummrFF.nc1z5TsfEvCetH1uOc01cdMXe1mpmzCPvkGkdVLiU9S', 'admin', 1, '2026-12-11 07:32:57');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cat_parent` (`parent_id`);

--
-- Indexes for table `dining_tables`
--
ALTER TABLE `dining_tables`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_no` (`order_no`),
  ADD KEY `status` (`status`,`created_at`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `order_payments`
--
ALTER TABLE `order_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `barcode` (`barcode`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`k`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `dining_tables`
--
ALTER TABLE `dining_tables`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=835;

--
-- AUTO_INCREMENT for table `order_payments`
--
ALTER TABLE `order_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=99;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_oi_o` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_p_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
