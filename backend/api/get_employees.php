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

try {
    $search = $_GET['search'] ?? '';
    
    $whereConditions = [];
    $params = [];
    
    // Always filter by Mumbai location only
    $whereConditions[] = "location = 'Mumbai'";
    
    if ($search) {
        $whereConditions[] = "(name LIKE ? OR employee_id LIKE ? OR username LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
    
    $stmt = $pdo->prepare("SELECT id, name, employee_id, location, username, client_name, project_name, po_number, role, created_at FROM employees $whereClause ORDER BY created_at DESC");
    $stmt->execute($params);
    
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'employees' => $employees
    ]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>