<?php
// ========================
// OAUTH SETUP MIGRATION
// ========================
// This script adds OAuth columns to the users table
// Run once before deploying OAuth authentication

header('Content-Type: application/json; charset=utf-8');

require_once '../config.php';

$conn = getDBConnection();

if (!$conn) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed',
        'error' => mysqli_connect_error()
    ]);
    exit;
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Only GET or POST allowed'
    ]);
    exit;
}

try {
    // Check if columns already exist
    $checkColumns = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                    WHERE TABLE_NAME='users' AND COLUMN_NAME IN ('google_id', 'apple_id')";
    
    $result = $conn->query($checkColumns);
    
    if (!$result) {
        throw new Exception("Failed to check columns: " . $conn->error);
    }
    
    $existingColumns = [];
    while ($row = $result->fetch_assoc()) {
        $existingColumns[] = $row['COLUMN_NAME'];
    }
    
    $migrationsApplied = [];
    $migrationsSkipped = [];
    
    // 1. Add google_id column if not exists
    if (!in_array('google_id', $existingColumns)) {
        $addGoogle = "ALTER TABLE users ADD COLUMN google_id VARCHAR(255) NULL UNIQUE";
        if (!$conn->query($addGoogle)) {
            throw new Exception("Failed to add google_id: " . $conn->error);
        }
        $migrationsApplied[] = "google_id column added";
    } else {
        $migrationsSkipped[] = "google_id column already exists";
    }
    
    // 2. Add apple_id column if not exists
    if (!in_array('apple_id', $existingColumns)) {
        $addApple = "ALTER TABLE users ADD COLUMN apple_id VARCHAR(255) NULL UNIQUE";
        if (!$conn->query($addApple)) {
            throw new Exception("Failed to add apple_id: " . $conn->error);
        }
        $migrationsApplied[] = "apple_id column added";
    } else {
        $migrationsSkipped[] = "apple_id column already exists";
    }
    
    // 3. Make password nullable (for OAuth users)
    $modifyPassword = "ALTER TABLE users MODIFY COLUMN password VARCHAR(255) NULL";
    if (!$conn->query($modifyPassword)) {
        // This might fail if column is already nullable, which is ok
        $migrationsSkipped[] = "password column nullable (already set or no change needed)";
    } else {
        $migrationsApplied[] = "password column made nullable";
    }
    
    // Return success
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'OAuth migration completed successfully',
        'migrations_applied' => $migrationsApplied,
        'migrations_skipped' => $migrationsSkipped,
        'total' => count($migrationsApplied) + count($migrationsSkipped)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Migration failed',
        'error' => $e->getMessage(),
        'steps' => [
            'Ensure MySQL is running',
            'Check database credentials in config.php',
            'Try running manually via phpMyAdmin if this fails'
        ]
    ]);
} finally {
    $conn->close();
}
?>
