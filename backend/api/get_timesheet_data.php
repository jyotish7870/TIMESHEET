<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Check admin session
    if (empty($_SESSION['admin_logged_in'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    $employee_id = $_GET['employee_id'] ?? '';
    $month = $_GET['month'] ?? date('Y-m');

    try {
        $pdo = getDBConnection();
        
        $stmt = $pdo->prepare("
            SELECT t.*, e.name as employee_name, e.employee_id as emp_id
            FROM timesheets t
            JOIN employees e ON t.employee_id = e.id
            WHERE t.employee_id = ? AND DATE_FORMAT(t.work_date, '%Y-%m') = ? 
            ORDER BY t.work_date ASC
        ");
        $stmt->execute([$employee_id, $month]);
        $timesheets = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'timesheets' => $timesheets
        ]);
    } catch (Exception $e) {
        error_log('Get timesheet data error: ' . $e->getMessage());
        echo json_encode([
            'success' => false,
            'error' => 'Failed to fetch timesheet data'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed'
    ]);
}
?>