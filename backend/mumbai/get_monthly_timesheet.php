<?php
session_start();
require_once '../api/config.php';

header('Content-Type: application/json');

// Check employee session
if (empty($_SESSION['employee_logged_in'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Check session timeout (30 minutes)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > 1800) {
    session_destroy();
    http_response_code(401);
    echo json_encode(['error' => 'Session expired']);
    exit;
}
$_SESSION['last_activity'] = time();

$month = $_GET['month'] ?? date('Y-m');

// Validate month format
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid month format. Use YYYY-MM']);
    exit;
}

try {
    $conn = getDBConnection();
    
    $employee_id = $_SESSION['employee_id'];
    
    // Ensure leave_type column exists on main table (timesheets)
    try {
        $checkColumn = $conn->query("SHOW COLUMNS FROM timesheets LIKE 'leave_type'");
        if ($checkColumn->rowCount() == 0) {
            $conn->exec("ALTER TABLE timesheets ADD COLUMN leave_type ENUM('', 'leave', 'holiday') DEFAULT '' AFTER work_description");
        }
    } catch (Exception $e) {
        // Table might not exist yet; config.php should have created it
    }
    
    // Get timesheet entries for the specified month
    $stmt = $conn->prepare("
        SELECT work_date, location, quantity_assigned, quantity_completed, 
               start_time, end_time, hours_worked, work_description, 
               COALESCE(leave_type, '') as leave_type, created_at, updated_at
        FROM timesheets 
        WHERE employee_id = ? AND DATE_FORMAT(work_date, '%Y-%m') = ?
        ORDER BY work_date ASC
    ");
    $stmt->execute([$employee_id, $month]);
    
    $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'month' => $month,
        'entries' => $entries
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>