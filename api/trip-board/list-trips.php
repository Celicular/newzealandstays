<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/TripBoardJsonManager.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Try to load from JSON first
$trips = TripBoardJsonManager::loadUserTripsJson($user_id);
if (!empty($trips)) {
    http_response_code(200);
    echo json_encode(['success' => true, 'data' => $trips, 'source' => 'json']);
    exit;
}

// If JSON not found or empty, try database
$conn = getDBConnection();
if (!$conn) {
    if (!empty($trips)) {
        // Return cached JSON even if DB unavailable
        http_response_code(200);
        echo json_encode(['success' => true, 'data' => $trips, 'source' => 'json_cached']);
        exit;
    }
    http_response_code(200);
    echo json_encode(['success' => true, 'data' => [], 'message' => 'Database connection failed']);
    exit;
}

// Query to get trips the user created OR is a member of
$stmt = $conn->prepare("
    SELECT DISTINCT t.id, t.user_id, t.title, t.description, t.start_date, t.end_date, t.status, t.created_at, t.updated_at
    FROM trips t
    LEFT JOIN trip_members tm ON t.id = tm.trip_id
    WHERE (t.user_id = ? OR tm.user_id = ?)
    AND t.deleted_at IS NULL
    ORDER BY t.updated_at DESC
");

if (!$stmt) {
    // Table might not exist yet, return empty array
    http_response_code(200);
    echo json_encode(['success' => true, 'data' => [], 'message' => 'Database table not initialized']);
    exit;
}

$stmt->bind_param("ii", $user_id, $user_id);
if (!$stmt->execute()) {
    http_response_code(200);
    echo json_encode(['success' => true, 'data' => [], 'message' => 'Database not ready']);
    exit;
}

$result = $stmt->get_result();
$trips = [];

while ($row = $result->fetch_assoc()) {
    $trips[] = $row;
}

$stmt->close();

// Cache each trip to JSON
foreach ($trips as $trip) {
    $tripData = TripBoardJsonManager::buildTripDataFromDB($conn, $trip['id']);
    if ($tripData) {
        TripBoardJsonManager::saveTripJson($trip['id'], $tripData);
    }
}

http_response_code(200);
echo json_encode(['success' => true, 'data' => $trips, 'source' => 'database']);
?>
