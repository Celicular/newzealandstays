<?php
// POST /api/trip-board/update-trip.php?trip_id={trip_id}
// Update trip status or other details

require_once '../config.php';
require_once '../helpers/TripBoardJsonManager.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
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

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

try {
    // Verify trip ownership
    $tripStmt = $conn->prepare("SELECT user_id FROM trips WHERE id = ?");
    $tripStmt->bind_param("i", $trip_id);
    $tripStmt->execute();
    $tripResult = $tripStmt->get_result();
    
    if ($tripResult->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Trip not found']);
        exit;
    }
    
    $trip = $tripResult->fetch_assoc();
    if ($trip['user_id'] !== $_SESSION['user_id']) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Not trip owner']);
        exit;
    }
    
    // Build update statement
    $updates = [];
    $params = [];
    $types = '';
    
    if (isset($data['status'])) {
        $updates[] = 'status = ?';
        $params[] = $data['status'];
        $types .= 's';
    }
    
    if (isset($data['title'])) {
        $updates[] = 'title = ?';
        $params[] = $data['title'];
        $types .= 's';
    }
    
    if (isset($data['description'])) {
        $updates[] = 'description = ?';
        $params[] = $data['description'];
        $types .= 's';
    }
    
    if (isset($data['start_date'])) {
        $updates[] = 'start_date = ?';
        $params[] = $data['start_date'];
        $types .= 's';
    }
    
    if (isset($data['end_date'])) {
        $updates[] = 'end_date = ?';
        $params[] = $data['end_date'];
        $types .= 's';
    }
    
    if (empty($updates)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No valid fields to update']);
        exit;
    }
    
    $params[] = $trip_id;
    $types .= 'i';
    
    $sql = "UPDATE trips SET " . implode(", ", $updates) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    
    // Update JSON with complete trip data
    $tripData = TripBoardJsonManager::buildTripDataFromDB($conn, $trip_id);
    if ($tripData) {
        TripBoardJsonManager::saveTripJson($trip_id, $tripData);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Trip updated',
        'data' => $data
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
