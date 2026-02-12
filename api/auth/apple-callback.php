<?php
// ========================
// APPLE SIGN-IN CALLBACK ENDPOINT
// ========================
// Validates Apple ID token and creates/logs in user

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

// Optional: user details sent by Apple on first sign-in
$user_details = isset($input['user']) ? json_decode($input['user'], true) : null;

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
    // Verify Apple ID token
    $appleUser = verifyAppleToken($id_token);
    
    if (!$appleUser) {
        http_response_code(401);
        sendJSON([
            'success' => false,
            'message' => 'Invalid or expired Apple token'
        ]);
    }

    $apple_id = $appleUser['sub'];
    $email = $appleUser['email'] ?? null;
    $full_name = 'Apple User';

    // If user details provided (first sign-in), use them
    if ($user_details && isset($user_details['name'])) {
        $name = $user_details['name'];
        if (isset($name['firstName']) || isset($name['lastName'])) {
            $full_name = trim(($name['firstName'] ?? '') . ' ' . ($name['lastName'] ?? ''));
        }
    }

    // Apple may hide email on subsequent sign-ins - handle gracefully
    if (!$email) {
        // Email not provided - try to find existing user by apple_id
        $checkStmt = $conn->prepare("
            SELECT id, email, role, is_verified, full_name 
            FROM users 
            WHERE apple_id = ?
        ");
        
        if (!$checkStmt) {
            http_response_code(500);
            sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        }

        $checkStmt->bind_param("s", $apple_id);
        $checkStmt->execute();
        $result = $checkStmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $checkStmt->close();
        } else {
            $checkStmt->close();
            http_response_code(400);
            sendJSON([
                'success' => false,
                'message' => 'Email not provided and no existing Apple account found'
            ]);
        }
    } else {
        // ========================
        // CONFLICT PREVENTION LOGIC
        // ========================
        // Check if user exists by apple_id
        $checkStmt = $conn->prepare("
            SELECT id, email, role, is_verified, full_name 
            FROM users 
            WHERE apple_id = ?
        ");
        
        if (!$checkStmt) {
            http_response_code(500);
            sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        }

        $checkStmt->bind_param("s", $apple_id);
        $checkStmt->execute();
        $result = $checkStmt->get_result();

        if ($result->num_rows > 0) {
            // User already exists with this apple_id - just log them in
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
                // User exists with this email - attach apple_id to existing account
                $existing = $emailResult->fetch_assoc();
                $emailStmt->close();

                // Update existing user to add apple_id
                $updateStmt = $conn->prepare("
                    UPDATE users 
                    SET apple_id = ?, is_verified = 1
                    WHERE id = ?
                ");
                
                if (!$updateStmt) {
                    http_response_code(500);
                    sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
                }

                $updateStmt->bind_param("si", $apple_id, $existing['id']);
                
                if (!$updateStmt->execute()) {
                    http_response_code(500);
                    sendJSON(['success' => false, 'message' => 'Failed to update user account']);
                }

                $updateStmt->close();
                $user = $existing;
            } else {
                // New user - create account with apple_id
                $emailStmt->close();

                $insertStmt = $conn->prepare("
                    INSERT INTO users 
                    (email, apple_id, full_name, role, is_verified, created_at, updated_at)
                    VALUES (?, ?, ?, ?, 1, NOW(), NOW())
                ");
                
                if (!$insertStmt) {
                    http_response_code(500);
                    sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
                }

                $insertStmt->bind_param("ssss", $email, $apple_id, $full_name, $signup_type);
                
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
        $_SESSION['login_method'] = 'apple';

        http_response_code(200);
        sendJSON([
            'success' => true,
            'message' => 'Login successful via Apple',
            'user_id' => $user['id'],
            'email' => $user['email'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
            'is_verified' => $user['is_verified']
        ]);
    } else {
        http_response_code(500);
        sendJSON(['success' => false, 'message' => 'Failed to process Apple login']);
    }

} catch (Exception $e) {
    http_response_code(500);
    sendJSON([
        'success' => false,
        'message' => 'Error processing Apple sign-in: ' . $e->getMessage()
    ]);
}

/**
 * Verify Apple ID Token
 * Apple tokens are JWTs that need to be validated against Apple's public keys.
 * 
 * In production:
 * 1. Fetch Apple's public keys from https://appleid.cdn-apple.com/auth/keys
 * 2. Validate JWT signature using HS256
 * 3. Verify aud (audience) and iss (issuer)
 * 4. Check expiration time (exp)
 * 
 * For development, basic JWT decoding is shown here.
 */
function verifyAppleToken($id_token) {
    // TODO: Implement proper Apple token verification
    // This requires JWT validation against Apple's public keys
    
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

        // Verify issuer (Apple)
        if (isset($payload['iss']) && $payload['iss'] !== 'https://appleid.apple.com') {
            return false;
        }

        return $payload;
    } catch (Exception $e) {
        error_log('Apple token verification error: ' . $e->getMessage());
        return false;
    }
}
?>
