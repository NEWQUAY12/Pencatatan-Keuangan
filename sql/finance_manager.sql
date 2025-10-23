-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Sep 02, 2025 at 08:43 PM
-- Server version: 10.11.13-MariaDB-cll-lve
-- PHP Version: 8.4.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */
;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */
;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */
;
/*!40101 SET NAMES utf8mb4 */
;

--
-- Database: `codz9535_finance_manager`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL
  , `name` varchar(100) NOT NULL
  , `type` enum('income', 'expense', 'both') NOT NULL DEFAULT 'both'
  , `user_id` int(11) DEFAULT NULL
  , `is_default` tinyint(1) DEFAULT 0
  , `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `profiles`
--

CREATE TABLE `profiles` (
  `id` int(11) NOT NULL
  , `user_id` int(11) NOT NULL
  , `phone` varchar(20) DEFAULT NULL
  , `address` text DEFAULT NULL
  , `birth_date` date DEFAULT NULL
  , `profile_picture` varchar(255) DEFAULT NULL
  , `created_at` timestamp NOT NULL DEFAULT current_timestamp()
  , `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
  ON
  UPDATE
    current_timestamp()
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` int(11) NOT NULL
  , `user_id` int(11) NOT NULL
  , `session_token` varchar(255) NOT NULL
  , `expires_at` timestamp NOT NULL DEFAULT current_timestamp()
  ON
  UPDATE
    current_timestamp()
    , `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL
  , `user_id` int(11) NOT NULL
  , `type` enum('income', 'expense') NOT NULL
  , `amount` decimal(15, 2) NOT NULL
  , `description` text DEFAULT NULL
  , `category_id` int(11) DEFAULT NULL
  , `date` date NOT NULL
  , `created_at` timestamp NOT NULL DEFAULT current_timestamp()
  , `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
  ON
  UPDATE
    current_timestamp()
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL
  , `username` varchar(50) NOT NULL
  , `password` varchar(255) NOT NULL
  , `email` varchar(100) DEFAULT NULL
  , `phone` varchar(20) DEFAULT NULL
  , `full_name` varchar(100) DEFAULT NULL
  , `created_at` timestamp NOT NULL DEFAULT current_timestamp()
  , `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
  ON
  UPDATE
    current_timestamp()
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO
  `users` (
    `id`
    , `username`
    , `password`
    , `email`
    , `phone`
    , `full_name`
    , `created_at`
    , `updated_at`
  )
VALUES
  (
    1
    , 'admin'
    , '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
    , 'admin@gmail.com'
    , '1234567890'
    , NULL
    , '2025-07-06 08:15:23'
    , '2025-07-06 08:15:23'
  );

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
ADD PRIMARY KEY (`id`)
, ADD KEY `idx_categories_user_type` (`user_id`, `type`);

--
-- Indexes for table `profiles`
--
ALTER TABLE `profiles`
ADD PRIMARY KEY (`id`)
, ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
ADD PRIMARY KEY (`id`)
, ADD UNIQUE KEY `session_token` (`session_token`)
, ADD KEY `user_id` (`user_id`)
, ADD KEY `idx_sessions_token` (`session_token`)
, ADD KEY `idx_sessions_expires` (`expires_at`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
ADD PRIMARY KEY (`id`)
, ADD KEY `idx_transactions_user_date` (`user_id`, `date`)
, ADD KEY `idx_transactions_type` (`type`)
, ADD KEY `idx_transactions_category` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
ADD PRIMARY KEY (`id`)
, ADD UNIQUE KEY `username` (`username`)
, ADD UNIQUE KEY `phone` (`phone`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `profiles`
--
ALTER TABLE `profiles` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sessions`
--
ALTER TABLE `sessions` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT
, AUTO_INCREMENT = 2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
ADD CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
ON DELETE CASCADE;

--
-- Constraints for table `profiles`
--
ALTER TABLE `profiles`
ADD CONSTRAINT `profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
ON DELETE CASCADE;

--
-- Constraints for table `sessions`
--
ALTER TABLE `sessions`
ADD CONSTRAINT `sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
ON DELETE CASCADE
, ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */
;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */
;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */
;