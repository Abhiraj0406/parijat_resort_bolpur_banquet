-- ==============================================================================
-- PARIJAT RESORT BOLPUR & BANQUET
-- Master Enterprise Database Schema & Initialization DDL
-- ==============================================================================
-- Engine        : MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.3+ (InnoDB)
-- Character Set : utf8mb4
-- Collation     : utf8mb4_unicode_ci
-- Timezone      : Asia/Kolkata (+05:30)
-- Compatibility : phpMyAdmin, MySQL CLI, cPanel Database Wizard, Navicat, DBeaver
-- ==============================================================================

SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO';

-- ------------------------------------------------------------------------------
-- CLEAN DROP (Child tables dropped first in reverse dependency order)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `room_category_amenities`;
DROP TABLE IF EXISTS `room_images`;
DROP TABLE IF EXISTS `room_rates`;
DROP TABLE IF EXISTS `booking_inquiries`;
DROP TABLE IF EXISTS `reservations`;
DROP TABLE IF EXISTS `banquet_images`;
DROP TABLE IF EXISTS `banquet_details`;
DROP TABLE IF EXISTS `restaurant_timings`;
DROP TABLE IF EXISTS `restaurant_items`;
DROP TABLE IF EXISTS `amenities`;
DROP TABLE IF EXISTS `room_categories`;
DROP TABLE IF EXISTS `facilities`;
DROP TABLE IF EXISTS `gallery`;
DROP TABLE IF EXISTS `contact_inquiries`;
DROP TABLE IF EXISTS `site_settings`;
DROP TABLE IF EXISTS `seo_settings`;
DROP TABLE IF EXISTS `policies`;
DROP TABLE IF EXISTS `policy_categories`;
DROP TABLE IF EXISTS `social_links`;
DROP TABLE IF EXISTS `admins`;

-- ==============================================================================
-- MODULE 1: ACCESS CONTROL & AUTHENTICATION
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- 1. TABLE: admins
-- ------------------------------------------------------------------------------
CREATE TABLE `admins` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `name` VARCHAR(100) NULL,
    `role` ENUM('super', 'staff') NOT NULL DEFAULT 'super' COMMENT 'super = Full root privileges, staff = Front desk operational access',
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `last_login` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_admin_role_status` (`role`, `status`),
    INDEX `idx_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==============================================================================
-- MODULE 2: ACCOMMODATION & TARIFF MANAGEMENT
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- 2. TABLE: room_categories
-- ------------------------------------------------------------------------------
CREATE TABLE `room_categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `description` TEXT NULL,
    `facilities` TEXT NULL COMMENT 'Comma-separated feature tags displayed on cards',
    `total_rooms` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `ac` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = AC Enabled, 0 = Non-AC',
    `has_balcony` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Private Balcony Included, 0 = No Balcony',
    `is_convertible_ac` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Convertible AC/Non-AC comfort',
    `max_occupancy` SMALLINT UNSIGNED NOT NULL DEFAULT 2,
    `adult_capacity` SMALLINT UNSIGNED NOT NULL DEFAULT 2,
    `kids_capacity` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `extra_person_charge` DECIMAL(10,2) NOT NULL DEFAULT 500.00,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_room_cat_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 3. TABLE: room_rates
-- ------------------------------------------------------------------------------
CREATE TABLE `room_rates` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT UNSIGNED NOT NULL,
    `rate_title` VARCHAR(150) NOT NULL DEFAULT 'Standard Tariff',
    `rate_type` ENUM('base', 'weekend', 'seasonal') NOT NULL DEFAULT 'base',
    `rate_ac` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `rate_non_ac` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Legacy Fallback Rate',
    `season_start` DATE NULL,
    `season_end` DATE NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_rates_category_type` (`category_id`, `rate_type`),
    CONSTRAINT `fk_room_rates_category` FOREIGN KEY (`category_id`) REFERENCES `room_categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 4. TABLE: room_images
-- ------------------------------------------------------------------------------
CREATE TABLE `room_images` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `alt_text` VARCHAR(150) NULL,
    `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_room_img_order` (`category_id`, `sort_order`),
    CONSTRAINT `fk_room_images_category` FOREIGN KEY (`category_id`) REFERENCES `room_categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 5. TABLE: amenities
