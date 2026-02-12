<?php
// GET /api/trip-board/get-days.php?trip_id={trip_id}
// Retrieve all days for a specific trip with their events

require_once '../config.php';
require_once '../helpers/TripBoardJsonManager.php';
header('Content-Type: application/json');

// Session check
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

// Try to get days from cached JSON
$tripData = TripBoardJsonManager::loadTripJson($trip_id);
if ($tripData && isset($tripData['days'])) {
    echo json_encode(['success' => true, 'data' => $tripData['days'], 'source' => 'json']);
    exit;
}

$conn = getDBConnection();
if (!$conn) {
    if ($tripData && isset($tripData['days'])) {
        echo json_encode(['success' => true, 'data' => $tripData['days'], 'source' => 'json_cached']);
        exit;
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

try {
    // Get trip and verify user has access
    $tripStmt = $conn->prepare("SELECT user_id, id FROM trips WHERE id = ?");
    $tripStmt->bind_param("i", $trip_id);
    $tripStmt->execute();
    $tripResult = $tripStmt->get_result();
    
    if ($tripResult->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Trip not found']);
        exit;
    }
    
    $trip = $tripResult->fetch_assoc();
    
    // Check if user is owner
    if ($trip['user_id'] !== $_SESSION['user_id']) {
        // Check if user is a member
        $memberStmt = $conn->prepare("
            SELECT id FROM trip_members 
            WHERE trip_id = ? AND user_id = ?
        ");
        $memberStmt->bind_param("ii", $trip_id, $_SESSION['user_id']);
        $memberStmt->execute();
        $memberResult = $memberStmt->get_result();
        
        if ($memberResult->num_rows === 0) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }
    }
    
    // Get all days for this trip
    $daysStmt = $conn->prepare("
        SELECT id, trip_id, day_number, trip_date, title, description, created_at
        FROM trip_days
        WHERE trip_id = ?
        ORDER BY day_number ASC
    ");
    $daysStmt->bind_param("i", $trip_id);
    $daysStmt->execute();
    $daysResult = $daysStmt->get_result();
    
    $days = [];
    while ($day = $daysResult->fetch_assoc()) {
        // Get events for this day
        $eventsStmt = $conn->prepare("
            SELECT id, trip_day_id, title, description, start_time, end_time, location, created_at
            FROM trip_events
            WHERE trip_day_id = ?
            ORDER BY start_time ASC
        ");
        $eventsStmt->bind_param("i", $day['id']);
        $eventsStmt->execute();
        $eventsResult = $eventsStmt->get_result();
        
        $day['events'] = [];
        while ($event = $eventsResult->fetch_assoc()) {
            $day['events'][] = $event;
        }
        
        $days[] = $day;
    }
    
    // Update JSON cache
    if ($tripData) {
        TripBoardJsonManager::updateTripSection($trip_id, 'days', $days);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $days,
        'source' => 'database'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    error_log("get-days.php error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

// Catch mysqli errors
if ($conn && $conn->error) {
    error_log("get-days.php mysqli error: " . $conn->error);
}
?>
