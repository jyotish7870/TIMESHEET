// Simple navigation functions
function goBack() {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        window.location.href = 'index.html';
    }
}

// Navigate to Admin panel
function navigateToAdmin() {
    console.log('Navigating to Admin...');
    // Check if we're on Live Server (port 5500 or 127.0.0.1)
    if (window.location.port === '5500' || window.location.hostname === '127.0.0.1') {
        // We're on Live Server - redirect to XAMPP localhost
        window.location.href = 'http://localhost/Mumbai-timesheet/admin/login.php';
    } else {
        // We're already on XAMPP localhost
        window.location.href = 'admin/login.php';
    }
}

// Navigate to Mumbai Office
function navigateToMumbai() {
    console.log('Navigating to Mumbai...');
    // Check if we're on Live Server (port 5500 or 127.0.0.1)
    if (window.location.port === '5500' || window.location.hostname === '127.0.0.1') {
        // We're on Live Server - redirect to XAMPP localhost
        window.location.href = 'http://localhost/Mumbai-timesheet/mumbai/login.php';
    } else {
        // We're already on XAMPP localhost
        window.location.href = 'mumbai/login.php';
    }
}

// Ensure functions are globally available
window.navigateToAdmin = navigateToAdmin;
window.navigateToMumbai = navigateToMumbai;
window.goBack = goBack;

console.log('Script.js loaded successfully. Functions available:', {
    navigateToAdmin: typeof navigateToAdmin,
    navigateToMumbai: typeof navigateToMumbai,
    goBack: typeof goBack
});

