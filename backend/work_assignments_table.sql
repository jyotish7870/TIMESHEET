-- Work Assignments Table
-- Stores client and project assignments for employees

CREATE TABLE IF NOT EXISTS work_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    client_name VARCHAR(500) NOT NULL,
    project_name VARCHAR(500) NOT NULL,
    po_number VARCHAR(255) DEFAULT 'TBA',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    INDEX idx_employee_id (employee_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Note: Each employee can have one active work assignment at a time
-- When creating a new assignment, set previous assignments to is_active = 0
