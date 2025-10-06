<?php
// Start with session - must be before any output
session_start();

// CORS headers for React frontend
$allowedOrigins = ['http://localhost:3000', 'http://localhost:3001', 'http://localhost:5173'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

header('Content-Type: application/json');

// Debug logging
error_log("=== DOWNLOAD BULK PDF DEBUG ===");
error_log("Session ID: " . session_id());
error_log("Session vars: " . print_r($_SESSION, true));
error_log("Cookie: " . print_r($_COOKIE, true));
error_log("Request URI: " . $_SERVER['REQUEST_URI']);
error_log("HTTP Origin: " . ($origin ?? 'none'));

// Check admin session
if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    error_log("AUTH FAILED - No admin session");
    http_response_code(401);
    echo json_encode([
        'success' => false, 
        'error' => 'Unauthorized - Please login as admin',
        'debug' => [
            'session_id' => session_id(),
            'has_session' => !empty($_SESSION),
            'admin_logged_in' => $_SESSION['admin_logged_in'] ?? 'not set'
        ]
    ]);
    exit;
}

error_log("AUTH SUCCESS - Admin: " . ($_SESSION['admin_username'] ?? 'unknown'));

require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Get employee IDs and month from request
$employee_ids = isset($_GET['employee_ids']) ? explode(',', $_GET['employee_ids']) : [];
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

if (empty($employee_ids)) {
    echo json_encode(['success' => false, 'error' => 'No employees selected']);
    exit;
}

// Debug logging
error_log("Download bulk PDF - Employee IDs: " . implode(',', $employee_ids));
error_log("Download bulk PDF - Month: " . $month);
error_log("Download bulk PDF - Session admin: " . ($_SESSION['admin_logged_in'] ?? 'not set'));

try {
    $pdo = getDBConnection();
    $employeesData = [];
    
    foreach ($employee_ids as $employeeId) {
        $employeeId = intval($employeeId);
        if ($employeeId <= 0) continue;
        
        // Get employee info
        $empStmt = $pdo->prepare('SELECT id, name, employee_id, location, client_name, project_name, po_number, role FROM employees WHERE id = ? LIMIT 1');
        $empStmt->execute([$employeeId]);
        $employee = $empStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$employee) continue;
        
        // Get timesheet entries for the specified month
        $startDate = $month . '-01';
        $endDate = date('Y-m-t', strtotime($startDate));
        
        $tsStmt = $pdo->prepare('SELECT work_date, start_time, end_time, work_description, location, quantity_assigned, quantity_completed,
                                 COALESCE(leave_type, \'\') as leave_type,
                                 CASE WHEN start_time IS NOT NULL AND end_time IS NOT NULL
                                      THEN GREATEST(0, TIMESTAMPDIFF(MINUTE, STR_TO_DATE(start_time, "%H:%i"), STR_TO_DATE(end_time, "%H:%i"))/60.0 - 1)
                                      ELSE 0 END AS hours_worked
                                 FROM timesheets WHERE employee_id = ? AND work_date BETWEEN ? AND ? ORDER BY work_date ASC');
        $tsStmt->execute([$employeeId, $startDate, $endDate]);
        $entries = $tsStmt->fetchAll(PDO::FETCH_ASSOC);
        
        $employeesData[] = [
            'employee' => $employee,
            'entries' => $entries
        ];
    }
    
    // Return data as JSON in the format expected by the frontend
    echo json_encode([
        'success' => true,
        'month' => $month,
        'employees' => $employeesData
    ]);
    
} catch (Exception $e) {
    error_log('Download bulk PDF error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>