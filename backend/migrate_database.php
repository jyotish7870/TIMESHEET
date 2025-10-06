<?php
/**
 * Database Migration Script - Update Timesheets Table
 * 
 * This script adds the missing columns to the timesheets table
 * Run this once to update your database schema
 */

require_once 'api/config.php';

echo "<h2>Database Migration - Update Timesheets Table</h2>\n";
echo "<pre>\n";

try {
    $pdo = getDBConnection();
    echo "✓ Connected to database successfully\n\n";
    
    // Check current table structure
    echo "Current timesheets table structure:\n";
    echo "====================================\n";
    $stmt = $pdo->query("DESCRIBE timesheets");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $existingColumns = array_column($columns, 'Field');
    
    foreach ($columns as $column) {
        echo sprintf("%-25s %-15s %s\n", 
            $column['Field'], 
            $column['Type'], 
            $column['Null'] == 'YES' ? 'NULL' : 'NOT NULL'
        );
    }
    echo "\n";
    
    // Add location column if it doesn't exist
    if (!in_array('location', $existingColumns)) {
        echo "Adding 'location' column...";
        try {
            $pdo->exec("ALTER TABLE timesheets ADD COLUMN location VARCHAR(200) DEFAULT ''");
            echo " ✓ DONE\n";
        } catch (PDOException $e) {
            echo " ⚠ SKIPPED (may already exist)\n";
        }
    } else {
        echo "✓ 'location' column already exists\n";
    }
    
    // Add quantity_assigned column if it doesn't exist
    if (!in_array('quantity_assigned', $existingColumns)) {
        echo "Adding 'quantity_assigned' column...";
        try {
            $pdo->exec("ALTER TABLE timesheets ADD COLUMN quantity_assigned TEXT");
            echo " ✓ DONE\n";
        } catch (PDOException $e) {
            echo " ⚠ SKIPPED (may already exist)\n";
        }
    } else {
        echo "✓ 'quantity_assigned' column already exists\n";
    }
    
    // Add quantity_completed column if it doesn't exist
    if (!in_array('quantity_completed', $existingColumns)) {
        echo "Adding 'quantity_completed' column...";
        try {
            $pdo->exec("ALTER TABLE timesheets ADD COLUMN quantity_completed TEXT");
            echo " ✓ DONE\n";
        } catch (PDOException $e) {
            echo " ⚠ SKIPPED (may already exist)\n";
        }
    } else {
        echo "✓ 'quantity_completed' column already exists\n";
    }
    
    // Add leave_type column if it doesn't exist
    if (!in_array('leave_type', $existingColumns)) {
        echo "Adding 'leave_type' column...";
        try {
            $pdo->exec("ALTER TABLE timesheets ADD COLUMN leave_type VARCHAR(20) DEFAULT ''");
            echo " ✓ DONE\n";
        } catch (PDOException $e) {
            echo " ⚠ SKIPPED (may already exist)\n";
        }
    } else {
        echo "✓ 'leave_type' column already exists\n";
    }
    
    // Add submitted_at column if it doesn't exist
    if (!in_array('submitted_at', $existingColumns)) {
        echo "Adding 'submitted_at' column...";
        try {
            $pdo->exec("ALTER TABLE timesheets ADD COLUMN submitted_at TIMESTAMP NULL DEFAULT NULL");
            echo " ✓ DONE\n";
        } catch (PDOException $e) {
            echo " ⚠ SKIPPED (may already exist)\n";
        }
    } else {
        echo "✓ 'submitted_at' column already exists\n";
    }
    
    // Modify start_time to allow NULL
    echo "Modifying 'start_time' to allow NULL...";
    $pdo->exec("ALTER TABLE timesheets MODIFY COLUMN start_time TIME NULL DEFAULT NULL");
    echo " ✓ DONE\n";
    
    // Modify end_time to allow NULL
    echo "Modifying 'end_time' to allow NULL...";
    $pdo->exec("ALTER TABLE timesheets MODIFY COLUMN end_time TIME NULL DEFAULT NULL");
    echo " ✓ DONE\n";
    
    // Modify hours_worked to allow NULL
    echo "Modifying 'hours_worked' to allow NULL...";
    $pdo->exec("ALTER TABLE timesheets MODIFY COLUMN hours_worked DECIMAL(4,2) NULL DEFAULT 0");
    echo " ✓ DONE\n";
    
    // Modify work_description to allow NULL
    echo "Modifying 'work_description' to allow NULL...";
    $pdo->exec("ALTER TABLE timesheets MODIFY COLUMN work_description TEXT NULL DEFAULT NULL");
    echo " ✓ DONE\n";
    
    echo "\n";
    echo "Updated timesheets table structure:\n";
    echo "====================================\n";
    $stmt = $pdo->query("DESCRIBE timesheets");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $column) {
        echo sprintf("%-25s %-15s %s\n", 
            $column['Field'], 
            $column['Type'], 
            $column['Null'] == 'YES' ? 'NULL' : 'NOT NULL'
        );
    }
    
    echo "\n";
    echo "======================================\n";
    echo "✓ Migration completed successfully!\n";
    echo "======================================\n";
    echo "\nYou can now use the timesheet application.\n";
    echo "This script can be deleted or kept for reference.\n";
    
} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "\nPlease check your database credentials in api/config.php\n";
    exit(1);
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}

echo "</pre>\n";
?>
