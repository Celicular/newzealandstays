<?php
// GET /api/trip-board/get-todos.php?trip_id={trip_id}
// Get all todos for a trip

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
    
    // Get all todos
    $stmt = $conn->prepare("
        SELECT id, trip_id, title, priority, is_completed, due_date, created_by
        FROM trip_todos
        WHERE trip_id = ?
        ORDER BY 
            CASE priority 
                WHEN 'high' THEN 1 
                WHEN 'medium' THEN 2 
                WHEN 'low' THEN 3 
            END,
            due_date ASC
    ");
    $stmt->bind_param("i", $trip_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $todos = [];
    while ($todo = $result->fetch_assoc()) {
        $todo['is_completed'] = (bool) $todo['is_completed'];
        $todos[] = $todo;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $todos
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
