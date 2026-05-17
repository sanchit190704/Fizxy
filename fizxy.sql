-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 17, 2026 at 04:27 PM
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
-- Database: `taskrabbit_platform`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expiry` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `username`, `email`, `password`, `reset_token`, `reset_expiry`, `created_at`) VALUES
(1, 'admin', 'admin@taskrabbit.com', '$2y$10$E9sGM6LuYQoVO6kH2FGqPuJfP6dkrEaov1HAQKJrqVYssTGkcwXe2', NULL, NULL, '2026-03-02 09:12:43');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `worker_id` int(11) DEFAULT NULL,
  `booking_date` date NOT NULL,
  `booking_time` time NOT NULL,
  `booked_at` datetime DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `assigned_at` datetime DEFAULT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `scheduled_date` date DEFAULT NULL,
  `scheduled_time` time DEFAULT NULL,
  `arrived_at` datetime DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `last_status_updated_at` datetime DEFAULT NULL,
  `completion_requested_at` datetime DEFAULT NULL,
  `completion_approved_at` datetime DEFAULT NULL,
  `completion_proof_image` varchar(255) DEFAULT NULL,
  `proof_uploaded_at` datetime DEFAULT NULL,
  `completion_auto_closed` tinyint(1) DEFAULT 0,
  `address` text NOT NULL,
  `city` varchar(50) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `booking_fee` decimal(10,2) DEFAULT 0.00,
  `discount_amount` decimal(10,2) DEFAULT 0.00,
  `tip_amount` decimal(10,2) DEFAULT 0.00,
  `estimated_cost` decimal(10,2) DEFAULT 0.00,
  `status` enum('pending','confirmed','assigned','scheduled','arrived','in_progress','completed','cancelled') DEFAULT 'pending',
  `payment_status` enum('pending','paid') DEFAULT 'pending',
  `payment_ref` varchar(255) DEFAULT NULL,
  `coupon_code` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `service_id`, `worker_id`, `booking_date`, `booking_time`, `booked_at`, `confirmed_at`, `assigned_at`, `scheduled_at`, `scheduled_date`, `scheduled_time`, `arrived_at`, `started_at`, `completed_at`, `cancelled_at`, `last_status_updated_at`, `completion_requested_at`, `completion_approved_at`, `completion_proof_image`, `proof_uploaded_at`, `completion_auto_closed`, `address`, `city`, `latitude`, `longitude`, `phone`, `total_price`, `booking_fee`, `discount_amount`, `tip_amount`, `estimated_cost`, `status`, `payment_status`, `payment_ref`, `coupon_code`, `notes`, `created_at`) VALUES
(1, 3, 2, 5, '2026-03-02', '00:00:00', '2026-03-02 14:59:09', NULL, NULL, NULL, '2026-03-07', '14:59:00', '2026-03-02 14:59:47', NULL, NULL, NULL, '2026-03-02 14:59:09', '2026-03-02 15:04:15', '2026-03-02 15:04:25', NULL, NULL, 0, 'at post rohona', 'Nagpur', 19.94330000, 73.72650000, '09579580325', 65.99, 6.00, 0.00, 0.00, 59.99, 'completed', 'paid', 'TXN_1772443749_3', NULL, '', '2026-03-02 09:29:09'),
(2, 3, 5, 5, '2026-03-02', '00:00:00', '2026-03-02 21:35:49', NULL, '2026-03-02 21:48:31', NULL, '2026-03-02', '17:05:49', '2026-03-02 21:54:32', '2026-03-02 21:54:40', '2026-03-02 22:00:40', NULL, '2026-03-02 22:00:40', '2026-03-02 22:00:16', '2026-03-02 22:00:40', NULL, NULL, 0, 'at post rohona', 'Nagpur', 19.94330000, 73.72650000, '09579580325', 215.33, 20.34, 5.00, 0.00, 199.99, 'completed', 'paid', 'TXN_1772467549_3', 'SANCHIT', '', '2026-03-02 16:05:49'),
(3, 3, 4, 5, '2026-03-05', '00:00:00', '2026-03-05 15:25:42', NULL, '2026-03-05 15:25:42', NULL, '2026-03-05', '10:55:42', '2026-03-05 15:26:05', '2026-03-05 15:27:04', '2026-03-05 15:27:48', NULL, '2026-03-05 15:27:48', '2026-03-05 15:27:21', '2026-03-05 15:27:48', NULL, NULL, 0, 'at post rohona', 'Nagpur', 19.94330000, 73.72650000, '09579580325', 79.99, 0.00, 0.00, 0.00, 79.99, 'completed', 'paid', 'TXN_1772704542_3', NULL, '', '2026-03-05 09:55:42'),
(4, 3, 2, 5, '2026-04-06', '00:00:00', '2026-04-06 12:39:13', NULL, '2026-04-06 12:39:13', NULL, '2026-04-06', '09:09:13', '2026-04-06 12:40:20', '2026-04-06 12:40:23', '2026-04-06 12:41:47', NULL, '2026-04-06 12:41:47', '2026-04-06 12:41:04', '2026-04-06 12:41:47', NULL, NULL, 0, 'at post rohona', 'Nagpur', 19.94330000, 73.72650000, '09579580325', 62.99, 3.00, 0.00, 0.00, 59.99, 'completed', 'paid', 'TXN_1775459353_3_2_1', NULL, '', '2026-04-06 07:09:13'),
(5, 3, 5, 5, '2026-04-06', '00:00:00', '2026-04-06 12:39:13', NULL, '2026-04-06 12:39:13', NULL, '2026-04-06', '09:09:13', '2026-04-06 12:40:30', '2026-04-06 12:40:34', '2026-04-06 12:41:41', NULL, '2026-04-06 12:41:41', '2026-04-06 12:41:16', '2026-04-06 12:41:41', NULL, NULL, 0, 'at post rohona', 'Nagpur', 19.94330000, 73.72650000, '09579580325', 209.99, 10.00, 0.00, 0.00, 199.99, 'completed', 'paid', 'TXN_1775459353_3_5_2', NULL, '', '2026-04-06 07:09:13'),
(6, 3, 2, 1, '2026-04-06', '00:00:00', '2026-04-06 14:52:57', NULL, '2026-04-06 14:53:40', NULL, '2026-04-06', '11:22:57', NULL, NULL, NULL, NULL, '2026-04-06 14:53:40', NULL, NULL, NULL, NULL, 0, 'at post rohona', 'Nagpur', 19.94330000, 73.72650000, '09579580325', 62.99, 3.00, 0.00, 0.00, 59.99, 'assigned', 'paid', 'TXN_1775467377_3_2_1', NULL, '', '2026-04-06 09:22:57'),
(7, 3, 2, NULL, '2026-04-15', '00:00:00', '2026-04-15 14:12:24', NULL, NULL, NULL, '2026-04-23', '04:05:00', NULL, NULL, NULL, '2026-04-24 13:59:28', '2026-04-24 13:59:28', NULL, NULL, NULL, NULL, 0, 'at post rohona', 'Nagpur', 19.94330000, 73.72650000, '09579580325', 91.56, 3.00, 0.00, 28.57, 59.99, 'cancelled', 'paid', 'TXN_1776242544_3_2_1', NULL, '', '2026-04-15 08:42:24'),
(8, 3, 1, NULL, '2026-04-15', '00:00:00', '2026-04-15 14:12:24', NULL, NULL, NULL, '2026-04-23', '04:05:00', NULL, NULL, NULL, NULL, '2026-04-15 14:12:24', NULL, NULL, NULL, NULL, 0, 'at post rohona', 'Nagpur', 19.94330000, 73.72650000, '09579580325', 137.35, 4.50, 0.00, 42.86, 89.99, 'pending', 'paid', 'TXN_1776242544_3_1_2', NULL, '', '2026-04-15 08:42:24'),
(9, 3, 12, NULL, '2026-04-15', '00:00:00', '2026-04-15 14:12:24', NULL, NULL, NULL, '2026-04-23', '04:05:00', NULL, NULL, NULL, NULL, '2026-04-15 14:12:24', NULL, NULL, NULL, NULL, 0, 'at post rohona', 'Nagpur', 19.94330000, 73.72650000, '09579580325', 91.56, 3.00, 0.00, 28.57, 59.99, 'pending', 'paid', 'TXN_1776242544_3_12_3', NULL, '', '2026-04-15 08:42:24');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `icon`, `status`, `created_at`) VALUES
(1, 'Home Cleaning', 'Professional home cleaning services', 'fas fa-broom', 'active', '2026-03-02 09:12:43'),
(2, 'Handyman', 'General repairs and maintenance', 'fas fa-tools', 'active', '2026-03-02 09:12:43'),
(3, 'Moving & Packing', 'Moving assistance and packing services', 'fas fa-truck-moving', 'active', '2026-03-02 09:12:43'),
(4, 'Assembly', 'Furniture and equipment assembly', 'fas fa-screwdriver', 'active', '2026-03-02 09:12:43'),
(5, 'Plumbing', 'Plumbing repairs and installations', 'fas fa-wrench', 'active', '2026-03-02 09:12:43'),
(6, 'Electrical', 'Electrical work and repairs', 'fas fa-bolt', 'active', '2026-03-02 09:12:43'),
(7, 'Painting', 'Interior and exterior painting', 'fas fa-paint-roller', 'active', '2026-03-02 09:12:43'),
(8, 'Gardening', 'Lawn care and gardening services', 'fas fa-leaf', 'active', '2026-03-02 09:12:43'),
(9, 'vehicle', 'vehicle repairs', 'fas fa-concierge-bell', 'active', '2026-04-14 17:27:17');

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

CREATE TABLE `coupons` (
  `id` int(11) NOT NULL,
  `offer_id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `usage_limit` int(11) DEFAULT NULL,
  `used_count` int(11) DEFAULT 0,
  `per_user_limit` int(11) DEFAULT 1,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `coupons`
