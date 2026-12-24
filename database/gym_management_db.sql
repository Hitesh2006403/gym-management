-- ============================================================================
-- Gym Management and Fitness Services Portal
-- Database: gym_management_db
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (XAMPP)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `gym_management_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `gym_management_db`;

-- Drop tables in reverse dependency order for clean re-import
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `workout_plans`;
DROP TABLE IF EXISTS `trainer_assignments`;
DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `memberships`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `trainers`;
DROP TABLE IF EXISTS `members`;
DROP TABLE IF EXISTS `membership_plans`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Membership Plans (DB-driven plan durations & fees)
-- ----------------------------------------------------------------------------
CREATE TABLE `membership_plans` (
  `plan_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plan_name` VARCHAR(50) NOT NULL,
  `duration_months` INT UNSIGNED NOT NULL,
  `fee` DECIMAL(10,2) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`plan_id`),
  UNIQUE KEY `uq_plan_name` (`plan_name`)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 2. Members
-- ----------------------------------------------------------------------------
CREATE TABLE `members` (
  `member_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_code` VARCHAR(30) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `mobile_no` VARCHAR(20) NOT NULL,
  `joining_date` DATE NOT NULL,
  `fitness_goal` VARCHAR(150) DEFAULT NULL,
  `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`member_id`),
  UNIQUE KEY `uq_member_code` (`member_code`),
  UNIQUE KEY `uq_member_email` (`email`),
  KEY `idx_member_name` (`full_name`),
  KEY `idx_member_status` (`status`)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 3. Trainers
-- ----------------------------------------------------------------------------
CREATE TABLE `trainers` (
  `trainer_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `mobile_no` VARCHAR(20) NOT NULL,
  `specialization` VARCHAR(120) NOT NULL,
  `availability` VARCHAR(120) NOT NULL DEFAULT 'Mon-Sat, 6:00 AM - 2:00 PM',
  `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`trainer_id`),
  UNIQUE KEY `uq_trainer_email` (`email`)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 4. Users (Authentication & Role-Based Access Control)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(80) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'trainer', 'member') NOT NULL,
  `member_id` INT UNSIGNED DEFAULT NULL,
  `trainer_id` INT UNSIGNED DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_user_email` (`email`),
  CONSTRAINT `fk_users_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_users_trainer` FOREIGN KEY (`trainer_id`) REFERENCES `trainers` (`trainer_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 5. Memberships
