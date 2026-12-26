-- Spend Smart MySQL / MariaDB database setup for XAMPP phpMyAdmin --
CREATE DATABASE IF NOT EXISTS `spend_smart` -- Creates the spend_smart database if missing
  CHARACTER SET utf8mb4 -- Supports English, Arabic, symbols, and emojis
  COLLATE utf8mb4_unicode_ci; -- Uses standard case-insensitive text sorting

USE `spend_smart`; -- Selects the spend_smart database before creating tables

CREATE TABLE IF NOT EXISTS `users` ( -- Stores user accounts and budget rule percentages
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT, -- Unique auto-incrementing user ID
  `username` VARCHAR(50) NOT NULL, -- Unique login username for each user
  `email` VARCHAR(120) NOT NULL, -- Unique email address for each user
  `password_hash` VARCHAR(255) NOT NULL, -- Secure hash created by PHP password_hash()
  `needs` TINYINT UNSIGNED NOT NULL DEFAULT 50, -- Default Needs budget percentage
  `wants` TINYINT UNSIGNED NOT NULL DEFAULT 30, -- Default Wants budget percentage
  `savings` TINYINT UNSIGNED NOT NULL DEFAULT 20, -- Default Savings budget percentage
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, -- Time the account was created
  PRIMARY KEY (`id`), -- Marks id as the primary key
  UNIQUE KEY `uq_users_username` (`username`), -- Stops two users sharing a username
  UNIQUE KEY `uq_users_email` (`email`) -- Stops two users sharing an email
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci; -- Uses InnoDB for foreign keys

CREATE TABLE IF NOT EXISTS `transactions` ( -- Stores all income and expense entries
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT, -- Unique auto-incrementing transaction ID
  `user_id` INT UNSIGNED NOT NULL, -- Links this transaction to its owner in users
  `text` VARCHAR(200) NOT NULL, -- Short description of the transaction
  `amount` DECIMAL(12, 2) NOT NULL, -- Transaction money amount in EGP
  `type` ENUM('income', 'expense') NOT NULL, -- Restricts type to income or expense
  `category` VARCHAR(50) NOT NULL, -- Category name such as Food or Salary
  `date` DATE NOT NULL, -- Calendar date of the transaction (YYYY-MM-DD)
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, -- Time this row was inserted
  PRIMARY KEY (`id`), -- Marks id as the primary key
  KEY `idx_transactions_user_date` (`user_id`, `date`), -- Speeds up monthly user queries
  CONSTRAINT `fk_transactions_user` -- Names the foreign key constraint clearly
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) -- Connects user_id to users.id
    ON DELETE CASCADE -- Removes a user's transactions if the user is deleted
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci; -- Uses InnoDB for safe relations