--

INSERT INTO `coupons` (`id`, `offer_id`, `code`, `usage_limit`, `used_count`, `per_user_limit`, `status`, `created_at`) VALUES
(1, 1, 'SANCHIT', 1, 1, 1, 'active', '2026-03-02 16:03:51');

-- --------------------------------------------------------

--
-- Table structure for table `coupon_usages`
--

CREATE TABLE `coupon_usages` (
  `id` int(11) NOT NULL,
  `coupon_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `used_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `coupon_usages`
--

INSERT INTO `coupon_usages` (`id`, `coupon_id`, `user_id`, `booking_id`, `used_at`) VALUES
(1, 1, 3, 2, '2026-03-02 16:05:49');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `worker_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) DEFAULT 'general',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `worker_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 3, NULL, 'Booking Confirmed', 'Your booking #1 has been placed successfully.', 'booking', 1, '2026-03-02 09:29:09'),
(2, 3, NULL, 'Worker Assigned', 'A worker has been assigned to your booking #1.', 'booking', 1, '2026-03-02 09:29:28'),
(3, NULL, 5, 'New Job Assigned', 'Booking #1 has been assigned to you by admin.', 'job', 0, '2026-03-02 09:29:28'),
(4, 3, NULL, 'Worker Arrived', 'Worker has arrived for booking #1.', 'booking', 1, '2026-03-02 09:29:47'),
(5, 3, NULL, 'Work Started', 'Work has started for your booking #1.', 'booking', 1, '2026-03-02 09:29:59'),
(6, 3, NULL, 'Completion Approval Needed', 'Worker uploaded work images and requested approval for booking #1.', 'completion_approval', 1, '2026-03-02 09:34:15'),
(7, NULL, 5, 'Completion Approved', 'Customer approved completion for booking #1.', 'job', 0, '2026-03-02 09:34:25'),
(8, 3, NULL, 'New Offer: f', 'Use coupon SANCHIT to get discount on your next booking.', 'offer', 1, '2026-03-02 16:03:51'),
(9, 5, NULL, 'New Offer: f', 'Use coupon SANCHIT to get discount on your next booking.', 'offer', 0, '2026-03-02 16:03:51'),
(10, 3, NULL, 'Booking Confirmed', 'Your booking #2 has been placed successfully.', 'booking', 1, '2026-03-02 16:05:49'),
(11, 3, NULL, 'Worker Assigned', 'A worker has been assigned to your booking #2.', 'booking', 1, '2026-03-02 16:18:31'),
(12, NULL, 5, 'New Job Assigned', 'Booking #2 has been assigned to you by admin.', 'job', 0, '2026-03-02 16:18:31'),
(13, 3, NULL, 'Worker Arrived', 'Worker has arrived for booking #2.', 'booking', 1, '2026-03-02 16:24:32'),
(14, 3, NULL, 'Work Started', 'Work has started for your booking #2.', 'booking', 1, '2026-03-02 16:24:40'),
(15, 3, NULL, 'Completion Approval Needed', 'Worker uploaded work images and requested approval for booking #2.', 'completion_approval', 1, '2026-03-02 16:30:16'),
(16, NULL, 5, 'Completion Approved', 'Customer approved completion for booking #2.', 'job', 0, '2026-03-02 16:30:40'),
(17, 3, NULL, 'Booking Confirmed', 'Your booking #3 has been placed successfully.', 'booking', 1, '2026-03-05 09:55:42'),
(18, NULL, 5, 'New Job Assigned', 'Booking #3 has been assigned to you.', 'job', 0, '2026-03-05 09:55:42'),
(19, 3, NULL, 'Worker Arrived', 'Worker has arrived for booking #3.', 'booking', 1, '2026-03-05 09:56:05'),
(20, 3, NULL, 'Work Started', 'Work has started for your booking #3.', 'booking', 1, '2026-03-05 09:57:04'),
(21, 3, NULL, 'Completion Approval Needed', 'Worker uploaded work images and requested approval for booking #3.', 'completion_approval', 1, '2026-03-05 09:57:21'),
(22, NULL, 5, 'Completion Approved', 'Customer approved completion for booking #3.', 'job', 0, '2026-03-05 09:57:48'),
(23, 3, NULL, 'Bookings Confirmed', '2 services were booked successfully.', 'booking', 1, '2026-04-06 07:09:13'),
(24, NULL, 5, 'New Jobs Assigned', '2 bookings have been assigned to you.', 'job', 0, '2026-04-06 07:09:13'),
(25, 3, NULL, 'Worker Arrived', 'Worker has arrived for booking #4.', 'booking', 1, '2026-04-06 07:10:20'),
(26, 3, NULL, 'Work Started', 'Work has started for your booking #4.', 'booking', 1, '2026-04-06 07:10:23'),
(27, 3, NULL, 'Worker Arrived', 'Worker has arrived for booking #5.', 'booking', 1, '2026-04-06 07:10:30'),
(28, 3, NULL, 'Work Started', 'Work has started for your booking #5.', 'booking', 1, '2026-04-06 07:10:34'),
(29, 3, NULL, 'Completion Approval Needed', 'Worker uploaded work images and requested approval for booking #4.', 'completion_approval', 1, '2026-04-06 07:11:04'),
(30, 3, NULL, 'Completion Approval Needed', 'Worker uploaded work images and requested approval for booking #5.', 'completion_approval', 1, '2026-04-06 07:11:16'),
(31, NULL, 5, 'Completion Approved', 'Customer approved completion for booking #5.', 'job', 0, '2026-04-06 07:11:41'),
(32, NULL, 5, 'Completion Approved', 'Customer approved completion for booking #4.', 'job', 0, '2026-04-06 07:11:47'),
(33, 3, NULL, 'Booking Confirmed', 'Your booking #6 has been placed successfully.', 'booking', 1, '2026-04-06 09:22:57'),
(34, 3, NULL, 'Worker Assigned', 'A worker has been assigned to your booking #6.', 'booking', 1, '2026-04-06 09:23:40'),
(35, NULL, 1, 'New Job Assigned', 'Booking #6 has been assigned to you by admin.', 'job', 0, '2026-04-06 09:23:40'),
(36, 3, NULL, 'Bookings Confirmed', '3 services were booked successfully.', 'booking', 1, '2026-04-15 08:42:24');

