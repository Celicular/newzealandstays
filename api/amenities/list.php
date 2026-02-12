<?php
header('Content-Type: application/json');
require_once '../config.php';

// Get database connection (lazy - only when needed)
$conn = getDBConnection();
if (!$conn) {
    sendJSON(['success' => false, 'message' => 'Database connection failed']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

// Get all amenities
$stmt = $conn->prepare("SELECT id, name, icon, created_at FROM amenities ORDER BY name ASC");

if (!$stmt) {
    sendJSON(['success' => false, 'message' => 'Database error']);
}

$stmt->execute();
$result = $stmt->get_result();

$amenities = [];
while ($row = $result->fetch_assoc()) {
    $amenities[] = $row;
}
$stmt->close();

sendJSON([
    'success' => true,
    'data' => ['amenities' => $amenities]
]);
?>
