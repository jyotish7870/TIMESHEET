<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check employee session
    if (empty($_SESSION['employee_logged_in'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $employee_id = $_SESSION['employee_id'];
    $timesheets = $input['timesheets'] ?? [];

    try {
        $pdo = getDBConnection();
        $pdo->beginTransaction();
        
        foreach ($timesheets as $entry) {
            $stmt = $pdo->prepare("
                INSERT INTO timesheets (employee_id, work_date, start_time, end_time, work_description, hours_worked)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                start_time = VALUES(start_time),
                end_time = VALUES(end_time),
                work_description = VALUES(work_description),
                hours_worked = VALUES(hours_worked)
            ");
            
            $stmt->execute([
                $employee_id,
                $entry['work_date'],
                $entry['start_time'] ?? null,
                $entry['end_time'] ?? null,
                $entry['work_description'] ?? '',
                $entry['hours_worked'] ?? 0
            ]);
        }
        
        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Timesheet saved successfully'
        ]);
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('Save timesheet error: ' . $e->getMessage());
        echo json_encode([
            'success' => false,
            'error' => 'Failed to save timesheet'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed'
    ]);
}
?>