-- --------------------------------------------------------

--
-- Table structure for table `offers`
--

CREATE TABLE `offers` (
  `id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `discount_type` enum('percent','fixed') NOT NULL DEFAULT 'percent',
  `discount_value` decimal(10,2) NOT NULL,
  `min_order_amount` decimal(10,2) DEFAULT 0.00,
  `max_discount_amount` decimal(10,2) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `target_audience` enum('all_users','specific_users') DEFAULT 'all_users',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `offers`
--

INSERT INTO `offers` (`id`, `title`, `description`, `discount_type`, `discount_value`, `min_order_amount`, `max_discount_amount`, `start_date`, `end_date`, `target_audience`, `status`, `created_by`, `created_at`) VALUES
(1, 'f', '', 'percent', 41.00, 100.00, 5.00, NULL, NULL, 'specific_users', 'active', 1, '2026-03-02 16:03:51');

-- --------------------------------------------------------

--
-- Table structure for table `offer_users`
--

CREATE TABLE `offer_users` (
  `id` int(11) NOT NULL,
  `offer_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `offer_users`
--

INSERT INTO `offer_users` (`id`, `offer_id`, `user_id`, `created_at`) VALUES
(1, 1, 3, '2026-03-02 16:03:51'),
(2, 1, 5, '2026-03-02 16:03:51');

-- --------------------------------------------------------

--
-- Table structure for table `payouts`
--

CREATE TABLE `payouts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `week_start_date` date NOT NULL,
  `week_end_date` date NOT NULL,
  `payout_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','processed','failed','cancelled') NOT NULL DEFAULT 'processed',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `processed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `price`, `duration`, `status`, `created_at`) VALUES
(1, 1, 'Deep House Cleaning', 'Complete deep cleaning of your entire home', 89.99, '3-4 hours', 'active', '2026-03-02 09:12:43'),
(2, 1, 'Apartment Cleaning', 'Standard cleaning for apartments', 59.99, '2-3 hours', 'active', '2026-03-02 09:12:43'),
(3, 2, 'General Repairs', 'Fix minor issues around your home', 49.99, '1-2 hours', 'active', '2026-03-02 09:12:43'),
(4, 2, 'TV Mounting', 'Professional TV mounting service', 79.99, '1 hour', 'active', '2026-03-02 09:12:43'),
(5, 3, 'Small Move (1 Bedroom)', 'Moving assistance for small apartments', 199.99, '4-6 hours', 'active', '2026-03-02 09:12:43'),
(6, 3, 'Packing Service', 'Professional packing of your belongings', 149.99, '3-4 hours', 'active', '2026-03-02 09:12:43'),
(7, 4, 'IKEA Furniture Assembly', 'Assembly of IKEA furniture items', 69.99, '2-3 hours', 'active', '2026-03-02 09:12:43'),
(8, 4, 'General Furniture Assembly', 'Assembly of any furniture', 59.99, '1-2 hours', 'active', '2026-03-02 09:12:43'),
(9, 5, 'Leak Repair', 'Fix leaking faucets and pipes', 89.99, '1-2 hours', 'active', '2026-03-02 09:12:43'),
(10, 5, 'Drain Cleaning', 'Clear clogged drains', 79.99, '1 hour', 'active', '2026-03-02 09:12:43'),
(11, 6, 'Light Fixture Installation', 'Install new light fixtures', 69.99, '1 hour', 'active', '2026-03-02 09:12:43'),
(12, 6, 'Outlet/Switch Repair', 'Fix electrical outlets and switches', 59.99, '1 hour', 'active', '2026-03-02 09:12:43'),
(13, 7, 'Room Painting', 'Paint a single room', 199.99, '4-6 hours', 'active', '2026-03-02 09:12:43'),
(14, 7, 'Exterior House Painting', 'Paint exterior of house', 499.99, '2-3 days', 'active', '2026-03-02 09:12:43'),
(15, 8, 'Lawn Mowing', 'Mow and edge your lawn', 49.99, '1-2 hours', 'active', '2026-03-02 09:12:43'),
(16, 8, 'Garden Maintenance', 'Complete garden care', 89.99, '2-3 hours', 'active', '2026-03-02 09:12:43'),
(17, 9, 'car wash', 'full car wash exterior', 100.00, '30 minitus', 'active', '2026-04-14 17:28:33');

-- --------------------------------------------------------

--
-- Table structure for table `site_settings`
--

CREATE TABLE `site_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `site_settings`
--

INSERT INTO `site_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('auto_assign_recommended_worker', '0', '2026-03-02 09:28:46'),
('auto_payout_enabled', '1', '2026-03-02 17:01:25'),
('booking_fee_percent', '5', '2026-04-14 14:07:47'),
('cta_become_worker_text', 'Become a Worker', '2026-04-14 14:07:47'),
('enable_categories', '0', '2026-04-14 14:07:47'),
('enable_how_it_works', '0', '2026-04-14 14:07:47'),
('enable_services', '0', '2026-04-14 14:07:47'),
('hero_subtitle', '', '2026-04-14 14:07:47'),
('hero_title', '', '2026-04-14 14:07:47'),
('platform_name', 'TaskRabbit', '2026-04-28 07:56:49'),
('primary_color', '#1042b7', '2026-04-16 12:17:09'),
('proof_retention_days', '1', '2026-03-02 16:27:24'),
('proof_visibility_hours_user_worker', '24', '2026-03-02 09:54:06'),
('require_proof_before_approval', '1', '2026-03-02 16:27:24'),
('secondary_color', '#72837e', '2026-04-16 12:17:33'),
('site_logo_path', '', '2026-04-05 00:09:01'),
('support_email', 'support@example.com', '2026-03-02 09:12:43'),
('support_phone', '', '2026-03-02 09:12:43'),
('trust_jobs', '50000', '2026-04-14 14:07:47'),
('trust_rating', '4.8', '2026-04-14 14:07:47'),
('trust_workers', '10000', '2026-04-14 14:07:47'),
('wallet_reserved_amount', '200', '2026-03-02 16:56:08'),
('worker_min_proof_images', '2', '2026-03-02 09:54:06'),
('worker_session_timeout_minutes', '10', '2026-03-02 09:12:43');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `status` enum('active','blocked') DEFAULT 'active',
  `dark_mode` tinyint(1) DEFAULT 0,
  `email_notifications` tinyint(1) DEFAULT 1,
  `sms_notifications` tinyint(1) DEFAULT 0,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expiry` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password`, `address`, `city`, `latitude`, `longitude`, `status`, `dark_mode`, `email_notifications`, `sms_notifications`, `reset_token`, `reset_expiry`, `created_at`) VALUES