-- ----------------------------------------------------------------------------
CREATE TABLE `memberships` (
  `membership_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` INT UNSIGNED NOT NULL,
  `plan_id` INT UNSIGNED NOT NULL,
  `plan_type` VARCHAR(50) NOT NULL,
  `fee` DECIMAL(10,2) NOT NULL,
  `start_date` DATE NOT NULL,
  `expiry_date` DATE NOT NULL,
  `status` ENUM('Active', 'Expired', 'Pending') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`membership_id`),
  KEY `idx_membership_member` (`member_id`),
  KEY `idx_membership_status_expiry` (`status`, `expiry_date`),
  CONSTRAINT `fk_memberships_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_memberships_plan` FOREIGN KEY (`plan_id`) REFERENCES `membership_plans` (`plan_id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 6. Payments
-- ----------------------------------------------------------------------------
CREATE TABLE `payments` (
  `payment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` INT UNSIGNED NOT NULL,
  `membership_id` INT UNSIGNED NOT NULL,
  `receipt_no` VARCHAR(40) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `method` ENUM('Cash', 'UPI', 'Card', 'Bank Transfer') NOT NULL DEFAULT 'Cash',
  `payment_date` DATE NOT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `uq_receipt_no` (`receipt_no`),
  KEY `idx_payment_member` (`member_id`),
  KEY `idx_payment_membership` (`membership_id`),
  KEY `idx_payment_date` (`payment_date`),
  CONSTRAINT `fk_payments_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payments_membership` FOREIGN KEY (`membership_id`) REFERENCES `memberships` (`membership_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 7. Attendance (Enforces at most 1 check-in per member per calendar day)
-- ----------------------------------------------------------------------------
CREATE TABLE `attendance` (
  `attendance_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` INT UNSIGNED NOT NULL,
  `attendance_date` DATE NOT NULL,
  `check_in` TIME NOT NULL,
  `check_out` TIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`attendance_id`),
  UNIQUE KEY `uq_member_date` (`member_id`, `attendance_date`),
  KEY `idx_attendance_date` (`attendance_date`),
  CONSTRAINT `fk_attendance_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 8. Trainer Assignments
-- ----------------------------------------------------------------------------
CREATE TABLE `trainer_assignments` (
  `assignment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` INT UNSIGNED NOT NULL,
  `trainer_id` INT UNSIGNED NOT NULL,
  `assigned_on` DATE NOT NULL,
  `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`assignment_id`),
  KEY `idx_assignment_member` (`member_id`, `status`),
  KEY `idx_assignment_trainer` (`trainer_id`, `status`),
  CONSTRAINT `fk_assign_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assign_trainer` FOREIGN KEY (`trainer_id`) REFERENCES `trainers` (`trainer_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 9. Workout Plans
-- ----------------------------------------------------------------------------
CREATE TABLE `workout_plans` (
  `workout_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` INT UNSIGNED NOT NULL,
  `trainer_id` INT UNSIGNED NOT NULL,
  `plan_title` VARCHAR(120) NOT NULL,
  `exercise_details` TEXT NOT NULL,
  `schedule` VARCHAR(120) NOT NULL,
  `start_date` DATE NOT NULL,
  `status` ENUM('Active', 'Completed', 'Archived') NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`workout_id`),
  KEY `idx_workout_member` (`member_id`),
  KEY `idx_workout_trainer` (`trainer_id`),
  CONSTRAINT `fk_workout_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_workout_trainer` FOREIGN KEY (`trainer_id`) REFERENCES `trainers` (`trainer_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- SAMPLE SEED DATA
-- ============================================================================

INSERT INTO `membership_plans` (`plan_id`, `plan_name`, `duration_months`, `fee`, `description`) VALUES
(1, 'Monthly', 1, 1000.00, 'Full gym floor & cardio access for 1 month'),
(2, 'Quarterly', 3, 2700.00, '3-month access with 10% savings'),
(3, 'Half-Yearly', 6, 5000.00, '6-month access with trainer orientation'),
(4, 'Yearly', 12, 9000.00, '12-month all-access membership with best value');

INSERT INTO `members` (`member_id`, `member_code`, `full_name`, `email`, `mobile_no`, `joining_date`, `fitness_goal`, `status`) VALUES
(1, 'GYM-2026-0001', 'Aarav Sharma', 'aarav@gym.local', '9876543210', DATE_SUB(CURDATE(), INTERVAL 45 DAY), 'Muscle Gain & Strength', 'Active'),
(2, 'GYM-2026-0002', 'Priya Patel', 'priya@gym.local', '9876543211', DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'Weight Loss & Cardio', 'Active'),
(3, 'GYM-2026-0003', 'Rohan Verma', 'rohan@gym.local', '9876543212', DATE_SUB(CURDATE(), INTERVAL 100 DAY), 'Athletic Conditioning', 'Active'),
(4, 'GYM-2026-0004', 'Sneha Nair', 'sneha@gym.local', '9876543213', DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Flexibility & Core', 'Active');

INSERT INTO `trainers` (`trainer_id`, `full_name`, `email`, `mobile_no`, `specialization`, `availability`, `status`) VALUES
(1, 'Vikram Singh', 'vikram@gym.local', '9811122233', 'Strength & Hypertrophy', 'Mon-Sat, 6:00 AM - 2:00 PM', 'Active'),
(2, 'Ananya Rao', 'ananya@gym.local', '9811122244', 'HIIT, Cardio & Mobility', 'Mon-Sat, 2:00 PM - 9:00 PM', 'Active');

-- Passwords:
--   admin@gym.local / admin      -> admin123
--   vikram@gym.local / vikram    -> trainer123
--   aarav@gym.local / aarav      -> member123
--   priya@gym.local / priya      -> member123
--   rohan@gym.local / rohan      -> member123
--   sneha@gym.local / sneha      -> member123
INSERT INTO `users` (`username`, `email`, `password_hash`, `role`, `member_id`, `trainer_id`) VALUES
('admin', 'admin@gym.local', '$2y$12$d2F3MhA39BHddkBl3Lwz7ehihHn2H9YOu7mJMPuRyKXzTU92I6S8u', 'admin', NULL, NULL),
('vikram', 'vikram@gym.local', '$2y$12$T8ZmKz0hbDq8N0v3qWMEU..c8IY0zN8hv52msn8/7tBFnV1wIFb2q', 'trainer', NULL, 1),
('ananya', 'ananya@gym.local', '$2y$12$T8ZmKz0hbDq8N0v3qWMEU..c8IY0zN8hv52msn8/7tBFnV1wIFb2q', 'trainer', NULL, 2),
('aarav', 'aarav@gym.local', '$2y$12$2Kx4Q5VNlycDww/IezlWsuvuz5mJuAVWKiFaxtID/s47/27wEFbgu', 'member', 1, NULL),
( 'priya', 'priya@gym.local', '$2y$12$2Kx4Q5VNlycDww/IezlWsuvuz5mJuAVWKiFaxtID/s47/27wEFbgu', 'member', 2, NULL),
('rohan', 'rohan@gym.local', '$2y$12$2Kx4Q5VNlycDww/IezlWsuvuz5mJuAVWKiFaxtID/s47/27wEFbgu', 'member', 3, NULL),
('sneha', 'sneha@gym.local', '$2y$12$2Kx4Q5VNlycDww/IezlWsuvuz5mJuAVWKiFaxtID/s47/27wEFbgu', 'member', 4, NULL);

INSERT INTO `memberships` (`membership_id`, `member_id`, `plan_id`, `plan_type`, `fee`, `start_date`, `expiry_date`, `status`) VALUES
(1, 1, 2, 'Quarterly', 2700.00, DATE_SUB(CURDATE(), INTERVAL 45 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 45 DAY), INTERVAL 3 MONTH), 'Active'),
(2, 2, 3, 'Half-Yearly', 5000.00, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 20 DAY), INTERVAL 6 MONTH), 'Active'),
(3, 3, 1, 'Monthly', 1000.00, DATE_SUB(CURDATE(), INTERVAL 60 DAY), DATE_SUB(CURDATE(), INTERVAL 30 DAY), 'Expired'),
(4, 4, 1, 'Monthly', 1000.00, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 MONTH), 'Pending');

