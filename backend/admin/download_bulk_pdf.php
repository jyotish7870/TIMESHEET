<?php
require_once '../api/session_security.php';
SessionSecurity::requireAdmin();

if (!SessionSecurity::validateSession()) {
    header('Location: login.php');
    exit;
}

require_once '../api/config.php';

// Get employee IDs and month from request
$employeeIds = isset($_GET['employee_ids']) ? explode(',', $_GET['employee_ids']) : [];
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

if (empty($employeeIds)) {
    echo json_encode(['error' => 'No employees selected']);
    exit;
}

try {
    $pdo = getDBConnection();
    $employeesData = [];
    
    foreach ($employeeIds as $employeeId) {
        $employeeId = intval($employeeId);
        if ($employeeId <= 0) continue;
        
        // Get employee info
        $empStmt = $pdo->prepare('SELECT id, name, employee_id, location, client_name, project_name, po_number, role FROM employees WHERE id = ? LIMIT 1');
        $empStmt->execute([$employeeId]);
        $employee = $empStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$employee) continue;
        
        // Get timesheet entries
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
    
    // Return data as JSON for JavaScript to process
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'month' => $month,
        'employees' => $employeesData
    ]);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}
?>
