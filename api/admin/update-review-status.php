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

$adminId = $_SESSION['admin_id'] ?? 0;
if ($adminId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Admin login required']);
}

// Verify admin exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'admin'");
$stmt->bind_param('i', $adminId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Invalid admin']);
}
$stmt->close();

$data = json_decode(file_get_contents('php://input'), true);
$reviewId = intval($data['review_id'] ?? 0);
$status = sanitizeInput($data['status'] ?? '');

if ($reviewId <= 0) {
    sendJSON(['success' => false, 'message' => 'Review ID required']);
}

if (!in_array($status, ['approved', 'rejected', 'pending'])) {
    sendJSON(['success' => false, 'message' => 'Invalid status. Must be approved, rejected, or pending']);
}

// Check if review exists
$stmt = $conn->prepare("SELECT id, guest_id FROM property_reviews WHERE id = ?");
$stmt->bind_param('i', $reviewId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Review not found']);
}
$reviewData = $result->fetch_assoc();
$stmt->close();

// Determine the mapping status for booking_reviews
// property_reviews uses: pending, approved, rejected
// booking_reviews uses: pending, published, rejected
$booking_review_status = ($status === 'approved') ? 'published' : $status;

// Update property_reviews status
$stmt = $conn->prepare("UPDATE property_reviews SET status = ? WHERE id = ?");
$stmt->bind_param('si', $status, $reviewId);

if (!$stmt->execute()) {
    sendJSON(['success' => false, 'message' => 'Failed to update property review status']);
}
$stmt->close();

// Also update booking_reviews with the corresponding booking
// Find the booking_reviews record by guest_id and match the review details
$stmt = $conn->prepare("
    UPDATE booking_reviews 
    SET status = ? 
    WHERE guest_id = ? AND status = 'pending' 
    LIMIT 1
");
$stmt->bind_param('si', $booking_review_status, $reviewData['guest_id']);
$stmt->execute();
$stmt->close();

$conn->close();

sendJSON(['success' => true, 'message' => 'Review status updated successfully']);
?>
?>
