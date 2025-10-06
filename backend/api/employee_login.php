<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle both FormData and JSON input
    if (isset($_POST['username']) && isset($_POST['password'])) {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
    } else {
        $input = json_decode(file_get_contents('php://input'), true);
        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';
    }

    try {
        $pdo = getDBConnection();
        
        // Get employee by username
        $stmt = $pdo->prepare("SELECT * FROM employees WHERE username = ?");
        $stmt->execute([$username]);
        $employee = $stmt->fetch();
        
        if ($employee && password_verify($password, $employee['password'])) {
            $_SESSION['employee_logged_in'] = true;
            $_SESSION['employee_id'] = $employee['id'];
            $_SESSION['employee_username'] = $employee['username'];
            $_SESSION['employee_name'] = $employee['name'];
            
            echo json_encode([
                'success' => true,
                'message' => 'Login successful',
                'employee' => [
                    'id' => $employee['id'],
                    'name' => $employee['name'],
                    'employee_id' => $employee['employee_id'],
                    'username' => $employee['username'],
                    'location' => $employee['location']
                ]
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Invalid username or password'
            ]);
        }
    } catch (Exception $e) {
        error_log('Employee login error: ' . $e->getMessage());
        echo json_encode([
            'success' => false,
            'error' => 'Login failed. Please try again.'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed'
    ]);
}
?>