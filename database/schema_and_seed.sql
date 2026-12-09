CREATE DATABASE IF NOT EXISTS manajemen_indekos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE manajemen_indekos;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS complaints;
DROP TABLE IF EXISTS billings;
DROP TABLE IF EXISTS tenants;
DROP TABLE IF EXISTS rooms;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('Admin','Penghuni') NOT NULL DEFAULT 'Penghuni',
  full_name VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE rooms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_number VARCHAR(20) NOT NULL UNIQUE,
  floor INT UNSIGNED NOT NULL,
  room_type ENUM('AC','Non-AC') NOT NULL,
  base_price DECIMAL(12,2) NOT NULL,
  ac_brand VARCHAR(100) NULL,
  maintenance_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
  fan_included TINYINT(1) NOT NULL DEFAULT 0,
  ventilation_type VARCHAR(100) NULL,
  status ENUM('Tersedia','Terisi') NOT NULL DEFAULT 'Tersedia'
) ENGINE=InnoDB;

CREATE TABLE tenants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  nik VARCHAR(16) NOT NULL UNIQUE,
  phone VARCHAR(20) NOT NULL,
  check_in_date DATE NOT NULL,
  status ENUM('Aktif','Tidak Aktif') NOT NULL DEFAULT 'Aktif',
  room_id INT UNSIGNED NULL,
  CONSTRAINT fk_tenant_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE billings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  room_id INT UNSIGNED NOT NULL,
  invoice_number VARCHAR(30) NOT NULL UNIQUE,
  billing_month TINYINT UNSIGNED NOT NULL,
  billing_year SMALLINT UNSIGNED NOT NULL,
  room_rate DECIMAL(12,2) NOT NULL,
  electricity_token_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  water_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_bill DECIMAL(12,2) NOT NULL,
  payment_status ENUM('Belum Lunas','Lunas') NOT NULL DEFAULT 'Belum Lunas',
  payment_date DATE NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_billing_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_billing_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
  UNIQUE KEY uq_tenant_month (tenant_id, billing_month, billing_year)
) ENGINE=InnoDB;

CREATE TABLE complaints (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  room_id INT UNSIGNED NOT NULL,
  description TEXT NOT NULL,
  priority ENUM('Rendah','Sedang','Tinggi') NOT NULL DEFAULT 'Sedang',
  status ENUM('Pending','Diproses','Selesai') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_complaint_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_complaint_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO users (username, password, role, full_name) VALUES
('admin', '$2y$10$9de0zvABwQYQxpMuo6pALedPUfTBNwuLHPafg0z06XUo3ST3u6SBm', 'Admin', 'Arif Sahal Al-Azmi'),
('penghuni', '$2y$10$9de0zvABwQYQxpMuo6pALedPUfTBNwuLHPafg0z06XUo3ST3u6SBm', 'Penghuni', 'Rizky Ramadhan');

INSERT INTO rooms (room_number, floor, room_type, base_price, ac_brand, maintenance_fee, fan_included, ventilation_type, status) VALUES
('A-101', 1, 'AC', 850000, 'Panasonic', 75000, 1, NULL, 'Terisi'),
('A-102', 1, 'AC', 900000, 'Samsung', 80000, 1, NULL, 'Tersedia'),
('A-103', 1, 'AC', 950000, 'Daikin', 85000, 1, NULL, 'Tersedia'),
('B-201', 2, 'Non-AC', 650000, NULL, 0, 1, 'Sirkulasi silang', 'Terisi'),
('B-202', 2, 'Non-AC', 700000, NULL, 0, 1, 'Jendela besar', 'Terisi'),
('B-203', 2, 'Non-AC', 675000, NULL, 0, 0, 'Dinding terbuka', 'Tersedia');

INSERT INTO tenants (name, nik, phone, check_in_date, status, room_id) VALUES
('Rizky Ramadhan', '3201010101010001', '081234567801', '2026-01-05', 'Aktif', 1),
('Dinda Putri', '3201010101010002', '081234567802', '2026-02-10', 'Aktif', 4),
('Bagus Pratama', '3201010101010003', '081234567803', '2026-03-01', 'Aktif', 5);

INSERT INTO billings (tenant_id, room_id, invoice_number, billing_month, billing_year, room_rate, electricity_token_cost, water_fee, total_bill, payment_status, payment_date) VALUES
(1, 1, 'INV-202601-0001', 1, 2026, 925000, 100000, 50000, 1075000, 'Lunas', '2026-01-10'),
(2, 4, 'INV-202603-0004', 3, 2026, 650000, 75000, 40000, 765000, 'Belum Lunas', NULL);

INSERT INTO complaints (tenant_id, room_id, description, priority, status) VALUES
(2, 4, 'Kipas angin tidak menyala saat dicolok.', 'Sedang', 'Diproses');
