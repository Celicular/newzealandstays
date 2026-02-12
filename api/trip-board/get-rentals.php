<?php
// GET /api/trip-board/get-rentals.php?trip_id={trip_id}
// Get all rentals/hotels for a trip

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
        $memberStmt = $conn->prepare("SELECT id FROM trip_members WHERE trip_id = ? AND user_id = ?");
        $memberStmt->bind_param("ii", $trip_id, $_SESSION['user_id']);
        $memberStmt->execute();
        if ($memberStmt->get_result()->num_rows === 0) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }
    }
    
    // Get all rentals
    $stmt = $conn->prepare("
        SELECT 
            id, trip_id, property_id, property_title, check_in_date, 
            check_out_date, location_address, total_price, currency, 
            created_by
        FROM trip_rentals
        WHERE trip_id = ?
        ORDER BY check_in_date ASC
    ");
    $stmt->bind_param("i", $trip_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $rentals = [];
    while ($rental = $result->fetch_assoc()) {
        $rentals[] = $rental;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $rentals
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
