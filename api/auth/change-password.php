<?php
header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

$data = json_decode(file_get_contents('php://input'), true);

$isAdminAction = $data['admin_action'] ?? false;
$userId = $isAdminAction ? ($data['user_id'] ?? 0) : ($_SESSION['host_id'] ?? 0);
$currentPassword = $data['current_password'] ?? '';
$newPassword = $data['new_password'] ?? '';

if ($userId <= 0) {
    sendJSON(['success' => false, 'message' => 'User ID required']);
}

// Admin resetting password - only needs new_password
if ($isAdminAction) {
    if (!$newPassword) {
        sendJSON(['success' => false, 'message' => 'New password is required']);
    }
} else {
    // User changing own password - needs both
    if (!$currentPassword || !$newPassword) {
        sendJSON(['success' => false, 'message' => 'Current and new passwords are required']);
    }
}

if (strlen($newPassword) < 6) {
    sendJSON(['success' => false, 'message' => 'New password must be at least 6 characters']);
}

// Get user and verify current password (if not admin action)
$stmt = $conn->prepare("SELECT id, password FROM users WHERE id = ?");
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    sendJSON(['success' => false, 'message' => 'User not found']);
}

// Verify current password only if not admin action
if (!$isAdminAction && !password_verify($currentPassword, $user['password'])) {
    sendJSON(['success' => false, 'message' => 'Current password is incorrect']);
}

// Hash new password
$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

// Update password
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
$stmt->bind_param('si', $hashedPassword, $userId);

if ($stmt->execute()) {
    $stmt->close();
    sendJSON(['success' => true, 'message' => 'Password changed successfully']);
} else {
    sendJSON(['success' => false, 'message' => 'Failed to change password']);
}
?>
