-- ============================================================================
-- Blood Link / Blood Connect — Blood Bank Management System
-- Complete MySQL Database Schema & Realistic Demo Seed Data
-- Compatible with XAMPP (MySQL 8.0 / MariaDB 10.4+) & phpMyAdmin
-- ============================================================================
-- Demo Login Credentials:
--   Admin Account : rakibsagour4@gmail.com  /  01773920595
--   Demo Donor 1  : rafiq@bloodlink.com  /  donor123 (Available, Verified, O+)
--   Demo Donor 2  : nusrat@bloodlink.com /  donor123 (Cooldown demo, A+)
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+06:00";

CREATE DATABASE IF NOT EXISTS `bloodlink`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `bloodlink`;

-- Drop existing tables in reverse dependency order for clean re-import
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `donations`;
DROP TABLE IF EXISTS `blood_requests`;
DROP TABLE IF EXISTS `blood_stock`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Table: `users` (Combined Donor, Receiver & Admin accounts)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(25) NOT NULL,
  `blood_group` ENUM('A+','A-','B+','B-','O+','O-','AB+','AB-') NOT NULL,
  `district` VARCHAR(80) NOT NULL,
  `area` VARCHAR(100) NOT NULL,
  `gender` ENUM('Male','Female','Other') NOT NULL DEFAULT 'Male',
  `date_of_birth` DATE DEFAULT NULL,
  `weight_kg` DECIMAL(5,1) DEFAULT NULL,
  `is_donor` TINYINT(1) NOT NULL DEFAULT 1,
  `last_donation_date` DATE DEFAULT NULL,
  `availability_status` ENUM('Available','Not Available (Cooldown)','Unavailable') NOT NULL DEFAULT 'Available',
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `show_phone` TINYINT(1) NOT NULL DEFAULT 0,
  `role` ENUM('user','admin') NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_search` (`blood_group`, `availability_status`, `is_donor`),
  KEY `idx_users_location` (`district`, `area`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Table: `blood_stock` (Blood Bank Inventory for all 8 Blood Groups)
-- ----------------------------------------------------------------------------
CREATE TABLE `blood_stock` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `blood_group` ENUM('A+','A-','B+','B-','O+','O-','AB+','AB-') NOT NULL,
  `units_available` INT NOT NULL DEFAULT 0,
  `updated_by` INT UNSIGNED DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stock_group` (`blood_group`),
  CONSTRAINT `fk_stock_updated_by`
    FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Table: `blood_requests` (Emergency & Normal Blood Requests)
-- ----------------------------------------------------------------------------
CREATE TABLE `blood_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `requester_id` INT UNSIGNED NOT NULL,
  `patient_name` VARCHAR(100) NOT NULL,
  `blood_group` ENUM('A+','A-','B+','B-','O+','O-','AB+','AB-') NOT NULL,
  `units_needed` INT NOT NULL DEFAULT 1,
  `hospital_name` VARCHAR(150) NOT NULL,
  `district` VARCHAR(80) NOT NULL,
  `area` VARCHAR(100) NOT NULL,
  `urgency` ENUM('Normal','Emergency') NOT NULL DEFAULT 'Normal',
  `needed_date` DATE NOT NULL,
  `contact_note` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` ENUM('Pending','Approved','Fulfilled') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_requests_status_urgency` (`status`, `urgency`),
  KEY `idx_requests_blood_group` (`blood_group`),
  KEY `idx_requests_requester` (`requester_id`),
  CONSTRAINT `fk_requests_requester`
    FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Table: `donations` (Donor Donation History Log)
-- ----------------------------------------------------------------------------
CREATE TABLE `donations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `donor_id` INT UNSIGNED NOT NULL,
  `request_id` INT UNSIGNED DEFAULT NULL,
  `blood_group` ENUM('A+','A-','B+','B-','O+','O-','AB+','AB-') NOT NULL,
  `donation_date` DATE NOT NULL,
  `hospital_or_center` VARCHAR(150) NOT NULL,
  `units_donated` INT NOT NULL DEFAULT 1,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_donations_donor` (`donor_id`),
  KEY `idx_donations_date` (`donation_date`),
  CONSTRAINT `fk_donations_donor`
    FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_donations_request`
    FOREIGN KEY (`request_id`) REFERENCES `blood_requests` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Table: `messages` (In-App Private Messaging: Donor <-> Receiver & User <-> Admin)
