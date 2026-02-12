<?php
// ========================
// ADD REVIEW ENDPOINT
// ========================
// Guest submits a review for a completed booking

header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/BookingJsonManager.php';
require_once '../helpers/EmailSender.php';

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

// Check authentication
if (!isset($_SESSION['user_id'])) {
    sendJSON([
        'success' => false,
        'message' => 'Unauthorized. Please login.'
    ]);
}

$guest_id = $_SESSION['user_id'];

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['booking_id'])) {
    sendJSON([
        'success' => false,
        'message' => 'Missing booking_id'
    ]);
}

$booking_id = intval($input['booking_id']);
$rating = isset($input['rating']) ? intval($input['rating']) : null;
$title = isset($input['title']) ? sanitizeInput($input['title']) : '';
$review_text = isset($input['review_text']) ? sanitizeInput($input['review_text']) : '';

// Fallback to 'comment' field if review_text is not provided
if (!$review_text && isset($input['comment'])) {
    $review_text = sanitizeInput($input['comment']);
}

// Validate rating
if (!$rating || $rating < 1 || $rating > 5) {
    sendJSON([
        'success' => false,
        'message' => 'Rating must be between 1 and 5'
    ]);
}

// Validate comment length
if (strlen($review_text) < 10 || strlen($review_text) > 1000) {
    sendJSON([
        'success' => false,
        'message' => 'Review must be between 10 and 1000 characters'
    ]);
}

// Validate title
if (strlen($title) < 5 || strlen($title) > 100) {
    sendJSON([
        'success' => false,
        'message' => 'Title must be between 5 and 100 characters'
    ]);
}

// Verify booking exists and belongs to guest
$stmt = $conn->prepare("
    SELECT b.*, br.id as review_id, u.email as host_email, u.full_name as host_name, u.full_name as guest_name, p.title as property_name, p.id as property_id
    FROM bookings b
    JOIN booking_reviews br ON b.id = br.booking_id
    JOIN users u ON b.guest_id = u.id
    JOIN users h ON b.host_id = h.id
    JOIN properties p ON b.property_id = p.id
    WHERE b.id = ? AND b.guest_id = ?
");

if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("ii", $booking_id, $guest_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    sendJSON([
        'success' => false,
        'message' => 'Booking not found'
    ]);
}

// Verify eligibility (same checks as review-eligible.php)
if ($booking['status'] !== 'confirmed') {
    sendJSON([
        'success' => false,
        'message' => 'Booking must be confirmed to review'
    ]);
}

if (strtotime($booking['check_out_date']) >= time()) {
    sendJSON([
        'success' => false,
        'message' => 'Cannot review before checkout date'
    ]);
}

// Update booking_reviews record
$stmt = $conn->prepare("
    UPDATE booking_reviews 
    SET rating = ?, title = ?, comment = ?, review_date = NOW(), status = 'pending', can_review = 0
    WHERE booking_id = ?
");

if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("issi", $rating, $title, $review_text, $booking_id);

if (!$stmt->execute()) {
    sendJSON([
        'success' => false,
        'message' => 'Failed to submit review: ' . $stmt->error
    ]);
}

$stmt->close();

// Also insert into property_reviews table so review appears on property detail page
$property_id = $booking['property_id'];
$guest_name = $booking['guest_name'];

$stmt = $conn->prepare("
    INSERT INTO property_reviews 
    (property_id, guest_id, guest_name, rating, comment, status)
    VALUES (?, ?, ?, ?, ?, 'pending')
");

if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("iisis", $property_id, $guest_id, $guest_name, $rating, $review_text);

if (!$stmt->execute()) {
    sendJSON([
        'success' => false,
        'message' => 'Failed to create property review: ' . $stmt->error
    ]);
}

$stmt->close();

// Update booking JSON with review info
$bookingData = BookingJsonManager::buildBookingDataFromDB($conn, $booking_id);
if ($bookingData) {
    BookingJsonManager::saveBookingJson($booking_id, $bookingData);
}

// Get host info before sending email
$stmt = $conn->prepare("SELECT b.host_id, u.email as host_email, u.full_name as host_name FROM bookings b JOIN users u ON b.host_id = u.id WHERE b.id = ?");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$hostData = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Send email to host about review
if ($hostData) {
    EmailSender::sendHostReviewNotification(
        $hostData['host_email'],
        $hostData['host_name'],
        $booking['guest_name'],
        $rating,
        $review_text,
        $booking['property_name'],
        $booking_id
    );
}

$conn->close();

sendJSON([
    'success' => true,
    'message' => 'Review submitted successfully. Awaiting approval.',
    'booking_id' => $booking_id
]);
?>
