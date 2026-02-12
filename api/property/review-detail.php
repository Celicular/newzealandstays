<?php
header('Content-Type: application/json');
require_once '../config.php';

// Get database connection (lazy - only when needed)
$conn = getDBConnection();
if (!$conn) {
    sendJSON(['success' => false, 'message' => 'Database connection failed']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

// Get host_id from session
$hostId = $_SESSION['host_id'] ?? 0;
$reviewId = intval($_GET['id'] ?? 0);

if ($hostId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: host_id required']);
}

if ($reviewId <= 0) {
    sendJSON(['success' => false, 'message' => 'Review ID is required']);
}

// Verify host exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'host'");
$stmt->bind_param('i', $hostId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Invalid host']);
}
$stmt->close();

// Get review and verify ownership
$stmt = $conn->prepare("
    SELECT 
        pr.id, pr.property_id, pr.guest_name, pr.rating, pr.comment, pr.status, pr.created_at,
        p.title as property_title, p.host_id
    FROM property_reviews pr
    JOIN properties p ON pr.property_id = p.id
    WHERE pr.id = ?
");
$stmt->bind_param('i', $reviewId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Review not found']);
}

$review = $result->fetch_assoc();
if ($review['host_id'] !== $hostId) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: You do not own this property']);
}
$stmt->close();

sendJSON(['success' => true, 'data' => $review]);
?>
