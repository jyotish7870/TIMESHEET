<?php
session_start();
require_once '../api/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Check employee session
if (empty($_SESSION['employee_logged_in'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$work_date = trim($input['work_date'] ?? '');
$start_time = trim($input['start_time'] ?? '');
$end_time = trim($input['end_time'] ?? '');
$work_description = trim($input['work_description'] ?? '');

if (!$work_date || !$start_time || !$end_time || !$work_description) {
    http_response_code(400);
    echo json_encode(['error' => 'All fields are required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    $employee_id = $_SESSION['employee_id'];
    
    // Check if timesheet for this date already exists
    $stmt = $conn->prepare("SELECT COUNT(*) FROM timesheets WHERE employee_id = ? AND work_date = ?");
    $stmt->execute([$employee_id, $work_date]);
    if ($stmt->fetchColumn() > 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Timesheet for this date already exists']);
        exit;
    }
    
    // Calculate total hours
    $start = new DateTime($start_time);
    $end = new DateTime($end_time);
    if ($end < $start) {
        http_response_code(400);
        echo json_encode(['error' => 'End time must be after start time']);
        exit;
    }
    $hours_worked = $start->diff($end)->h + ($start->diff($end)->i / 60);
    
    // Insert timesheet
    $stmt = $conn->prepare("
        INSERT INTO timesheets (employee_id, work_date, start_time, end_time, hours_worked, work_description, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$employee_id, $work_date, $start_time, $end_time, $hours_worked, $work_description]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Timesheet submitted successfully',
        'timesheet_id' => $conn->lastInsertId()
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>