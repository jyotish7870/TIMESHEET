<?php
require_once '../api/session_security.php';

// Secure logout
SessionSecurity::logout();

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// Clear any authentication cookies if they exist
if (isset($_COOKIE['admin_token'])) {
    setcookie('admin_token', '', time() - 3600, '/');
}

// Redirect to login
header('Location: login.php');
exit();
?>
