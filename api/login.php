<?php
// ========================
// LOGIN ENDPOINT
// ========================

header('Content-Type: application/json');
require_once 'config.php';

$conn = getDBConnection();
if (!$conn) {
    sendJSON(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['email']) || !isset($input['password'])) {
    sendJSON([
        'success' => false,
        'message' => 'Email and password are required'
    ]);
}

$email = sanitizeInput($input['email']);
$password = $input['password'];
$login_type = isset($input['login_type']) ? sanitizeInput($input['login_type']) : 'guest'; // 'guest', 'host', or 'admin'

// Validate email format
if (!validateEmail($email)) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid email format'
    ]);
}

if (empty($password)) {
    sendJSON([
        'success' => false,
        'message' => 'Password is required'
    ]);
}

// Find user by email (can be guest or host)
$stmt = $conn->prepare("SELECT id, password, is_verified, role, full_name, google_id, apple_id FROM users WHERE email = ?");
if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    sendJSON([
        'success' => false,
        'message' => 'Email not found',
        'field' => 'email'
    ]);
}

$user = $result->fetch_assoc();
$stmt->close();

// Check if user is OAuth-only (password is NULL)
if ($user['password'] === null || $user['password'] === '') {
    sendJSON([
        'success' => false,
        'message' => 'This account uses social login (Google or Apple). Please use the social login option to sign in.',
        'field' => 'password',
        'oauth_only' => true
    ]);
}

// Verify password
if (!password_verify($password, $user['password'])) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid password',
        'field' => 'password'
    ]);
}

// Check if verified
if ($user['is_verified'] == 0) {
    sendJSON([
        'success' => false,
        'message' => 'Email not verified. Please verify your account first.',
        'user_id' => $user['id'],
        'requires_verification' => true,
        'role' => $user['role']
    ]);
}

// SECURITY CHECK: Verify user role matches login type
if ($login_type === 'host' && $user['role'] !== 'host') {
    sendJSON([
        'success' => false,
        'message' => 'Only host accounts can login here. This account is registered as ' . $user['role'] . '.',
        'field' => 'email'
    ]);
}

if ($login_type === 'admin' && $user['role'] !== 'admin') {
    sendJSON([
        'success' => false,
        'message' => 'Only admin accounts can login here.',
        'field' => 'email'
    ]);
}

if ($login_type === 'guest' && $user['role'] !== 'guest') {
    sendJSON([
        'success' => false,
        'message' => 'Only guest accounts can login here. This account is registered as ' . $user['role'] . '.',
        'field' => 'email'
    ]);
}

// Set PHP session based on role
if ($user['role'] === 'host') {
    $_SESSION['host_id'] = $user['id'];
    $_SESSION['user_id'] = $user['id']; // Also set user_id for compatibility
    $_SESSION['user_role'] = 'host';
    $_SESSION['email'] = $email;
    $_SESSION['full_name'] = $user['full_name'];
} else if ($user['role'] === 'guest') {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_role'] = 'guest';
    $_SESSION['email'] = $email;
    $_SESSION['full_name'] = $user['full_name'];
} else if ($user['role'] === 'admin') {
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['user_id'] = $user['id']; // Also set user_id for compatibility
    $_SESSION['user_role'] = 'admin';
    $_SESSION['email'] = $email;
    $_SESSION['full_name'] = $user['full_name'];
}

// Login successful
sendJSON([
    'success' => true,
    'message' => 'Login successful',
    'user_id' => $user['id'],
    'role' => $user['role'],
    'full_name' => $user['full_name']
]);

// Note: Connection is kept alive for connection pooling
?>
