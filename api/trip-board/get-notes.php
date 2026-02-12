<?php
// GET /api/trip-board/get-notes.php?trip_id={trip_id}
// Get all notes for a trip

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
    
    // Get all notes
    $stmt = $conn->prepare("
        SELECT 
            n.id, n.trip_id, n.title, n.content, n.created_by,
            u.full_name
        FROM trip_notes n
        LEFT JOIN users u ON n.created_by = u.id
        WHERE n.trip_id = ?
        ORDER BY n.id DESC
    ");
    $stmt->bind_param("i", $trip_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $notes = [];
    while ($note = $result->fetch_assoc()) {
        $notes[] = $note;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $notes
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
