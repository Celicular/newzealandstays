<?php
header('Content-Type: application/json');

require_once 'config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$debug = [
    'timestamp' => date('Y-m-d H:i:s'),
    'admin_users_table' => false,
    'users_table' => false,
    'admin_user_exists' => false,
    'admin_user_data' => null,
    'password_hash' => null,
    'password_test' => null,
    'errors' => []
];

// Check if admin_users table exists
try {
    $result = $conn->query("SELECT COUNT(*) as count FROM admin_users LIMIT 1");
    if ($result) {
        $debug['admin_users_table'] = true;
        
        // Get admin user
        $stmt = $conn->prepare("SELECT id, username, email, password_hash, full_name FROM admin_users WHERE username = ? OR email = ?");
        if ($stmt) {
            $username = 'admin';
            $email = 'admin@bhr.com';
            $stmt->bind_param('ss', $username, $email);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    $debug['admin_user_exists'] = true;
                    $row = $result->fetch_assoc();
                    $debug['admin_user_data'] = [
                        'id' => $row['id'],
                        'username' => $row['username'],
                        'email' => $row['email'],
                        'full_name' => $row['full_name']
                    ];
                    $debug['password_hash'] = $row['password_hash'];
                    
                    // Test password verification
                    $test_password = 'AdminPass123';
                    $debug['password_test'] = [
                        'password_to_test' => $test_password,
                        'verification_result' => password_verify($test_password, $row['password_hash']) ? 'PASS' : 'FAIL'
                    ];
                } else {
                    $debug['errors'][] = 'No admin user found with username "admin" or email "admin@bhr.com"';
                }
            } else {
                $debug['errors'][] = 'Failed to execute query: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $debug['errors'][] = 'Failed to prepare statement: ' . $conn->error;
        }
    } else {
        $debug['errors'][] = 'admin_users table does not exist';
    }
} catch (Exception $e) {
    $debug['errors'][] = 'Exception checking admin_users table: ' . $e->getMessage();
}

// Check if users table exists
try {
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role='admin' LIMIT 1");
    if ($result) {
        $debug['users_table'] = true;
    }
} catch (Exception $e) {
    // Table doesn't exist, that's ok
}

// Test the actual login endpoint
$debug['login_test'] = [
    'method' => 'POST to /api/auth/admin-login.php',
    'payload' => [
        'username' => 'admin',
        'password' => 'AdminPass123'
    ],
    'expected_response' => 'JSON with success: true if credentials match'
];

sendJSON($debug);
?>
