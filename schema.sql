-- =====================================================
-- BG Technologies Equipment Tracking System
-- Database Schema and Seed Data
-- =====================================================
-- Run this script on your MySQL database to create
-- all required tables and initial data.
-- =====================================================

-- Set character set
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================
-- Table: users
-- Stores admin and client user accounts
-- =====================================================
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email` VARCHAR(255) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `role` ENUM('ADMIN', 'CLIENT') NOT NULL DEFAULT 'CLIENT',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_email` (`email`),
    KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: end_clients
-- Stores end client company information
-- =====================================================
DROP TABLE IF EXISTS `end_clients`;
CREATE TABLE `end_clients` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_name` VARCHAR(255) NOT NULL,
    `contact_person` VARCHAR(100) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_end_clients_company` (`company_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: equipment
-- Stores equipment tracking information
-- =====================================================
DROP TABLE IF EXISTS `equipment`;
CREATE TABLE `equipment` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand` VARCHAR(100) NOT NULL,
    `model` VARCHAR(100) NOT NULL,
    `serial_number` VARCHAR(100) NOT NULL,
    `end_client_id` INT UNSIGNED DEFAULT NULL,
    `end_client_user` VARCHAR(100) DEFAULT NULL,
    `deliver_to` VARCHAR(100) DEFAULT NULL,
    `arrival_date` DATE DEFAULT NULL,
    `estimated_delivery_date` DATE DEFAULT NULL,
    `actual_delivery_date` DATE DEFAULT NULL,
    `installer_name` VARCHAR(100) DEFAULT 'Joe Vega',
    `status` ENUM('IN_TRANSIT', 'RECEIVED', 'INSTALLING', 'READY_FOR_DELIVERY', 'OUT_FOR_DELIVERY', 'DELIVERED') NOT NULL DEFAULT 'IN_TRANSIT',
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_equipment_status` (`status`),
    KEY `idx_equipment_end_client` (`end_client_id`),
    KEY `idx_equipment_serial` (`serial_number`),
    KEY `idx_equipment_created` (`created_at`),
    CONSTRAINT `fk_equipment_end_client` FOREIGN KEY (`end_client_id`)
        REFERENCES `end_clients` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: status_history
-- Tracks all status changes for equipment
-- =====================================================
DROP TABLE IF EXISTS `status_history`;
CREATE TABLE `status_history` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `equipment_id` INT UNSIGNED NOT NULL,
    `status` ENUM('IN_TRANSIT', 'RECEIVED', 'INSTALLING', 'READY_FOR_DELIVERY', 'OUT_FOR_DELIVERY', 'DELIVERED') NOT NULL,
    `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `changed_by` INT UNSIGNED DEFAULT NULL,
    `notes` VARCHAR(500) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_status_history_equipment` (`equipment_id`),
    KEY `idx_status_history_changed_at` (`changed_at`),
    CONSTRAINT `fk_status_history_equipment` FOREIGN KEY (`equipment_id`)
        REFERENCES `equipment` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_status_history_user` FOREIGN KEY (`changed_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- SEED DATA
-- =====================================================

-- -----------------------------------------------------
-- Admin User
-- Email: admin@bgtechnologies.com
-- Password: Admin123!
-- -----------------------------------------------------
INSERT INTO `users` (`email`, `password_hash`, `name`, `role`) VALUES
('admin@bgtechnologies.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'BG Admin', 'ADMIN');

-- Note: The password hash above is a placeholder.
-- Generate new hashes using: password_hash('Admin123!', PASSWORD_DEFAULT)
-- For proper security, regenerate these hashes after deployment.

-- -----------------------------------------------------
-- PO Users (Client Role)
-- Default Password for all: PO123!
-- -----------------------------------------------------
INSERT INTO `users` (`email`, `password_hash`, `name`, `role`) VALUES
('claudia@positiveoutput.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Claudia Exposito', 'CLIENT'),
('yarell@positiveoutput.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Yarell Ramos', 'CLIENT'),
('omar@positiveoutput.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Omar Rodriguez', 'CLIENT');

-- -----------------------------------------------------
-- Sample End Clients
-- -----------------------------------------------------
INSERT INTO `end_clients` (`company_name`, `contact_person`) VALUES
('Acme Corporation', 'John Smith'),
('Global Tech Solutions', 'Sarah Johnson'),
('Metro Healthcare Systems', 'Michael Chen');

-- =====================================================
-- IMPORTANT: Password Hash Generation
-- =====================================================
-- The password hashes above are placeholders.
-- After importing this schema, run the following PHP
-- script to generate proper password hashes:
--
-- <?php
-- require_once 'config/database.php';
--
-- $passwords = [
--     'admin@bgtechnologies.com' => 'Admin123!',
--     'claudia@positiveoutput.com' => 'PO123!',
--     'yarell@positiveoutput.com' => 'PO123!',
--     'omar@positiveoutput.com' => 'PO123!'
-- ];
--
-- $pdo = db();
-- foreach ($passwords as $email => $password) {
--     $hash = password_hash($password, PASSWORD_DEFAULT);
--     $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
--     $stmt->execute([$hash, $email]);
--     echo "Updated: $email\n";
-- }
-- echo "Done!\n";
-- ?>
-- =====================================================
