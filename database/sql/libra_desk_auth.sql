-- ============================================================================
-- Libra Desk - Authentication Module SQL Script (MySQL Workbench)
-- Compatible with MySQL Community Server & Laravel 13 Migrations
-- Scope: Authentication only (users & sessions tables)
-- ============================================================================

-- 1. Create the libra_desk database if it does not exist
CREATE DATABASE IF NOT EXISTS `libra_desk`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- 2. Select the database
USE `libra_desk`;

-- 3. Create the users table if it does not exist
CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `username` VARCHAR(255) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('Admin', 'Borrower') NOT NULL DEFAULT 'Borrower',
    `remember_token` VARCHAR(100) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `users_username_unique` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Safely update an existing users table (idempotent ALTER TABLE checks)
--    Preserves existing rows and avoids duplicate-column / duplicate-index errors.
DROP PROCEDURE IF EXISTS `sp_libra_desk_sync_users_table`;

DELIMITER $$

CREATE PROCEDURE `sp_libra_desk_sync_users_table`()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'name'
    ) THEN
        ALTER TABLE `users` ADD COLUMN `name` VARCHAR(255) NOT NULL AFTER `id`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'username'
    ) THEN
        ALTER TABLE `users` ADD COLUMN `username` VARCHAR(255) NOT NULL AFTER `name`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'users_username_unique'
    ) THEN
        ALTER TABLE `users` ADD UNIQUE KEY `users_username_unique` (`username`);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'password'
    ) THEN
        ALTER TABLE `users` ADD COLUMN `password` VARCHAR(255) NOT NULL AFTER `username`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'
    ) THEN
        ALTER TABLE `users` ADD COLUMN `role` ENUM('Admin', 'Borrower') NOT NULL DEFAULT 'Borrower' AFTER `password`;
    ELSE
        ALTER TABLE `users` MODIFY COLUMN `role` ENUM('Admin', 'Borrower') NOT NULL DEFAULT 'Borrower';
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'remember_token'
    ) THEN
        ALTER TABLE `users` ADD COLUMN `remember_token` VARCHAR(100) NULL DEFAULT NULL AFTER `role`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'created_at'
    ) THEN
        ALTER TABLE `users` ADD COLUMN `created_at` TIMESTAMP NULL DEFAULT NULL AFTER `remember_token`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'updated_at'
    ) THEN
        ALTER TABLE `users` ADD COLUMN `updated_at` TIMESTAMP NULL DEFAULT NULL AFTER `created_at`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'deleted_at'
    ) THEN
        ALTER TABLE `users` ADD COLUMN `deleted_at` TIMESTAMP NULL DEFAULT NULL AFTER `updated_at`;
    END IF;

    -- If a legacy email column exists as NOT NULL, make it nullable so username-only inserts succeed
    IF EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'email' AND IS_NULLABLE = 'NO'
    ) THEN
        ALTER TABLE `users` MODIFY COLUMN `email` VARCHAR(255) NULL DEFAULT NULL;
    END IF;
END$$

DELIMITER ;

CALL `sp_libra_desk_sync_users_table`();
DROP PROCEDURE IF EXISTS `sp_libra_desk_sync_users_table`;

-- 5. Create the sessions table (required when SESSION_DRIVER=database)
CREATE TABLE IF NOT EXISTS `sessions` (
    `id` VARCHAR(255) NOT NULL,
    `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` TEXT NULL,
    `payload` LONGTEXT NOT NULL,
    `last_activity` INT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `sessions_user_id_index` (`user_id`),
    KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. View registered accounts (safe read-only queries)
SELECT
    `id`,
    `name`,
    `username`,
    `role`,
    `created_at`,
    `updated_at`
FROM `users`
WHERE `deleted_at` IS NULL
ORDER BY `created_at` DESC, `id` DESC;

SELECT
    `role`,
    COUNT(*) AS `total_accounts`
FROM `users`
WHERE `deleted_at` IS NULL
GROUP BY `role`;

-- ============================================================================
-- 7. Parameterized Query Examples (Reference / Manual Testing)
-- NOTE: Passwords (Access Codes) MUST ALWAYS be hashed by Laravel Hash::make()
--       before storage. Never insert plain-text Access Codes.
-- ============================================================================

-- 7a. Parameterized borrower registration example (SQL Prepared Statement)
-- Uncomment to test with a Laravel-generated bcrypt/argon2 hash:
/*
PREPARE stmt_register_borrower FROM
    'INSERT INTO `users` (`name`, `username`, `password`, `role`, `created_at`, `updated_at`) VALUES (?, ?, ?, ''Borrower'', NOW(), NOW())';
SET @full_name = 'Jane Doe';
SET @username = 'janedoe';
SET @hashed_access_code = '$2y$12$REPLACE_WITH_LARAVEL_HASH_OUTPUT';
EXECUTE stmt_register_borrower USING @full_name, @username, @hashed_access_code;
DEALLOCATE PREPARE stmt_register_borrower;
*/

-- 7b. Parameterized query for retrieving borrower credentials during Borrower Login
PREPARE stmt_borrower_login FROM
    'SELECT `id`, `name`, `username`, `password`, `role` FROM `users` WHERE `username` = ? AND `role` = ''Borrower'' LIMIT 1';
SET @login_username = 'janedoe';
EXECUTE stmt_borrower_login USING @login_username;
DEALLOCATE PREPARE stmt_borrower_login;

-- 7c. Parameterized query for retrieving administrator credentials during Admin Login
PREPARE stmt_admin_login FROM
    'SELECT `id`, `name`, `username`, `password`, `role` FROM `users` WHERE `username` = ? AND `role` = ''Admin'' LIMIT 1';
SET @admin_username = 'libra_admin';
EXECUTE stmt_admin_login USING @admin_username;
DEALLOCATE PREPARE stmt_admin_login;
