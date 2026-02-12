<?php
// POST /api/trip-board/create-event.php?trip_id={trip_id}&day_id={day_id}
// Create a new event/activity for a trip day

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
$day_id = $_GET['day_id'] ?? null;

if (!$trip_id || !$day_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Trip ID and Day ID required']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$title = $data['title'] ?? null;
$description = $data['description'] ?? '';
$start_time = $data['start_time'] ?? null;
$end_time = $data['end_time'] ?? null;
$location = $data['location'] ?? '';

if (!$title) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Event title required']);
    exit;
}

try {
    // Verify trip access
    $tripStmt = $conn->prepare("SELECT user_id FROM trips WHERE id = ?");
    $tripStmt->bind_param("i", $trip_id);
    $tripStmt->execute();
    $tripResult = $tripStmt->get_result();
    
    if ($tripResult->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Trip not found']);
        exit;
    }
    
    // Verify day belongs to trip
    $dayStmt = $conn->prepare("SELECT id FROM trip_days WHERE id = ? AND trip_id = ?");
    $dayStmt->bind_param("ii", $day_id, $trip_id);
    $dayStmt->execute();
    
    if ($dayStmt->get_result()->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Day not found']);
        exit;
    }
    
    // Create event
    $stmt = $conn->prepare("
        INSERT INTO trip_events 
        (trip_day_id, trip_id, title, description, start_time, end_time, location, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("iisssssi", $day_id, $trip_id, $title, $description, $start_time, $end_time, $location, $_SESSION['user_id']);
    $stmt->execute();
    $event_id = $conn->insert_id;
    
    // Update JSON cache
    $tripData = TripBoardJsonManager::buildTripDataFromDB($conn, $trip_id);
    if ($tripData) {
        TripBoardJsonManager::saveTripJson($trip_id, $tripData);
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'id' => $event_id,
            'trip_day_id' => $day_id,
            'trip_id' => $trip_id,
            'title' => $title,
            'description' => $description,
            'start_time' => $start_time,
            'end_time' => $end_time,
            'location' => $location,
            'created_by' => $_SESSION['user_id'],
            'created_at' => date('Y-m-d H:i:s')
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
