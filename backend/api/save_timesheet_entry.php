<?php
require_once 'session_security.php';
SessionSecurity::start();

header('Content-Type: application/json');

// Check employee session
if (empty($_SESSION['employee_logged_in']) || empty($_SESSION['employee_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized - Please login']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

require_once 'config.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
    exit;
}

$employee_id = $_SESSION['employee_id'];
$work_date = $input['work_date'] ?? '';
$location = $input['location'] ?? '';
$quantity_assigned = $input['quantity_assigned'] ?? '';
$quantity_completed = $input['quantity_completed'] ?? '';
$start_time = $input['start_time'] ?? null;
$end_time = $input['end_time'] ?? null;
$work_description = $input['work_description'] ?? '';
$hours_worked = $input['hours_worked'] ?? 0;
$leave_type = $input['leave_type'] ?? '';

if (empty($work_date)) {
    echo json_encode(['success' => false, 'error' => 'work_date is required']);
    exit;
}

error_log("=== SAVE TIMESHEET ENTRY ===");
error_log("Employee: $employee_id, Date: $work_date");
error_log("Location: $location");
error_log("Qty Assigned: $quantity_assigned");
error_log("Qty Completed: $quantity_completed");
error_log("Start: $start_time, End: $end_time");
error_log("Hours: $hours_worked");
error_log("Leave: $leave_type");

try {
    $pdo = getDBConnection();
    
    // First check if columns exist
    $checkStmt = $pdo->query("SHOW COLUMNS FROM timesheets");
    $columns = $checkStmt->fetchAll(PDO::FETCH_COLUMN);
    error_log("Available columns: " . implode(', ', $columns));
    
    // Check if all required columns exist
    $requiredColumns = ['location', 'quantity_assigned', 'quantity_completed', 'leave_type'];
    $missingColumns = array_diff($requiredColumns, $columns);
    
    if (!empty($missingColumns)) {
        error_log("MISSING COLUMNS: " . implode(', ', $missingColumns));
        throw new Exception("Database schema needs update. Missing columns: " . implode(', ', $missingColumns) . ". Please run backend/migrate_database.php");
    }
    
    // Insert or update timesheet entry with all fields
    $stmt = $pdo->prepare("
        INSERT INTO timesheets (
            employee_id, work_date, location, quantity_assigned, quantity_completed,
            start_time, end_time, work_description, hours_worked, leave_type
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            location = VALUES(location),
            quantity_assigned = VALUES(quantity_assigned),
            quantity_completed = VALUES(quantity_completed),
            start_time = VALUES(start_time),
            end_time = VALUES(end_time),
            work_description = VALUES(work_description),
            hours_worked = VALUES(hours_worked),
            leave_type = VALUES(leave_type)
    ");
    
    $result = $stmt->execute([
        $employee_id,
        $work_date,
        $location,
        $quantity_assigned,
        $quantity_completed,
        $start_time,
        $end_time,
        $work_description,
        $hours_worked,
        $leave_type
    ]);

    $affectedRows = $stmt->rowCount();
    error_log("Timesheet entry saved - Rows affected: $affectedRows");

    // Verify the save
    $verifyStmt = $pdo->prepare("SELECT * FROM timesheets WHERE employee_id = ? AND work_date = ?");
    $verifyStmt->execute([$employee_id, $work_date]);
    $savedEntry = $verifyStmt->fetch(PDO::FETCH_ASSOC);
    error_log("Verified saved entry: " . json_encode($savedEntry));

    echo json_encode([
        'success' => true,
        'message' => 'Timesheet entry saved successfully',
        'rows_affected' => $affectedRows,
        'debug' => [
            'employee_id' => $employee_id,
            'work_date' => $work_date,
            'saved' => $savedEntry ? true : false
        ]
    ]);
    
} catch (Exception $e) {
    error_log('Save timesheet entry error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to save timesheet entry: ' . $e->getMessage()
    ]);
}
?>