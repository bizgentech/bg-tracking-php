-- =====================================================
-- BG Technologies Equipment Tracking System
-- Migration: Add Orders and Invoice System
-- =====================================================
-- Run this script on your MySQL database to add
-- the orders and invoice functionality.
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================
-- Table: orders
-- Stores order information for invoicing
-- =====================================================
CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_number` VARCHAR(50) NOT NULL,
    `order_date` DATE NOT NULL,
    `description` TEXT DEFAULT NULL,
    `status` ENUM('OPEN', 'CLOSED') NOT NULL DEFAULT 'OPEN',
    `total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `invoice_generated` TINYINT(1) NOT NULL DEFAULT 0,
    `invoice_sent_at` DATETIME DEFAULT NULL,
    `payment_terms` TEXT DEFAULT NULL,
    `commercial_terms` TEXT DEFAULT NULL,
    `warranty_info` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_orders_number` (`order_number`),
    KEY `idx_orders_status` (`status`),
    KEY `idx_orders_date` (`order_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Modify: equipment
-- Add order relationship and pricing fields
-- =====================================================
ALTER TABLE `equipment`
    ADD COLUMN `order_id` INT UNSIGNED DEFAULT NULL AFTER `notes`,
    ADD COLUMN `quantity` INT NOT NULL DEFAULT 1 AFTER `order_id`,
    ADD COLUMN `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `quantity`,
    ADD COLUMN `specs` TEXT DEFAULT NULL AFTER `model`,
    ADD KEY `idx_equipment_order` (`order_id`),
    ADD CONSTRAINT `fk_equipment_order` FOREIGN KEY (`order_id`)
        REFERENCES `orders` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- Sample Data (Optional)
-- =====================================================
-- Uncomment below to add sample order data

-- INSERT INTO `orders` (`order_number`, `order_date`, `description`, `payment_terms`, `commercial_terms`, `warranty_info`) VALUES
-- ('BG-001-2026', CURDATE(), 'Bi-weekly payment', 'Net 30', 'FOB Destination', '1 Year Limited Warranty');

-- =====================================================
-- Notes:
-- 1. Order numbers follow format: BG-XXX-YYYY
-- 2. Equipment can optionally be assigned to orders
-- 3. Total is calculated from equipment subtotals
-- 4. Invoice PDF is generated when order is closed
-- =====================================================
