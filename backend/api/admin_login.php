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

    // Simple admin check
    if ($username === 'jyotish' && $password === 'jyotish7870%') {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = 'jyotish';
        
        echo json_encode([
            'success' => true,
            'message' => 'Login successful'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid username or password'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed'
    ]);
}
?>