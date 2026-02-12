<?php
// ========================
// DATABASE SETUP TEST - JSON API
// ========================

header('Content-Type: application/json; charset=utf-8');

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'celi');
define('DB_NAME', 'relyonus');

// Test 1: Connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

if ($conn->connect_error) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed',
        'error' => $conn->connect_error,
        'steps' => [
            'Make sure XAMPP MySQL is running',
            'Check database credentials in api/config.php',
            'Verify username and password are correct'
        ]
    ]);
    exit;
}

// Test 2: Database exists
if (!$conn->select_db(DB_NAME)) {
    echo json_encode([
        'success' => false,
        'message' => 'Database not found',
        'database' => DB_NAME,
        'steps' => [
            'Open http://localhost/phpmyadmin/',
            'Click "New" to create a new database',
            'Name it: relyonus',
            'Character Set: utf8mb4',
            'Click "Create"'
        ]
    ]);
    exit;
}

// Test 3: Check tables
$conn->set_charset("utf8mb4");

$requiredTables = [
    'users',
    'properties',
    'property_details',
    'property_images',
    'property_pricing',
    'property_reviews',
    'amenities',
    'property_amenities',
    'property_highlights',
    'nearby_landmarks'
];

$missingTables = [];
foreach ($requiredTables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows === 0) {
        $missingTables[] = $table;
    }
}

if (!empty($missingTables)) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing database tables',
        'missing_tables' => $missingTables,
        'steps' => [
            'Run the automatic setup from setup.html',
            'Or manually import database_schema_fixed.sql via phpMyAdmin'
        ]
    ]);
    exit;
}

// Test 4: Check admin account
$adminResult = $conn->query("SELECT COUNT(*) as count FROM users WHERE role='admin'");
$adminRow = $adminResult->fetch_assoc();
$adminExists = $adminRow['count'] > 0;

// Test 5: Check amenities
$amenitiesResult = $conn->query("SELECT COUNT(*) as count FROM amenities");
$amenitiesRow = $amenitiesResult->fetch_assoc();
$amenitiesCount = $amenitiesRow['count'];

// Get MySQL version
$versionResult = $conn->query("SELECT VERSION() as version");
$versionRow = $versionResult->fetch_assoc();
$mysqlVersion = $versionRow['version'];

$conn->close();

// All tests passed
echo json_encode([
    'success' => true,
    'message' => 'All systems operational',
    'database' => DB_NAME,
    'mysql_version' => $mysqlVersion,
    'checks' => [
        'connection' => true,
        'database_exists' => true,
        'tables_exist' => true,
        'admin_account' => $adminExists,
        'amenities_loaded' => $amenitiesCount > 0
    ],
    'data' => [
        'amenities_count' => $amenitiesCount,
        'admin_exists' => $adminExists
    ]
]);
?>
