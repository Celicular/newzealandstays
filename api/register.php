<?php
// ========================
// REGISTRATION ENDPOINT
// ========================

header('Content-Type: application/json');
require_once 'config.php';
require_once 'helpers/EmailSender.php';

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
$password = $input['password']; // Don't sanitize password before hashing
$confirmPassword = isset($input['confirmPassword']) ? $input['confirmPassword'] : '';
$full_name = isset($input['full_name']) ? sanitizeInput($input['full_name']) : '';
$signup_type = isset($input['signup_type']) ? sanitizeInput($input['signup_type']) : 'guest'; // 'guest' or 'host'

// SECURITY: Only allow 'guest' or 'host' roles, never accept role from user input
if (!in_array($signup_type, ['guest', 'host'])) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid signup type'
    ]);
}

$role = $signup_type;

// Validate email
if (!validateEmail($email)) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid email format',
        'field' => 'email'
    ]);
}

// Validate password
if (!validatePassword($password)) {
    sendJSON([
        'success' => false,
        'message' => 'Password must be at least 8 characters with uppercase, lowercase, and numbers',
        'field' => 'password'
    ]);
}

// Check if passwords match
if (!empty($confirmPassword) && $password !== $confirmPassword) {
    sendJSON([
        'success' => false,
        'message' => 'Passwords do not match',
        'field' => 'confirmPassword'
    ]);
}

// Check if email already exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $stmt->close();
    sendJSON([
        'success' => false,
        'message' => 'Email already registered',
        'field' => 'email'
    ]);
}
$stmt->close();

// Hash password
$passwordHash = password_hash($password, PASSWORD_BCRYPT);

// Generate OTP for email verification
$otp = generateOTP();
$otp_created_at = date('Y-m-d H:i:s');

// Validate role
if (!in_array($role, ['guest', 'host'])) {
    $role = 'guest';
}

// Insert new user with OTP and is_verified = 0
$stmt = $conn->prepare("INSERT INTO users (email, password, full_name, role, otp, otp_created_at, is_verified, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW(), NOW())");
if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("ssssss", $email, $passwordHash, $full_name, $role, $otp, $otp_created_at);

if ($stmt->execute()) {
    $user_id = $stmt->insert_id;
    $stmt->close();
    
    // If guest role, create guest_details record
    if ($role === 'guest') {
        $stmt = $conn->prepare("INSERT INTO guest_details (user_id, email) VALUES (?, ?)");
        $stmt->bind_param("is", $user_id, $email);
        $stmt->execute();
        $stmt->close();
        
        // DO NOT set session yet - only after email verification and details complete
    }
    
    // Send OTP to email using EmailSender
    $emailSent = EmailSender::sendOTPEmail($email, $otp, $full_name, $role);
    if (!$emailSent) {
        error_log("Warning: OTP email failed to send for $email, but user account was created");
    }
    
    sendJSON([
        'success' => true,
        'message' => $role === 'guest' ? 'Registration successful. OTP sent to your email.' : 'Account created successfully. OTP sent to your email.',
        'user_id' => $user_id,
        'email' => $email,
        'role' => $role,
        'requires_otp' => true
    ]);
} else {
    $stmt->close();
    sendJSON([
        'success' => false,
        'message' => 'Failed to create account: ' . $stmt->error
    ]);
}

// Note: Connection is kept alive for connection pooling
?>
