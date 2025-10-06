# GitHub Webhook Handler for Automatic Deployment
# Save as: backend/api/webhook.php on your Hostinger server

<?php
/**
 * GitHub Webhook Handler
 * Automatically deploys code when you push to GitHub
 * 
 * Setup:
 * 1. Upload this file to: backend/api/webhook.php
 * 2. Change the $secret below to a strong random string
 * 3. In GitHub → Settings → Webhooks → Add webhook:
 *    - Payload URL: https://yourdomain.com/backend/api/webhook.php
 *    - Content type: application/json
 *    - Secret: (same as $secret below)
 *    - Events: Just the push event
 */

// ==============================================
// CONFIGURATION
// ==============================================

// Secret key - CHANGE THIS to a strong random string!
// Generate one: openssl rand -hex 32
$secret = 'CHANGE_THIS_TO_A_STRONG_SECRET_KEY_1234567890abcdef';

// Path to your deploy script
$deployScript = '~/public_html/deploy.sh';

// Log file
$logFile = __DIR__ . '/../../logs/webhook.log';

// ==============================================
// WEBHOOK HANDLER
// ==============================================

// Log function
function logMessage($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logDir = dirname($logFile);
    
    // Create logs directory if it doesn't exist
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
}

// Start logging
logMessage("=== Webhook received ===");
logMessage("IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

// Get payload
$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';

logMessage("Signature received: " . ($signature ? 'yes' : 'no'));

// Verify signature
if (empty($signature)) {
    logMessage("ERROR: No signature provided");
    http_response_code(401);
    die('No signature provided');
}

// Calculate expected signature
$expected = 'sha256=' . hash_hmac('sha256', $payload, $secret);

// Compare signatures
if (!hash_equals($expected, $signature)) {
    logMessage("ERROR: Invalid signature");
    http_response_code(401);
    die('Invalid signature');
}

logMessage("✓ Signature verified");

// Parse payload
$data = json_decode($payload, true);
$branch = $data['ref'] ?? '';
$pusher = $data['pusher']['name'] ?? 'unknown';
$commits = count($data['commits'] ?? []);

logMessage("Branch: $branch");
logMessage("Pusher: $pusher");
logMessage("Commits: $commits");

// Only deploy for main branch
if ($branch !== 'refs/heads/main') {
    logMessage("INFO: Ignoring push to $branch (not main)");
    echo json_encode([
        'success' => true,
        'message' => 'Push to non-main branch ignored'
    ]);
    exit;
}

logMessage("🚀 Starting deployment...");

// Execute deployment script
$output = [];
$returnCode = 0;

// Change to project directory and run deploy script
exec("cd ~/public_html && bash $deployScript 2>&1", $output, $returnCode);

// Log output
foreach ($output as $line) {
    logMessage("DEPLOY: $line");
}

// Check result
if ($returnCode === 0) {
    logMessage("✓ Deployment successful");
    $response = [
        'success' => true,
        'message' => 'Deployment completed successfully',
        'commits' => $commits,
        'pusher' => $pusher,
        'output' => $output
    ];
} else {
    logMessage("✗ Deployment failed with code $returnCode");
    $response = [
        'success' => false,
        'message' => 'Deployment failed',
        'error_code' => $returnCode,
        'output' => $output
    ];
}

logMessage("=== Webhook complete ===\n");

// Return response
header('Content-Type: application/json');
echo json_encode($response, JSON_PRETTY_PRINT);

?>
