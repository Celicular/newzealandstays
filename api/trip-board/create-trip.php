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

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'POST required']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $_SESSION['user_id'];
$title = $data['title'] ?? '';
$description = $data['description'] ?? '';
$start_date = $data['start_date'] ?? null;
$end_date = $data['end_date'] ?? null;

if (empty($title)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Title required']);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO trips (user_id, title, description, start_date, end_date, status, created_at, updated_at)
    VALUES (?, ?, ?, ?, ?, 'planned', NOW(), NOW())
");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}

$stmt->bind_param("issss", $user_id, $title, $description, $start_date, $end_date);
$stmt->execute();
$trip_id = $conn->insert_id;
$stmt->close();

// Build complete trip data and save to JSON
$tripData = TripBoardJsonManager::buildTripDataFromDB($conn, $trip_id);
if ($tripData) {
    TripBoardJsonManager::saveTripJson($trip_id, $tripData);
}

echo json_encode(['success' => true, 'data' => ['id' => $trip_id, 'title' => $title]]);
?>
