<?php
// POST /api/trip-board/create-day.php?trip_id={trip_id}
// Create a new day in a trip

require_once '../config.php';
require_once '../helpers/TripBoardJsonManager.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$trip_id = $_GET['trip_id'] ?? null;
if (!$trip_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Trip ID required']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$trip_date = $data['trip_date'] ?? null;
$day_number = $data['day_number'] ?? null;
$title = $data['title'] ?? "Day $day_number";
$description = $data['description'] ?? '';

if (!$trip_date || !$day_number) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Date and day number required']);
    exit;
}

try {
    // Verify trip ownership
    $tripStmt = $conn->prepare("SELECT user_id FROM trips WHERE id = ?");
    $tripStmt->bind_param("i", $trip_id);
    $tripStmt->execute();
    $tripResult = $tripStmt->get_result();
    
    if ($tripResult->num_rows === 0 || $tripResult->fetch_assoc()['user_id'] !== $_SESSION['user_id']) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Not trip owner']);
        exit;
    }
    
    // Create day with day_order matching day_number
    $stmt = $conn->prepare("
        INSERT INTO trip_days (trip_id, day_number, trip_date, title, description, day_order)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("iisssi", $trip_id, $day_number, $trip_date, $title, $description, $day_number);
    $stmt->execute();
    $day_id = $conn->insert_id;
    
    // Update JSON cache
    $tripData = TripBoardJsonManager::buildTripDataFromDB($conn, $trip_id);
    if ($tripData) {
        TripBoardJsonManager::saveTripJson($trip_id, $tripData);
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'id' => $day_id,
            'trip_id' => $trip_id,
            'day_number' => $day_number,
            'trip_date' => $trip_date,
            'title' => $title,
            'description' => $description,
            'events' => []
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
