<?php
// Add missing columns to employees table
$host = 'localhost';
$port = '3307';
$dbname = 'sketchcom_timesheet';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to database successfully!\n\n";
    
    // Add client_name column
    try {
        $pdo->exec("ALTER TABLE employees ADD COLUMN client_name VARCHAR(255) DEFAULT '' AFTER plain_password");
        echo "✓ Added client_name column\n";
    } catch(PDOException $e) {
        echo "- client_name column already exists or error: " . $e->getMessage() . "\n";
    }
    
    // Add project_name column
    try {
        $pdo->exec("ALTER TABLE employees ADD COLUMN project_name VARCHAR(255) DEFAULT '' AFTER client_name");
        echo "✓ Added project_name column\n";
    } catch(PDOException $e) {
        echo "- project_name column already exists or error: " . $e->getMessage() . "\n";
    }
    
    // Add po_number column
    try {
        $pdo->exec("ALTER TABLE employees ADD COLUMN po_number VARCHAR(255) DEFAULT 'TBA' AFTER project_name");
        echo "✓ Added po_number column\n";
    } catch(PDOException $e) {
        echo "- po_number column already exists or error: " . $e->getMessage() . "\n";
    }
    
    // Add role column
    try {
        $pdo->exec("ALTER TABLE employees ADD COLUMN role VARCHAR(255) DEFAULT 'SPI Lead' AFTER po_number");
        echo "✓ Added role column\n";
    } catch(PDOException $e) {
        echo "- role column already exists or error: " . $e->getMessage() . "\n";
    }
    
    echo "\n✅ Database schema updated successfully!\n";
    
    // Show current table structure
    $stmt = $pdo->query("DESCRIBE employees");
    echo "\nCurrent employees table structure:\n";
    echo "-----------------------------------\n";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>