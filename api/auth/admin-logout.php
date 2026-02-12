<?php
header('Content-Type: application/json');
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

requireAuth('admin');

// Clear session variables first
$_SESSION = [];

// Destroy session
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

// Clear cookies
setcookie('admin_session', '', time() - 3600, '/');

sendJSON([
    'success' => true,
    'message' => 'Logged out successfully'
]);
?>
