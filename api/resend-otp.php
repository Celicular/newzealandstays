<?php
// ========================
// RESEND OTP ENDPOINT
// ========================

header('Content-Type: application/json');
require_once './config.php';
require_once './helpers/EmailSender.php';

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

if (!$input) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid JSON input'
    ]);
}

// Get user_id from request (required for guest OTP resend)
if (!isset($input['user_id'])) {
    sendJSON([
        'success' => false,
        'message' => 'User ID is required'
    ]);
}

$check_id = intval($input['user_id']);

// Generate new OTP
$otp = generateOTP();

// Update OTP in database
$stmt = $conn->prepare("UPDATE users SET otp = ?, otp_created_at = UTC_TIMESTAMP() WHERE id = ?");
if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("si", $otp, $check_id);

if ($stmt->execute()) {
    $stmt->close();
    
    // Get user details for email
    $userStmt = $conn->prepare("SELECT email, full_name, role FROM users WHERE id = ?");
    $userStmt->bind_param("i", $check_id);
    $userStmt->execute();
    $userResult = $userStmt->get_result();
    $userData = $userResult->fetch_assoc();
    $userStmt->close();
    
    // Send OTP email
    $emailSent = false;
    if ($userData) {
        $emailSent = EmailSender::sendOTPEmail($userData['email'], $otp, $userData['full_name'], $userData['role']);
    }
    
    if (!$emailSent) {
        error_log("Warning: OTP resend email failed for user $check_id");
    }

    sendJSON([
        'success' => true,
        'message' => 'Verification code resent successfully',
    ]);
} else {
    $stmt->close();
    sendJSON([
        'success' => false,
        'message' => 'Failed to resend OTP: ' . $stmt->error
    ]);
}

// Note: Connection is kept alive for connection pooling
?>
