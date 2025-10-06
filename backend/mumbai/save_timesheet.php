<?php
session_start();
require_once '../api/config.php';

// Check if user is logged in
if (empty($_SESSION['employee_logged_in']) || !isset($_SESSION['employee_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || !isset($input['entries']) || !isset($input['month'])) {
        throw new Exception('Invalid input data');
    }

    $employee_id = $_SESSION['employee_id'];
    $entries = $input['entries'];

    $pdo = getDBConnection();
    $pdo->beginTransaction();

    // Ensure leave_type column exists on timesheets table
    try {
        $colCheck = $pdo->query("SHOW COLUMNS FROM timesheets LIKE 'leave_type'");
        if ($colCheck->rowCount() === 0) {
            $pdo->exec("ALTER TABLE timesheets ADD COLUMN leave_type ENUM('', 'leave', 'holiday') DEFAULT '' AFTER work_description");
        }
    } catch (Exception $e) {
        // Ignore - table alterations may fail if already applied
    }

    // Prepare insert/update (UPSERT) using ON DUPLICATE KEY
    $stmt = $pdo->prepare("INSERT INTO timesheets 
        (employee_id, work_date, location, quantity_assigned, quantity_completed, start_time, end_time, hours_worked, work_description, leave_type, created_at, updated_at)
        VALUES (:employee_id, :work_date, :location, :quantity_assigned, :quantity_completed, :start_time, :end_time, :hours_worked, :work_description, :leave_type, NOW(), NOW())
        ON DUPLICATE KEY UPDATE 
            location = VALUES(location),
            quantity_assigned = VALUES(quantity_assigned),
            quantity_completed = VALUES(quantity_completed),
            start_time = VALUES(start_time),
            end_time = VALUES(end_time),
            hours_worked = VALUES(hours_worked),
            work_description = VALUES(work_description),
            leave_type = VALUES(leave_type),
            updated_at = NOW()
    ");

    foreach ($entries as $entry) {
        $work_date = $entry['work_date'] ?? null;
        if (!$work_date) continue; // Skip invalid rows

        $leave_type = $entry['leave_type'] ?? '';

        // If leave/holiday, blank all work fields & hours 0
        if ($leave_type === 'leave' || $leave_type === 'holiday') {
            $location = '';
            $quantity_assigned = '';
            $quantity_completed = '';
            $start_time = null;
            $end_time = null;
            $work_description = '';
            $hours_worked = 0;
        } else {
            $location = $entry['location'] ?? '';
            $quantity_assigned = $entry['quantity_assigned'] ?? '';
            $quantity_completed = $entry['quantity_completed'] ?? '';
            $start_time = $entry['start_time'] ?: null;
            $end_time = $entry['end_time'] ?: null;
            $work_description = $entry['work_description'] ?? '';
            $hours_worked = isset($entry['hours_worked']) ? (float)$entry['hours_worked'] : 0;
        }

        $stmt->execute([
            ':employee_id' => $employee_id,
            ':work_date' => $work_date,
            ':location' => $location,
            ':quantity_assigned' => $quantity_assigned,
            ':quantity_completed' => $quantity_completed,
            ':start_time' => $start_time,
            ':end_time' => $end_time,
            ':hours_worked' => $hours_worked,
            ':work_description' => $work_description,
            ':leave_type' => $leave_type
        ]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Timesheet saved successfully']);
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Save failed: ' . $e->getMessage()]);
}
?>