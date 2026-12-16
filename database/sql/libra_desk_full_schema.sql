-- Libra Desk schema and starter catalogue for a NEW, EMPTY MySQL/MariaDB database.
-- No borrower/admin records, passwords, or existing application data are included.
-- Select the empty target database in phpMyAdmin before importing this file.
-- Do not import into the existing libra_desk_db unless it is empty.

SET NAMES utf8mb4;

CREATE TABLE `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `username` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NULL,
    `phone` VARCHAR(20) NULL,
    `address` TEXT NULL,
    `profile_photo_path` VARCHAR(255) NULL,
    `borrower_id` VARCHAR(255) NULL,
    `role` ENUM('Admin', 'Borrower') NOT NULL DEFAULT 'Borrower',
    `status` VARCHAR(255) NOT NULL DEFAULT 'Active',
    `password` VARCHAR(255) NOT NULL,
    `must_change_password` TINYINT(1) NOT NULL DEFAULT 0,
    `password_reset_by` BIGINT UNSIGNED NULL,
    `password_reset_at` TIMESTAMP NULL,
    `email_verified_at` TIMESTAMP NULL,
    `remember_token` VARCHAR(100) NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    `deleted_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `users_username_unique` (`username`),
    UNIQUE KEY `users_email_unique` (`email`),
    UNIQUE KEY `users_borrower_id_unique` (`borrower_id`),
    CONSTRAINT `users_password_reset_by_foreign`
        FOREIGN KEY (`password_reset_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'Active',
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    KEY `categories_name_index` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`id`, `name`, `description`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Information Technology', NULL, 'Active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
(2, 'Science', NULL, 'Active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
(3, 'Mathematics', NULL, 'Active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
(4, 'Literature', NULL, 'Active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
(5, 'History', NULL, 'Active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
(6, 'Business', NULL, 'Active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
(7, 'Education', NULL, 'Active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
(8, 'General Reference', NULL, 'Active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

CREATE TABLE `books` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `book_code` VARCHAR(64) NULL,
    `category_id` BIGINT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `author` VARCHAR(255) NOT NULL,
    `isbn` VARCHAR(11) NULL,
    `description` TEXT NULL,
    `publication_year` SMALLINT UNSIGNED NULL,
    `total_copies` INT UNSIGNED NOT NULL DEFAULT 0,
    `available_copies` INT UNSIGNED NOT NULL DEFAULT 0,
    `damaged_copies` INT UNSIGNED NOT NULL DEFAULT 0,
    `destroyed_copies` INT UNSIGNED NOT NULL DEFAULT 0,
    `lost_copies` INT UNSIGNED NOT NULL DEFAULT 0,
    `replacement_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `cover_image` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `books_book_code_unique` (`book_code`),
    UNIQUE KEY `books_isbn_unique` (`isbn`),
    KEY `idx_books_cat_title` (`category_id`, `title`),
    KEY `idx_books_avail` (`available_copies`),
    CONSTRAINT `books_category_id_foreign`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `borrowing_requests` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `borrower_id` BIGINT UNSIGNED NOT NULL,
    `book_id` BIGINT UNSIGNED NOT NULL,
    `request_date` TIMESTAMP NOT NULL,
    `requested_borrowing_date` DATE NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'Pending',
    `notes` TEXT NULL,
    `rejection_reason` TEXT NULL,
    `reviewed_by` BIGINT UNSIGNED NULL,
    `reviewed_at` TIMESTAMP NULL,
    `released_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    KEY `idx_breq_borrower_status` (`borrower_id`, `status`),
    KEY `idx_breq_status_created` (`status`, `created_at`),
    KEY `borrowing_requests_borrower_status_index` (`borrower_id`, `status`),
    CONSTRAINT `borrowing_requests_borrower_id_foreign`
        FOREIGN KEY (`borrower_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `borrowing_requests_book_id_foreign`
        FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `borrowing_requests_reviewed_by_foreign`
        FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `borrowings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `request_id` BIGINT UNSIGNED NULL,
    `borrower_id` BIGINT UNSIGNED NOT NULL,
    `book_id` BIGINT UNSIGNED NOT NULL,
    `borrowed_date` TIMESTAMP NOT NULL,
    `due_date` DATE NOT NULL,
    `returned_date` TIMESTAMP NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'Borrowed',
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `borrowings_request_id_unique` (`request_id`),
    KEY `idx_brw_borrower_status` (`borrower_id`, `status`),
    KEY `idx_brw_status_due` (`status`, `due_date`),
    KEY `borrowings_borrower_returned_date_index` (`borrower_id`, `returned_date`),
    CONSTRAINT `borrowings_request_id_foreign`
        FOREIGN KEY (`request_id`) REFERENCES `borrowing_requests` (`id`) ON DELETE SET NULL,
    CONSTRAINT `borrowings_borrower_id_foreign`
        FOREIGN KEY (`borrower_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `borrowings_book_id_foreign`
        FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `return_requests` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `borrowing_id` BIGINT UNSIGNED NOT NULL,
    `request_date` TIMESTAMP NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'Pending',
    `book_condition` VARCHAR(30) NULL,
    `notes` TEXT NULL,
    `condition_notes` VARCHAR(255) NULL,
    `damage_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `overdue_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `processed_by` BIGINT UNSIGNED NULL,
    `processed_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    KEY `return_requests_status_borrowing_index` (`status`, `borrowing_id`),
    KEY `idx_ret_status_created` (`status`, `created_at`),
    CONSTRAINT `return_requests_borrowing_id_foreign`
        FOREIGN KEY (`borrowing_id`) REFERENCES `borrowings` (`id`) ON DELETE CASCADE,
    CONSTRAINT `return_requests_processed_by_foreign`
        FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `fines` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `borrowing_id` BIGINT UNSIGNED NOT NULL,
    `borrower_id` BIGINT UNSIGNED NOT NULL,
    `fine_type` ENUM('Overdue', 'Damaged', 'Destroyed', 'Lost', 'Other') NULL,
    `reason` TEXT NULL,
    `overdue_days` INT UNSIGNED NOT NULL DEFAULT 0,
    `amount` DECIMAL(10,2) NOT NULL,
    `status` ENUM('Unpaid', 'Pending Verification', 'Paid', 'Rejected', 'Waived') NOT NULL DEFAULT 'Unpaid',
    `paid_at` TIMESTAMP NULL,
    `paid_to` BIGINT UNSIGNED NULL,
    `receipt_number` VARCHAR(64) NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `fines_receipt_number_unique` (`receipt_number`),
    KEY `idx_fines_borrower_status` (`borrower_id`, `status`),
    KEY `idx_fines_status_created` (`status`, `created_at`),
    CONSTRAINT `fines_borrowing_id_foreign`
        FOREIGN KEY (`borrowing_id`) REFERENCES `borrowings` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fines_borrower_id_foreign`
        FOREIGN KEY (`borrower_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fines_paid_to_foreign`
        FOREIGN KEY (`paid_to`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
    `id` VARCHAR(255) NOT NULL,
    `user_id` BIGINT UNSIGNED NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` TEXT NULL,
    `payload` LONGTEXT NOT NULL,
    `last_activity` INT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `sessions_user_id_index` (`user_id`),
    KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache` (
    `key` VARCHAR(255) NOT NULL,
    `value` MEDIUMTEXT NOT NULL,
    `expiration` BIGINT NOT NULL,
    PRIMARY KEY (`key`),
    KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
    `key` VARCHAR(255) NOT NULL,
    `owner` VARCHAR(255) NOT NULL,
    `expiration` BIGINT NOT NULL,
    PRIMARY KEY (`key`),
    KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `queue` VARCHAR(255) NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `attempts` SMALLINT UNSIGNED NOT NULL,
    `reserved_at` INT UNSIGNED NULL,
    `available_at` INT UNSIGNED NOT NULL,
    `created_at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
    `id` VARCHAR(255) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `total_jobs` INT NOT NULL,
    `pending_jobs` INT NOT NULL,
    `failed_jobs` INT NOT NULL,
    `failed_job_ids` LONGTEXT NOT NULL,
    `options` MEDIUMTEXT NULL,
    `cancelled_at` INT NULL,
    `created_at` INT NOT NULL,
    `finished_at` INT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `uuid` VARCHAR(255) NOT NULL,
    `connection` VARCHAR(255) NOT NULL,
    `queue` VARCHAR(255) NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `exception` LONGTEXT NOT NULL,
    `failed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
    KEY `failed_jobs_connection_queue_failed_at_index` (`connection`, `queue`, `failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `circulation_settings` (
    `id` INT UNSIGNED NOT NULL,
    `borrowing_limit` INT UNSIGNED NOT NULL DEFAULT 3,
    `borrowing_days` INT UNSIGNED NOT NULL DEFAULT 3,
    `overdue_rate` DECIMAL(10,2) NOT NULL DEFAULT 5.00,
    `require_borrowing_approval` TINYINT(1) NOT NULL DEFAULT 1,
    `require_return_confirmation` TINYINT(1) NOT NULL DEFAULT 1,
    `exclude_weekends` TINYINT(1) NOT NULL DEFAULT 1,
    `block_unpaid_fines` TINYINT(1) NOT NULL DEFAULT 0,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `library_settings` (
    `id` INT UNSIGNED NOT NULL,
    `library_name` VARCHAR(255) NOT NULL DEFAULT 'Libra Desk Library Management System',
    `logo_path` VARCHAR(255) NULL,
    `address` TEXT NULL,
    `contact_number` VARCHAR(40) NULL,
    `email_address` VARCHAR(255) NULL,
    `librarian_name` VARCHAR(255) NULL,
    `opening_time` TIME NULL,
    `closing_time` TIME NULL,
    `operating_days` JSON NOT NULL,
    `gcash_account_name` VARCHAR(255) NULL,
    `gcash_account_number` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `fine_settings` (
    `id` INT UNSIGNED NOT NULL,
    `damaged_book_fine` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `destroyed_book_fine` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `lost_book_fine` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `use_replacement_cost_for_destroyed` TINYINT(1) NOT NULL DEFAULT 1,
    `use_replacement_cost_for_lost` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `report_settings` (
    `id` INT UNSIGNED NOT NULL,
    `report_header` VARCHAR(255) NOT NULL DEFAULT 'Libra Desk',
    `show_library_logo` TINYINT(1) NOT NULL DEFAULT 1,
    `librarian_name` VARCHAR(255) NULL,
    `show_signature_section` TINYINT(1) NOT NULL DEFAULT 1,
    `paper_size` VARCHAR(20) NOT NULL DEFAULT 'A4',
    `orientation` VARCHAR(20) NOT NULL DEFAULT 'Portrait',
    `date_format` VARCHAR(30) NOT NULL DEFAULT 'm/d/Y',
    `time_format` VARCHAR(30) NOT NULL DEFAULT 'h:i:s A',
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `system_settings` (
    `id` INT UNSIGNED NOT NULL,
    `system_name` VARCHAR(255) NOT NULL DEFAULT 'Libra Desk Library Management System',
    `timezone` VARCHAR(64) NOT NULL DEFAULT 'Asia/Manila',
    `currency` VARCHAR(8) NOT NULL DEFAULT 'PHP',
    `allow_borrower_registration` TINYINT(1) NOT NULL DEFAULT 1,
    `default_borrower_status` VARCHAR(20) NOT NULL DEFAULT 'Active',
    `maintenance_mode` TINYINT(1) NOT NULL DEFAULT 0,
    `low_stock_threshold` SMALLINT UNSIGNED NOT NULL DEFAULT 5,
    `reminder_days_before` JSON NOT NULL,
    `reminder_send_time` TIME NOT NULL DEFAULT '08:00:00',
    `overdue_reminder_interval_days` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `admin_notification_preferences` JSON NOT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `backup_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL,
    `operation` VARCHAR(20) NOT NULL,
    `file_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `file_size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `checksum` VARCHAR(64) NULL,
    `status` VARCHAR(20) NOT NULL,
    `message` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `backup_logs_operation_created_at_index` (`operation`, `created_at`),
    CONSTRAINT `backup_logs_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activity_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL,
    `action` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `metadata` JSON NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `activity_logs_created_at_index` (`created_at`),
    KEY `idx_logs_user_created` (`user_id`, `created_at`),
    CONSTRAINT `activity_logs_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_settings` (
    `user_id` BIGINT UNSIGNED NOT NULL,
    `account_preferences` JSON NOT NULL,
    `notification_preferences` JSON NOT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`user_id`),
    CONSTRAINT `user_settings_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `event_key` VARCHAR(255) NOT NULL,
    `type` VARCHAR(50) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `read_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `user_notifications_event_key_unique` (`event_key`),
    KEY `user_notifications_user_id_read_at_index` (`user_id`, `read_at`),
    KEY `user_notifications_recent_user_created_at_index` (`user_id`, `created_at`),
    CONSTRAINT `user_notifications_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `fine_payments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `fine_id` BIGINT UNSIGNED NOT NULL,
    `borrower_id` BIGINT UNSIGNED NOT NULL,
    `payment_method` VARCHAR(20) NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `reference_number` VARCHAR(255) NULL,
    `proof_path` VARCHAR(255) NULL,
    `status` VARCHAR(30) NOT NULL,
    `submitted_at` TIMESTAMP NULL,
    `verified_at` TIMESTAMP NULL,
    `verified_by` BIGINT UNSIGNED NULL,
    `rejection_reason` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    KEY `fine_payments_fine_id_status_index` (`fine_id`, `status`),
    KEY `fine_payments_borrower_id_status_index` (`borrower_id`, `status`),
    KEY `fine_payments_fine_submitted_id_index` (`fine_id`, `submitted_at`, `id`),
    KEY `fine_payments_borrower_submitted_id_index` (`borrower_id`, `submitted_at`, `id`),
    CONSTRAINT `fine_payments_fine_id_foreign`
        FOREIGN KEY (`fine_id`) REFERENCES `fines` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fine_payments_borrower_id_foreign`
        FOREIGN KEY (`borrower_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fine_payments_verified_by_foreign`
        FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email_verifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `verification_code` VARCHAR(255) NOT NULL,
    `expires_at` TIMESTAMP NOT NULL,
    `last_sent_at` TIMESTAMP NULL,
    `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `email_verifications_user_id_unique` (`user_id`),
    KEY `email_verifications_expires_at_index` (`expires_at`),
    CONSTRAINT `email_verifications_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `remember_tokens` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `selector` VARCHAR(32) NOT NULL,
    `token_hash` VARCHAR(64) NOT NULL,
    `expires_at` TIMESTAMP NOT NULL,
    `last_used_at` TIMESTAMP NULL,
    `revoked_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `remember_tokens_selector_unique` (`selector`),
    KEY `remember_tokens_user_id_revoked_at_index` (`user_id`, `revoked_at`),
    CONSTRAINT `remember_tokens_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `return_request_images` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `return_request_id` BIGINT UNSIGNED NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `uploaded_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `return_request_images_file_path_unique` (`file_path`),
    KEY `return_request_images_return_request_id_id_index` (`return_request_id`, `id`),
    CONSTRAINT `return_request_images_return_request_id_foreign`
        FOREIGN KEY (`return_request_id`) REFERENCES `return_requests` (`id`) ON DELETE CASCADE,
    CONSTRAINT `return_request_images_uploaded_by_foreign`
        FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `migrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration` VARCHAR(255) NOT NULL,
    `batch` INT NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `circulation_settings`
    (`id`, `borrowing_limit`, `borrowing_days`, `overdue_rate`, `require_borrowing_approval`,
     `require_return_confirmation`, `exclude_weekends`, `block_unpaid_fines`, `updated_at`)
VALUES (1, 3, 3, 5.00, 1, 1, 1, 0, CURRENT_TIMESTAMP);

INSERT INTO `library_settings`
    (`id`, `library_name`, `operating_days`, `created_at`, `updated_at`)
VALUES
    (1, 'Libra Desk Library Management System',
     JSON_ARRAY('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'),
     CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

INSERT INTO `fine_settings`
    (`id`, `damaged_book_fine`, `destroyed_book_fine`, `lost_book_fine`,
     `use_replacement_cost_for_destroyed`, `use_replacement_cost_for_lost`, `created_at`, `updated_at`)
VALUES (1, 0.00, 0.00, 0.00, 1, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

INSERT INTO `report_settings`
    (`id`, `report_header`, `show_library_logo`, `show_signature_section`,
     `paper_size`, `orientation`, `date_format`, `time_format`, `created_at`, `updated_at`)
VALUES (1, 'Libra Desk', 1, 1, 'A4', 'Portrait', 'm/d/Y', 'h:i:s A',
        CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

INSERT INTO `system_settings`
    (`id`, `reminder_days_before`, `admin_notification_preferences`, `created_at`, `updated_at`)
VALUES (
    1,
    JSON_ARRAY(1),
    JSON_OBJECT(
        'new_borrowing_requests', TRUE,
        'new_return_requests', TRUE,
        'overdue_books', TRUE,
        'low_book_inventory', TRUE,
        'new_borrower_registration', TRUE,
        'fine_payment_updates', TRUE,
        'damaged_book_alerts', TRUE,
        'destroyed_book_alerts', TRUE,
        'lost_book_alerts', TRUE,
        'automatic_due_date_reminders', TRUE
    ),
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
);

INSERT INTO `migrations` (`migration`, `batch`) VALUES
('0001_01_01_000000_create_users_table', 1),
('0001_01_01_000001_create_cache_table', 1),
('0001_01_01_000002_create_jobs_table', 1),
('2026_12_14_000000_add_account_notification_storage', 1),
('2026_12_14_000001_add_book_code_to_books_table', 1),
('2026_12_14_000002_shorten_book_isbn_to_11_digits', 1),
('2026_12_14_000003_add_extended_settings', 1),
('2026_12_15_000000_add_borrower_payment_and_chat_features', 1),
('2026_12_16_000000_add_category_status_and_activity_log_index', 1),
('2026_12_16_000000_drop_chat_tables', 1),
('2026_12_16_000001_add_circulation_performance_indexes', 1),
('2026_12_16_000001_add_receipt_number_to_fines_table', 1),
('2026_12_16_000002_add_email_verification_storage', 1),
('2026_12_16_000002_add_performance_indexes', 1),
('2026_12_16_000003_add_remember_tokens_and_password_reset_flags', 1),
('2026_12_16_000003_create_return_request_images_table', 1),
('2026_12_16_000004_add_uploader_to_return_request_images', 1),
('2026_12_16_000005_add_soft_deletes_to_users_table', 1);

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `active_borrowings_list` AS
SELECT
    `br`.`id` AS `id`,
    CONCAT('BOR-', `br`.`id`) AS `transactionId`,
    `br`.`borrower_id` AS `userId`,
    `u`.`borrower_id` AS `borrowerId`,
    `u`.`name` AS `borrowerName`,
    `u`.`username` AS `username`,
    `u`.`phone` AS `contact`,
    `br`.`book_id` AS `bookId`,
    `b`.`title` AS `bookTitle`,
    `br`.`borrowed_date` AS `borrowedDate`,
    `br`.`due_date` AS `dueDate`,
    TO_DAYS(`br`.`due_date`) - TO_DAYS(CURDATE()) AS `remainingDays`,
    GREATEST(TO_DAYS(CURDATE()) - TO_DAYS(`br`.`due_date`), 0) AS `overdueDays`,
    CASE
        WHEN `br`.`due_date` < CURDATE() THEN 'Overdue'
        WHEN `br`.`due_date` = CURDATE() THEN 'Due Today'
        WHEN `br`.`due_date` <= CURDATE() + INTERVAL 3 DAY THEN 'Due Soon'
        ELSE 'Borrowed'
    END AS `status`
FROM `borrowings` AS `br`
JOIN `users` AS `u` ON `br`.`borrower_id` = `u`.`id`
JOIN `books` AS `b` ON `br`.`book_id` = `b`.`id`
WHERE `br`.`returned_date` IS NULL;

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `active_borrowings_summary` AS
SELECT
    COUNT(*) AS `activeBorrowings`,
    COUNT(CASE WHEN `status` = 'Due Today' THEN 1 END) AS `dueToday`,
    COUNT(CASE WHEN `status` = 'Due Soon' THEN 1 END) AS `dueSoon`,
    COUNT(CASE WHEN `status` = 'Overdue' THEN 1 END) AS `overdue`
FROM `active_borrowings_list`;

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `admin_dashboard_summary` AS
SELECT
    (SELECT COALESCE(SUM(`total_copies`), 0) FROM `books`) AS `totalBooks`,
    (SELECT COALESCE(SUM(`available_copies`), 0) FROM `books`) AS `availableBooks`,
    (SELECT COUNT(*) FROM `borrowings` WHERE `returned_date` IS NULL) AS `borrowedBooks`,
    (SELECT COUNT(*) FROM `borrowings` WHERE `returned_date` IS NULL AND `due_date` < CURDATE()) AS `overdueBooks`,
    (SELECT COUNT(*) FROM `users` WHERE `role` = 'Borrower' AND `deleted_at` IS NULL) AS `totalBorrowers`,
    (SELECT COUNT(*) FROM `borrowing_requests` WHERE `status` = 'Pending') AS `pendingBorrowingRequests`,
    (SELECT COUNT(*) FROM `return_requests` WHERE `status` = 'Pending') AS `pendingReturnRequests`,
    (SELECT COALESCE(SUM(`amount`), 0) FROM `fines` WHERE `status` = 'Unpaid') AS `outstandingFines`;

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `borrower_borrowing_history` AS
SELECT
    `br`.`id` AS `id`,
    `br`.`borrower_id` AS `userId`,
    `u`.`borrower_id` AS `borrowerId`,
    `u`.`name` AS `borrowerName`,
    `u`.`username` AS `username`,
    `b`.`title` AS `bookTitle`,
    `br`.`borrowed_date` AS `borrowedDate`,
    `br`.`due_date` AS `dueDate`,
    `br`.`returned_date` AS `returnedDate`,
    CASE
        WHEN `br`.`returned_date` IS NOT NULL THEN 'Returned'
        WHEN `br`.`due_date` < CURDATE() THEN 'Overdue'
        ELSE 'Borrowed'
    END AS `status`
FROM `borrowings` AS `br`
JOIN `users` AS `u` ON `br`.`borrower_id` = `u`.`id`
JOIN `books` AS `b` ON `br`.`book_id` = `b`.`id`
WHERE `u`.`role` = 'Borrower';

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `borrower_fines_details` AS
SELECT
    `f`.`id` AS `id`,
    `f`.`borrower_id` AS `userId`,
    `u`.`borrower_id` AS `borrowerId`,
    `u`.`name` AS `borrowerName`,
    `u`.`username` AS `username`,
    `b`.`title` AS `bookTitle`,
    `f`.`amount` AS `amount`,
    `f`.`reason` AS `reason`,
    `f`.`status` AS `status`,
    `f`.`created_at` AS `createdAt`,
    `f`.`paid_at` AS `paidAt`
FROM `fines` AS `f`
JOIN `users` AS `u` ON `f`.`borrower_id` = `u`.`id`
JOIN `borrowings` AS `br` ON `f`.`borrowing_id` = `br`.`id`
JOIN `books` AS `b` ON `br`.`book_id` = `b`.`id`
WHERE `u`.`role` = 'Borrower';

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `borrower_management_list` AS
SELECT
    `u`.`id` AS `id`,
    `u`.`borrower_id` AS `borrowerId`,
    `u`.`name` AS `fullName`,
    `u`.`username` AS `username`,
    `u`.`phone` AS `contact`,
    CAST(`u`.`created_at` AS DATE) AS `registeredDate`,
    (SELECT COUNT(*) FROM `borrowings` AS `b`
     WHERE `b`.`borrower_id` = `u`.`id` AND `b`.`returned_date` IS NULL) AS `activeBorrowings`,
    (SELECT COUNT(*) FROM `borrowings` AS `b`
     WHERE `b`.`borrower_id` = `u`.`id` AND `b`.`returned_date` IS NULL AND `b`.`due_date` < CURDATE()) AS `overdueBooks`,
    (SELECT COALESCE(SUM(`f`.`amount`), 0) FROM `fines` AS `f`
     WHERE `f`.`borrower_id` = `u`.`id` AND `f`.`status` = 'Unpaid') AS `fines`,
    `u`.`status` AS `status`
FROM `users` AS `u`
WHERE `u`.`role` = 'Borrower' AND `u`.`deleted_at` IS NULL;

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `borrower_management_summary` AS
SELECT
    COUNT(*) AS `totalBorrowers`,
    COUNT(CASE WHEN `status` = 'Active' THEN 1 END) AS `activeBorrowers`,
    COUNT(CASE WHEN `status` = 'Inactive' THEN 1 END) AS `inactiveBorrowers`,
    COUNT(CASE WHEN `overdueBooks` > 0 THEN 1 END) AS `borrowersWithOverdueBooks`
FROM `borrower_management_list`;

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `borrowing_requests_list` AS
SELECT
    `br`.`id` AS `id`,
    CONCAT('REQ-', `br`.`id`) AS `requestId`,
    `br`.`borrower_id` AS `userId`,
    `u`.`borrower_id` AS `borrowerId`,
    `u`.`name` AS `borrowerName`,
    `u`.`username` AS `username`,
    `br`.`book_id` AS `bookId`,
    `b`.`title` AS `bookTitle`,
    CAST(`br`.`request_date` AS DATE) AS `requestDate`,
    `b`.`available_copies` AS `availableCopies`,
    (SELECT COUNT(*) FROM `borrowings` AS `bo`
     WHERE `bo`.`borrower_id` = `br`.`borrower_id` AND `bo`.`returned_date` IS NULL) AS `activeBorrowings`,
    (SELECT COUNT(*) FROM `borrowing_requests` AS `r`
     WHERE `r`.`borrower_id` = `br`.`borrower_id` AND `r`.`status` = 'Approved') AS `reservedBorrowings`,
    `cs`.`borrowing_limit` AS `borrowingLimit`,
    `br`.`status` AS `status`,
    `br`.`notes` AS `notes`,
    `br`.`rejection_reason` AS `rejectionReason`,
    `br`.`released_at` AS `releasedAt`
FROM `borrowing_requests` AS `br`
JOIN `users` AS `u` ON `br`.`borrower_id` = `u`.`id`
JOIN `books` AS `b` ON `br`.`book_id` = `b`.`id`
JOIN `circulation_settings` AS `cs` ON `cs`.`id` = 1;

-- One sample title for each category, using ISBN-10 values that fit books.isbn.
-- Keep this block in sync with database/sql/seed_books_by_category.sql.
DROP TEMPORARY TABLE IF EXISTS `seed_books`;
CREATE TEMPORARY TABLE `seed_books` (
    `category_id` BIGINT UNSIGNED NOT NULL,
    `category_name` VARCHAR(255) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `author` VARCHAR(255) NOT NULL,
    `isbn` VARCHAR(11) NOT NULL,
    `publication_year` INT NOT NULL,
    `description` TEXT NOT NULL
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `seed_books`
    (`category_id`, `category_name`, `title`, `author`, `isbn`, `publication_year`, `description`)
VALUES
    (1, 'Information Technology', 'The C Programming Language',
     'Brian W. Kernighan and Dennis M. Ritchie', '0131103628', 1988,
     'The classic guide to the C programming language and its standard library.'),
    (2, 'Science', 'A Brief History of Time', 'Stephen Hawking',
     '0553380168', 1998,
     'An accessible introduction to cosmology, black holes, and the nature of time.'),
    (3, 'Mathematics', 'Calculus', 'James Stewart',
     '0538497815', 2012,
     'A calculus textbook covering differential and integral calculus.'),
    (4, 'Literature', 'Pride and Prejudice', 'Jane Austen',
     '0141439513', 2003,
     'A novel about Elizabeth Bennet, Mr. Darcy, and the risks of first impressions.'),
    (5, 'History', 'Sapiens: A Brief History of Humankind', 'Yuval Noah Harari',
     '0062316117', 2018,
     'A broad history of humankind, from early humans to the modern era.'),
    (6, 'Business', 'The Lean Startup', 'Eric Ries',
     '0307887898', 2011,
     'A method for developing businesses and products through validated learning.'),
    (7, 'Education', 'Pedagogy of the Oppressed', 'Paulo Freire',
     '0826412769', 2000,
     'A foundational work on education, dialogue, and critical pedagogy.'),
    (8, 'General Reference', 'Merriam-Webster''s Collegiate Dictionary',
     'Merriam-Webster, Inc.', '0877798095', 2003,
     'An English-language collegiate dictionary with definitions and usage guidance.');

INSERT INTO `books`
    (`category_id`, `title`, `author`, `isbn`, `description`, `publication_year`,
     `total_copies`, `available_copies`, `cover_image`, `created_at`, `updated_at`,
     `damaged_copies`, `destroyed_copies`, `replacement_cost`, `book_code`, `lost_copies`)
SELECT
    c.`id`,
    s.`title`,
    s.`author`,
    s.`isbn`,
    s.`description`,
    s.`publication_year`,
    5,
    5,
    CONCAT('https://covers.openlibrary.org/b/isbn/', s.`isbn`, '-L.jpg'),
    NOW(),
    NOW(),
    0,
    0,
    500.00,
    CONCAT('LD-BK-', UPPER(MD5(CONCAT(s.`category_id`, ':', s.`isbn`)))),
    0
FROM `seed_books` AS s
JOIN `categories` AS c
    ON c.`id` = s.`category_id`
   AND LOWER(CONVERT(c.`name` USING utf8mb4)) COLLATE utf8mb4_general_ci
       = LOWER(CONVERT(s.`category_name` USING utf8mb4)) COLLATE utf8mb4_general_ci
WHERE NOT EXISTS (
    SELECT 1
    FROM `books` AS b
    WHERE CONVERT(REPLACE(COALESCE(b.`isbn`, ''), '-', '') USING utf8mb4) COLLATE utf8mb4_general_ci
              = CONVERT(s.`isbn` USING utf8mb4) COLLATE utf8mb4_general_ci
       OR LOWER(CONVERT(TRIM(b.`title`) USING utf8mb4)) COLLATE utf8mb4_general_ci
              = LOWER(CONVERT(TRIM(s.`title`) USING utf8mb4)) COLLATE utf8mb4_general_ci
       OR BINARY b.`book_code`
              = BINARY CONCAT('LD-BK-', UPPER(MD5(CONCAT(s.`category_id`, ':', s.`isbn`))))
);

SELECT c.`id`, c.`name`
FROM `categories` AS c
LEFT JOIN `books` AS b ON b.`category_id` = c.`id`
WHERE b.`id` IS NULL
ORDER BY c.`id`;

DROP TEMPORARY TABLE `seed_books`;

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `borrowing_requests_summary` AS
SELECT
    COUNT(*) AS `totalRequests`,
    COUNT(CASE WHEN `status` = 'Pending' THEN 1 END) AS `pendingRequests`,
    COUNT(CASE WHEN `status` = 'Approved' THEN 1 END) AS `approvedRequests`,
    COUNT(CASE WHEN `status` = 'Rejected' THEN 1 END) AS `rejectedRequests`,
    COUNT(CASE WHEN `status` = 'Released' THEN 1 END) AS `releasedRequests`
FROM `borrowing_requests`;

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `damaged_destroyed_books_list` AS
SELECT
    `id`, `title`, `author`,
    `total_copies` AS `totalCopies`,
    `available_copies` AS `availableCopies`,
    `damaged_copies` AS `damagedCopies`,
    `destroyed_copies` AS `destroyedCopies`,
    `replacement_cost` AS `replacementCost`
FROM `books`
WHERE `damaged_copies` > 0 OR `destroyed_copies` > 0;

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `fines_management_list` AS
SELECT
    `f`.`id` AS `id`,
    CONCAT('FINE-', `f`.`id`) AS `fineId`,
    `f`.`borrower_id` AS `userId`,
    `f`.`borrowing_id` AS `borrowingId`,
    `u`.`borrower_id` AS `borrowerId`,
    `u`.`name` AS `borrowerName`,
    `u`.`username` AS `username`,
    `b`.`title` AS `bookTitle`,
    `f`.`fine_type` AS `fineType`,
    `f`.`reason` AS `reason`,
    `f`.`overdue_days` AS `overdueDays`,
    `f`.`amount` AS `amount`,
    `f`.`status` AS `status`,
    `f`.`created_at` AS `assessedDate`,
    `f`.`paid_at` AS `paidDate`,
    `f`.`paid_to` AS `paidTo`
FROM `fines` AS `f`
JOIN `users` AS `u` ON `f`.`borrower_id` = `u`.`id`
JOIN `borrowings` AS `br` ON `f`.`borrowing_id` = `br`.`id`
JOIN `books` AS `b` ON `br`.`book_id` = `b`.`id`;

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `fines_management_summary` AS
SELECT
    COALESCE(SUM(`amount`), 0) AS `totalAssessedFines`,
    COALESCE(SUM(CASE WHEN `status` = 'Paid' THEN `amount` ELSE 0 END), 0) AS `totalPaidFines`,
    COALESCE(SUM(CASE WHEN `status` = 'Unpaid' THEN `amount` ELSE 0 END), 0) AS `totalUnpaidFines`,
    COALESCE(SUM(CASE WHEN `status` = 'Waived' THEN `amount` ELSE 0 END), 0) AS `totalWaivedFines`
FROM `fines`;

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `overdue_books_list` AS
SELECT
    `ab`.`id` AS `id`,
    `ab`.`transactionId` AS `transactionId`,
    `ab`.`userId` AS `userId`,
    `ab`.`borrowerId` AS `borrowerId`,
    `ab`.`borrowerName` AS `borrowerName`,
    `ab`.`username` AS `username`,
    `ab`.`contact` AS `contact`,
    `ab`.`bookId` AS `bookId`,
    `ab`.`bookTitle` AS `bookTitle`,
    `ab`.`borrowedDate` AS `borrowedDate`,
    `ab`.`dueDate` AS `dueDate`,
    `ab`.`remainingDays` AS `remainingDays`,
    `ab`.`overdueDays` AS `overdueDays`,
    `ab`.`status` AS `status`,
    `ab`.`overdueDays` * `cs`.`overdue_rate` AS `estimatedFine`
FROM `active_borrowings_list` AS `ab`
JOIN `circulation_settings` AS `cs` ON `cs`.`id` = 1
WHERE `ab`.`overdueDays` > 0;

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `overdue_books_summary` AS
SELECT
    COUNT(*) AS `totalOverdueBooks`,
    COUNT(DISTINCT `userId`) AS `affectedBorrowers`,
    COALESCE(SUM(`estimatedFine`), 0) AS `estimatedOverdueFines`
FROM `overdue_books_list`;

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `return_requests_list` AS
SELECT
    `rr`.`id` AS `id`,
    CONCAT('RET-', `rr`.`id`) AS `returnId`,
    `rr`.`borrowing_id` AS `borrowingId`,
    `br`.`borrower_id` AS `userId`,
    `u`.`name` AS `borrowerName`,
    `u`.`username` AS `username`,
    `b`.`title` AS `bookTitle`,
    CAST(`rr`.`request_date` AS DATE) AS `requestDate`,
    `br`.`due_date` AS `dueDate`,
    GREATEST(TO_DAYS(COALESCE(`br`.`returned_date`, CURDATE())) - TO_DAYS(`br`.`due_date`), 0) AS `overdueDays`,
    CASE
        WHEN `br`.`returned_date` IS NOT NULL THEN `rr`.`overdue_fee`
        ELSE GREATEST(TO_DAYS(CURDATE()) - TO_DAYS(`br`.`due_date`), 0) * `cs`.`overdue_rate`
    END AS `estimatedFine`,
    `rr`.`book_condition` AS `bookCondition`,
    `rr`.`condition_notes` AS `conditionNotes`,
    `rr`.`damage_fee` AS `damageFee`,
    `rr`.`overdue_fee` AS `overdueFee`,
    `rr`.`status` AS `status`,
    `rr`.`processed_at` AS `processedAt`
FROM `return_requests` AS `rr`
JOIN `borrowings` AS `br` ON `rr`.`borrowing_id` = `br`.`id`
JOIN `users` AS `u` ON `br`.`borrower_id` = `u`.`id`
JOIN `books` AS `b` ON `br`.`book_id` = `b`.`id`
JOIN `circulation_settings` AS `cs` ON `cs`.`id` = 1;
