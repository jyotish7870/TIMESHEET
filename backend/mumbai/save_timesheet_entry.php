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

// Check session timeout (30 minutes)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > 1800) {
    session_destroy();
    http_response_code(401);
    echo json_encode(['error' => 'Session expired']);
    exit;
}
$_SESSION['last_activity'] = time();

$input = json_decode(file_get_contents('php://input'), true);
$work_date = trim($input['date'] ?? '');
$location = trim($input['location'] ?? '');
$quantity_assigned = trim($input['quantity_assigned'] ?? '');
$quantity_completed = trim($input['quantity_completed'] ?? '');
$start_time = trim($input['start_time'] ?? '');
$end_time = trim($input['end_time'] ?? '');
$activity = trim($input['activity'] ?? '');

// Only require date - other fields are optional
if (!$work_date) {
    http_response_code(400);
    echo json_encode(['error' => 'Date is required']);
    exit;
}

// Allow partial time entries - they can save just start time or just end time
// Only validate time logic when both times are provided
if ($start_time !== '' && $end_time !== '') {
    // Validate time format and order only when both are provided
    $start = new DateTime($start_time);
    $end = new DateTime($end_time);
    if ($end < $start) {
        http_response_code(400);
        echo json_encode(['error' => 'End time must be after start time']);
        exit;
    }
}

try {
    $conn = getDBConnection();
    
    $employee_id = $_SESSION['employee_id'];
    
    // Check if timesheet for this date already exists
    $stmt = $conn->prepare("SELECT id FROM timesheets WHERE employee_id = ? AND work_date = ?");
    $stmt->execute([$employee_id, $work_date]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        // Update existing entry
        $stmt = $conn->prepare("
            UPDATE timesheets 
            SET location = ?, quantity_assigned = ?, quantity_completed = ?, 
                start_time = ?, end_time = ?, work_description = ?, 
                hours_worked = ?, updated_at = NOW()
            WHERE id = ?
        ");
    } else {
        // Insert new entry
        $stmt = $conn->prepare("
            INSERT INTO timesheets (employee_id, work_date, location, quantity_assigned, quantity_completed, 
                                  start_time, end_time, work_description, hours_worked, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
    }
    
    // Calculate total hours only if both times are provided
    $hours_worked = 0.0;
    if ($start_time !== '' && $end_time !== '') {
        $start = new DateTime($start_time);
        $end = new DateTime($end_time);
        // Calculate hours and subtract 1 hour as requested
        $diff = $start->diff($end);
        $hours = $diff->h + ($diff->i / 60) + ($diff->d * 24);
        $hours_worked = max(0, $hours - 1);
    }
    
    // Convert empty times to NULL for DB
    $startParam = ($start_time === '') ? null : $start_time;
    $endParam = ($end_time === '') ? null : $end_time;

    if ($existing) {
        $stmt->execute([$location, $quantity_assigned, $quantity_completed, $startParam, $endParam, $activity, $hours_worked, $existing['id']]);
        $message = 'Timesheet entry updated successfully';
        $entry_id = $existing['id'];
    } else {
        $stmt->execute([$employee_id, $work_date, $location, $quantity_assigned, $quantity_completed, $startParam, $endParam, $activity, $hours_worked]);
        $message = 'Timesheet entry created successfully';
        $entry_id = $conn->lastInsertId();
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'entry_id' => $entry_id
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>