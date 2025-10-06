<?php
require_once 'config.php';

header('Content-Type: application/json');

$employee_id = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;

if ($employee_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid employee ID']);
    exit;
}

try {
    $pdo = getDBConnection();
    
    // Get active work assignment for employee
    $stmt = $pdo->prepare('
        SELECT client_name, project_name, po_number 
        FROM work_assignments 
        WHERE employee_id = ? AND is_active = 1 
        ORDER BY created_at DESC 
        LIMIT 1
    ');
    
    $stmt->execute([$employee_id]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($assignment) {
        echo json_encode([
            'success' => true,
            'assignment' => $assignment
        ]);
    } else {
        // Return default values if no assignment found
        echo json_encode([
            'success' => true,
            'assignment' => [
                'client_name' => 'L&T Energy Hydrocarbon (LTEH), Offshore, Mumbai, Maharashtra',
                'project_name' => 'CRPO-160 (SPI INTOOLS & NON-SMART DRAFTING)',
                'po_number' => 'TBA'
            ]
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
