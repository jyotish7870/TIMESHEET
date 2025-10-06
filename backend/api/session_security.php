<?php
// CORS Headers - Allow React frontend to access API
$allowedOrigins = ['http://localhost:3000', 'http://localhost:3001', 'http://localhost:5173'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Enhanced session security management
class SessionSecurity {
    
    // Session timeout in seconds (30 minutes)
    private static $SESSION_TIMEOUT = 1800; 
    
    // Initialize secure session
    public static function start() {
        if (session_status() == PHP_SESSION_NONE) {
            // Session configuration optimized for local development with proxy
            ini_set('session.cookie_httponly', 1);
            ini_set('session.cookie_secure', 0); // Not using HTTPS in local dev
            ini_set('session.use_strict_mode', 1);
            ini_set('session.cookie_samesite', ''); // Empty for maximum compatibility
            ini_set('session.cookie_path', '/');
            ini_set('session.cookie_domain', ''); // Current domain only
            
            session_start();
            
            // Log session start
            error_log("Session started - ID: " . session_id() . " | Path: " . session_save_path());
            
            // Regenerate session ID periodically for security
            if (!isset($_SESSION['created'])) {
                $_SESSION['created'] = time();
            } else if (time() - $_SESSION['created'] > 300) { // 5 minutes
                session_regenerate_id(true);
                $_SESSION['created'] = time();
            }
        }
        
        self::checkTimeout();
        self::preventCaching();
    }
    
    // Check if session has timed out
    private static function checkTimeout() {
        if (isset($_SESSION['last_activity'])) {
            if ((time() - $_SESSION['last_activity']) > self::$SESSION_TIMEOUT) {
                self::destroySession();
                return false;
            }
        }
        $_SESSION['last_activity'] = time();
        return true;
    }
    
    // Prevent browser caching of protected pages
    private static function preventCaching() {
        header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
        header("Cache-Control: post-check=0, pre-check=0", false);
        header("Pragma: no-cache");
        header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
    }
    
    // Check if admin is logged in
    public static function requireAdmin($jsonResponse = true) {
        self::start();
        
        // Debug logging
        error_log("requireAdmin called - session state: " . print_r($_SESSION, true));
        
        if (!isset($_SESSION['admin_logged_in']) || 
            $_SESSION['admin_logged_in'] !== true ||
            !isset($_SESSION['admin_username'])) {
            
            error_log("Admin authentication failed");
            
            // For API calls, return JSON instead of redirecting
            if ($jsonResponse) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Unauthorized - Admin login required']);
                exit();
            } else {
                self::destroySession();
                header('Location: login.php');
                exit();
            }
        }
        
        error_log("Admin authentication successful for: " . $_SESSION['admin_username']);
    }
    
    // Check if employee is logged in
    public static function requireEmployee() {
        self::start();
        
        if (!isset($_SESSION['employee_logged_in']) || 
            $_SESSION['employee_logged_in'] !== true ||
            !isset($_SESSION['employee_id']) ||
            empty($_SESSION['employee_id'])) {
            
            self::destroySession();
            header('Location: login.php');
            exit();
        }
    }
    
    // Secure login for admin
    public static function loginAdmin($username) {
        self::start();
        session_regenerate_id(true); // Prevent session fixation
        
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
    }
    
    // Secure login for employee
    public static function loginEmployee($employee) {
        self::start();
        session_regenerate_id(true); // Prevent session fixation
        
        $_SESSION['employee_logged_in'] = true;
        $_SESSION['employee_id'] = $employee['id'];
        $_SESSION['employee_name'] = $employee['name'];
        $_SESSION['employee_username'] = $employee['username'];
        $_SESSION['employee_location'] = $employee['location'];
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
    }
    
    // Secure logout
    public static function logout() {
        self::start();
        
        // Clear all session variables
        $_SESSION = array();
        
        // Delete the session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time()-3600, '/');
        }
        
        // Destroy the session
        session_destroy();
    }
    
    // Complete session destruction
    private static function destroySession() {
        if (session_status() == PHP_SESSION_ACTIVE) {
            $_SESSION = array();
            
            if (isset($_COOKIE[session_name()])) {
                setcookie(session_name(), '', time()-3600, '/');
            }
            
            session_destroy();
        }
    }
    
    // Validate session integrity
    public static function validateSession() {
        if (!isset($_SESSION['user_agent']) || 
            $_SESSION['user_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            self::destroySession();
            return false;
        }
        
        if (!isset($_SESSION['ip_address']) || 
            $_SESSION['ip_address'] !== ($_SERVER['REMOTE_ADDR'] ?? '')) {
            // IP changed - possible session hijacking
            self::destroySession();
            return false;
        }
        
        return true;
    }
}
?>