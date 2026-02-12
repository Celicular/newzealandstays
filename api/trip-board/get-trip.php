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
$trip_id = $_GET['trip_id'] ?? null;

if (!$trip_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Trip ID required']);
    exit;
}

// Try to load from JSON first
$tripData = TripBoardJsonManager::loadTripJson($trip_id);
if ($tripData) {
    // Verify user has access
    if ($tripData['trip']['user_id'] == $user_id) {
        echo json_encode(['success' => true, 'data' => $tripData, 'source' => 'json']);
        exit;
    }
    // Check if user is member
    if (isset($tripData['members']) && is_array($tripData['members'])) {
        foreach ($tripData['members'] as $member) {
            if ($member['user_id'] == $user_id) {
                echo json_encode(['success' => true, 'data' => $tripData, 'source' => 'json']);
                exit;
            }
        }
    }
}

// If JSON not found or expired, try database
$conn = getDBConnection();
if (!$conn) {
    if ($tripData) {
        // Return cached JSON even if DB unavailable
        echo json_encode(['success' => true, 'data' => $tripData, 'source' => 'json_cached']);
        exit;
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$stmt = $conn->prepare("
    SELECT t.* FROM trips t
    LEFT JOIN trip_members tm ON t.id = tm.trip_id
    WHERE t.id = ? AND (t.user_id = ? OR tm.user_id = ?)
");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}

$stmt->bind_param("iii", $trip_id, $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$trip = $result->fetch_assoc();
$stmt->close();

if (!$trip) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Trip not found']);
    exit;
}

// Build complete trip data from database
$tripData = TripBoardJsonManager::buildTripDataFromDB($conn, $trip_id);
if ($tripData) {
    TripBoardJsonManager::saveTripJson($trip_id, $tripData);
}

echo json_encode(['success' => true, 'data' => $tripData, 'source' => 'database']);
?>
