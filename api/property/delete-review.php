<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';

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

// Get host_id from session
$hostId = $_SESSION['host_id'] ?? 0;
$reviewId = intval($data['review_id'] ?? 0);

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
    SELECT pr.id, pr.property_id, p.host_id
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

// Delete review
$stmt = $conn->prepare("DELETE FROM property_reviews WHERE id = ?");
$stmt->bind_param('i', $reviewId);

if ($stmt->execute()) {
    $stmt->close();
    
    // Update JSON reviews list
    $stmt = $conn->prepare("SELECT id, guest_id, guest_name, rating, comment, status, created_at FROM property_reviews WHERE property_id = ? ORDER BY created_at DESC");
    $stmt->bind_param('i', $review['property_id']);
    $stmt->execute();
    $reviews = [];
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $reviews[] = [
            'id' => intval($row['id']),
            'guest_id' => intval($row['guest_id']),
            'guest_name' => $row['guest_name'],
            'rating' => intval($row['rating']),
            'comment' => $row['comment'],
            'status' => $row['status'],
            'created_at' => $row['created_at']
        ];
    }
    $stmt->close();
    PropertyJsonManager::updatePropertyJson($review['property_id'], ['reviews' => $reviews]);
    
    sendJSON(['success' => true, 'message' => 'Review deleted successfully']);
} else {
    sendJSON(['success' => false, 'message' => 'Error deleting review: ' . $stmt->error]);
}
?>
