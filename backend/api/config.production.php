<?php
/**
 * Production Configuration Template
 * 
 * INSTRUCTIONS:
 * 1. Copy this file to: backend/api/config.php
 * 2. Update the database credentials below with your Hostinger details
 * 3. Make sure this file has proper permissions: chmod 600 config.php
 */

// ==============================================
// DATABASE CONFIGURATION
// ==============================================

// Get these details from Hostinger hPanel → Databases
$host = 'localhost';  // Usually 'localhost' on Hostinger
$dbname = 'u123456789_timesheet';  // REPLACE: Your full database name (with prefix)
$username = 'u123456789_timesheet_user';  // REPLACE: Your full database username (with prefix)
$password = 'YOUR_STRONG_PASSWORD_HERE';  // REPLACE: Your database password

// ==============================================
// ENVIRONMENT DETECTION
// ==============================================

// Automatically detect if we're in production or development
$isProduction = (
    $_SERVER['HTTP_HOST'] !== 'localhost' && 
    $_SERVER['HTTP_HOST'] !== '127.0.0.1' &&
    strpos($_SERVER['HTTP_HOST'], 'localhost') === false
);

// ==============================================
// ERROR REPORTING
// ==============================================

if ($isProduction) {
    // Production: Hide errors from users, log to file
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(E_ALL);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../../logs/php_errors.log');
} else {
    // Development: Show all errors
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}

// ==============================================
// DATABASE CONNECTION
// ==============================================

try {
    // Create PDO connection
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4", 
        $username, 
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ]
    );
    
    // Optional: Log successful connection in development
    if (!$isProduction) {
        error_log("✓ Database connected successfully");
    }
    
} catch(PDOException $e) {
    // Log the error
    error_log("Database connection failed: " . $e->getMessage());
    
    // User-friendly error message
    if ($isProduction) {
        // Production: Generic error
        http_response_code(503);
        die(json_encode([
            'success' => false, 
            'error' => 'Service temporarily unavailable. Please try again later.'
        ]));
    } else {
        // Development: Show detailed error
        http_response_code(503);
        die(json_encode([
            'success' => false, 
            'error' => 'Database connection failed',
            'details' => $e->getMessage()
        ]));
    }
}

// ==============================================
// TIMEZONE CONFIGURATION
// ==============================================

date_default_timezone_set('Asia/Kolkata');  // Indian Standard Time

// ==============================================
// ALLOWED ORIGINS (CORS)
// ==============================================

// Update this with your production domain
$allowedOrigins = $isProduction 
    ? [
        'https://yourdomain.com',
        'https://www.yourdomain.com'
    ]
    : [
        'http://localhost:3000',
        'http://localhost:3001',
        'http://localhost:5173'
    ];

// ==============================================
// CONSTANTS
// ==============================================

define('APP_NAME', 'SKETCHCOM Timesheet');
define('APP_VERSION', '1.0.0');
define('IS_PRODUCTION', $isProduction);
define('ALLOWED_ORIGINS', $allowedOrigins);

// ==============================================
// HELPER FUNCTIONS
// ==============================================

/**
 * Test database connection
 * Usage: php config.php (run from command line to test)
 */
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($_SERVER['PHP_SELF'])) {
    echo "\n";
    echo "===========================================\n";
    echo "DATABASE CONNECTION TEST\n";
    echo "===========================================\n";
    echo "Host: $host\n";
    echo "Database: $dbname\n";
    echo "Username: $username\n";
    echo "Environment: " . ($isProduction ? 'Production' : 'Development') . "\n";
    echo "\n";
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM admins");
        $result = $stmt->fetch();
        echo "✓ Connection successful!\n";
        echo "✓ Admins table accessible (Count: {$result['count']})\n";
        echo "\n";
        echo "Server Info:\n";
        echo "  MySQL Version: " . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) . "\n";
        echo "  Driver: " . $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) . "\n";
        echo "\n";
    } catch (PDOException $e) {
        echo "✗ Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}

?>
