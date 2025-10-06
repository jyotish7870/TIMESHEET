<?php
// CORS Headers - Allow React frontend to access API
// Production: Update with your actual domain
$allowed_origins = ['https://yourdomain.com', 'https://www.yourdomain.com', 'http://localhost:3000', 'http://localhost:3001', 'http://localhost:5173'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed_origins)) {
    header('Access-Control-Allow-Origin: ' . $origin);
} else {
    // Production: comment out localhost fallback after deployment
    header('Access-Control-Allow-Origin: http://localhost:3001');
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Load environment variables from .env file (if exists)
function loadEnv($path) {
    if (!file_exists($path)) {
        return false;
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        // Parse KEY=VALUE
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Set as environment variable if not already set
            if (!getenv($key)) {
                putenv("$key=$value");
            }
        }
    }
    return true;
}

// Load .env file from current directory
loadEnv(__DIR__ . '/.env');

// Database connection - Get from environment variables or use defaults
$host = getenv('DB_HOST') ?: 'localhost';
$port = getenv('DB_PORT') ?: '3306';
$dbname = getenv('DB_NAME') ?: 'u926020147_timesheets';
$username = getenv('DB_USER') ?: 'u926020147_timesheets';
$password = getenv('DB_PASSWORD') ?: ''; // Will be loaded from .env file

$pdo = null;

try {
    // PDO connection options
    $dsn_options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8",
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ];
    
    // Connect to the database with port 3307
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8", $username, $password, $dsn_options);
    
} catch(PDOException $e) {
    // Try connecting without specifying database first, then select it
    try {
        $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8", $username, $password, $dsn_options);
        $pdo->exec("USE $dbname");
    } catch(PDOException $e2) {
        // Log error and set pdo to null
        error_log('Database connection failed: ' . $e2->getMessage());
        $pdo = null;
    }
}

// Configure session for CORS
if (session_status() == PHP_SESSION_NONE) {
    // Set session cookie parameters for cross-origin requests
    session_set_cookie_params([
        'lifetime' => 0, // Session cookie
        'path' => '/',
        'domain' => '', // Allow for localhost
        'secure' => false, // Set to true if using HTTPS
        'httponly' => false, // Allow JavaScript access for debugging
        'samesite' => 'Lax' // Allow cross-origin requests from same site
    ]);
    session_start();
}

// Function to get database connection
function getDBConnection() {
    global $pdo;
    if ($pdo === null) {
        throw new Exception('Database connection not available');
    }
    return $pdo;
}
?>