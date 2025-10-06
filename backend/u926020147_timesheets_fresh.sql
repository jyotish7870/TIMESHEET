-- ============================================
-- SKETCHCOM Timesheet Management System
-- Fresh Database for Hostinger Production
-- Database Name: u926020147_timesheets
-- Created: October 2025
-- ============================================

-- Create database (if not exists)
CREATE DATABASE IF NOT EXISTS u926020147_timesheets DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE u926020147_timesheets;

-- ============================================
-- Table: admins
-- Stores administrator accounts
-- ============================================
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) DEFAULT NULL,
    full_name VARCHAR(100) DEFAULT NULL,
    role VARCHAR(20) DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin account
-- Username: jyotish
-- Password: admin123 (CHANGE THIS AFTER FIRST LOGIN!)
INSERT INTO admins (username, password, email, full_name, role) VALUES 
('jyotish', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'jyotishkr7870716740@gmail.com', 'Jyotish Kumar', 'admin')
ON DUPLICATE KEY UPDATE username=username;

-- ============================================
-- Table: employees
-- Stores employee information for Mumbai office
-- ============================================
CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    employee_id VARCHAR(50) UNIQUE NOT NULL,
    location VARCHAR(100) NOT NULL DEFAULT 'Mumbai',
    username VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    plain_password VARCHAR(100) NOT NULL,
    email VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    designation VARCHAR(100) DEFAULT NULL,
    department VARCHAR(100) DEFAULT NULL,
    joining_date DATE DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_employee_id (employee_id),
    INDEX idx_username (username),
    INDEX idx_name (name),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: timesheets
-- Stores daily timesheet entries for employees
-- INCLUDES ALL LATEST COLUMNS
-- ============================================
CREATE TABLE IF NOT EXISTS timesheets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    work_date DATE NOT NULL,
    location VARCHAR(200) DEFAULT '',
    quantity_assigned TEXT DEFAULT NULL,
    quantity_completed TEXT DEFAULT NULL,
    start_time TIME NULL DEFAULT NULL,
    end_time TIME NULL DEFAULT NULL,
    hours_worked DECIMAL(4,2) NULL DEFAULT 0.00,
    work_description TEXT NULL DEFAULT NULL,
    leave_type VARCHAR(20) DEFAULT '',
    submitted_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    UNIQUE KEY unique_employee_date (employee_id, work_date),
    INDEX idx_work_date (work_date),
    INDEX idx_employee_date (employee_id, work_date),
    INDEX idx_submitted (submitted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: work_assignments
-- Stores client and project assignments for employees
-- ============================================
CREATE TABLE IF NOT EXISTS work_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    client_name VARCHAR(500) NOT NULL,
    project_name VARCHAR(500) NOT NULL,
    po_number VARCHAR(255) DEFAULT 'TBA',
    location VARCHAR(200) DEFAULT '',
    quantity_assigned TEXT DEFAULT NULL,
    start_date DATE DEFAULT NULL,
    end_date DATE DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    INDEX idx_employee_id (employee_id),
    INDEX idx_active (is_active),
    INDEX idx_client (client_name(255)),
    INDEX idx_project (project_name(255))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Sample Data (Optional - for testing)
-- ============================================

-- Sample Employee (Username: test, Password: test123)
INSERT INTO employees (name, employee_id, location, username, password, plain_password, email, designation) VALUES 
('Test Employee', 'EMP001', 'Mumbai', 'test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'test123', 'test@example.com', 'Developer')
ON DUPLICATE KEY UPDATE username=username;

-- ============================================
-- Verification Queries
-- ============================================

-- Show all tables
SELECT 'Database tables created successfully!' AS Status;
SHOW TABLES;

-- Show table structures
SELECT 'admins table structure:' AS Info;
DESCRIBE admins;

SELECT 'employees table structure:' AS Info;
DESCRIBE employees;

SELECT 'timesheets table structure:' AS Info;
DESCRIBE timesheets;

SELECT 'work_assignments table structure:' AS Info;
DESCRIBE work_assignments;

-- Show counts
SELECT 'Admin count:' AS Info, COUNT(*) AS Total FROM admins;
SELECT 'Employee count:' AS Info, COUNT(*) AS Total FROM employees;

-- ============================================
-- IMPORTANT NOTES:
-- ============================================
-- 1. Default admin password is 'admin123' - CHANGE IT after first login!
-- 2. Default test employee password is 'test123'
-- 3. All tables use utf8mb4 charset for proper Unicode support
-- 4. Foreign keys ensure data integrity
-- 5. Indexes are added for better query performance
-- ============================================
