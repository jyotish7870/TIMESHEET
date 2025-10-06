<?php
require_once '../api/session_security.php';
require_once '../api/config.php';

SessionSecurity::requireAdmin();
if (!SessionSecurity::validateSession()) {
    header('Location: login.php');
    exit;
}

$employee_id = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;

if ($employee_id <= 0) {
    header('Location: panel.php');
    exit;
}

// Get employee details
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare('SELECT id, name, employee_id, location FROM employees WHERE id = ? LIMIT 1');
    $stmt->execute([$employee_id]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$employee) {
        header('Location: panel.php');
        exit;
    }
    
    // Get current work assignment
    $workStmt = $pdo->prepare('SELECT client_name, project_name, po_number FROM work_assignments WHERE employee_id = ? AND is_active = 1 ORDER BY created_at DESC LIMIT 1');
    $workStmt->execute([$employee_id]);
    $currentWork = $workStmt->fetch(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    die('Database error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Work Assignment - <?= htmlspecialchars($employee['name']) ?></title>
    <link rel="stylesheet" href="../assets/css/panel.css">
    <style>
        .work-form-container {
            max-width: 800px;
            margin: 30px auto;
            padding: 30px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .employee-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            border-left: 4px solid #000;
        }
        .employee-info h3 {
            margin: 0 0 10px 0;
            color: #000;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 5px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #000;
        }
        .btn-submit {
            background: #000;
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-right: 10px;
        }
        .btn-submit:hover {
            background: #333;
        }
        .btn-back {
            background: #6c757d;
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-back:hover {
            background: #5a6268;
        }
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: none;
        }
        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .current-work {
            background: #fff3cd;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #ffc107;
        }
        .current-work h4 {
            margin: 0 0 10px 0;
            color: #856404;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Manage Work Assignment</h1>
        <div class="header-links">
            <a href="panel.php">Back to Panel</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="work-form-container">
        <div class="employee-info">
            <h3>Employee Details</h3>
            <p><strong>Name:</strong> <?= htmlspecialchars($employee['name']) ?></p>
            <p><strong>Employee ID:</strong> <?= htmlspecialchars($employee['employee_id']) ?></p>
            <p><strong>Location:</strong> <?= htmlspecialchars($employee['location']) ?></p>
        </div>

        <?php if ($currentWork): ?>
        <div class="current-work">
            <h4>📋 Current Work Assignment</h4>
            <p><strong>Client:</strong> <?= htmlspecialchars($currentWork['client_name']) ?></p>
            <p><strong>Project:</strong> <?= htmlspecialchars($currentWork['project_name']) ?></p>
            <p><strong>PO Number:</strong> <?= htmlspecialchars($currentWork['po_number']) ?></p>
        </div>
        <?php endif; ?>

        <div id="alert" class="alert"></div>

        <h2>Assign New Work</h2>
        <form id="workAssignmentForm">
            <div class="form-group">
                <label for="clientName">Client Name *</label>
                <input 
                    type="text" 
                    id="clientName" 
                    name="clientName" 
                    placeholder="e.g., L&T Energy Hydrocarbon (LTEH), Offshore, Mumbai, Maharashtra"
                    value="<?= $currentWork ? htmlspecialchars($currentWork['client_name']) : '' ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="projectName">Project Name *</label>
                <input 
                    type="text" 
                    id="projectName" 
                    name="projectName" 
                    placeholder="e.g., CRPO-160 (SPI INTOOLS & NON-SMART DRAFTING)"
                    value="<?= $currentWork ? htmlspecialchars($currentWork['project_name']) : '' ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="poNumber">PO Number & Date</label>
                <input 
                    type="text" 
                    id="poNumber" 
                    name="poNumber" 
                    placeholder="e.g., PO-2024-001 dated 01/10/2024 (or leave as TBA)"
                    value="<?= $currentWork ? htmlspecialchars($currentWork['po_number']) : 'TBA' ?>"
                >
            </div>

            <div style="margin-top: 30px;">
                <button type="submit" class="btn-submit">💾 Save Work Assignment</button>
                <a href="panel.php" class="btn-back">← Back to Panel</a>
            </div>
        </form>
    </div>

    <script>
        document.getElementById('workAssignmentForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const clientName = document.getElementById('clientName').value.trim();
            const projectName = document.getElementById('projectName').value.trim();
            const poNumber = document.getElementById('poNumber').value.trim() || 'TBA';
            
            if (!clientName || !projectName) {
                showAlert('Please fill in all required fields', 'error');
                return;
            }
            
            try {
                const response = await fetch('../api/save_work_assignment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        employee_id: <?= $employee_id ?>,
                        client_name: clientName,
                        project_name: projectName,
                        po_number: poNumber
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showAlert('✅ Work assignment saved successfully!', 'success');
                    setTimeout(() => {
                        window.location.href = 'panel.php';
                    }, 1500);
                } else {
                    showAlert('Error: ' + result.error, 'error');
                }
            } catch (error) {
                showAlert('Error: ' + error.message, 'error');
            }
        });
        
        function showAlert(message, type) {
            const alert = document.getElementById('alert');
            alert.textContent = message;
            alert.className = `alert ${type}`;
            alert.style.display = 'block';
            
            if (type === 'success') {
                setTimeout(() => {
                    alert.style.display = 'none';
                }, 3000);
            }
        }
    </script>
</body>
</html>
