-- ============================================================================
-- BookNest College Library Management System
-- MySQL 8.0+ / MariaDB 10.4+ (XAMPP & phpMyAdmin Compatible)
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `booknest_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `booknest_db`;

SET NAMES utf8mb4;
-- Non-destructive schema initialization. Back up data before any upgrade.


-- ----------------------------------------------------------------------------
-- 1. Core Table: users (Admin & Student authentication accounts)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'student') NOT NULL DEFAULT 'student',
  `full_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `avatar_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending', 'active', 'inactive', 'suspended', 'rejected') NOT NULL DEFAULT 'pending',
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Core Table: members (Student academic & library membership records)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `members` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `membership_no` VARCHAR(40) NOT NULL,
  `enrollment_no` VARCHAR(50) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `department` VARCHAR(100) NOT NULL,
  `course` VARCHAR(100) NOT NULL,
  `class_year` VARCHAR(40) NOT NULL,
  `address` TEXT DEFAULT NULL,
  `gender` ENUM('Male', 'Female', 'Other', 'Prefer not to say') DEFAULT NULL,
  `date_of_birth` DATE DEFAULT NULL,
  `photo_path` VARCHAR(255) DEFAULT NULL,
  `membership_status` ENUM('pending', 'active', 'inactive', 'suspended', 'rejected') NOT NULL DEFAULT 'pending',
  `approved_by` INT UNSIGNED DEFAULT NULL,
  `approved_at` DATETIME DEFAULT NULL,
  `joined_date` DATE NOT NULL,
  `expiry_date` DATE DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_members_user_id` (`user_id`),
  UNIQUE KEY `uq_members_membership_no` (`membership_no`),
  UNIQUE KEY `uq_members_enrollment_no` (`enrollment_no`),
  KEY `idx_members_status` (`membership_status`),
  KEY `idx_members_department` (`department`),
  KEY `idx_members_full_name` (`full_name`),
  CONSTRAINT `fk_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_members_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Core Table: categories (Book classification categories)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Core Table: books (Library catalogue & copy inventory)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `books` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `isbn` VARCHAR(32) NOT NULL,
  `accession_no` VARCHAR(40) NOT NULL,
  `title` VARCHAR(220) NOT NULL,
  `author` VARCHAR(180) NOT NULL,
  `publisher` VARCHAR(160) DEFAULT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `publication_year` SMALLINT UNSIGNED DEFAULT NULL,
  `edition` VARCHAR(40) DEFAULT NULL,
  `language` VARCHAR(50) NOT NULL DEFAULT 'English',
  `pages` SMALLINT UNSIGNED DEFAULT NULL,
  `shelf_no` VARCHAR(40) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `cover_image` VARCHAR(255) DEFAULT NULL,
  `total_copies` INT UNSIGNED NOT NULL DEFAULT 1,
  `available_copies` INT UNSIGNED NOT NULL DEFAULT 1,
  `status` ENUM('active', 'archived') NOT NULL DEFAULT 'active',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_books_isbn` (`isbn`),
  UNIQUE KEY `uq_books_accession_no` (`accession_no`),
  KEY `idx_books_category` (`category_id`),
  KEY `idx_books_status_featured` (`status`, `is_featured`),
  KEY `idx_books_title` (`title`),
  KEY `idx_books_author` (`author`),
  KEY `idx_books_available` (`available_copies`),
  CONSTRAINT `fk_books_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_books_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_books_inventory` CHECK (`available_copies` <= `total_copies`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Core Table: issue_records (Borrowing, returns, renewals & fines)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `issue_records` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `receipt_no` VARCHAR(40) NOT NULL,
  `book_id` INT UNSIGNED NOT NULL,
  `member_id` INT UNSIGNED NOT NULL,
  `issued_by` INT UNSIGNED NOT NULL,
  `returned_to` INT UNSIGNED DEFAULT NULL,
  `issue_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `return_date` DATE DEFAULT NULL,
  `status` ENUM('issued', 'returned', 'overdue', 'lost') NOT NULL DEFAULT 'issued',
  `renewal_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `daily_fine_rate` DECIMAL(10, 2) NOT NULL DEFAULT 2.00,
  `fine_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `fine_paid` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `fine_status` ENUM('none', 'unpaid', 'partial', 'paid') NOT NULL DEFAULT 'none',
  `remarks` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_issue_receipt_no` (`receipt_no`),
  KEY `idx_issue_book` (`book_id`),
  KEY `idx_issue_member` (`member_id`),
  KEY `idx_issue_status_due` (`status`, `due_date`),
  KEY `idx_issue_dates` (`issue_date`, `return_date`),
  KEY `idx_issue_fine_status` (`fine_status`),
  CONSTRAINT `fk_issue_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_issue_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_issue_issued_by` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_issue_returned_to` FOREIGN KEY (`returned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_issue_fines` CHECK (`fine_amount` >= 0.00 AND `fine_paid` >= 0.00 AND `fine_paid` <= `fine_amount`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Core Table: reservations (Book reservation queue & hold allocation)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reservations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_code` VARCHAR(40) NOT NULL,
  `book_id` INT UNSIGNED NOT NULL,
  `member_id` INT UNSIGNED NOT NULL,
  `reservation_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('waiting', 'ready', 'fulfilled', 'cancelled', 'expired') NOT NULL DEFAULT 'waiting',
  `queue_position` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `ready_at` DATETIME DEFAULT NULL,
  `expires_at` DATETIME DEFAULT NULL,
  `fulfilled_issue_id` INT UNSIGNED DEFAULT NULL,
  `processed_by` INT UNSIGNED DEFAULT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reservations_code` (`reservation_code`),
  KEY `idx_reservations_book_status` (`book_id`, `status`, `queue_position`),
  KEY `idx_reservations_member_status` (`member_id`, `status`),
  KEY `idx_reservations_expires` (`status`, `expires_at`),
  CONSTRAINT `fk_reservations_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_reservations_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reservations_issue` FOREIGN KEY (`fulfilled_issue_id`) REFERENCES `issue_records` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_reservations_processed_by` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Supporting Table: renewal_requests (Student loan renewal workflow)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `renewal_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `issue_record_id` INT UNSIGNED NOT NULL,
  `member_id` INT UNSIGNED NOT NULL,
  `requested_days` TINYINT UNSIGNED NOT NULL DEFAULT 7,
  `current_due_date` DATE NOT NULL,
  `proposed_due_date` DATE NOT NULL,
  `reason` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  `admin_notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_renewal_issue` (`issue_record_id`),
  KEY `idx_renewal_member_status` (`member_id`, `status`),
  KEY `idx_renewal_status` (`status`),
  CONSTRAINT `fk_renewal_issue` FOREIGN KEY (`issue_record_id`) REFERENCES `issue_records` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_renewal_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_renewal_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Supporting Table: fine_payments (Manual full/partial payment history)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fine_payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_ref` VARCHAR(40) NOT NULL,
  `issue_record_id` INT UNSIGNED NOT NULL,
  `member_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10, 2) NOT NULL,
  `payment_method` ENUM('cash', 'upi_manual', 'card_pos', 'challan') NOT NULL DEFAULT 'cash',
  `payment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `received_by` INT UNSIGNED NOT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fine_payments_ref` (`payment_ref`),
  KEY `idx_fine_payments_issue` (`issue_record_id`),
  KEY `idx_fine_payments_member` (`member_id`),
  KEY `idx_fine_payments_date` (`payment_date`),
  CONSTRAINT `fk_fine_payments_issue` FOREIGN KEY (`issue_record_id`) REFERENCES `issue_records` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_fine_payments_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_fine_payments_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_fine_payment_amount` CHECK (`amount` > 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Supporting Table: settings (Configurable library rules & branding)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `setting_group` VARCHAR(40) NOT NULL DEFAULT 'general',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`),
  KEY `idx_settings_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Supporting Table: login_attempts (Security rate limiting)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `identifier` VARCHAR(150) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_success` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_lookup` (`identifier`, `ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Supporting Table: activity_logs (Audit & dashboard recent feed)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(60) NOT NULL,
  `entity_type` VARCHAR(40) DEFAULT NULL,
  `entity_id` INT UNSIGNED DEFAULT NULL,
  `description` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_created` (`created_at`),
  KEY `idx_activity_user` (`user_id`),
  CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. Supporting Table: contact_messages (Public inquiry submissions)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `subject` VARCHAR(180) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('unread', 'read', 'replied') NOT NULL DEFAULT 'unread',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_status` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Default Library Configuration Values
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
('college_name', 'College Library', 'branding'),
('library_name', 'BookNest Central Library', 'branding'),
('library_tagline', 'Academic Knowledge Repository & Circulation Portal', 'branding'),
('contact_email', 'library@example.test', 'contact'),
('contact_phone', 'Not configured', 'contact'),
('library_address', 'Set your library address in Admin Settings', 'contact'),
('opening_hours', 'Mon – Fri: 08:30 AM – 07:30 PM | Sat: 09:00 AM – 04:00 PM | Sun: Closed', 'contact'),
('currency_symbol', '₹', 'rules'),
('max_books_per_student', '3', 'rules'),
('borrowing_duration_days', '14', 'rules'),
('daily_overdue_fine', '2.00', 'rules'),
('max_renewals', '2', 'rules'),
('renewal_duration_days', '7', 'rules'),
('reservation_expiry_hours', '48', 'rules');

SET FOREIGN_KEY_CHECKS = 1;
