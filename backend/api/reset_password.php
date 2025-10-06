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
    $new_password = '';

    if (!$employee_id) {
        echo json_encode(['success' => false, 'error' => 'Employee ID required']);
        exit;
    }

    try {
        // Check if employee exists
        $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
        $stmt->execute([$employee_id]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$employee) {
            echo json_encode(['success' => false, 'error' => 'Employee not found']);
            exit;
        }

        // Generate new password
        $firstName = explode(' ', $employee['name'])[0];
        $symbols = ['!', '@', '#', '$', '%', '&', '*'];
        $new_password = substr(strtolower($firstName), 0, 3) . sprintf('%02d', rand(10, 99)) . $symbols[array_rand($symbols)];
        
        $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);

        // Update password
        $stmt = $pdo->prepare("UPDATE employees SET password = ? WHERE id = ?");
        $stmt->execute([$hashedPassword, $employee_id]);

        echo json_encode([
            'success' => true,
            'message' => 'Password reset successfully',
            'new_password' => $new_password
        ]);

    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
}
?>