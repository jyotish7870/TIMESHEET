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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $employee_id = $input['employee_id'] ?? '';

    if (!$employee_id) {
        echo json_encode(['success' => false, 'error' => 'Employee ID required']);
        exit;
    }

    try {
        // Check if employee exists
        $stmt = $pdo->prepare("SELECT name FROM employees WHERE id = ?");
        $stmt->execute([$employee_id]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$employee) {
            echo json_encode(['success' => false, 'error' => 'Employee not found']);
            exit;
        }

        // Delete employee (timesheets will be deleted automatically due to foreign key)
        $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
        $stmt->execute([$employee_id]);

        echo json_encode([
            'success' => true,
            'message' => 'Employee deleted successfully'
        ]);

    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
}
?>