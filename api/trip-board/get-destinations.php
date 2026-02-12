<?php
// GET /api/trip-board/get-destinations.php?trip_id={trip_id}
// Get all destinations for a trip

require_once '../config.php';
header('Content-Type: application/json');

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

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

try {
    // Verify trip access
    $tripStmt = $conn->prepare("SELECT id FROM trips WHERE id = ?");
    $tripStmt->bind_param("i", $trip_id);
    $tripStmt->execute();
    if ($tripStmt->get_result()->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Trip not found']);
        exit;
    }
    $tripStmt->close();
    
    // Get destinations
    $stmt = $conn->prepare("
        SELECT id, trip_id, city, country, destination_order, created_at
        FROM trip_destinations
        WHERE trip_id = ?
        ORDER BY destination_order ASC
    ");
    $stmt->bind_param("i", $trip_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $destinations = [];
    while ($row = $result->fetch_assoc()) {
        $destinations[] = $row;
    }
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'data' => $destinations
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
