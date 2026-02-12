<?php
header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user_id'] ?? null;

// If no session, the user might be using guest auth
// In this case, trip-join.html should redirect to login first
// But let's add error logging to help debug

if (!$user_id) {
    error_log("join.php - No user_id in session. SESSION: " . json_encode($_SESSION));
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in first']);
    exit;
}

// Get token from query parameter
$token = $_GET['token'] ?? null;

if (!$token) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Token required']);
    exit;
}

// Find trip by token
$stmt = $conn->prepare("
    SELECT trip_id FROM trip_share_tokens 
    WHERE token = ? AND is_active = 1
    LIMIT 1
");

if (!$stmt) {
    error_log("join.php - Prepare failed: " . $conn->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$stmt->bind_param("s", $token);
if (!$stmt->execute()) {
    error_log("join.php - Execute failed: " . $stmt->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$result = $stmt->get_result();
$share_token = $result->fetch_assoc();
$stmt->close();

if (!$share_token) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired share link']);
    exit;
}

$trip_id = $share_token['trip_id'];

// Check if already a member
$stmt = $conn->prepare("
    SELECT id FROM trip_members 
    WHERE trip_id = ? AND user_id = ?
");

if (!$stmt) {
    error_log("join.php - Check member prepare failed: " . $conn->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$stmt->bind_param("ii", $trip_id, $user_id);
if (!$stmt->execute()) {
    error_log("join.php - Check member execute failed: " . $stmt->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$result = $stmt->get_result();
$existing = $result->fetch_assoc();
$stmt->close();

// If not already a member, add them
if (!$existing) {
    $stmt = $conn->prepare("
        INSERT INTO trip_members (trip_id, user_id, joined_at, role)
        VALUES (?, ?, NOW(), 'editor')
    ");

    if (!$stmt) {
        error_log("join.php - Insert prepare failed: " . $conn->error);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error']);
        exit;
    }

    $stmt->bind_param("ii", $trip_id, $user_id);
    if (!$stmt->execute()) {
        error_log("join.php - Insert execute failed: " . $stmt->error);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to join trip']);
        $stmt->close();
        exit;
    }
    $stmt->close();
}

echo json_encode([
    'success' => true,
    'trip_id' => $trip_id,
    'message' => 'Successfully joined trip'
]);
?>
