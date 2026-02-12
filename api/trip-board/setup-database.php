<?php
// /api/trip-board/setup-database.php
// Initialize Trip Board database tables
// Access via: POST /api/trip-board/setup-database.php

require_once '../config.php';
header('Content-Type: application/json');

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Check if already setup
$check = $conn->query("SHOW TABLES LIKE 'trips'");
if ($check && $check->num_rows > 0) {
    echo json_encode([
        'success' => true,
        'message' => 'Trip Board tables already exist',
        'status' => 'already_initialized'
    ]);
    exit;
}

try {
    // Read the schema file
    $schemaFile = __DIR__ . '/../../database/trip_board_schema.sql';
    
    if (!file_exists($schemaFile)) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Schema file not found at: ' . $schemaFile
        ]);
        exit;
    }
    
    $schema = file_get_contents($schemaFile);
    
    // Split by semicolon and execute each statement
    $statements = array_filter(
        array_map('trim', explode(';', $schema)),
        function($stmt) {
            return !empty($stmt) && !preg_match('/^--/', $stmt);
        }
    );
    
    $executed = 0;
    $errors = [];
    
    foreach ($statements as $statement) {
        // Skip comments
        if (preg_match('/^--/', $statement)) continue;
        if (empty(trim($statement))) continue;
        
        if (!$conn->query($statement)) {
            $errors[] = [
                'statement' => substr($statement, 0, 100) . '...',
                'error' => $conn->error
            ];
        } else {
            $executed++;
        }
    }
    
    if (!empty($errors)) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Some queries failed',
            'executed' => $executed,
            'errors' => $errors
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'message' => 'Trip Board database initialized successfully',
            'executed' => $executed,
            'status' => 'initialized'
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
