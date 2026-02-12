<?php
// GET /api/trip-board/get-members.php?trip_id={trip_id}
// Get all members/collaborators for a trip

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

// Try to get members from cached JSON
$tripData = TripBoardJsonManager::loadTripJson($trip_id);
if ($tripData && isset($tripData['members'])) {
    echo json_encode(['success' => true, 'data' => $tripData['members'], 'source' => 'json']);
    exit;
}

$conn = getDBConnection();
if (!$conn) {
    if ($tripData && isset($tripData['members'])) {
        echo json_encode(['success' => true, 'data' => $tripData['members'], 'source' => 'json_cached']);
        exit;
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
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
    
    // Check if user is owner or member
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
    
    // Get all members including owner
    $stmt = $conn->prepare("
        SELECT 
            tm.id, tm.trip_id, tm.user_id, tm.role, tm.joined_at,
            u.full_name, u.email
        FROM trip_members tm
        LEFT JOIN users u ON tm.user_id = u.id
        WHERE tm.trip_id = ?
        ORDER BY tm.role DESC, tm.joined_at ASC
    ");
    $stmt->bind_param("i", $trip_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $members = [];
    while ($member = $result->fetch_assoc()) {
        $members[] = $member;
    }
    
    // Add owner if not already in members
    $ownerExists = false;
    foreach ($members as $m) {
        if ($m['role'] === 'owner') {
            $ownerExists = true;
            break;
        }
    }
    
    if (!$ownerExists) {
        $ownerStmt = $conn->prepare("SELECT id, full_name, email FROM users WHERE id = ?");
        $ownerStmt->bind_param("i", $trip['user_id']);
        $ownerStmt->execute();
        $ownerResult = $ownerStmt->get_result();
        
        if ($ownerResult->num_rows > 0) {
            $owner = $ownerResult->fetch_assoc();
            array_unshift($members, [
                'id' => 0,
                'trip_id' => $trip_id,
                'user_id' => $owner['id'],
                'role' => 'owner',
                'full_name' => $owner['full_name'],
                'email' => $owner['email'],
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }
    }
    
    echo json_encode([
        'success' => true,
        'data' => $members
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
