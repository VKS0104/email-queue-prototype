CREATE DATABASE IF NOT EXISTS email_queue_db;
USE email_queue_db;

-- Main queue table
CREATE TABLE `email_jobs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `to_address` VARCHAR(255) NOT NULL,
    `to_name` VARCHAR(255) DEFAULT NULL,
    `subject` VARCHAR(500) NOT NULL,    
    `body_html` TEXT NOT NULL,
    `body_text` TEXT DEFAULT NULL,
    `status` ENUM('pending', 'processing', 'sent', 'failed', 'retrying') NOT NULL DEFAULT 'pending',
    `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `max_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 3,
    `last_error` TEXT DEFAULT NULL,
    `next_retry_at` DATETIME DEFAULT NULL,
    `idempotency_key` VARCHAR(64) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `sent_at` DATETIME DEFAULT NULL,
    INDEX `idx_status_retry` (`status`, `next_retry_at`),
    UNIQUE KEY `uk_idempotency` (`idempotency_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Audit log for debugging
CREATE TABLE `email_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `job_id` INT UNSIGNED NOT NULL,
    `event` ENUM('enqueued', 'processing', 'sent', 'failed', 'retry_scheduled') NOT NULL,
    `detail` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`job_id`) REFERENCES `email_jobs`(`id`) ON DELETE CASCADE,
    INDEX `idx_job_id` (`job_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
