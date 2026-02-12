<?php
header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

$data = json_decode(file_get_contents('php://input'), true);

$userId = $data['user_id'] ?? 0;
$package = $data['package'] ?? 'basic';

if (!$userId) {
    sendJSON(['success' => false, 'message' => 'User ID is required']);
}

if (!in_array($package, ['basic', 'premium'])) {
    sendJSON(['success' => false, 'message' => 'Invalid package']);
}

// Update user package
$stmt = $conn->prepare("UPDATE users SET current_package = ? WHERE id = ?");
$stmt->bind_param('si', $package, $userId);

if ($stmt->execute()) {
    $stmt->close();
    
    // Get updated user data
    $stmt = $conn->prepare("SELECT id, full_name, email, current_package FROM users WHERE id = ?");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    sendJSON([
        'success' => true,
        'message' => "User upgraded to $package package successfully",
        'data' => $user
    ]);
} else {
    sendJSON(['success' => false, 'message' => 'Failed to update package']);
}
?>