(3, 'Sanchit Patil', 'psanchit92@gmail.com', '09579580325', '$2y$10$FS7ZWCeCOH3cdwPLvU07IOnzo/ut0qE/DynIDt7xLqJYySmPT/yVW', 'at post rohona', 'Nagpur', 19.94330000, 73.72650000, 'active', 0, 1, 0, NULL, NULL, '2026-03-02 09:25:02'),
(4, 'Sanchit Patil', 'psanchit1819@gmail.com', '08459967160', '$2y$10$NmpEkc7PeqNT3z4.5h/OvuzgorO7.UH6VoxHiHDtAqCsin.wwUt76', 'Katol', 'Katol', NULL, NULL, 'active', 0, 1, 0, NULL, NULL, '2026-03-02 14:39:46'),
(5, 'Sanchit Patil', 'psanchi2@gmail.com', '9579580325', '$2y$10$69yrag.Xi5o265NSMhp0Xu9g5ekdHDNAds0I4lfXwdR9Li786myHW', 'Katol', 'Katol', NULL, NULL, 'active', 0, 1, 0, '5a0b967ab01d901addf1db5ebaeeb40f5fcfc61312946f0408f3b0bd4c41ba35', '2026-03-02 16:58:08', '2026-03-02 14:56:50');

-- --------------------------------------------------------

