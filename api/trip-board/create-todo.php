<?php
// POST /api/trip-board/create-todo.php?trip_id={trip_id}
// Create a new todo for a trip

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
$title = $data['title'] ?? null;
$priority = $data['priority'] ?? 'medium';
$due_date = $data['due_date'] ?? null;

if (!$title) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Title required']);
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
    
    // Create todo
    $stmt = $conn->prepare("
        INSERT INTO trip_todos (trip_id, title, priority, due_date, created_by, is_completed)
        VALUES (?, ?, ?, ?, ?, 0)
    ");
    $stmt->bind_param("isssi", $trip_id, $title, $priority, $due_date, $_SESSION['user_id']);
    $stmt->execute();
    $todo_id = $conn->insert_id;
    
    // Update JSON cache
    $tripData = TripBoardJsonManager::buildTripDataFromDB($conn, $trip_id);
    if ($tripData) {
        TripBoardJsonManager::saveTripJson($trip_id, $tripData);
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'id' => $todo_id,
            'trip_id' => $trip_id,
            'title' => $title,
            'priority' => $priority,
            'due_date' => $due_date,
            'is_completed' => false,
            'created_by' => $_SESSION['user_id'],
            'created_at' => date('Y-m-d H:i:s')
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
