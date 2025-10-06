<?php
require_once '../api/session_security.php';
require_once '../api/config.php';

$error = '';

// Start secure session
SessionSecurity::start();

// Redirect if already logged in
if (isset($_SESSION['employee_logged_in']) && $_SESSION['employee_logged_in'] === true) {
    header('Location: timesheet.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        try {
            $conn = getDBConnection();
            
            $stmt = $conn->prepare("SELECT * FROM employees WHERE username = ? AND location = 'Mumbai'");
            $stmt->execute([$username]);
            $employee = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($employee && password_verify($password, $employee['password'])) {
                // Use secure login
                SessionSecurity::loginEmployee($employee);
                header('Location: timesheet.php');
                exit();
            } else {
                $error = 'Invalid username or password for Mumbai office';
                // Log failed login attempt
                error_log("Failed employee login attempt for username: $username from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            }
        } catch (Exception $e) {
            $error = 'Login error: ' . $e->getMessage();
        }
    } else {
        $error = 'Please enter username and password';
    }
}

// Sanitize input function
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mumbai Office Login - SKETCHCOM Timesheet</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: linear-gradient(135deg, #d2522c 0%, #c44820 100%); }
        .login-wrapper { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .login-card {
            background: #fff; width: 520px; max-width: 95%; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,.2);
            padding: 28px 28px 22px;
        }
        .login-card h1 { text-align: center; margin-bottom: 24px; font-size: 32px; }
        .form-group { margin-bottom: 18px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #2c3e50; }
        .input-row { display: flex; gap: 10px; align-items: center; }
        input[type=text], input[type=password] {
            width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 6px; font-size: 15px;
        }
        .toggle-btn { padding: 10px 14px; border: 1px solid #ddd; background: #f4f4f4; border-radius: 6px; cursor: pointer; }
        .login-btn {
            width: 100%; background: #c44820; color: #fff; border: none; padding: 12px 16px; border-radius: 6px; font-size: 16px; font-weight: 600; cursor: pointer;
        }
        .login-btn:hover { background: #a83c1c; }
        .error { color: #e74c3c; margin-bottom: 10px; font-weight: 600; text-align: center; }
        .footer-links { text-align: center; margin-top: 10px; }
        .footer-links a { color: #2c3e50; text-decoration: none; }
    </style>
</head>
<body>
<div class="login-wrapper">
    <form class="login-card" method="post" action="">
        <h1>Mumbai Office Login</h1>
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="Enter username" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-row">
                <input type="password" id="password" name="password" placeholder="Enter password" required>
                <button type="button" class="toggle-btn" onclick="togglePassword()">Show</button>
            </div>
        </div>
        <button type="submit" class="login-btn">Login</button>
        <div class="footer-links">
            <a href="../index.html">← Back to Home</a>
        </div>
    </form>
</div>
<script>
function togglePassword(){
    const input = document.getElementById('password');
    input.type = input.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>