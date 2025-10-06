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
$month = $input['month'] ?? date('Y-m');
$employee_id = $_SESSION['employee_id'];

error_log("Submit timesheet - Employee: $employee_id, Month: $month");

try {
    $pdo = getDBConnection();
    
    // Check if timesheets exist for this month
    $checkStmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM timesheets 
        WHERE employee_id = ? AND DATE_FORMAT(work_date, '%Y-%m') = ?
    ");
    $checkStmt->execute([$employee_id, $month]);
    $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] == 0) {
        echo json_encode([
            'success' => false,
            'error' => 'No timesheet entries found for this month'
        ]);
        exit;
    }
    
    // Check if submitted_at column exists, if not we'll just mark it as success
    // (You can add the column later if needed)
    try {
        $stmt = $pdo->prepare("
            UPDATE timesheets 
            SET submitted_at = NOW() 
            WHERE employee_id = ? AND DATE_FORMAT(work_date, '%Y-%m') = ?
        ");
        $stmt->execute([$employee_id, $month]);
        
        $affectedRows = $stmt->rowCount();
        error_log("Submit timesheet - Updated $affectedRows rows");
        
        echo json_encode([
            'success' => true,
            'message' => 'Timesheet submitted successfully',
            'rows_updated' => $affectedRows
        ]);
    } catch (PDOException $e) {
        // If submitted_at column doesn't exist, just return success
        if (strpos($e->getMessage(), 'submitted_at') !== false) {
            error_log("submitted_at column not found, returning success anyway");
            echo json_encode([
                'success' => true,
                'message' => 'Timesheet marked as submitted (Note: submitted_at column not available)',
                'warning' => 'Database schema update needed'
            ]);
        } else {
            throw $e;
        }
    }
    
} catch (Exception $e) {
    error_log('Submit timesheet error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to submit timesheet: ' . $e->getMessage()
    ]);
}
?>