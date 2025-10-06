<?php
// Database setup script - Run this once to create the database
$host = 'localhost';
$username = 'root';
$password = ''; // Change this if you have a MySQL password

// Try different common passwords if default fails
$passwords = ['', 'root', 'password', 'admin'];

// Try connecting with different passwords
$pdo = null;
foreach ($passwords as $pwd) {
    try {
        $pdo = new PDO("mysql:host=$host;charset=utf8", $username, $pwd);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $password = $pwd; // Store working password
        echo "Connected successfully with password: '" . ($pwd ? $pwd : 'empty') . "'\n";
        break;
    } catch(PDOException $e) {
        continue;
    }
}

if (!$pdo) {
    die("Could not connect to MySQL with any of the common passwords.\n");
}

try {
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS sketchcom_timesheet");
    echo "Database 'sketchcom_timesheet' created successfully or already exists.\n";
    
    // Now connect to the specific database
    $pdo = new PDO("mysql:host=$host;dbname=sketchcom_timesheet;charset=utf8", $username, $password);
    
    // Create employees table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS employees (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            employee_id VARCHAR(50) UNIQUE NOT NULL,
            location VARCHAR(100) NOT NULL DEFAULT 'Mumbai',
            username VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            plain_password VARCHAR(100) NOT NULL DEFAULT '',
            client_name VARCHAR(255) DEFAULT '',
            project_name VARCHAR(255) DEFAULT '',
            po_number VARCHAR(255) DEFAULT 'TBA',
            role VARCHAR(255) DEFAULT 'SPI Lead',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");
    
    // Create timesheets table
    $pdo->exec("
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
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_employee_date (employee_id, work_date),
            INDEX idx_employee_id (employee_id),
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");
    
    echo "Tables created successfully!\n";
    echo "Database setup complete.\n";
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>