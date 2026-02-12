<?php
// ========================
// CHECK SESSION ENDPOINT
// ========================

header('Content-Type: application/json');
require_once './config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    sendJSON(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    sendJSON(['success' => false, 'message' => 'Not logged in']);
}

$user_id = $_SESSION['user_id'];

// Get user details
$stmt = $conn->prepare("SELECT id, full_name, email, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'User not found']);
}

$user = $result->fetch_assoc();
$stmt->close();

sendJSON([
    'success' => true,
    'user_id' => $user['id'],
    'full_name' => $user['full_name'],
    'email' => $user['email'],
    'role' => $user['role'],
]);
?>