-- ----------------------------------------------------------------------------
CREATE TABLE `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sender_id` INT UNSIGNED NOT NULL,
  `receiver_id` INT UNSIGNED NOT NULL,
  `request_id` INT UNSIGNED DEFAULT NULL,
  `subject` VARCHAR(150) DEFAULT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_pair` (`sender_id`, `receiver_id`, `created_at`),
  KEY `idx_messages_unread` (`receiver_id`, `is_read`),
  CONSTRAINT `fk_messages_sender`
    FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_messages_receiver`
    FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_messages_request`
    FOREIGN KEY (`request_id`) REFERENCES `blood_requests` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA (Realistic Pre-Populated Data for Live Presentation Demo)
-- Admin password : 01773920595
-- Donor password : donor123
-- ============================================================================

INSERT INTO `users` (
  `id`, `full_name`, `email`, `password_hash`, `phone`, `blood_group`,
  `district`, `area`, `gender`, `date_of_birth`, `weight_kg`,
  `is_donor`, `last_donation_date`, `availability_status`, `is_verified`, `show_phone`, `role`
) VALUES
-- 1. Admin Account
(1, 'MD Rakib Hasan', 'rakibsagour4@gmail.com',
 '$2y$10$sNy/BEG9G/RzM0FKLF05quWAGzoTtXWyMlOJI9UydZMemkROibscK',
 '01773920595', 'O+', 'Dhaka', 'Dhanmondi', 'Male', '1988-05-14', 74.0,
 0, NULL, 'Unavailable', 1, 0, 'admin'),

-- 2-15. Sample Donors (14 Donors across all 8 Blood Groups & Major Areas)
(2, 'Rafiqul Islam', 'rafiq@bloodlink.com',
 '$2y$10$bg.YH4NyDF5dbhTavId1ge94Ia5/n/ub2nHlU0nlnheMHUFr7oZLm',
 '+8801711223344', 'O+', 'Dhaka', 'Uttara Sector 7', 'Male', '1997-03-21', 68.5,
 1, DATE_SUB(CURDATE(), INTERVAL 125 DAY), 'Available', 1, 0, 'user'),

(3, 'Nusrat Jahan', 'nusrat@bloodlink.com',
 '$2y$10$bg.YH4NyDF5dbhTavId1ge94Ia5/n/ub2nHlU0nlnheMHUFr7oZLm',
 '+8801712334455', 'A+', 'Dhaka', 'Mirpur 10', 'Female', '1999-08-12', 56.0,
 1, DATE_SUB(CURDATE(), INTERVAL 25 DAY), 'Not Available (Cooldown)', 1, 0, 'user'),

(4, 'Tanvir Ahmed', 'tanvir@bloodlink.com',
 '$2y$10$bg.YH4NyDF5dbhTavId1ge94Ia5/n/ub2nHlU0nlnheMHUFr7oZLm',
 '+8801813445566', 'B+', 'Dhaka', 'Dhanmondi 27', 'Male', '1995-11-04', 72.0,
 1, DATE_SUB(CURDATE(), INTERVAL 140 DAY), 'Available', 1, 0, 'user'),

(5, 'Farhana Yasmin', 'farhana@bloodlink.com',
 '$2y$10$bg.YH4NyDF5dbhTavId1ge94Ia5/n/ub2nHlU0nlnheMHUFr7oZLm',
 '+8801914556677', 'O-', 'Dhaka', 'Banani', 'Female', '1998-01-30', 58.0,
 1, NULL, 'Available', 1, 0, 'user'),

(6, 'Mehedi Hasan', 'mehedi@bloodlink.com',
 '$2y$10$bg.YH4NyDF5dbhTavId1ge94Ia5/n/ub2nHlU0nlnheMHUFr7oZLm',
 '+8801615667788', 'A-', 'Dhaka', 'Mohammadpur', 'Male', '1996-06-18', 70.0,
 1, DATE_SUB(CURDATE(), INTERVAL 110 DAY), 'Available', 1, 0, 'user'),

(7, 'Sadia Afrin', 'sadia@bloodlink.com',
 '$2y$10$bg.YH4NyDF5dbhTavId1ge94Ia5/n/ub2nHlU0nlnheMHUFr7oZLm',
 '+8801716778899', 'AB+', 'Dhaka', 'Uttara Sector 11', 'Female', '2000-09-09', 54.5,
 1, DATE_SUB(CURDATE(), INTERVAL 48 DAY), 'Not Available (Cooldown)', 1, 0, 'user'),

(8, 'Imran Hossain', 'imran@bloodlink.com',
 '$2y$10$bg.YH4NyDF5dbhTavId1ge94Ia5/n/ub2nHlU0nlnheMHUFr7oZLm',
 '+8801817889900', 'B-', 'Dhaka', 'Gulshan 2', 'Male', '1994-04-25', 76.0,
 1, DATE_SUB(CURDATE(), INTERVAL 180 DAY), 'Available', 1, 0, 'user'),

(9, 'Kamrul Hasan', 'kamrul@bloodlink.com',
 '$2y$10$bg.YH4NyDF5dbhTavId1ge94Ia5/n/ub2nHlU0nlnheMHUFr7oZLm',
 '+8801518990011', 'AB-', 'Dhaka', 'Mirpur 12', 'Male', '1993-12-03', 69.0,
 1, NULL, 'Available', 0, 0, 'user'),

(10, 'Tasnim Tabassum', 'tasnim@bloodlink.com',
 '$2y$10$bg.YH4NyDF5dbhTavId1ge94Ia5/n/ub2nHlU0nlnheMHUFr7oZLm',
 '+8801719001122', 'A+', 'Dhaka', 'Badda', 'Female', '2001-02-17', 55.0,
 1, DATE_SUB(CURDATE(), INTERVAL 98 DAY), 'Available', 1, 0, 'user'),

(11, 'Shakib Al Mahmud', 'shakib@bloodlink.com',
 '$2y$10$bg.YH4NyDF5dbhTavId1ge94Ia5/n/ub2nHlU0nlnheMHUFr7oZLm',
 '+8801910112233', 'O+', 'Dhaka', 'Motijheel', 'Male', '1996-07-07', 71.0,
 1, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'Not Available (Cooldown)', 1, 0, 'user'),

(12, 'Ariful Islam', 'ariful@bloodlink.com',
 '$2y$10$bg.YH4NyDF5dbhTavId1ge94Ia5/n/ub2nHlU0nlnheMHUFr7oZLm',
 '+8801721223344', 'B+', 'Chattogram', 'Agrabad', 'Male', '1997-10-15', 67.0,
 1, DATE_SUB(CURDATE(), INTERVAL 200 DAY), 'Available', 1, 0, 'user'),

(13, 'Jannatul Ferdous', 'jannat@bloodlink.com',
 '$2y$10$bg.YH4NyDF5dbhTavId1ge94Ia5/n/ub2nHlU0nlnheMHUFr7oZLm',
 '+8801822334455', 'O+', 'Chattogram', 'GEC Circle', 'Female', '1999-05-22', 57.5,
 1, NULL, 'Available', 0, 0, 'user'),

(14, 'Naimur Rahman', 'naimur@bloodlink.com',
 '$2y$10$bg.YH4NyDF5dbhTavId1ge94Ia5/n/ub2nHlU0nlnheMHUFr7oZLm',
 '+8801723445566', 'O-', 'Sylhet', 'Zindabazar', 'Male', '1995-08-29', 73.0,
 1, DATE_SUB(CURDATE(), INTERVAL 130 DAY), 'Available', 1, 0, 'user'),

(15, 'Sabbir Ahmed', 'sabbir@bloodlink.com',
 '$2y$10$bg.YH4NyDF5dbhTavId1ge94Ia5/n/ub2nHlU0nlnheMHUFr7oZLm',
 '+8801624556677', 'AB+', 'Dhaka', 'Rampura', 'Male', '1998-11-11', 66.0,
 1, NULL, 'Available', 0, 0, 'user');

-- Initial Blood Stock for all 8 Blood Groups
INSERT INTO `blood_stock` (`blood_group`, `units_available`, `updated_by`) VALUES
('A+',  14, 1),
('A-',   4, 1),
('B+',  18, 1),
('B-',   3, 1),
('O+',  22, 1),
('O-',   5, 1),
('AB+',  9, 1),
('AB-',  2, 1);

-- Sample Blood Requests (Mix of Emergency/Normal & Approved/Pending/Fulfilled)
INSERT INTO `blood_requests` (
  `id`, `requester_id`, `patient_name`, `blood_group`, `units_needed`,
  `hospital_name`, `district`, `area`, `urgency`, `needed_date`,
  `contact_note`, `notes`, `status`
) VALUES
(1, 3, 'Abdul Karim (Age 58)', 'O-', 2,
 'Dhaka Medical College Hospital', 'Dhaka', 'Shahbagh', 'Emergency', CURDATE(),
 'Message me here for Ward 12 bed number and attendant contact.',
 'Urgent requirement for emergency cardiac surgery scheduled tonight. Cross-matching ready.',
 'Approved'),

(2, 4, 'Hasina Begum (Age 44)', 'O+', 1,
 'Uttara Adhunik Medical College Hospital', 'Dhaka', 'Uttara Sector 9', 'Emergency', CURDATE(),
 'Please send a private message to coordinate directly at the blood bank desk.',
 'Post-operative hemoglobin drop. Fresh whole blood needed as soon as possible.',
 'Approved'),

(3, 7, 'Baby Ayaan (Age 6)', 'A-', 1,
 'Square Hospital Ltd.', 'Dhaka', 'Panthapath', 'Emergency', DATE_ADD(CURDATE(), INTERVAL 1 DAY),
 'Use in-app chat to confirm arrival time with family.',
 'Thalassemia major patient requiring regular scheduled transfusion.',
 'Approved'),

(4, 10, 'Mizanur Rahman (Age 62)', 'B+', 2,
 'Evercare Hospital Dhaka', 'Dhaka', 'Bashundhara R/A', 'Normal', DATE_ADD(CURDATE(), INTERVAL 3 DAY),
 'Reach out via Blood Link Messages before visiting.',
 'Scheduled orthopedic surgery next week; need 2 standby bags.',
 'Approved'),

(5, 12, 'Roksana Akter (Age 31)', 'AB-', 1,
 'Chattogram Medical College Hospital', 'Chattogram', 'Panchlaish', 'Emergency', DATE_ADD(CURDATE(), INTERVAL 1 DAY),
 'Message requester in-app for attendant phone number.',
 'Rare AB- blood needed urgently for maternity ward delivery.',
 'Pending'),

(6, 2, 'Shafiqul Alam (Age 50)', 'A+', 2,
 'Kurmitola General Hospital', 'Dhaka', 'Cantonment', 'Normal', DATE_SUB(CURDATE(), INTERVAL 5 DAY),
 'Fulfilled with thanks to Blood Link donors.',
 'Successfully arranged through verified Uttara donors.',
 'Fulfilled');

-- Sample Donation History
INSERT INTO `donations` (
  `donor_id`, `request_id`, `blood_group`, `donation_date`, `hospital_or_center`, `units_donated`, `notes`
) VALUES
(2, NULL, 'O+', DATE_SUB(CURDATE(), INTERVAL 125 DAY), 'Uttara Crescent Hospital', 1, 'Routine voluntary donation'),
(3, 6,    'A+', DATE_SUB(CURDATE(), INTERVAL 25 DAY),  'Kurmitola General Hospital', 1, 'Emergency donor support'),
(4, NULL, 'B+', DATE_SUB(CURDATE(), INTERVAL 140 DAY), 'Bangladesh Red Crescent Society', 1, 'University blood camp'),
(6, NULL, 'A-', DATE_SUB(CURDATE(), INTERVAL 110 DAY), 'Dhaka Medical College Blood Bank', 1, 'Direct patient donation'),
(7, NULL, 'AB+', DATE_SUB(CURDATE(), INTERVAL 48 DAY), 'Uttara Adhunik Medical College', 1, 'Voluntary blood drive'),
(11, NULL, 'O+', DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'BIRDEM General Hospital', 1, 'Urgent ICU support');

-- Sample In-App Private Messages (Donor <-> Receiver & User <-> Admin)
INSERT INTO `messages` (
  `sender_id`, `receiver_id`, `request_id`, `subject`, `message`, `is_read`, `created_at`
) VALUES
(4, 2, 2, 'O+ Blood Needed at Uttara Adhunik',
 'Assalamu Alaikum Rafiq bhai, I saw you are an available verified O+ donor in Uttara Sector 7. We urgently need 1 bag of O+ at Uttara Adhunik Medical College today. Are you available?',
 1, DATE_SUB(NOW(), INTERVAL 3 HOUR)),

(2, 4, 2, 'O+ Blood Needed at Uttara Adhunik',
 'Walaikum Assalam Tanvir! Yes, I completed my 90-day cooldown last month and I am available right now. I can reach the hospital within 30 minutes. Let us share phone numbers once you confirm the blood bank room.',
 1, DATE_SUB(NOW(), INTERVAL 2 HOUR)),

(4, 2, 2, 'O+ Blood Needed at Uttara Adhunik',
 'Thank you so much! Please come to the 2nd floor Blood Bank counter and ask for patient Hasina Begum. My contact number is 01813-445566.',
 0, DATE_SUB(NOW(), INTERVAL 90 MINUTE)),

(5, 3, 1, 'Regarding O- Emergency at DMCH',
 'Hello Nusrat, I am an O- verified donor from Banani. I just saw your emergency request for Abdul Karim at Dhaka Medical College. Do you still need 1 bag tonight?',
 0, DATE_SUB(NOW(), INTERVAL 45 MINUTE)),

(12, 1, 5, 'Urgent Approval Request for AB- Patient',
 'Dear Admin, I just submitted an emergency AB- blood request for Chattogram Medical College Hospital. Could you please review and approve it quickly so donors can see it on the board?',
 0, DATE_SUB(NOW(), INTERVAL 30 MINUTE)),

(9, 1, NULL, 'Donor Verification Request',
 'Hello Admin, I have completed my donor profile with my AB- blood group and Mirpur 12 location. Please verify my account so receivers can trust my donor listing.',
 0, DATE_SUB(NOW(), INTERVAL 15 MINUTE));
