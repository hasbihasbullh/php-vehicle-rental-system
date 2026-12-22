-- ============================================================
-- Vehicle Rental Management System Database Schema
-- Database: db_vehicle_rental
-- Engine: InnoDB | Charset: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS `db_vehicle_rental`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `db_vehicle_rental`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `rentals`;
DROP TABLE IF EXISTS `vehicle_images`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `vehicles`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- Table: users (System Administrators & Staff)
-- ------------------------------------------------------------
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'staff') NOT NULL DEFAULT 'admin',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: vehicles (Fleet Master Data)
-- ------------------------------------------------------------
CREATE TABLE `vehicles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(20) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `type` ENUM('car', 'motorcycle', 'bus') NOT NULL,
    `license_plate` VARCHAR(20) NOT NULL UNIQUE,
    `year` SMALLINT NOT NULL,
    `daily_rate` INT NOT NULL,
    `capacity` SMALLINT NOT NULL,
    `status` ENUM('available', 'rented', 'maintenance') NOT NULL DEFAULT 'available',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_vehicles_type_status` (`type`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: vehicle_images (Multi-Image Gallery per Vehicle)
-- ------------------------------------------------------------
CREATE TABLE `vehicle_images` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `vehicle_id` INT NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_vehicle_images_vehicle` (`vehicle_id`, `is_primary`, `sort_order`),
    CONSTRAINT `fk_vehicle_images_vehicle`
        FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: customers (Customer Master Data)
-- ------------------------------------------------------------
CREATE TABLE `customers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_code` VARCHAR(20) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) NULL,
    `id_card_number` VARCHAR(30) NOT NULL UNIQUE,
    `driver_license` ENUM('none', 'sim_a', 'sim_c', 'sim_b1', 'sim_b2') NOT NULL DEFAULT 'sim_a',
    `address` TEXT NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_customers_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: rentals (Rental Transactions & Return History)
-- ------------------------------------------------------------
CREATE TABLE `rentals` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `rental_code` VARCHAR(30) NOT NULL UNIQUE,
    `vehicle_id` INT NOT NULL,
    `customer_id` INT NOT NULL,
    `rental_date` DATE NOT NULL,
    `duration_days` INT NOT NULL,
    `due_date` DATE NOT NULL,
    `return_date` DATE NULL,
    `daily_rate_snapshot` INT NOT NULL,
    `base_cost` INT NOT NULL,
    `adjustment_amount` INT NOT NULL DEFAULT 0,
    `rental_cost` INT NOT NULL,
    `late_days` INT NOT NULL DEFAULT 0,
    `late_fee` INT NOT NULL DEFAULT 0,
    `total_cost` INT NOT NULL,
    `status` ENUM('ongoing', 'completed', 'cancelled') NOT NULL DEFAULT 'ongoing',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_rentals_status_dates` (`status`, `rental_date`, `due_date`),
    CONSTRAINT `fk_rentals_vehicle`
        FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_rentals_customer`
        FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Seed Data
-- ============================================================

-- Default Admin Account (username: admin | password: admin123)
INSERT INTO `users` (`name`, `username`, `password`, `role`) VALUES
('Administrator', 'admin', '$2y$10$ZAhy22VHGkYyW1C6xMgoFOHvgYJnAeHJC6FeboeaBuEp7jqg5LPiO', 'admin');

-- Sample Vehicles (Cars, Motorcycles, Buses)
INSERT INTO `vehicles` (`code`, `name`, `type`, `license_plate`, `year`, `daily_rate`, `capacity`, `status`, `notes`) VALUES
('CAR-001', 'Toyota Avanza 1.5 G', 'car', 'B 1420 KVA', 2023, 350000, 7, 'available', 'MPV keluarga, transmisi otomatis, AC double blower.'),
('CAR-002', 'Honda Brio RS CVT', 'car', 'B 2891 SRY', 2024, 300000, 5, 'rented', 'City car irit bahan bakar, cocok untuk dalam kota.'),
('CAR-003', 'Toyota Innova Zenix', 'car', 'B 1908 ZNX', 2024, 550000, 7, 'available', 'MPV premium hybrid, nyaman untuk perjalanan jarak jauh.'),
('MTR-001', 'Honda Vario 160 ABS', 'motorcycle', 'D 4512 VAR', 2024, 95000, 2, 'available', 'Skutik 160cc, termasuk 2 helm SNI dan jas hujan.'),
('MTR-002', 'Yamaha NMAX 155 Connected', 'motorcycle', 'D 6120 NMX', 2023, 120000, 2, 'available', 'Skutik maxi nyaman untuk touring dan harian.'),
('MTR-003', 'Honda Scoopy Prestige', 'motorcycle', 'D 3319 SCP', 2023, 85000, 2, 'maintenance', 'Servis rutin berkala dan penggantian ban belakang.'),
('BUS-001', 'Isuzu Elf Long Giga', 'bus', 'B 7210 ELF', 2022, 1100000, 19, 'available', 'Microbus pariwisata AC, audio karaoke, reclining seat.'),
('BUS-002', 'Mercedes-Benz OH 1626 Jetbus', 'bus', 'B 7805 JBS', 2023, 2400000, 45, 'available', 'Big bus pariwisata eksekutif, toilet & bagasi luas.');

-- Sample Vehicle Multi-Image Gallery
INSERT INTO `vehicle_images` (`vehicle_id`, `image_path`, `is_primary`, `sort_order`) VALUES
(1, 'public/uploads/vehicles/veh_1_avanza_exterior.jpg', 1, 1),
(1, 'public/uploads/vehicles/veh_1_avanza_interior.jpg', 0, 2),
(2, 'public/uploads/vehicles/veh_2_brio_exterior.jpg', 1, 1),
(3, 'public/uploads/vehicles/veh_3_zenix_exterior.jpg', 1, 1),
(3, 'public/uploads/vehicles/veh_3_zenix_interior.jpg', 0, 2),
(4, 'public/uploads/vehicles/veh_4_vario_exterior.jpg', 1, 1),
(5, 'public/uploads/vehicles/veh_5_nmax_exterior.jpg', 1, 1),
(5, 'public/uploads/vehicles/veh_5_nmax_detail.jpg', 0, 2),
(6, 'public/uploads/vehicles/veh_6_scoopy_exterior.jpg', 1, 1),
(7, 'public/uploads/vehicles/veh_7_elf_exterior.jpg', 1, 1),
(7, 'public/uploads/vehicles/veh_7_elf_interior.jpg', 0, 2),
(8, 'public/uploads/vehicles/veh_8_jetbus_exterior.jpg', 1, 1);

-- Sample Customers
INSERT INTO `customers` (`customer_code`, `name`, `phone`, `email`, `id_card_number`, `driver_license`, `address`, `status`) VALUES
('CUST-001', 'Budi Santoso', '081234567890', 'budi.santoso@example.com', '3273011205920001', 'sim_a', 'Jl. Merdeka No. 18, Bandung', 'active'),
('CUST-002', 'Siti Rahmawati', '081398765432', 'siti.rahma@example.com', '3273025408950002', 'sim_c', 'Jl. Asia Afrika No. 42, Bandung', 'active'),
('CUST-003', 'Andi Wijaya', '082111223344', 'andi.wijaya@example.com', '3174051903880003', 'sim_a', 'Jl. Sudirman Kav. 21, Jakarta Selatan', 'active'),
('CUST-004', 'Dewi Lestari', '085677889900', 'dewi.lestari@example.com', '3273086107970004', 'sim_b1', 'Jl. Dago Atas No. 105, Bandung', 'active'),
('CUST-005', 'Rizky Pratama', '087822334455', 'rizky.pratama@example.com', '3204091511940005', 'sim_c', 'Jl. Buah Batu No. 77, Bandung', 'active');

-- Sample Rental Transactions
-- 1) Completed Car Rental (7 days -> 10% discount: 350,000 * 7 = 2,450,000; -245,000 = 2,205,000; on time)
-- 2) Completed Motorcycle Rental (4 days -> 15% discount: 95,000 * 4 = 380,000; -57,000 = 323,000; 2 days late -> 190,000 fine)
-- 3) Completed Bus Rental (2 days -> +350,000/day driver: 1,100,000 * 2 = 2,200,000; +700,000 = 2,900,000; on time)
-- 4) Ongoing Car Rental (3 days -> no discount: 300,000 * 3 = 900,000; vehicle CAR-002 status = rented)
INSERT INTO `rentals` (
    `rental_code`, `vehicle_id`, `customer_id`, `rental_date`, `duration_days`, `due_date`, `return_date`,
    `daily_rate_snapshot`, `base_cost`, `adjustment_amount`, `rental_cost`, `late_days`, `late_fee`, `total_cost`,
    `status`, `notes`
) VALUES
('RNT-202611-001', 1, 1, '2026-11-10', 7, '2026-11-17', '2026-11-17',
 350000, 2450000, -245000, 2205000, 0, 0, 2205000,
 'completed', 'Perjalanan dinas luar kota, kondisi unit kembali bersih dan lengkap.'),
('RNT-202611-002', 4, 2, '2026-11-22', 4, '2026-11-26', '2026-11-28',
 95000, 380000, -57000, 323000, 2, 190000, 513000,
 'completed', 'Kembali terlambat 2 hari, denda telah dilunasi saat pengembalian.'),
('RNT-202612-001', 7, 4, '2026-12-05', 2, '2026-12-07', '2026-12-07',
 1100000, 2200000, 700000, 2900000, 0, 0, 2900000,
 'completed', 'Sewa rombongan study tour kampus, termasuk sopir.'),
('RNT-202612-002', 2, 3, '2026-12-20', 3, '2026-12-23', NULL,
 300000, 900000, 0, 900000, 0, 0, 900000,
 'ongoing', 'Sewa harian dalam kota, KTP asli dititipkan sebagai jaminan.');