-- ------------------------------------------------------------------------------
CREATE TABLE `amenities` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `icon_class` VARCHAR(100) NULL COMMENT 'FontAwesome / Bootstrap Icon CSS class',
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 6. TABLE: room_category_amenities
-- ------------------------------------------------------------------------------
CREATE TABLE `room_category_amenities` (
    `category_id` INT UNSIGNED NOT NULL,
    `amenity_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`category_id`, `amenity_id`),
    CONSTRAINT `fk_rca_category` FOREIGN KEY (`category_id`) REFERENCES `room_categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rca_amenity` FOREIGN KEY (`amenity_id`) REFERENCES `amenities` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==============================================================================
-- MODULE 3: MULTI-CUISINE DINING & RESTAURANT
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- 7. TABLE: restaurant_items
-- ------------------------------------------------------------------------------
CREATE TABLE `restaurant_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `category` VARCHAR(100) NOT NULL DEFAULT 'Bengali' COMMENT 'Bengali, Chinese, Mughlai, Tandoor, Beverages',
    `is_veg` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = Vegetarian, 0 = Non-Vegetarian',
    `image_path` VARCHAR(255) NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_menu_category_status` (`category`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 8. TABLE: restaurant_timings
-- ------------------------------------------------------------------------------
CREATE TABLE `restaurant_timings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `day_of_week` VARCHAR(60) NOT NULL,
    `open_time` TIME NOT NULL,
    `close_time` TIME NOT NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_timing_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==============================================================================
-- MODULE 4: BANQUET HALL & EVENT SPACES
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- 9. TABLE: banquet_details
-- ------------------------------------------------------------------------------
CREATE TABLE `banquet_details` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `capacity` INT UNSIGNED NOT NULL DEFAULT 150,
    `description` TEXT NULL,
    `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `facilities` TEXT NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 10. TABLE: banquet_images
-- ------------------------------------------------------------------------------
CREATE TABLE `banquet_images` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `banquet_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `alt_text` VARCHAR(150) NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_banquet_img_hall` (`banquet_id`),
    CONSTRAINT `fk_banquet_images_hall` FOREIGN KEY (`banquet_id`) REFERENCES `banquet_details` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==============================================================================
-- MODULE 5: RESORT AMENITIES & MEDIA ASSETS
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- 11. TABLE: facilities
-- ------------------------------------------------------------------------------
CREATE TABLE `facilities` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `icon_class` VARCHAR(100) NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 12. TABLE: gallery_categories
-- ------------------------------------------------------------------------------
CREATE TABLE `gallery_categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_system` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = Permanent core system category (cannot be deleted), 0 = Dynamic category',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_gallery_cat_sort` (`sort_order`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initial Seed for Permanent Core Categories
INSERT INTO `gallery_categories` (`id`, `name`, `sort_order`, `is_system`) VALUES
(1, 'Dining & Food', 1, 1),
(2, 'Banquet & Events', 2, 1),
(3, 'Swimming Pool', 3, 1),
(4, 'Premium Building', 4, 1)
ON DUPLICATE KEY UPDATE 
    `sort_order` = VALUES(`sort_order`),
    `is_system` = 1;

-- ------------------------------------------------------------------------------
-- 13. TABLE: gallery
-- ------------------------------------------------------------------------------
CREATE TABLE `gallery` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `image_path` VARCHAR(255) NOT NULL,
    `caption` VARCHAR(200) NULL,
    `category` VARCHAR(100) NOT NULL DEFAULT 'Resort' COMMENT 'Dining & Food, Banquet & Events, Swimming Pool, Resort, etc.',
    `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_gallery_cat_status` (`category`, `status`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==============================================================================
-- MODULE 6: BOOKINGS, RESERVATIONS & LEADS
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- 14. TABLE: booking_inquiries
-- ------------------------------------------------------------------------------
CREATE TABLE `booking_inquiries` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `guest_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(30) NOT NULL,
    `whatsapp_number` VARCHAR(30) NULL,
    `check_in` DATE NOT NULL,
    `check_out` DATE NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `ac_preference` VARCHAR(20) NOT NULL DEFAULT 'AC',
    `number_of_rooms` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `adults` SMALLINT UNSIGNED NOT NULL DEFAULT 2,
    `kids` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `extra_persons` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `message` TEXT NULL,
    `status` ENUM('new', 'contacted', 'confirmed', 'cancelled', 'closed') NOT NULL DEFAULT 'new',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_inquiry_status_date` (`status`, `check_in`),
    INDEX `idx_inquiry_phone_guest` (`phone`, `guest_name`),
    INDEX `idx_inquiry_created` (`created_at`),
    CONSTRAINT `fk_booking_category` FOREIGN KEY (`category_id`) REFERENCES `room_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 15. TABLE: reservations
-- ------------------------------------------------------------------------------
CREATE TABLE `reservations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(30) NOT NULL,
    `check_in` DATE NOT NULL,
    `check_out` DATE NOT NULL,
    `room_type` VARCHAR(150) NOT NULL,
    `message` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_res_dates` (`check_in`, `check_out`),
    INDEX `idx_res_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 16. TABLE: contact_inquiries
-- ------------------------------------------------------------------------------
CREATE TABLE `contact_inquiries` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(30) NULL,
    `subject` VARCHAR(200) NOT NULL DEFAULT 'Website Contact Form',
    `message` TEXT NOT NULL,
    `status` ENUM('new', 'unread', 'read', 'closed') NOT NULL DEFAULT 'new',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_contact_status_created` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==============================================================================
-- MODULE 7: CONTENT MANAGEMENT, POLICIES & SEO
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- 17. TABLE: site_settings
-- ------------------------------------------------------------------------------
CREATE TABLE `site_settings` (
    `setting_key` VARCHAR(100) PRIMARY KEY,
    `setting_value` TEXT NOT NULL,
    `description` VARCHAR(255) NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 18. TABLE: seo_settings
-- ------------------------------------------------------------------------------
CREATE TABLE `seo_settings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `page_name` VARCHAR(100) NOT NULL UNIQUE,
    `meta_title` VARCHAR(255) NOT NULL,
    `meta_description` TEXT NULL,
    `meta_keywords` TEXT NULL,
    `canonical_url` VARCHAR(255) NULL,
    `og_title` VARCHAR(255) NULL,
    `og_description` TEXT NULL,
    `og_image` VARCHAR(255) NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_seo_page_name` (`page_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 19. TABLE: policy_categories
-- ------------------------------------------------------------------------------
CREATE TABLE `policy_categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `slug` VARCHAR(64) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `title` VARCHAR(150) NULL,
    `icon` VARCHAR(50) NOT NULL DEFAULT 'fa-shield',
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_policy_cat_sort` (`sort_order`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initial Seed for Core Policy Categories
INSERT INTO `policy_categories` (`id`, `slug`, `name`, `title`, `icon`, `sort_order`) VALUES
(1, 'checkin', 'Check-In / Out', 'Check-In & Check-Out Schedule', 'fa-clock-o', 1),
(2, 'dining', 'Dining & Food', 'Dining, Restaurant Timings & Food Policies', 'fa-cutlery', 2),
(3, 'cancellation', 'Cancellation', 'Booking Deposit, Cancellation & Rescheduling', 'fa-credit-card', 3),
(4, 'stay', 'Occupancy & Stay', 'Guest Occupancy, Extra Person & Visitors', 'fa-users', 4),
(5, 'pool', 'Swimming Pool', 'Swimming Pool Guidelines', 'fa-tint', 5),
(6, 'other', 'Housekeeping & General', 'Housekeeping & General Regulations', 'fa-bed', 6)
ON DUPLICATE KEY UPDATE 
    `name` = VALUES(`name`),
    `title` = VALUES(`title`),
    `icon` = VALUES(`icon`),
    `sort_order` = VALUES(`sort_order`);

-- ------------------------------------------------------------------------------
-- 20. TABLE: policies
-- ------------------------------------------------------------------------------
CREATE TABLE `policies` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `type` VARCHAR(64) NOT NULL DEFAULT 'other',
    `content` TEXT NOT NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_policy_type_status` (`type`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 20. TABLE: social_links
-- ------------------------------------------------------------------------------
CREATE TABLE `social_links` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `platform` VARCHAR(50) NOT NULL UNIQUE,
    `url` VARCHAR(255) NOT NULL,
    `icon_class` VARCHAR(100) NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==============================================================================
-- INITIAL SEED: ADMINISTRATIVE ACCESS CONTROL ONLY
-- ==============================================================================
-- 1) Super Admin Account:
--    Username : superadmin
--    Email    : admin@parijatresortbolpur.com
--    Password : Admin@123
--    Role     : super (Full administrative control across all resort modules)
--
-- 2) Front Desk Staff Account:
--    Username : staff
--    Email    : staff@parijatresortbolpur.com
--    Password : Staff@123
--    Role     : staff (Front desk operations, reservations & guest inquiries)
-- ==============================================================================

INSERT INTO `admins` (`id`, `username`, `email`, `password_hash`, `name`, `role`, `status`) VALUES
(1, 'superadmin', 'admin@parijatresortbolpur.com', '$2y$10$nf95XedUMstexl1MpMGYeOazM.hOBBdaj6SZVMxjqn3I6Is/uaKkG', 'Super Administrator', 'super', 'active'),
(2, 'staff', 'staff@parijatresortbolpur.com', '$2y$10$6.Qppnjv9ekNkynpq/Iex.3zwrBopruT.dsCGp2GsQ8fdnkdYIWKi', 'Front Desk Staff', 'staff', 'active')
ON DUPLICATE KEY UPDATE 
    `email`         = VALUES(`email`), 
    `password_hash` = VALUES(`password_hash`), 
    `name`          = VALUES(`name`), 
    `role`          = VALUES(`role`), 
    `status`        = VALUES(`status`);

-- ==============================================================================
-- INITIAL SEED: RESORT POLICIES & GUIDELINES (18 Live Guidelines)
-- ==============================================================================
INSERT INTO `policies` (`id`, `title`, `type`, `content`, `status`) VALUES
(1, 'Standard Check-In Schedule', 'checkin', 'Rooms are ready for occupancy from 12:30 PM onwards upon presentation of valid government photo ID. Kindly confirm with front office prior to arrival if late night check-in is required.', 'active'),
(2, 'Standard Check-Out Schedule', 'checkin', 'Check-out is strictly at 11:00 AM to allow our housekeeping team adequate sanitization time for arriving guests. Late checkout requests are subject to availability and nominal charges.', 'active'),
(3, 'Early Check-In & Late Check-Out Policy', 'checkin', 'Early check-in or late check-out is strictly subject to room availability on the date of request and may attract nominal charges. Prior intimation to the front desk is requested.', 'active'),
(4, 'Mandatory Guest Identification', 'checkin', 'As per local government regulations, all adult guests must present original government-issued photo ID (Aadhaar, Passport, Voter ID, or Driving License) at check-in. PAN cards are not accepted.', 'active'),
(5, 'Outside Food is NOT Allowed', 'dining', 'To ensure hygiene, kitchen quality standards, and pest prevention, outside cooked food or food deliveries from third-party vendors are strictly prohibited on the resort premises.', 'active'),
(6, 'Room Delivery Service Policy', 'dining', 'Room delivery is gladly provided for breakfast, evening snacks, and dinner. Special Note: Room delivery is NOT available during lunch hours because authentic Thali service is exclusively served in the dining hall.', 'active'),
(7, 'Restaurant Dining Timings', 'dining', 'Labanya\'s Heshel Ghar serves freshly prepared meals during designated hours: Breakfast: 9:00 AM – 10:00 AM | Lunch (Thali): 1:00 PM – 3:00 PM | Snacks: 6:00 PM – 8:30 PM (Last order: 8:00 PM) | Dinner: 9:00 PM – 10:30 PM (Last order: 9:00 PM | Closes: 10:30 PM).', 'active'),
(8, '50% Advance Booking Deposit', 'cancellation', 'All room bookings require a mandatory 50% advance payment to confirm the reservation. The remaining 50% must be cleared during check-in.', 'active'),
(9, 'Strict No-Refund Cancellation Policy', 'cancellation', 'In case of reservation cancellation, no monetary refund will be issued under any circumstances.', 'active'),
(10, '3-Month Date Carry Forward (Regular Season)', 'cancellation', 'During regular periods, cancelled bookings may be carried forward to an alternate date within 3 months from the original cancellation date (subject to room availability).', 'active'),
(11, 'Peak Season Special Rules', 'cancellation', 'During peak tourist seasons, festivals (e.g., Poush Mela, Basanta Utsav) and long weekends: • No refund • No date alteration. Date alteration is considered only if a replacement booking is received for the exact same dates.', 'active'),
(12, 'Extra Person Policy (Ages 10+)', 'stay', 'An extra person aged 10 years and above is chargeable with additional mattress and linen provided upon request. Children under 10 years stay complimentary when sharing existing bedding.', 'active'),
(13, 'Visitors Policy (9:30 PM Cutoff)', 'stay', 'Relatives and external visitors are warmly welcome to visit guests in common areas. However, for guest safety and privacy, visitors are strictly not allowed after 9:30 PM in room premises.', 'active'),
(14, 'Tranquility & Quiet Hours Policy', 'stay', 'To ensure a peaceful and serene environment for all staying guests, loud music, shouting, or parties in open lawns and corridors are restricted after 10:00 PM.', 'active'),
(15, 'Pool Operational Hours', 'pool', 'The swimming pool is open daily from 10:00 AM to 9:30 PM. Night swimming after 9:30 PM is strictly prohibited for filtration, chlorination and safety purposes.', 'active'),
(16, 'Mandatory Swimwear', 'pool', 'Guests must wear proper synthetic/nylon swimming costumes. Cotton clothes, denims, or casual t-shirts are not permitted inside pool water.', 'active'),
(17, 'Holi & Colors Policy', 'pool', 'To protect filtration pumps and water hygiene, entering the pool with colors/gulal is strictly prohibited. Guests must shower thoroughly before entering the pool.', 'active'),
(18, 'Housekeeping Timings: 10:00 AM – 11:00 AM', 'other', 'Daily room cleaning and bed making is performed between 10:00 AM and 11:00 AM only. Please note: After 11:00 AM, daily room cleaning service will not be available.', 'active'),
(19, 'Multiple-Night Room Kit Refill', 'other', 'For guests staying multiple consecutive nights, complimentary bathroom kits (soaps, shampoo sachets, dental kits) and tea/coffee supplies are refilled upon daily morning housekeeping requests.', 'active')
ON DUPLICATE KEY UPDATE 
    `title`   = VALUES(`title`),
    `type`    = VALUES(`type`),
    `content` = VALUES(`content`),
    `status`  = VALUES(`status`);

SET FOREIGN_KEY_CHECKS = @OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS = @OLD_UNIQUE_CHECKS;
SET SQL_MODE = @OLD_SQL_MODE;