INSERT INTO `payments` (`member_id`, `membership_id`, `receipt_no`, `amount`, `method`, `payment_date`, `notes`) VALUES
(1, 1, 'RCP-2026-0001', 2700.00, 'UPI', DATE_SUB(CURDATE(), INTERVAL 45 DAY), 'Full quarterly payment'),
(2, 2, 'RCP-2026-0002', 3000.00, 'Card', DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'First installment (2000 pending)'),
(3, 3, 'RCP-2026-0003', 1000.00, 'Cash', DATE_SUB(CURDATE(), INTERVAL 60 DAY), 'Previous monthly plan');

INSERT INTO `attendance` (`member_id`, `attendance_date`, `check_in`, `check_out`) VALUES
(1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '07:05:00', '08:25:00'),
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '17:30:00', '18:45:00'),
(1, CURDATE(), '07:10:00', NULL);

INSERT INTO `trainer_assignments` (`member_id`, `trainer_id`, `assigned_on`, `status`) VALUES
(1, 1, DATE_SUB(CURDATE(), INTERVAL 44 DAY), 'Active'),
(2, 2, DATE_SUB(CURDATE(), INTERVAL 19 DAY), 'Active');

INSERT INTO `workout_plans` (`member_id`, `trainer_id`, `plan_title`, `exercise_details`, `schedule`, `start_date`, `status`) VALUES
(1, 1, 'Push-Pull-Legs Hypertrophy', '[{"name":"Barbell Bench Press","sets":"4","reps":"8-10"},{"name":"Pull-Ups","sets":"4","reps":"10"},{"name":"Barbell Squat","sets":"4","reps":"8"},{"name":"Overhead Press","sets":"3","reps":"10"}]', 'Mon / Wed / Fri - 7:00 AM', DATE_SUB(CURDATE(), INTERVAL 40 DAY), 'Active'),
(2, 2, 'Fat Burn & Core Circuit', '[{"name":"Treadmill HIIT","sets":"5","reps":"2 min"},{"name":"Kettlebell Swings","sets":"4","reps":"15"},{"name":"Plank Hold","sets":"3","reps":"60 sec"},{"name":"Mountain Climbers","sets":"3","reps":"20"}]', 'Tue / Thu / Sat - 5:30 PM', DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'Active');
