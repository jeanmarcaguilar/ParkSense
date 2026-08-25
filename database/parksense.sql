-- ParkSense Database Schema
-- Parking Management & Analytics System

-- Create Database
CREATE DATABASE IF NOT EXISTS parksense;
USE parksense;

-- Drop existing tables if they exist
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS parking_sessions;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS vehicles;
DROP TABLE IF EXISTS parking_rates;
DROP TABLE IF EXISTS parking_spaces;
DROP TABLE IF EXISTS parking_zones;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS users;

-- Users Table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('ADMIN', 'MANAGER', 'STAFF') NOT NULL DEFAULT 'STAFF',
    avatar VARCHAR(255) DEFAULT NULL,
    status ENUM('ACTIVE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Parking Zones Table
CREATE TABLE parking_zones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Parking Spaces Table
CREATE TABLE parking_spaces (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parking_zone_id INT NOT NULL,
    space_number VARCHAR(50) NOT NULL,
    space_type ENUM('REGULAR', 'VIP', 'MOTORCYCLE', 'EV', 'PWD') NOT NULL DEFAULT 'REGULAR',
    status ENUM('AVAILABLE', 'OCCUPIED', 'RESERVED', 'MAINTENANCE') NOT NULL DEFAULT 'AVAILABLE',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parking_zone_id) REFERENCES parking_zones(id) ON DELETE CASCADE,
    UNIQUE KEY unique_space_in_zone (parking_zone_id, space_number),
    INDEX idx_status (status),
    INDEX idx_type (space_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Parking Rates Table
CREATE TABLE parking_rates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_type ENUM('CAR', 'MOTORCYCLE', 'SUV', 'VAN', 'TRUCK') NOT NULL UNIQUE,
    base_rate DECIMAL(10, 2) NOT NULL,
    additional_hour_rate DECIMAL(10, 2) NOT NULL,
    grace_period_minutes INT NOT NULL DEFAULT 15,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_vehicle_type (vehicle_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vehicles Table
CREATE TABLE vehicles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plate_number VARCHAR(50) NOT NULL UNIQUE,
    vehicle_type ENUM('CAR', 'MOTORCYCLE', 'SUV', 'VAN', 'TRUCK') NOT NULL,
    brand VARCHAR(255),
    model VARCHAR(255),
    color VARCHAR(100),
    owner_name VARCHAR(255),
    owner_contact VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_plate_number (plate_number),
    INDEX idx_vehicle_type (vehicle_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Parking Sessions Table
CREATE TABLE parking_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_number VARCHAR(50) NOT NULL UNIQUE,
    vehicle_id INT NOT NULL,
    parking_space_id INT NOT NULL,
    entry_time DATETIME NOT NULL,
    exit_time DATETIME,
    duration_minutes INT,
    total_fee DECIMAL(10, 2),
    status ENUM('ACTIVE', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'ACTIVE',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    FOREIGN KEY (parking_space_id) REFERENCES parking_spaces(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_ticket_number (ticket_number),
    INDEX idx_status (status),
    INDEX idx_entry_time (entry_time),
    INDEX idx_vehicle_id (vehicle_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments Table
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parking_session_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('CASH', 'GCASH', 'CARD') NOT NULL,
    payment_status ENUM('PENDING', 'PAID', 'CANCELLED') NOT NULL DEFAULT 'PAID',
    paid_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parking_session_id) REFERENCES parking_sessions(id) ON DELETE CASCADE,
    INDEX idx_parking_session_id (parking_session_id),
    INDEX idx_payment_status (payment_status),
    INDEX idx_paid_at (paid_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reservations Table
CREATE TABLE reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT NOT NULL,
    parking_space_id INT NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    status ENUM('PENDING', 'CONFIRMED', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    FOREIGN KEY (parking_space_id) REFERENCES parking_spaces(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_start_time (start_time),
    INDEX idx_end_time (end_time),
    INDEX idx_parking_space_id (parking_space_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications Table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('INFO', 'SUCCESS', 'WARNING', 'ERROR') NOT NULL DEFAULT 'INFO',
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Activity Logs Table
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(255) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings Table
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(255) NOT NULL UNIQUE,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Parking Zones
INSERT INTO parking_zones (name, code, description) VALUES
('Zone A', 'ZONE_A', 'Main parking area for regular vehicles'),
('Zone B', 'ZONE_B', 'Secondary parking area near entrance'),
('VIP Zone', 'ZONE_VIP', 'Premium parking zone for VIP customers'),
('Motorcycle Zone', 'ZONE_MC', 'Dedicated motorcycle parking area');

-- Insert Parking Rates
INSERT INTO parking_rates (vehicle_type, base_rate, additional_hour_rate, grace_period_minutes) VALUES
('CAR', 50.00, 20.00, 15),
('MOTORCYCLE', 30.00, 10.00, 15),
('SUV', 70.00, 30.00, 15),
('VAN', 80.00, 35.00, 15),
('TRUCK', 100.00, 40.00, 15);

-- Insert Parking Spaces (40 spaces total)
-- Zone A - 15 spaces
INSERT INTO parking_spaces (parking_zone_id, space_number, space_type, status) VALUES
(1, 'A01', 'REGULAR', 'AVAILABLE'),
(1, 'A02', 'REGULAR', 'AVAILABLE'),
(1, 'A03', 'REGULAR', 'AVAILABLE'),
(1, 'A04', 'REGULAR', 'AVAILABLE'),
(1, 'A05', 'REGULAR', 'AVAILABLE'),
(1, 'A06', 'REGULAR', 'AVAILABLE'),
(1, 'A07', 'REGULAR', 'AVAILABLE'),
(1, 'A08', 'REGULAR', 'AVAILABLE'),
(1, 'A09', 'REGULAR', 'AVAILABLE'),
(1, 'A10', 'REGULAR', 'AVAILABLE'),
(1, 'A11', 'VIP', 'AVAILABLE'),
(1, 'A12', 'VIP', 'AVAILABLE'),
(1, 'A13', 'PWD', 'AVAILABLE'),
(1, 'A14', 'PWD', 'AVAILABLE'),
(1, 'A15', 'EV', 'MAINTENANCE');

-- Zone B - 15 spaces
INSERT INTO parking_spaces (parking_zone_id, space_number, space_type, status) VALUES
(2, 'B01', 'REGULAR', 'AVAILABLE'),
(2, 'B02', 'REGULAR', 'AVAILABLE'),
(2, 'B03', 'REGULAR', 'AVAILABLE'),
(2, 'B04', 'REGULAR', 'AVAILABLE'),
(2, 'B05', 'REGULAR', 'AVAILABLE'),
(2, 'B06', 'REGULAR', 'AVAILABLE'),
(2, 'B07', 'REGULAR', 'AVAILABLE'),
(2, 'B08', 'REGULAR', 'AVAILABLE'),
(2, 'B09', 'REGULAR', 'AVAILABLE'),
(2, 'B10', 'REGULAR', 'AVAILABLE'),
(2, 'B11', 'VIP', 'AVAILABLE'),
(2, 'B12', 'VIP', 'AVAILABLE'),
(2, 'B13', 'PWD', 'AVAILABLE'),
(2, 'B14', 'PWD', 'AVAILABLE'),
(2, 'B15', 'EV', 'AVAILABLE');

-- VIP Zone - 5 spaces
INSERT INTO parking_spaces (parking_zone_id, space_number, space_type, status) VALUES
(3, 'V01', 'VIP', 'AVAILABLE'),
(3, 'V02', 'VIP', 'AVAILABLE'),
(3, 'V03', 'VIP', 'AVAILABLE'),
(3, 'V04', 'VIP', 'AVAILABLE'),
(3, 'V05', 'VIP', 'AVAILABLE');

-- Motorcycle Zone - 5 spaces
INSERT INTO parking_spaces (parking_zone_id, space_number, space_type, status) VALUES
(4, 'M01', 'MOTORCYCLE', 'AVAILABLE'),
(4, 'M02', 'MOTORCYCLE', 'AVAILABLE'),
(4, 'M03', 'MOTORCYCLE', 'AVAILABLE'),
(4, 'M04', 'MOTORCYCLE', 'AVAILABLE'),
(4, 'M05', 'MOTORCYCLE', 'AVAILABLE');

-- Insert Vehicles (20 vehicles)
INSERT INTO vehicles (plate_number, vehicle_type, brand, model, color, owner_name, owner_contact) VALUES
('ABC-1234', 'CAR', 'Toyota', 'Vios', 'Silver', 'Juan Dela Cruz', '09171234567'),
('XYZ-5678', 'CAR', 'Honda', 'Civic', 'Black', 'Maria Santos', '09182345678'),
('DEF-9012', 'SUV', 'Ford', 'Everest', 'White', 'Pedro Reyes', '09193456789'),
('GHI-3456', 'VAN', 'Toyota', 'Hiace', 'Blue', 'Ana Garcia', '09204567890'),
('JKL-7890', 'CAR', 'Mitsubishi', 'Mirage', 'Red', 'Carlos Mendoza', '09215678901'),
('MNO-2345', 'MOTORCYCLE', 'Honda', 'XRM', 'Black', 'Rosa Lim', '09226789012'),
('PQR-6789', 'CAR', 'Nissan', 'Almera', 'Gray', 'Jose Tan', '09237890123'),
('STU-0123', 'SUV', 'Toyota', 'Fortuner', 'Brown', 'Liza Wong', '09248901234'),
('VWX-4567', 'CAR', 'Kia', 'Solenso', 'White', 'Michael Cruz', '09259012345'),
('YZA-8901', 'TRUCK', 'Isuzu', 'NQR', 'Blue', 'David Lee', '09260123456'),
('BCD-1234', 'CAR', 'Hyundai', 'Accent', 'Silver', 'Sarah Kim', '09271234567'),
('EFG-5678', 'MOTORCYCLE', 'Yamaha', 'Mio', 'Red', 'John Park', '09282345678'),
('HIJ-9012', 'CAR', 'Chevrolet', 'Spark', 'Black', 'Emily Chen', '09293456789'),
('KLM-3456', 'SUV', 'Mitsubishi', 'Montero', 'White', 'Robert Garcia', '09304567890'),
('NOP-7890', 'VAN', 'Ford', 'Transit', 'Green', 'Lisa Wang', '09315678901'),
('QRS-0123', 'CAR', 'Suzuki', 'Celerio', 'Blue', 'Tom Martinez', '09326789012'),
('TUV-4567', 'MOTORCYCLE', 'Kawasaki', 'Barako', 'Black', 'Anna Lee', '09337890123'),
('WXY-8901', 'CAR', 'Mazda', '3', 'Red', 'Chris Brown', '09348901234'),
('ZAB-2345', 'SUV', 'Honda', 'CR-V', 'Silver', 'Michelle Davis', '09359012345'),
('CDE-6789', 'CAR', 'Volkswagen', 'Polo', 'White', 'James Wilson', '09360123456');

-- Insert Parking Sessions (20 sessions - mix of active and completed)
-- Using valid parking space IDs (1-40)
INSERT INTO parking_sessions (ticket_number, vehicle_id, parking_space_id, entry_time, exit_time, duration_minutes, total_fee, status, created_by) VALUES
('PS-2026-0001', 1, 2, DATE_SUB(NOW(), INTERVAL 3 HOUR), NULL, NULL, NULL, 'ACTIVE', 3),
('PS-2026-0002', 2, 5, DATE_SUB(NOW(), INTERVAL 5 HOUR), DATE_SUB(NOW(), INTERVAL 1 HOUR), 240, 130.00, 'COMPLETED', 3),
('PS-2026-0003', 3, 12, DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL, NULL, NULL, 'ACTIVE', 4),
('PS-2026-0004', 4, 17, DATE_SUB(NOW(), INTERVAL 8 HOUR), DATE_SUB(NOW(), INTERVAL 4 HOUR), 240, 150.00, 'COMPLETED', 4),
('PS-2026-0005', 5, 22, DATE_SUB(NOW(), INTERVAL 1 HOUR), NULL, NULL, NULL, 'ACTIVE', 5),
('PS-2026-0006', 6, 16, DATE_SUB(NOW(), INTERVAL 6 HOUR), DATE_SUB(NOW(), INTERVAL 2 HOUR), 240, 70.00, 'COMPLETED', 3),
('PS-2026-0007', 7, 23, DATE_SUB(NOW(), INTERVAL 4 HOUR), NULL, NULL, NULL, 'ACTIVE', 4),
('PS-2026-0008', 8, 35, DATE_SUB(NOW(), INTERVAL 10 HOUR), DATE_SUB(NOW(), INTERVAL 6 HOUR), 240, 170.00, 'COMPLETED', 5),
('PS-2026-0009', 9, 6, DATE_SUB(NOW(), INTERVAL 30 MINUTE), NULL, NULL, NULL, 'ACTIVE', 3),
('PS-2026-0010', 10, 19, DATE_SUB(NOW(), INTERVAL 12 HOUR), DATE_SUB(NOW(), INTERVAL 8 HOUR), 240, 220.00, 'COMPLETED', 4),
('PS-2026-0011', 11, 3, DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL, NULL, NULL, 'ACTIVE', 5),
('PS-2026-0012', 12, 18, DATE_SUB(NOW(), INTERVAL 7 HOUR), DATE_SUB(NOW(), INTERVAL 3 HOUR), 240, 70.00, 'COMPLETED', 3),
('PS-2026-0013', 13, 9, DATE_SUB(NOW(), INTERVAL 1 HOUR), NULL, NULL, NULL, 'ACTIVE', 4),
('PS-2026-0014', 14, 33, DATE_SUB(NOW(), INTERVAL 9 HOUR), DATE_SUB(NOW(), INTERVAL 5 HOUR), 240, 190.00, 'COMPLETED', 5),
('PS-2026-0015', 15, 27, DATE_SUB(NOW(), INTERVAL 3 HOUR), NULL, NULL, NULL, 'ACTIVE', 3),
('PS-2026-0016', 16, 32, DATE_SUB(NOW(), INTERVAL 5 HOUR), DATE_SUB(NOW(), INTERVAL 1 HOUR), 240, 70.00, 'COMPLETED', 4),
('PS-2026-0017', 17, 4, DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL, NULL, NULL, 'ACTIVE', 5),
('PS-2026-0018', 18, 38, DATE_SUB(NOW(), INTERVAL 11 HOUR), DATE_SUB(NOW(), INTERVAL 7 HOUR), 240, 170.00, 'COMPLETED', 3),
('PS-2026-0019', 19, 10, DATE_SUB(NOW(), INTERVAL 1 HOUR), NULL, NULL, NULL, 'ACTIVE', 4),
('PS-2026-0020', 20, 21, DATE_SUB(NOW(), INTERVAL 4 HOUR), DATE_SUB(NOW(), INTERVAL 0 HOUR), 240, 130.00, 'COMPLETED', 5);

-- Update parking space status based on sessions and reservations
-- First, reset all spaces to AVAILABLE
UPDATE parking_spaces SET status = 'AVAILABLE';
-- Set active session spaces to OCCUPIED (based on ACTIVE sessions above)
UPDATE parking_spaces SET status = 'OCCUPIED' WHERE id IN (2, 12, 22, 25, 6, 3, 9, 4, 10);
-- Set confirmed reservation spaces to RESERVED (based on CONFIRMED reservations above)
UPDATE parking_spaces SET status = 'RESERVED' WHERE id IN (11, 18, 26, 32, 14, 19);

-- Insert Payments (for completed sessions)
INSERT INTO payments (parking_session_id, amount, payment_method, payment_status, paid_at) VALUES
(2, 130.00, 'CASH', 'PAID', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(4, 150.00, 'GCASH', 'PAID', DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(6, 70.00, 'CARD', 'PAID', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(8, 170.00, 'CASH', 'PAID', DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(10, 220.00, 'GCASH', 'PAID', DATE_SUB(NOW(), INTERVAL 8 HOUR)),
(12, 70.00, 'CARD', 'PAID', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(14, 190.00, 'CASH', 'PAID', DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(16, 70.00, 'GCASH', 'PAID', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(18, 170.00, 'CARD', 'PAID', DATE_SUB(NOW(), INTERVAL 7 HOUR)),
(20, 130.00, 'CASH', 'PAID', NOW());

-- Insert Reservations (10 reservations)
INSERT INTO reservations (vehicle_id, parking_space_id, start_time, end_time, status, created_by) VALUES
(11, 11, DATE_ADD(NOW(), INTERVAL 2 HOUR), DATE_ADD(NOW(), INTERVAL 6 HOUR), 'CONFIRMED', 3),
(13, 18, DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 1 DAY), INTERVAL 4 HOUR), 'CONFIRMED', 4),
(15, 26, DATE_ADD(NOW(), INTERVAL 3 HOUR), DATE_ADD(NOW(), INTERVAL 8 HOUR), 'PENDING', 5),
(17, 32, DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 2 DAY), INTERVAL 5 HOUR), 'CONFIRMED', 3),
(19, 8, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 20 HOUR), 'COMPLETED', 4),
(1, 14, DATE_ADD(NOW(), INTERVAL 4 HOUR), DATE_ADD(NOW(), INTERVAL 10 HOUR), 'PENDING', 5),
(3, 19, DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 1 DAY), INTERVAL 3 HOUR), 'CONFIRMED', 3),
(5, 24, DATE_ADD(NOW(), INTERVAL 5 HOUR), DATE_ADD(NOW(), INTERVAL 9 HOUR), 'CANCELLED', 4),
(7, 13, DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 2 DAY), INTERVAL 6 HOUR), 'PENDING', 5),
(9, 29, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(DATE_SUB(NOW(), INTERVAL 2 DAY), INTERVAL 18 HOUR), 'COMPLETED', 3);

-- Update parking space status for confirmed reservations
UPDATE parking_spaces SET status = 'RESERVED' WHERE id IN (11, 18, 26, 32, 14, 19);

-- Insert Notifications
INSERT INTO notifications (user_id, title, message, type, is_read) VALUES
(1, 'System Update', 'ParkSense system has been updated successfully.', 'INFO', FALSE),
(1, 'High Occupancy Alert', 'Zone A is almost full. Only 5 spaces available.', 'WARNING', FALSE),
(2, 'New Reservation', 'A new reservation has been created for VIP Zone.', 'INFO', TRUE),
(3, 'Payment Received', 'Payment of ₱130.00 received for session PS-2026-0002.', 'SUCCESS', FALSE),
(4, 'Session Completed', 'Parking session PS-2026-0004 has been completed.', 'INFO', TRUE),
(5, 'Maintenance Required', 'Parking space A15 is under maintenance.', 'WARNING', FALSE),
(1, 'Daily Report', 'Today\'s revenue has reached ₱1,570.00.', 'SUCCESS', TRUE),
(2, 'User Activity', 'New staff account created.', 'INFO', FALSE),
(3, 'Zone Full', 'Motorcycle Zone is now at full capacity.', 'WARNING', TRUE),
(4, 'Reservation Cancelled', 'Reservation for space 23 has been cancelled.', 'INFO', FALSE);

-- Insert Activity Logs
INSERT INTO activity_logs (user_id, action, description) VALUES
(1, 'LOGIN', 'Admin logged in to the system'),
(2, 'LOGIN', 'Manager logged in to the system'),
(3, 'LOGIN', 'Staff logged in to the system'),
(3, 'VEHICLE_CREATED', 'Staff registered vehicle ABC-1234'),
(3, 'PARKING_ENTRY', 'Staff created parking session PS-2026-0001'),
(3, 'PARKING_EXIT', 'Staff completed parking session PS-2026-0002'),
(4, 'RESERVATION_CREATED', 'Staff created reservation for space 11'),
(5, 'PAYMENT_RECEIVED', 'Staff received payment for session PS-2026-0004'),
(1, 'USER_CREATED', 'Admin created new staff account'),
(2, 'ZONE_CREATED', 'Manager created new parking zone'),
(3, 'SPACE_STATUS_CHANGED', 'Staff changed space A02 to OCCUPIED'),
(4, 'RATE_UPDATED', 'Manager updated parking rates'),
(5, 'SETTINGS_UPDATED', 'Admin updated system settings'),
(1, 'LOGIN', 'Admin logged in to the system'),
(3, 'VEHICLE_CREATED', 'Staff registered vehicle XYZ-5678'),
(2, 'RESERVATION_CANCELLED', 'Manager cancelled reservation for space 23'),
(4, 'PARKING_ENTRY', 'Staff created parking session PS-2026-0003');

-- Insert Settings
INSERT INTO settings (setting_key, setting_value) VALUES
('parking_name', 'ParkSense - Intelligent Parking Management'),
('contact_number', '+63 2 8123 4567'),
('address', '123 Main Street, Metro Manila, Philippines'),
('currency', 'PHP'),
('grace_period', '15'),
('business_hours', '24/7'),
('max_reservation_days', '7');

-- Create views for easier queries
DROP VIEW IF EXISTS parking_occupancy;
CREATE VIEW parking_occupancy AS
SELECT 
    pz.id as zone_id,
    pz.name as zone_name,
    pz.code as zone_code,
    COUNT(ps.id) as total_spaces,
    SUM(CASE WHEN ps.status = 'AVAILABLE' THEN 1 ELSE 0 END) as available_spaces,
    SUM(CASE WHEN ps.status = 'OCCUPIED' THEN 1 ELSE 0 END) as occupied_spaces,
    SUM(CASE WHEN ps.status = 'RESERVED' THEN 1 ELSE 0 END) as reserved_spaces,
    SUM(CASE WHEN ps.status = 'MAINTENANCE' THEN 1 ELSE 0 END) as maintenance_spaces,
    ROUND((SUM(CASE WHEN ps.status = 'OCCUPIED' THEN 1 ELSE 0 END) / COUNT(ps.id)) * 100, 2) as occupancy_percentage
FROM parking_zones pz
LEFT JOIN parking_spaces ps ON pz.id = ps.parking_zone_id
GROUP BY pz.id, pz.name, pz.code;

DROP VIEW IF EXISTS active_vehicles;
CREATE VIEW active_vehicles AS
SELECT 
    v.id,
    v.plate_number,
    v.vehicle_type,
    v.brand,
    v.model,
    v.color,
    v.owner_name,
    v.owner_contact,
    ps.id as session_id,
    ps.ticket_number,
    ps.entry_time,
    pks.space_number,
    pz.name as zone_name,
    pz.code as zone_code
FROM vehicles v
INNER JOIN parking_sessions ps ON v.id = ps.vehicle_id AND ps.status = 'ACTIVE'
INNER JOIN parking_spaces pks ON ps.parking_space_id = pks.id
INNER JOIN parking_zones pz ON pks.parking_zone_id = pz.id;

DROP VIEW IF EXISTS daily_revenue;
CREATE VIEW daily_revenue AS
SELECT 
    DATE(paid_at) as date,
    COUNT(*) as transaction_count,
    SUM(amount) as total_revenue
FROM payments
WHERE payment_status = 'PAID'
GROUP BY DATE(paid_at)
ORDER BY date DESC;
