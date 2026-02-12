<?php
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../config.php';

    // Check if user is logged in via session or localStorage
    $logged_in = false;
    $user_id = null;
    $email = null;
    $full_name = null;

    // Check if JWT token exists in headers
    $headers = getallheaders();
    $auth_header = isset($headers['Authorization']) ? $headers['Authorization'] : '';

    if (!empty($auth_header)) {
        // Extract token from "Bearer <token>"
        if (preg_match('/Bearer\s+(.+)/i', $auth_header, $matches)) {
            $token = $matches[1];
            // Token verification would happen here if using JWT
            // For now, we'll rely on session data passed from localStorage
        }
    }

    // Check PHP session
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (isset($_SESSION['user_id']) && isset($_SESSION['email'])) {
        $logged_in = true;
        $user_id = $_SESSION['user_id'];
        $email = $_SESSION['email'];
        $full_name = $_SESSION['full_name'] ?? null;
    }

    $user_role = $_SESSION['user_role'] ?? null;

    // Return response
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'logged_in' => $logged_in,
        'user_id' => $user_id,
        'email' => $email,
        'full_name' => $full_name,
        'user_type' => $user_role
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error checking session: ' . $e->getMessage()
    ]);
}
?>
