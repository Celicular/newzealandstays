<?php
require_once 'api/config.php';
$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Read the schema file
$schema = file_get_contents('database/trip_board_schema.sql');

// Split by semicolon to get individual queries
$queries = array_filter(array_map('trim', explode(';', $schema)), function($q) {
    return !empty($q) && !preg_match('/^--/', trim($q));
});

$successful = 0;
$failed = 0;
$errors = [];

foreach ($queries as $query) {
    if (!$conn->query($query)) {
        $failed++;
        $errors[] = $conn->error;
    } else {
        $successful++;
    }
}

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'message' => "Trip Board tables setup complete",
    'successful' => $successful,
    'failed' => $failed,
    'errors' => $errors
]);
?>
