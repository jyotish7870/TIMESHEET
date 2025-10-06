<?php
session_start();
require_once '../api/config.php';

header('Content-Type: application/json');

// Check admin session
if (empty($_SESSION['admin_logged_in'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$employeeId = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

if ($employeeId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid employee ID']);
    exit;
}

// Validate month format
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    echo json_encode(['success' => false, 'message' => 'Invalid month format']);
    exit;
}

try {
    $pdo = getDBConnection();
    
    // Get employee info
    $empStmt = $pdo->prepare('SELECT id, name, employee_id FROM employees WHERE id = ? LIMIT 1');
    $empStmt->execute([$employeeId]);
    $employee = $empStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$employee) {
        echo json_encode(['success' => false, 'message' => 'Employee not found']);
        exit;
    }

    $startDate = $month . '-01';
    $endDate = date('Y-m-t', strtotime($startDate));

    // Get timesheet data with all columns
    $tsStmt = $pdo->prepare('SELECT work_date, start_time, end_time, work_description, location, 
                             quantity_assigned, quantity_completed, COALESCE(leave_type, \'\') as leave_type,
                             CASE WHEN start_time IS NOT NULL AND end_time IS NOT NULL
                                  THEN GREATEST(0, TIMESTAMPDIFF(MINUTE, STR_TO_DATE(start_time, "%H:%i"), STR_TO_DATE(end_time, "%H:%i"))/60.0 - 1)
                                  ELSE 0 END AS hours_worked
                             FROM timesheets WHERE employee_id = ? AND work_date BETWEEN ? AND ? ORDER BY work_date ASC');
    $tsStmt->execute([$employeeId, $startDate, $endDate]);
    $entries = $tsStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $entries,
        'employee_name' => $employee['name'],
        'employee_id' => $employee['employee_id']
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>