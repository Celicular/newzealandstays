<?php
// POST /api/trip-board/create-note.php?trip_id={trip_id}
// Create a new note for a trip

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
$title = $data['title'] ?? 'Note';
$content = $data['content'] ?? null;

if (!$content) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Content required']);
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
    
    // Get user info
    $userStmt = $conn->prepare("SELECT full_name FROM users WHERE id = ?");
    $userStmt->bind_param("i", $_SESSION['user_id']);
    $userStmt->execute();
    $userResult = $userStmt->get_result();
    $user = $userResult->fetch_assoc();
    $full_name = $user['full_name'] ?? 'User';
    
    // Create note
    $stmt = $conn->prepare("
        INSERT INTO trip_notes (trip_id, title, content, created_by, note_order)
        VALUES (?, ?, ?, ?, 0)
    ");
    $stmt->bind_param("issi", $trip_id, $title, $content, $_SESSION['user_id']);
    $stmt->execute();
    $note_id = $conn->insert_id;
    
    // Update JSON cache
    $tripData = TripBoardJsonManager::buildTripDataFromDB($conn, $trip_id);
    if ($tripData) {
        TripBoardJsonManager::saveTripJson($trip_id, $tripData);
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'id' => $note_id,
            'trip_id' => $trip_id,
            'title' => $title,
            'content' => $content,
            'created_by' => $_SESSION['user_id'],
            'full_name' => $full_name,
            'created_at' => date('Y-m-d H:i:s')
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
