-- MRKJ Solutions Database Initialization Script
-- Normalized 5-table relational schema (MariaDB 10.4+ / MySQL 8.0+)
-- Note: Select your target database first in phpMyAdmin (e.g., InfinityFree prefixed DB or local mrkjsolutions_db).

-- CREATE DATABASE IF NOT EXISTS `mrkjsolutions_db`
--   CHARACTER SET utf8mb4
--   COLLATE utf8mb4_unicode_ci;
-- USE `mrkjsolutions_db`;

-- Drop tables in reverse dependency order for clean re-initialization
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `tickets`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `clients`;

-- Clients table: stores client companies/organizations
CREATE TABLE `clients` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(80) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_clients_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categories table: stores software support issue categories (admin-manageable)
CREATE TABLE `categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(40) NOT NULL,
    `description` VARCHAR(160) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Users table: stores registered client contacts and developer/admin accounts
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `client_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(80) NOT NULL,
    `email` VARCHAR(120) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_client_id` (`client_id`),
    CONSTRAINT `fk_users_client`
        FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tickets table: stores client software support requests linked to user, client, and category
CREATE TABLE `tickets` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `client_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `reference` VARCHAR(20) NOT NULL,
    `subject` VARCHAR(120) NOT NULL,
    `priority` ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL DEFAULT 'Medium',
    `status` ENUM('Open', 'In Progress', 'Resolved', 'Closed') NOT NULL DEFAULT 'Open',
    `requester_name` VARCHAR(80) NOT NULL,
    `requester_email` VARCHAR(120) NOT NULL,
    `description` TEXT NOT NULL,
    `screenshot` VARCHAR(255) DEFAULT NULL,
    `resolution_note` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tickets_reference` (`reference`),
    KEY `idx_tickets_user_id` (`user_id`),
    KEY `idx_tickets_client_id` (`client_id`),
    KEY `idx_tickets_category_id` (`category_id`),
    KEY `idx_tickets_status` (`status`),
    KEY `idx_tickets_priority` (`priority`),
    CONSTRAINT `fk_tickets_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_tickets_client`
        FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`)
        ON DELETE RESTRICT,
    CONSTRAINT `fk_tickets_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Activity logs table: records key security, CRUD, and administrative audit events
CREATE TABLE `activity_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `action` VARCHAR(50) NOT NULL,
    `details` VARCHAR(255) DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_activity_user_id` (`user_id`),
    KEY `idx_activity_created_at` (`created_at`),
    CONSTRAINT `fk_activity_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed client companies
INSERT INTO `clients` (`id`, `name`) VALUES
(1, 'MRKJ Solutions'),
(2, 'Acme Logistics'),
(3, 'Northstar Retail');

-- Seed software issue categories
INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Bug / Defect', 'Application errors, crashes, or unexpected behavior'),
(2, 'API / Integration', 'REST endpoints, webhooks, and third-party sync issues'),
(3, 'Performance', 'Slow queries, timeouts, or high resource usage'),
(4, 'UI / UX', 'Layout, responsiveness, or accessibility issues'),
(5, 'Account & Access', 'Authentication, SSO, permissions, or billing access'),
(6, 'Feature Request', 'New capability or workflow enhancement requests');

-- Seed demonstration accounts (password for all demo accounts: Password123!)
INSERT INTO `users` (`id`, `client_id`, `name`, `email`, `password_hash`, `role`) VALUES
(1, 1, 'Alex Mercer (Lead Dev)', 'admin@mrkjsolutions.local', '$2y$10$BuLSRei/rJ6kz78IJcFdT.Xl8xnnboPsVii5gwrka9xRs.62qkV5S', 'admin'),
(2, 2, 'Jordan Blake', 'j.blake@acmelogistics.com', '$2y$10$BuLSRei/rJ6kz78IJcFdT.Xl8xnnboPsVii5gwrka9xRs.62qkV5S', 'user'),
(3, 3, 'Elena Rostova', 'elena@northstarretail.io', '$2y$10$BuLSRei/rJ6kz78IJcFdT.Xl8xnnboPsVii5gwrka9xRs.62qkV5S', 'user');

-- Seed demonstration support tickets
INSERT INTO `tickets` (`id`, `user_id`, `client_id`, `category_id`, `reference`, `subject`, `priority`, `status`, `requester_name`, `requester_email`, `description`, `resolution_note`, `created_at`) VALUES
(1001, 2, 2, 2, 'MRKJ-1001', 'Webhook payload signature verification failing on v2.4', 'Critical', 'In Progress', 'Jordan Blake', 'j.blake@acmelogistics.com', 'Since upgrading to API v2.4, our HMAC-SHA256 webhook verification rejects order-sync events with HTTP 401.', 'Investigating header canonicalization changes in v2.4 webhook dispatcher.', '2026-11-20 09:15:00'),
(1002, 3, 3, 1, 'MRKJ-1002', 'Exported monthly invoice CSV drops leading zeros in ZIP codes', 'High', 'Open', 'Elena Rostova', 'elena@northstarretail.io', 'When downloading billing summaries from the reporting tab, 5-digit East Coast postal codes are truncated to 4 digits.', NULL, '2026-11-20 11:40:00'),
(1003, 2, 2, 3, 'MRKJ-1003', 'Dashboard analytics query times out for >50k records', 'High', 'Open', 'Jordan Blake', 'j.blake@acmelogistics.com', 'Filtering the annual audit log beyond 90 days causes a 30-second gateway timeout on the client portal.', NULL, '2026-11-20 14:22:00'),
(1004, 3, 3, 4, 'MRKJ-1004', 'Mobile navigation drawer overlaps filter dropdown on iOS Safari', 'Medium', 'Resolved', 'Elena Rostova', 'elena@northstarretail.io', 'On iOS Safari, opening the filter dropdown sits behind the collapsed navbar drawer.', 'Fixed z-index stacking context on the responsive navbar collapse so dropdown menus remain clickable.', '2026-11-19 16:05:00'),
(1005, 2, 2, 5, 'MRKJ-1005', 'SSO SAML metadata certificate renewal for tenant portal', 'Low', 'Closed', 'Jordan Blake', 'j.blake@acmelogistics.com', 'Uploaded updated IdP public certificate and needs verification across staging and production.', 'Confirmed new SAML certificate and verified single sign-on login flow.', '2026-11-19 10:30:00');

-- Seed initial activity log entries
INSERT INTO `activity_logs` (`user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 'TICKET_STATUS_UPDATED', 'Updated MRKJ-1004 status to Resolved', '127.0.0.1', '2026-11-19 16:30:00'),
(1, 'TICKET_STATUS_UPDATED', 'Updated MRKJ-1005 status to Closed', '127.0.0.1', '2026-11-19 11:00:00');
