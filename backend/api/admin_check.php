<?php
require_once 'config.php';

header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode([
        'success' => false,
        'error' => 'Not logged in as admin',
        'session_debug' => $_SESSION
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Admin authentication verified',
    'admin_username' => $_SESSION['admin_username'],
    'session_id' => session_id()
]);
?>