--
-- Table structure for table `user_addresses`
--

CREATE TABLE `user_addresses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `label` varchar(100) DEFAULT NULL,
  `address` text NOT NULL,
  `city` varchar(50) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_addresses`
--

INSERT INTO `user_addresses` (`id`, `user_id`, `label`, `address`, `city`, `latitude`, `longitude`, `is_default`, `created_at`) VALUES
(1, 3, 'Saved Address', 'at post rohona', 'Nagpur', 19.94330000, 73.72650000, 0, '2026-03-02 09:27:37');

-- --------------------------------------------------------

--
-- Table structure for table `wallet_transactions`
--

CREATE TABLE `wallet_transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `type` enum('credit','debit','payout','withdrawal') NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `payout_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallet_transactions`
--

INSERT INTO `wallet_transactions` (`id`, `user_id`, `amount`, `type`, `booking_id`, `payout_id`, `created_at`) VALUES
(1, 5, 65.99, 'credit', 1, NULL, '2026-03-02 15:04:25'),
(2, 5, 215.33, 'credit', 2, NULL, '2026-03-02 22:00:40'),
(3, 5, 79.99, 'credit', 3, NULL, '2026-03-05 15:27:48'),
(4, 5, 62.99, 'credit', 4, NULL, '2026-04-06 12:41:47'),
(5, 5, 209.99, 'credit', 5, NULL, '2026-04-06 12:41:41'),
(6, 5, 434.00, 'withdrawal', NULL, NULL, '2026-04-06 12:44:29');

-- --------------------------------------------------------

--
-- Table structure for table `workers`
--

CREATE TABLE `workers` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `id_proof` varchar(255) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected','blocked') DEFAULT 'pending',
  `availability` enum('available','busy','offline') DEFAULT 'available',
  `dark_mode` tinyint(1) DEFAULT 0,
  `email_notifications` tinyint(1) DEFAULT 1,
  `sms_notifications` tinyint(1) DEFAULT 0,
  `job_alerts` tinyint(1) DEFAULT 1,
  `total_earnings` decimal(10,2) DEFAULT 0.00,
  `wallet_balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `bank_account_name` varchar(120) DEFAULT NULL,
  `bank_account_number` varchar(40) DEFAULT NULL,
  `bank_ifsc` varchar(20) DEFAULT NULL,
  `upi_id` varchar(120) DEFAULT NULL,
  `passbook_image` varchar(255) DEFAULT NULL,
  `rating` decimal(2,1) DEFAULT 0.0,
  `experience_years` int(11) DEFAULT 0,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expiry` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `workers`
--

INSERT INTO `workers` (`id`, `full_name`, `email`, `phone`, `password`, `address`, `city`, `skills`, `id_proof`, `profile_photo`, `status`, `availability`, `dark_mode`, `email_notifications`, `sms_notifications`, `job_alerts`, `total_earnings`, `wallet_balance`, `bank_account_name`, `bank_account_number`, `bank_ifsc`, `upi_id`, `passbook_image`, `rating`, `experience_years`, `reset_token`, `reset_expiry`, `created_at`) VALUES
(1, 'Mike Johnson', 'mike@worker.com', '9876543220', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '789 Worker St', 'Mumbai', 'Home Cleaning, Handyman', NULL, NULL, 'approved', 'busy', 0, 1, 0, 1, 0.00, 0.00, NULL, NULL, NULL, NULL, NULL, 4.5, 5, NULL, NULL, '2026-03-02 09:12:43'),
(2, 'Sarah Williams', 'sarah@worker.com', '9876543221', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '321 Service Rd', 'Mumbai', 'Plumbing, Electrical', NULL, NULL, 'approved', 'available', 0, 1, 0, 1, 0.00, 0.00, NULL, NULL, NULL, NULL, NULL, 4.8, 7, NULL, NULL, '2026-03-02 09:12:43'),
(3, 'John Smith', 'john@worker.com', '9876543222', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '456 Labor Ln', 'Delhi', 'Painting, Carpentry', NULL, NULL, 'approved', 'available', 0, 1, 0, 1, 0.00, 0.00, NULL, NULL, NULL, NULL, NULL, 4.2, 3, NULL, NULL, '2026-03-02 09:12:43'),
(4, 'Emma Davis', 'emma@worker.com', '9876543223', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '789 Trade St', 'Mumbai', 'Gardening, Moving', NULL, NULL, 'approved', 'available', 0, 1, 0, 1, 0.00, 0.00, NULL, NULL, NULL, NULL, NULL, 4.6, 4, NULL, NULL, '2026-03-02 09:12:43'),
(5, 'Sanchit Patil', 'psanchit92@gmail.com', '08459967160', '$2y$10$.cJ.KggQ10.eq/.gZvHQ3u.YdT6JWem1DFT997ssvRsICFmEyiZzO', 'Katol', 'Katol', 'Handyman', '', '', 'approved', 'available', 0, 1, 0, 1, 0.00, 200.29, NULL, NULL, NULL, NULL, NULL, 0.0, 0, NULL, NULL, '2026-03-02 09:22:22');

-- --------------------------------------------------------

--
-- Table structure for table `worker_withdrawals`
--

CREATE TABLE `worker_withdrawals` (
  `id` int(11) NOT NULL,
  `worker_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` varchar(50) NOT NULL DEFAULT 'bank_transfer',
  `account_holder_name` varchar(120) DEFAULT NULL,
  `account_number` varchar(40) DEFAULT NULL,
  `ifsc_code` varchar(20) DEFAULT NULL,
  `passbook_image` varchar(255) DEFAULT NULL,
  `account_details` text DEFAULT NULL,
  `status` enum('pending','processing','paid','rejected') NOT NULL DEFAULT 'pending',
  `admin_note` text DEFAULT NULL,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `processed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `worker_withdrawals`
