<?php
// ========================
// FORGOT PASSWORD ENDPOINT
// ========================

header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/EmailSender.php';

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
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    sendJSON(['success' => false, 'message' => 'Invalid JSON input']);
}

// Get action (check_email or send_otp)
$action = $input['action'] ?? '';
$email = sanitizeInput($input['email'] ?? '');

// ========================
// CHECK EMAIL ACTION
// ========================
if ($action === 'check_email') {
    if (!$email) {
        sendJSON(['success' => false, 'message' => 'Email is required']);
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendJSON(['success' => false, 'message' => 'Invalid email format']);
    }
    
    // Check if email exists
    $stmt = $conn->prepare("SELECT id, full_name FROM users WHERE email = ? AND role IN ('host', 'admin')");
    if (!$stmt) {
        sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    if (!$user) {
        sendJSON(['success' => false, 'message' => 'Email not found in our system']);
    }
    
    // Generate OTP
    $otp = generateOTP();
    
    // Update user with OTP
    $stmt = $conn->prepare("UPDATE users SET otp = ?, otp_created_at = NOW() WHERE id = ?");
    if (!$stmt) {
        sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }
    
    $stmt->bind_param("si", $otp, $user['id']);
    
    if (!$stmt->execute()) {
        $stmt->close();
        sendJSON(['success' => false, 'message' => 'Failed to generate verification code']);
    }
    $stmt->close();
    
    // Send OTP email
    $emailSent = EmailSender::sendOTPEmail($email, $otp, $user['full_name'], 'host');
    
    if (!$emailSent) {
        error_log("Warning: Forgot password OTP email failed for $email");
        sendJSON(['success' => false, 'message' => 'Failed to send OTP email. Please try again.']);
    }
    
    sendJSON([
        'success' => true,
        'message' => 'Verification code sent to your email',
        'user_id' => $user['id']
    ]);
}

// ========================
// RESEND OTP ACTION
// ========================
else if ($action === 'resend_otp') {
    if (!$email) {
        sendJSON(['success' => false, 'message' => 'Email is required']);
    }
    
    // Get user by email
    $stmt = $conn->prepare("SELECT id, full_name FROM users WHERE email = ? AND role IN ('host', 'admin')");
    if (!$stmt) {
        sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    if (!$user) {
        sendJSON(['success' => false, 'message' => 'Email not found in our system']);
    }
    
    // Generate new OTP
    $otp = generateOTP();
    
    // Update OTP in database
    $stmt = $conn->prepare("UPDATE users SET otp = ?, otp_created_at = NOW() WHERE id = ?");
    if (!$stmt) {
        sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }
    
    $stmt->bind_param("si", $otp, $user['id']);
    
    if (!$stmt->execute()) {
        $stmt->close();
        sendJSON(['success' => false, 'message' => 'Failed to resend verification code']);
    }
    $stmt->close();
    
    // Send OTP email
    $emailSent = EmailSender::sendOTPEmail($email, $otp, $user['full_name'], 'host');
    
    if (!$emailSent) {
        error_log("Warning: Resend OTP email failed for $email");
        sendJSON(['success' => false, 'message' => 'Failed to send OTP email. Please try again.']);
    }
    
    sendJSON([
        'success' => true,
        'message' => 'Verification code resent successfully'
    ]);
}

// ========================
// VERIFY OTP ACTION
// ========================
else if ($action === 'verify_otp') {
    $user_id = intval($input['user_id'] ?? 0);
    $otp = sanitizeInput($input['otp'] ?? '');
    
    if ($user_id <= 0) {
        sendJSON(['success' => false, 'message' => 'User ID is required']);
    }
    
    if (!$otp) {
        sendJSON(['success' => false, 'message' => 'Verification code is required']);
    }
    
    // Validate OTP format
    if (!preg_match('/^[0-9]{6}$/', $otp)) {
        sendJSON(['success' => false, 'message' => 'Invalid verification code format']);
    }
    
    // Get user and verify OTP
    $stmt = $conn->prepare("SELECT id, otp, otp_created_at FROM users WHERE id = ?");
    if (!$stmt) {
        sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    if (!$user) {
        sendJSON(['success' => false, 'message' => 'User not found']);
    }
    
    // Check if OTP matches
    if ($user['otp'] !== $otp) {
        sendJSON(['success' => false, 'message' => 'Invalid verification code']);
    }
    
    // Check if OTP is expired (10 minutes) using MySQL
    $stmt = $conn->prepare("SELECT TIMESTAMPDIFF(MINUTE, otp_created_at, NOW()) as minutes_passed FROM users WHERE id = ?");
    if (!$stmt) {
        sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $timeData = $result->fetch_assoc();
    $stmt->close();
    
    if ($timeData && $timeData['minutes_passed'] > 10) {
        sendJSON(['success' => false, 'message' => 'Verification code has expired. Please request a new one.']);
    }
    
    sendJSON([
        'success' => true,
        'message' => 'Verification code verified successfully',
        'user_id' => $user_id
    ]);
}

// ========================
// RESET PASSWORD ACTION
// ========================
else if ($action === 'reset_password') {
    $user_id = intval($input['user_id'] ?? 0);
    $new_password = $input['new_password'] ?? '';
    
    if ($user_id <= 0) {
        sendJSON(['success' => false, 'message' => 'User ID is required']);
    }
    
    if (!$new_password) {
        sendJSON(['success' => false, 'message' => 'New password is required']);
    }
    
    if (strlen($new_password) < 8) {
        sendJSON(['success' => false, 'message' => 'Password must be at least 8 characters']);
    }
    
    // Validate password requirements
    if (!preg_match('/[A-Z]/', $new_password) || !preg_match('/[a-z]/', $new_password) || !preg_match('/[0-9]/', $new_password)) {
        sendJSON(['success' => false, 'message' => 'Password must contain uppercase, lowercase, and numbers']);
    }
    
    // Hash new password
    $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Update password and clear OTP
    $stmt = $conn->prepare("UPDATE users SET password = ?, otp = NULL, otp_created_at = NULL WHERE id = ?");
    if (!$stmt) {
        sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }
    
    $stmt->bind_param("si", $hashedPassword, $user_id);
    
    if ($stmt->execute()) {
        $stmt->close();
        sendJSON([
            'success' => true,
            'message' => 'Password reset successfully. Please log in with your new password.'
        ]);
    } else {
        $stmt->close();
        sendJSON(['success' => false, 'message' => 'Failed to reset password']);
    }
}

// Invalid action
else {
    sendJSON(['success' => false, 'message' => 'Invalid action']);
}
?>
