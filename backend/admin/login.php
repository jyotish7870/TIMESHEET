<?php
require_once '../api/session_security.php';

// Start secure session
SessionSecurity::start();

// If already logged in, go to panel
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: panel.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === 'jyotish' && $password === 'jyotish7870%') {
        // Use secure login
        SessionSecurity::loginAdmin($username);
        header('Location: panel.php');
        exit;
    } else {
        $error = 'Invalid username or password';
        // Log failed login attempt
        error_log("Failed admin login attempt from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - SKETCHCOM Timesheet</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 50%, #7e8ba3 100%); 
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .main-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        
        .login-card {
            background: #fff; 
            width: 450px; 
            max-width: 90%; 
            border-radius: 15px; 
            box-shadow: 0 15px 40px rgba(0,0,0,.25);
            padding: 45px 40px;
            animation: fadeInUp 0.6s ease-out;
        }
        
        .login-card h1 { 
            text-align: center; 
            margin-bottom: 35px; 
            font-size: 32px; 
            color: #1e3c72;
            font-weight: 700;
            letter-spacing: 1px;
        }
        
        .form-group { 
            margin-bottom: 25px; 
            position: relative;
        }
        
        label { 
            display: block; 
            margin-bottom: 10px; 
            font-weight: 600; 
            color: #333; 
            font-size: 15px;
        }
        
        input[type=text], input[type=password] {
            width: 100%; 
            padding: 14px 45px 14px 14px; 
            border: 2px solid #e0e0e0; 
            border-radius: 8px; 
            font-size: 15px;
            transition: all 0.3s ease;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        input[type=text]:focus, input[type=password]:focus {
            outline: none;
            border-color: #2a5298;
            box-shadow: 0 0 0 3px rgba(42, 82, 152, 0.1);
        }
        
        .password-wrapper {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 5px;
            color: #666;
            font-size: 20px;
            line-height: 1;
            transition: color 0.3s ease;
        }
        
        .toggle-password:hover {
            color: #2a5298;
        }
        
        .login-btn {
            width: 100%; 
            background: #1e3c72; 
            color: #fff; 
            border: none; 
            padding: 16px; 
            border-radius: 8px; 
            font-size: 17px; 
            font-weight: 700; 
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 10px;
        }
        
        .login-btn:hover { 
            background: #2a5298; 
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(30, 60, 114, 0.3);
        }
        
        .login-btn:active {
            transform: translateY(0);
        }
        
        .error { 
            color: #d32f2f; 
            margin-bottom: 20px; 
            font-weight: 600; 
            text-align: center; 
            padding: 12px;
            background: #ffebee;
            border-radius: 8px;
            border-left: 4px solid #d32f2f;
        }
        
        .footer-links { 
            text-align: center; 
            margin-top: 20px; 
        }
        
        .footer-links a { 
            color: #666; 
            text-decoration: none;
            font-size: 15px;
            transition: color 0.3s ease;
            font-weight: 500;
        }
        
        .footer-links a:hover { 
            color: #1e3c72; 
        }
        
        /* Footer Styles */
        footer {
            background-color: #ffffff;
            padding: 35px 40px;
            border-top: 4px solid #1e3c72;
            box-shadow: 0 -4px 15px rgba(0, 0, 0, 0.1);
        }

        .footer-content {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            align-items: center;
            gap: 60px;
        }

        .company-info {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .company-logo { 
            flex-shrink: 0; 
            display: flex; 
            align-items: center; 
        }

        .company-logo img {
            height: 85px;
            width: auto;
            object-fit: contain;
        }

        .company-details h2 {
            font-size: 19px;
            font-weight: 700;
            color: #1e3c72;
            margin-bottom: 12px;
            letter-spacing: 0.5px;
            line-height: 1.4;
        }

        .company-details p {
            font-size: 14px;
            color: #555;
            margin-bottom: 8px;
            line-height: 1.6;
        }

        .project-title {
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .project-title h1 {
            font-size: 42px;
            font-weight: 900;
            color: #1e3c72;
            letter-spacing: 4px;
            text-shadow: 2px 2px 6px rgba(0, 0, 0, 0.15);
        }

        .certifications {
            display: flex;
            justify-content: flex-end;
            align-items: center;
        }

        .cert-logos {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .cert-logos img { 
            height: 65px;
            width: auto;
            object-fit: contain;
            filter: none; 
            opacity: 0.95;
            border-radius: 8px;
            transition: transform 0.3s ease;
        }

        .cert-logos img:hover {
            transform: scale(1.1);
            opacity: 1;
        }
        
        /* Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .login-card {
                padding: 35px 30px;
            }
            
            .login-card h1 {
                font-size: 26px;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 30px;
            }
            
            .company-info {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .certifications {
                justify-content: center;
            }
            
            .project-title h1 {
                font-size: 32px;
                letter-spacing: 3px;
            }
        }
        
        @media (max-width: 480px) {
            .login-card {
                padding: 30px 25px;
            }
            
            .login-card h1 {
                font-size: 24px;
            }
            
            .project-title h1 {
                font-size: 28px;
                letter-spacing: 2px;
            }
            
            .company-details h2 {
                font-size: 17px;
            }
            
            .company-details p {
                font-size: 13px;
            }
            
            .cert-logos img {
                height: 50px;
            }
            
            .company-logo img {
                height: 70px;
            }
        }
    </style>
</head>
<body>
    <div class="main-wrapper">
        <form class="login-card" method="post" action="">
            <h1>Admin Login</h1>
            
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Enter username" required autocomplete="username">
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" placeholder="Enter password" required autocomplete="current-password">
                    <button type="button" class="toggle-password" onclick="togglePassword()" aria-label="Toggle password visibility">
                        <span id="eyeIcon">👁️</span>
                    </button>
                </div>
            </div>
            
            <button type="submit" class="login-btn">Login</button>
            
            <div class="footer-links">
                <a href="../index.html">← Back to Home</a>
            </div>
        </form>
    </div>
    
    <footer>
        <div class="footer-content">
            <div class="company-info">
                <div class="company-logo">
                    <img src="../assets/images/image/logo.png" alt="SKETCHCOM Logo">
                </div>
                <div class="company-details">
                    <h2>SKETCHCOM Engineering & Design Pvt. Ltd.</h2>
                    <p>Faridabad – Mumbai – Bangalore – Dubai (UAE)</p>
                    <p>www.sketchconsultant.in | info@sketchconsultant.co.in</p>
                    <p>Mobile / WhatsApp: +91-9711079859</p>
                </div>
            </div>
            <div class="project-title">
                <h1>LOGIN</h1>
            </div>
            <div class="certifications">
                <div class="cert-logos">
                    <img src="../assets/images/image/msme.png" alt="MSME">
                    <img src="../assets/images/image/iso27001.jfif" alt="ISO 27001">
                    <img src="../assets/images/image/cmmi.jfif" alt="CMMI">
                </div>
            </div>
        </div>
    </footer>
    
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.textContent = '🙈';
            } else {
                passwordInput.type = 'password';
                eyeIcon.textContent = '👁️';
            }
        }
    </script>
</body>
</html>