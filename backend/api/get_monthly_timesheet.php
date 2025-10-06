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

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

require_once 'config.php';

$month = $_GET['month'] ?? date('Y-m');
$employee_id = $_SESSION['employee_id'];

error_log("Get monthly timesheet - Employee: $employee_id, Month: $month");

try {
    $pdo = getDBConnection();
    
    // Select all fields explicitly to ensure they exist
    $stmt = $pdo->prepare("
        SELECT 
            id,
            employee_id,
            work_date,
            location,
            quantity_assigned,
            quantity_completed,
            start_time,
            end_time,
            work_description,
            hours_worked,
            leave_type,
            created_at
        FROM timesheets 
        WHERE employee_id = ? AND DATE_FORMAT(work_date, '%Y-%m') = ? 
        ORDER BY work_date ASC
    ");
    $stmt->execute([$employee_id, $month]);
    $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

    error_log("Retrieved " . count($entries) . " timesheet entries for month: $month");

    echo json_encode([
        'success' => true,
        'entries' => $entries,  // Frontend expects 'entries', not 'timesheets'
        'month' => $month,
        'count' => count($entries)
    ]);
    
} catch (PDOException $e) {
    // Check if columns are missing
    if (strpos($e->getMessage(), 'Unknown column') !== false) {
        error_log('Database schema error: ' . $e->getMessage());
        echo json_encode([
            'success' => false,
            'error' => 'Database schema needs update. Please run: http://localhost/timesheet-react/backend/migrate_database.php',
            'entries' => []  // Return empty array so app doesn't crash
        ]);
    } else {
        error_log('Monthly timesheet error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to fetch timesheet data: ' . $e->getMessage()
        ]);
    }
} catch (Exception $e) {
    error_log('Monthly timesheet error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch timesheet data'
    ]);
}
?>