<?php
header('Content-Type: application/json');

// Database connection
$servername = "localhost";
$username = "root";
$password = "celi";
$dbname = "relyonus";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Connection failed: ' . $conn->connect_error]));
}

$conn->set_charset("utf8mb4");

// ============================================
// STEP 1: Drop all existing tables (in safe order)
// ============================================
$tablesToDrop = [
    'property_reviews',
    'property_cancellation_policy',
    'availability_ranges',
    'property_pricing',
    'property_amenities',
    'amenities',
    'property_images',
    'property_sections',
    'property_details',
    'property_highlights',
    'nearby_landmarks',
    'properties',
    'cancellation_policies',
    'admin_users',
    'hosts'
];

// Disable foreign key checks temporarily
$conn->query("SET FOREIGN_KEY_CHECKS = 0");

foreach ($tablesToDrop as $table) {
    $dropQuery = "DROP TABLE IF EXISTS `" . $conn->real_escape_string($table) . "`";
    if (!$conn->query($dropQuery)) {
        error_log("Warning: Could not drop table $table: " . $conn->error);
    }
}

// Re-enable foreign key checks
$conn->query("SET FOREIGN_KEY_CHECKS = 1");

// ============================================
// STEP 2: Apply the schema
// ============================================
$schemaFile = __DIR__ . '/../database_schema_fixed.sql';
if (!file_exists($schemaFile)) {
    die(json_encode(['success' => false, 'message' => 'Schema file not found at ' . $schemaFile]));
}

$sql = file_get_contents($schemaFile);

// Split into individual statements safely
$statements = array_filter(array_map('trim', explode(';', $sql)));

$errors = [];
$successCount = 0;
$droppedTables = count($tablesToDrop);

foreach ($statements as $statement) {
    if (empty($statement)) continue;

    if ($conn->multi_query($statement . ";")) {
        $successCount++;
        // Flush multi_query results
        do {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->more_results() && $conn->next_result());
    } else {
        $errors[] = "Error: " . $conn->error . " - Statement: " . substr($statement, 0, 150) . "...";
    }
}

$conn->close();

// ============================================
// STEP 3: Return JSON result
// ============================================
if (empty($errors)) {
    echo json_encode([
        'success' => true,
        'message' => 'Database reset and schema applied successfully',
        'tables_dropped' => $droppedTables,
        'statements_executed' => $successCount,
        'data' => [
            'admin_email' => 'admin@relyonus.com',
            'admin_password' => 'admin123',
            'note' => 'Change the admin password after first login'
        ]
    ], JSON_PRETTY_PRINT);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Some errors occurred while applying schema',
        'errors' => $errors,
        'successCount' => $successCount,
        'tables_dropped' => $droppedTables
    ], JSON_PRETTY_PRINT);
}
?>
