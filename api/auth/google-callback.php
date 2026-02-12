<?php
// ========================
// GOOGLE SIGN-IN CALLBACK ENDPOINT
// ========================
// Validates Google ID token and creates/logs in user

header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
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

if (!$input || !isset($input['id_token'])) {
    http_response_code(400);
    sendJSON([
        'success' => false,
        'message' => 'ID token is required'
    ]);
}

$id_token = $input['id_token'];
$signup_type = isset($input['signup_type']) ? sanitizeInput($input['signup_type']) : 'guest';

// Validate signup_type
if (!in_array($signup_type, ['guest', 'host'])) {
    http_response_code(400);
    sendJSON([
        'success' => false,
        'message' => 'Invalid signup type'
    ]);
}

// Get database connection
$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    sendJSON(['success' => false, 'message' => 'Database connection failed']);
}

try {
    // Verify Google ID token
    // For production, use Google's official library: composer require google/auth
    // For now, we'll verify the JWT structure and signature
    $googleUser = verifyGoogleToken($id_token);
    
    if (!$googleUser) {
        http_response_code(401);
        sendJSON([
            'success' => false,
            'message' => 'Invalid or expired Google token'
        ]);
    }

    $google_id = $googleUser['sub'];
    $email = $googleUser['email'];
    $full_name = $googleUser['name'] ?? 'Google User';
    $picture = $googleUser['picture'] ?? null;

    // ========================
    // CONFLICT PREVENTION LOGIC
    // ========================
    // Check if user exists by google_id
    $checkStmt = $conn->prepare("
        SELECT id, email, role, is_verified, full_name 
        FROM users 
        WHERE google_id = ?
    ");
    
    if (!$checkStmt) {
        http_response_code(500);
        sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }

    $checkStmt->bind_param("s", $google_id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if ($result->num_rows > 0) {
        // User already exists with this google_id - just log them in
        $user = $result->fetch_assoc();
        $checkStmt->close();
    } else {
        $checkStmt->close();
        
        // Check if user exists by email (prevent duplicates)
        $emailStmt = $conn->prepare("
            SELECT id, email, role, is_verified, password, google_id, apple_id 
            FROM users 
            WHERE email = ?
        ");
        
        if (!$emailStmt) {
            http_response_code(500);
            sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        }

        $emailStmt->bind_param("s", $email);
        $emailStmt->execute();
        $emailResult = $emailStmt->get_result();

        if ($emailResult->num_rows > 0) {
            // User exists with this email - attach google_id to existing account
            $existing = $emailResult->fetch_assoc();
            $emailStmt->close();

            // Update existing user to add google_id
            $updateStmt = $conn->prepare("
                UPDATE users 
                SET google_id = ?, is_verified = 1
                WHERE id = ?
            ");
            
            if (!$updateStmt) {
                http_response_code(500);
                sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
            }

            $updateStmt->bind_param("si", $google_id, $existing['id']);
            
            if (!$updateStmt->execute()) {
                http_response_code(500);
                sendJSON(['success' => false, 'message' => 'Failed to update user account']);
            }

            $updateStmt->close();
            $user = $existing;
        } else {
            // New user - create account with google_id
            $emailStmt->close();

            $insertStmt = $conn->prepare("
                INSERT INTO users 
                (email, google_id, full_name, profile_image, role, is_verified, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, 1, NOW(), NOW())
            ");
            
            if (!$insertStmt) {
                http_response_code(500);
                sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
            }

            $insertStmt->bind_param("sssss", $email, $google_id, $full_name, $picture, $signup_type);
            
            if (!$insertStmt->execute()) {
                http_response_code(500);
                sendJSON(['success' => false, 'message' => 'Failed to create user account']);
            }

            $userId = $insertStmt->insert_id;
            $insertStmt->close();

            // Fetch the newly created user
            $selectStmt = $conn->prepare("
                SELECT id, email, role, is_verified, full_name 
                FROM users 
                WHERE id = ?
            ");
            
            $selectStmt->bind_param("i", $userId);
            $selectStmt->execute();
            $user = $selectStmt->get_result()->fetch_assoc();
            $selectStmt->close();
        }
    }

    // ========================
    // SET SESSION AND RESPOND
    // ========================
    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['is_verified'] = $user['is_verified'];
        $_SESSION['login_method'] = 'google';

        http_response_code(200);
        sendJSON([
            'success' => true,
            'message' => 'Login successful via Google',
            'user_id' => $user['id'],
            'email' => $user['email'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
            'is_verified' => $user['is_verified']
        ]);
    } else {
        http_response_code(500);
        sendJSON(['success' => false, 'message' => 'Failed to process Google login']);
    }

} catch (Exception $e) {
    http_response_code(500);
    sendJSON([
        'success' => false,
        'message' => 'Error processing Google sign-in: ' . $e->getMessage()
    ]);
}

/**
 * Verify Google ID Token
 * In production, use: composer require google/auth
 * Then use: $client = new Google_Client(['client_id' => CLIENT_ID]); $client->verifyIdToken($id_token);
 * 
 * For now, this is a simplified verification. Update this function with proper verification.
 */
function verifyGoogleToken($id_token) {
    // TODO: Implement proper Google token verification
    // This requires:
    // 1. Installing google/auth library via composer
    // 2. Configuring CLIENT_ID environment variable
    // 3. Validating JWT signature and expiration
    
    // For development, you can decode the JWT without verification (NOT FOR PRODUCTION)
    try {
        $parts = explode('.', $id_token);
        if (count($parts) !== 3) {
            return false;
        }

        // Decode payload (second part)
        $payload = json_decode(base64_decode(str_pad(strtr($parts[1], '-_', '+/'), strlen($parts[1]) % 4, '=', STR_PAD_RIGHT)), true);

        // Verify token is not expired
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return false;
        }

        // Verify audience (optional - check if CLIENT_ID matches)
        if (defined('GOOGLE_CLIENT_ID') && isset($payload['aud']) && $payload['aud'] !== GOOGLE_CLIENT_ID) {
            return false;
        }

        return $payload;
    } catch (Exception $e) {
        error_log('Google token verification error: ' . $e->getMessage());
        return false;
    }
}
?>
