<?php
require_once 'config.php';

header('Content-Type: application/json');

// Check if database connection is available
if (!$pdo) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

if (!isset($_SESSION['admin_logged_in'])) {
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    exit;
}

$employee_id = $_GET['id'] ?? '';

if (!$employee_id) {
    echo json_encode(['success' => false, 'error' => 'Employee ID required']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, name, employee_id, location, username, plain_password, client_name, project_name, po_number, role, created_at FROM employees WHERE id = ?");
    $stmt->execute([$employee_id]);
    
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$employee) {
        echo json_encode(['success' => false, 'error' => 'Employee not found']);
        exit;
    }
    
    // Show the original generated password
    $employee['password'] = $employee['plain_password'];
    unset($employee['plain_password']); // Remove plain_password from response
    
    echo json_encode([
        'success' => true,
        'employee' => $employee
    ]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>