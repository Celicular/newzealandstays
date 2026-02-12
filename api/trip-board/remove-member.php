<?php
// POST /api/trip-board/remove-member.php?trip_id={trip_id}&member_id={member_id}
// Remove a member from a trip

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
$member_id = $_GET['member_id'] ?? null;

if (!$trip_id || !$member_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Trip ID and Member ID required']);
    exit;
}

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
        echo json_encode(['success' => false, 'message' => 'Only trip owner can remove members']);
        exit;
    }
    
    // Remove member (hard delete)
    $stmt = $conn->prepare("DELETE FROM trip_members WHERE id = ? AND trip_id = ?");
    $stmt->bind_param("ii", $member_id, $trip_id);
    $stmt->execute();
    
    if ($stmt->affected_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Member not found']);
        exit;
    }
    
    echo json_encode(['success' => true, 'message' => 'Member removed']);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