--

INSERT INTO `worker_withdrawals` (`id`, `worker_id`, `amount`, `method`, `account_holder_name`, `account_number`, `ifsc_code`, `passbook_image`, `account_details`, `status`, `admin_note`, `requested_at`, `processed_at`) VALUES
(1, 5, 434.00, 'bank_transfer', 'sdfghjkl;', 'dfghjkl;', 'SDFGHJKL;\'', 'passbook_5_1775459616_7841.jpg', NULL, 'paid', NULL, '2026-04-06 12:43:36', '2026-04-06 12:44:29');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `worker_id` (`worker_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `coupon_usages`
--
ALTER TABLE `coupon_usages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `offers`
--
ALTER TABLE `offers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `offer_users`
--
ALTER TABLE `offer_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_offer_user` (`offer_id`,`user_id`);

--
-- Indexes for table `payouts`
--
ALTER TABLE `payouts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_week_user` (`user_id`,`week_start_date`,`week_end_date`),
  ADD KEY `idx_payout_created` (`created_at`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_credit_booking` (`booking_id`,`type`),
  ADD KEY `idx_wallet_user_time` (`user_id`,`created_at`),
  ADD KEY `idx_wallet_type_time` (`type`,`created_at`),
  ADD KEY `fk_wallet_payout` (`payout_id`);

--
-- Indexes for table `workers`
--
ALTER TABLE `workers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `worker_withdrawals`
--
ALTER TABLE `worker_withdrawals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_worker_status` (`worker_id`,`status`),
  ADD KEY `idx_requested_at` (`requested_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `coupon_usages`
--
ALTER TABLE `coupon_usages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `offers`
--
ALTER TABLE `offers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `offer_users`
--
ALTER TABLE `offer_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payouts`
--
ALTER TABLE `payouts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_addresses`
--
ALTER TABLE `user_addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `workers`
--
ALTER TABLE `workers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `worker_withdrawals`
--
ALTER TABLE `worker_withdrawals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payouts`
--
ALTER TABLE `payouts`
  ADD CONSTRAINT `fk_payouts_worker` FOREIGN KEY (`user_id`) REFERENCES `workers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `services`
--
ALTER TABLE `services`
  ADD CONSTRAINT `services_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD CONSTRAINT `user_addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD CONSTRAINT `fk_wallet_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_wallet_payout` FOREIGN KEY (`payout_id`) REFERENCES `payouts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_wallet_worker` FOREIGN KEY (`user_id`) REFERENCES `workers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `worker_withdrawals`
--
ALTER TABLE `worker_withdrawals`
  ADD CONSTRAINT `fk_worker_withdrawals_worker` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
