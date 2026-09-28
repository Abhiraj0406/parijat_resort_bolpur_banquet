-- ==============================================================================
-- PARIJAT RESORT BOLPUR & BANQUET
-- Master Enterprise Database Schema & Initialization DDL
-- ==============================================================================
-- Engine        : MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.3+ (InnoDB)
-- Character Set : utf8mb4
-- Collation     : utf8mb4_unicode_ci
-- Timezone      : Asia/Kolkata (+05:30)
-- Description   : Complete relational schema supporting 19 resort units,
--                 multi-tier AC/Non-AC tariffs, multi-cuisine dining, banquet,
--                 media galleries, lead engine, SEO CMS, and admin RBAC.
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+05:30";
START TRANSACTION;

-- ==============================================================================
-- MODULE 1: ACCESS CONTROL & AUTHENTICATION
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- 1. TABLE: admins
-- Purpose: Back-office administration and front desk staff authentication.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `admins`;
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
-- Purpose: Master catalog of the 19 resort units mapped across 4 categories.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `room_categories`;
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
-- Purpose: Dynamic tariffs supporting Base, Weekend, and Peak Season pricing.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `room_rates`;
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
-- Purpose: HD photograph carousels and gallery slides assigned to each room type.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `room_images`;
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
-- Purpose: Master dictionary of amenities and icons available across the resort.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `amenities`;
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
-- Purpose: Many-to-many relationship mapping amenities to room categories.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `room_category_amenities`;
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
-- Purpose: Labanya's Heshel Ghar menu items (Bengali Thali, Chinese, Mughlai).
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `restaurant_items`;
CREATE TABLE `restaurant_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `category` VARCHAR(100) NOT NULL DEFAULT 'Bengali' COMMENT 'Bengali, Chinese, Mughlai, Tandoor, Beverages',
    `is_veg` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = Vegetarian, 0 = Non-Vegetarian',
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_menu_category_status` (`category`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 8. TABLE: restaurant_timings
-- Purpose: Daily operating hours for Breakfast, Thali Lunch, Snacks, and Dinner.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `restaurant_timings`;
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
-- Purpose: AC Banquet hall specifications, seating capacity, and lawn details.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `banquet_details`;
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
-- Purpose: Showcase photo gallery for banquet hall, conference setups, and lawns.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `banquet_images`;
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
-- Purpose: General resort amenities (Swimming Pool, Lawns, Parking, Reception).
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `facilities`;
CREATE TABLE `facilities` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `icon_class` VARCHAR(100) NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 12. TABLE: gallery
-- Purpose: Public photo gallery with category filtering & Lightbox presentation.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `gallery`;
CREATE TABLE `gallery` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `image_path` VARCHAR(255) NOT NULL,
    `caption` VARCHAR(200) NULL,
    `category` VARCHAR(80) NOT NULL DEFAULT 'Resort' COMMENT 'Resort, Rooms, Pool, Banquet, Dining, Reception',
    `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_gallery_cat_status` (`category`, `status`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==============================================================================
-- MODULE 6: BOOKINGS, RESERVATIONS & LEADS
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- 13. TABLE: booking_inquiries
-- Purpose: Online booking inquiry submissions from website forms & widgets.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `booking_inquiries`;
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
-- 14. TABLE: reservations
-- Purpose: Confirmed reservation audit log referenced by customer receipts.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `reservations`;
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
-- 15. TABLE: contact_inquiries
-- Purpose: Direct visitor inquiries submitted via Contact Us page.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `contact_inquiries`;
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
-- 16. TABLE: site_settings
-- Purpose: Global key-value store for resort contacts, management, and pool times.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `site_settings`;
CREATE TABLE `site_settings` (
    `setting_key` VARCHAR(100) PRIMARY KEY,
    `setting_value` TEXT NOT NULL,
    `description` VARCHAR(255) NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 17. TABLE: seo_settings
-- Purpose: Dynamic SEO meta titles, meta descriptions, and OG tags per route.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `seo_settings`;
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
-- 18. TABLE: policies
-- Purpose: 18 Guest guidelines, dining rules, pool regulations, and stay terms.
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `policies`;
CREATE TABLE `policies` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `type` ENUM('checkin', 'dining', 'pool', 'cancellation', 'stay', 'other') NOT NULL DEFAULT 'other',
    `content` TEXT NOT NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_policy_type_status` (`type`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 19. TABLE: social_links
-- Purpose: External social media profile connections (Facebook, Instagram, WA).
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `social_links`;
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
(1, 'superadmin', 'admin@parijatresortbolpur.com', '$2y$10$nOuIs5kJ7naTuTFkBy1veuK0kSxUWBefnp4zWC9/YL4whPrs8vPnm', 'Super Administrator', 'super', 'active'),
(2, 'staff', 'staff@parijatresortbolpur.com', '$2y$10$Kk91x62j81B8XbFf3Y.s9eN64fN.5m6G5w0hF6uF2E.R9pU0jL5iK', 'Front Desk Staff', 'staff', 'active')
ON DUPLICATE KEY UPDATE 
    `email`         = VALUES(`email`), 
    `password_hash` = VALUES(`password_hash`), 
    `name`          = VALUES(`name`), 
    `role`          = VALUES(`role`), 
    `status`        = VALUES(`status`);

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
