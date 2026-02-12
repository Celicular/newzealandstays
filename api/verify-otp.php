<?php
// ========================
// OTP VERIFICATION ENDPOINT
// ========================

header('Content-Type: application/json');
require_once './config.php';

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

if (!$input || !isset($input['otp'])) {
    sendJSON([
        'success' => false,
        'message' => 'OTP is required'
    ]);
}

// Get user_id from request (required for guest OTP verification)
if (!isset($input['user_id'])) {
    sendJSON([
        'success' => false,
        'message' => 'User ID is required'
    ]);
}

$check_id = intval($input['user_id']);
$isverified = isset($input['isVerified']) ? boolval($input['isVerified']) : false;
$otp = sanitizeInput($input['otp']);

// Validate OTP format (6 digits)
if (!preg_match('/^[0-9]{6}$/', $otp)) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid OTP format'
    ]);
}

// Find user and verify OTP
$stmt = $conn->prepare("SELECT id, email, otp, otp_created_at, is_verified, role FROM users WHERE id = ?");
if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("i", $check_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    sendJSON([
        'success' => false,
        'message' => 'User not found'
    ]);
}

$user = $result->fetch_assoc();
$stmt->close();

// Check if OTP is expired
if (isOTPExpired($user['otp_created_at'])) {
    sendJSON([
        'success' => false,
        'message' => 'OTP has expired. Please request a new one.',
        'otp_created_at' => gmdate('Y-m-d H:i:s', strtotime($user['otp_created_at']))
    ]);
}


// Verify OTP
if ($user['otp'] !== $otp) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid OTP'
    ]);
}

// Mark email as verified (but not account - still needs details)
$stmt = $conn->prepare("UPDATE users SET otp = NULL, otp_created_at = NULL, is_verified = ? WHERE id = ?");
if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}
$isverified = 1;
$stmt->bind_param("ii", $isverified, $check_id);

if ($stmt->execute()) {
    $stmt->close();
    // Set temporary session - only for OTP verification, NOT full login
    if ($user['role'] === 'guest') {
        $_SESSION['temp_user_id'] = $check_id;
        $_SESSION['user_role'] = 'guest';
        $_SESSION['email_verified'] = 1;
    } else if ($user['role'] === 'host') {
        $_SESSION['temp_host_id'] = $check_id;
        $_SESSION['user_role'] = 'host';
        $_SESSION['email_verified'] = 1;
    }
    
    sendJSON([
        'success' => true,
        'message' => 'Email verified successfully. Please complete your profile.',
        'user_id' => $check_id,
        'role' => $user['role'],
        'requires_details' => true
    ]);
} else {
    $stmt->close();
    sendJSON([
        'success' => false,
        'message' => 'Verification failed: ' . $stmt->error
    ]);
}

// Note: Connection is kept alive for connection pooling
?>
