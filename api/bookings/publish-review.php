<?php
// ========================
// PUBLISH REVIEW ENDPOINT
// ========================
// Host approves or rejects a pending review

header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/BookingJsonManager.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}

// Check authentication - must be host
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'host') {
    sendJSON([
        'success' => false,
        'message' => 'Unauthorized. Only hosts can manage reviews.'
    ]);
}

$host_id = $_SESSION['user_id'];

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['booking_id']) || !isset($input['action'])) {
    sendJSON([
        'success' => false,
        'message' => 'Missing booking_id or action'
    ]);
}

$booking_id = intval($input['booking_id']);
$action = sanitizeInput($input['action']);

if (!in_array($action, ['publish', 'reject'])) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid action. Must be "publish" or "reject"'
    ]);
}

// Determine new status
$new_status = ($action === 'publish') ? 'published' : 'rejected';

// Verify this booking belongs to the host and review is pending
$stmt = $conn->prepare("
    SELECT br.*, b.host_id, u.email as guest_email, u.full_name as guest_name, p.title as property_name
    FROM booking_reviews br
    JOIN bookings b ON br.booking_id = b.id
    JOIN users u ON b.guest_id = u.id
    JOIN properties p ON b.property_id = p.id
    WHERE br.booking_id = ? AND b.host_id = ? AND br.status = 'pending'
");

if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("ii", $booking_id, $host_id);
$stmt->execute();
$review = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$review) {
    sendJSON([
        'success' => false,
        'message' => 'Review not found or not authorized'
    ]);
}

// Update review status
$stmt = $conn->prepare("
    UPDATE booking_reviews 
    SET status = ?, updated_at = NOW()
    WHERE booking_id = ?
");

if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("si", $new_status, $booking_id);

if (!$stmt->execute()) {
    sendJSON([
        'success' => false,
        'message' => 'Failed to update review: ' . $stmt->error
    ]);
}

$stmt->close();

// Update booking JSON with review status change
$bookingData = BookingJsonManager::buildBookingDataFromDB($conn, $booking_id);
if ($bookingData) {
    BookingJsonManager::saveBookingJson($booking_id, $bookingData);
}

// Send mock emails
$guest_email = $review['guest_email'];
$guest_name = $review['guest_name'];
$property_name = $review['property_name'];
$action_text = ($action === 'publish') ? 'published' : 'rejected';

error_log("REVIEW $action_text EMAIL TO GUEST ($guest_email): Your review for $property_name has been $action_text by the host. Booking ID: $booking_id", 0);

$conn->close();

sendJSON([
    'success' => true,
    'message' => "Review $action_text successfully",
    'booking_id' => $booking_id,
    'new_status' => $new_status
]);
?>
