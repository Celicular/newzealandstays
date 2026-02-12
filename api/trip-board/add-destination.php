<?php
// POST /api/trip-board/add-destination.php?trip_id={trip_id}
// Add a destination to a trip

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
$city = $data['city'] ?? null;
$country = $data['country'] ?? '';

if (!$city) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'City required']);
    exit;
}

try {
    // Verify trip ownership/access
    $tripStmt = $conn->prepare("SELECT user_id FROM trips WHERE id = ?");
    $tripStmt->bind_param("i", $trip_id);
    $tripStmt->execute();
    $tripResult = $tripStmt->get_result();
    
    if ($tripResult->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Trip not found']);
        exit;
    }
    
    // Get max destination order
    $orderStmt = $conn->prepare("SELECT MAX(destination_order) as max_order FROM trip_destinations WHERE trip_id = ?");
    $orderStmt->bind_param("i", $trip_id);
    $orderStmt->execute();
    $orderResult = $orderStmt->get_result();
    $orderRow = $orderResult->fetch_assoc();
    $destination_order = ($orderRow['max_order'] ?? 0) + 1;
    
    // Create destination
    $stmt = $conn->prepare("
        INSERT INTO trip_destinations (trip_id, city, country, destination_order)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("issi", $trip_id, $city, $country, $destination_order);
    $stmt->execute();
    $dest_id = $conn->insert_id;
    
    // Update JSON cache
    $tripData = TripBoardJsonManager::buildTripDataFromDB($conn, $trip_id);
    if ($tripData) {
        TripBoardJsonManager::saveTripJson($trip_id, $tripData);
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'id' => $dest_id,
            'trip_id' => $trip_id,
            'city' => $city,
            'country' => $country,
            'destination_order' => $destination_order
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
