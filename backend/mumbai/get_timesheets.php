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

try {
    $conn = getDBConnection();
    
    $employee_id = $_SESSION['employee_id'];
    
    $stmt = $conn->prepare("
        SELECT work_date, start_time, end_time, hours_worked, work_description, created_at 
        FROM timesheets 
        WHERE employee_id = ? 
        ORDER BY work_date DESC, created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$employee_id]);
    
    $timesheets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'timesheets' => $timesheets
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>