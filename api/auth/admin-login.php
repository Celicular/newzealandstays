<?php
session_start();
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

// Decode JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    sendJSON(['success' => false, 'message' => 'Invalid JSON']);
}

$username = sanitizeInput($input['username'] ?? '');
$password = sanitizeInput($input['password'] ?? '');

if (empty($username) || empty($password)) {
    sendJSON(['success' => false, 'message' => 'Username and password required']);
}

// Try fetching admin from database (can log in using email or full_name)
$stmt = $conn->prepare("
    SELECT id, email, password, full_name, role 
    FROM users 
    WHERE (email = ? OR full_name = ?) AND role = 'admin'
    LIMIT 1
");

if (!$stmt) {
    sendJSON(['success' => false, 'message' => 'Database error']);
}

$stmt->bind_param('ss', $username, $username);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
$stmt->close();

if (!$admin) {
    sendJSON(['success' => false, 'message' => 'Invalid credentials']);
}

// Verify password (hashed with password_hash)
if (!password_verify($password, $admin['password'])) {
    sendJSON(['success' => false, 'message' => 'Invalid credentials']);
}

// Set session variables
$_SESSION['admin_id'] = $admin['id'];
$_SESSION['admin_email'] = $admin['email'];
$_SESSION['admin_role'] = $admin['role'];
$_SESSION['admin_name'] = $admin['full_name'] ?? '';

// Send JSON back to frontend
sendJSON([
    'success' => true,
    'message' => 'Login successful',
    'data' => [
        'id' => $admin['id'],
        'email' => $admin['email'],
        'full_name' => $admin['full_name'],
        'role' => $admin['role']
    ]
]);
?>
