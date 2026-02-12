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
$trip_id = $_GET['trip_id'] ?? $_POST['trip_id'] ?? null;

if (!$trip_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Trip ID required']);
    exit;
}

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Verify ownership
$stmt = $conn->prepare("SELECT user_id FROM trips WHERE id = ?");
$stmt->bind_param("i", $trip_id);
$stmt->execute();
$result = $stmt->get_result();
$trip = $result->fetch_assoc();
$stmt->close();

if (!$trip || $trip['user_id'] != $user_id) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$stmt = $conn->prepare("UPDATE trips SET deleted_at = NOW() WHERE id = ?");
$stmt->bind_param("i", $trip_id);
$stmt->execute();
$stmt->close();

// Delete JSON file
TripBoardJsonManager::deleteTripJson($trip_id);

echo json_encode(['success' => true, 'message' => 'Trip deleted']);
?>
