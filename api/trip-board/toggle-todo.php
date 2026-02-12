<?php
// POST /api/trip-board/toggle-todo.php?todo_id={todo_id}
// Toggle a todo completion status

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

$todo_id = $_GET['todo_id'] ?? null;
if (!$todo_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Todo ID required']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$is_completed = $data['is_completed'] ?? 0;

try {
    // Update todo
    $stmt = $conn->prepare("UPDATE trip_todos SET is_completed = ? WHERE id = ?");
    $stmt->bind_param("ii", $is_completed, $todo_id);
    $stmt->execute();
    
    if ($stmt->affected_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Todo not found']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Todo updated',
        'data' => ['is_completed' => (bool) $is_completed]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
