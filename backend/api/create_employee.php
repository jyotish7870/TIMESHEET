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
    $name = trim($input['name'] ?? '');
    $employee_id = trim($input['employee_id'] ?? '');
    $location = 'Mumbai'; // Fixed to Mumbai only
    $client_name = trim($input['client_name'] ?? '');
    $project_name = trim($input['project_name'] ?? '');
    $po_number = trim($input['po_number'] ?? 'TBA');
    $role = trim($input['role'] ?? 'SPI Lead');

    if (!$name || !$employee_id) {
        echo json_encode(['success' => false, 'error' => 'Name and Employee ID required']);
        exit;
    }

    try {
        // Check if employee ID already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE employee_id = ?");
        $stmt->execute([$employee_id]);
        if ($stmt->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'error' => 'Employee ID already exists']);
            exit;
        }

        // Generate username and password
        $firstName = explode(' ', $name)[0];
        $username = strtolower($firstName) . sprintf('%02d', rand(10, 99));
        
        $symbols = ['!', '@', '#', '$', '%', '&', '*'];
        $password = substr(strtolower($firstName), 0, 3) . sprintf('%02d', rand(10, 99)) . $symbols[array_rand($symbols)];
        
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert employee with work details and role
        $stmt = $pdo->prepare("INSERT INTO employees (name, employee_id, location, username, password, plain_password, client_name, project_name, po_number, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $employee_id, $location, $username, $hashedPassword, $password, $client_name, $project_name, $po_number, $role]);

        echo json_encode([
            'success' => true,
            'employee' => [
                'id' => $pdo->lastInsertId(),
                'name' => $name,
                'employee_id' => $employee_id,
                'location' => $location,
                'username' => $username,
                'password' => $password,
                'client_name' => $client_name,
                'project_name' => $project_name,
                'po_number' => $po_number,
                'role' => $role
            ]
        ]);

    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
}
?>
