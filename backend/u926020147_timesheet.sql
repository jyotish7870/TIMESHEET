-- ============================================
-- SKETCHCOM Mumbai Timesheet Database
-- Database Name: u926020147_timesheet
-- Hostinger Configuration
-- ============================================

-- Note: Database should already be created in Hostinger cPanel
-- USE u926020147_timesheet;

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
    plain_password VARCHAR(100) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_employee_id (employee_id),
    INDEX idx_username (username),
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Table: timesheets
-- Stores daily timesheet entries for employees
-- ============================================
CREATE TABLE IF NOT EXISTS timesheets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    work_date DATE NOT NULL,
    location VARCHAR(100) DEFAULT 'Mumbai',
    quantity_assigned VARCHAR(255) DEFAULT '',
    quantity_completed VARCHAR(255) DEFAULT '',
    start_time TIME NULL DEFAULT NULL,
    end_time TIME NULL DEFAULT NULL,
    hours_worked DECIMAL(4,2) NOT NULL DEFAULT 0.00,
    work_description TEXT NOT NULL,
    leave_type ENUM('', 'leave', 'holiday') DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    UNIQUE KEY unique_employee_date (employee_id, work_date),
    INDEX idx_work_date (work_date),
    INDEX idx_employee_date (employee_id, work_date),
    INDEX idx_employee_id (employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Default Admin Account (Optional)
-- Username: admin
-- Password: admin123 (Please change after first login)
-- ============================================
-- INSERT INTO employees (name, employee_id, location, username, password, plain_password) 
-- VALUES ('Admin User', 'ADMIN001', 'Mumbai', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin123');
