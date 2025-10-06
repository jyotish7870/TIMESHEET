<?php
require_once 'session_security.php';
require_once 'config.php';

// Require admin authentication
SessionSecurity::requireAdmin();

header('Content-Type: application/json');

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

$employee_id = isset($data['employee_id']) ? intval($data['employee_id']) : 0;
$client_name = isset($data['client_name']) ? trim($data['client_name']) : '';
$project_name = isset($data['project_name']) ? trim($data['project_name']) : '';
$po_number = isset($data['po_number']) ? trim($data['po_number']) : 'TBA';

// Validate input
if ($employee_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid employee ID']);
    exit;
}

if (empty($client_name) || empty($project_name)) {
    echo json_encode(['success' => false, 'error' => 'Client name and project name are required']);
    exit;
}

try {
    $pdo = getDBConnection();
    
    // Check if employee exists
    $checkStmt = $pdo->prepare('SELECT id FROM employees WHERE id = ? LIMIT 1');
    $checkStmt->execute([$employee_id]);
    if (!$checkStmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Employee not found']);
        exit;
    }
    
    // Deactivate previous work assignments for this employee
    $deactivateStmt = $pdo->prepare('UPDATE work_assignments SET is_active = 0 WHERE employee_id = ?');
    $deactivateStmt->execute([$employee_id]);
    
    // Insert new work assignment
    $insertStmt = $pdo->prepare('
        INSERT INTO work_assignments (employee_id, client_name, project_name, po_number, is_active)
        VALUES (?, ?, ?, ?, 1)
    ');
    
    $insertStmt->execute([$employee_id, $client_name, $project_name, $po_number]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Work assignment saved successfully',
        'assignment_id' => $pdo->lastInsertId()
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
