<?php
// ========================
// REVIEW ELIGIBLE ENDPOINT
// ========================
// Check if a booking is eligible for review

header('Content-Type: application/json');
require_once '../config.php';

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

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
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

$user_id = $_SESSION['user_id'];

// Get booking_id from query params
if (!isset($_GET['booking_id'])) {
    sendJSON([
        'success' => false,
        'message' => 'Missing booking_id'
    ]);
}

$booking_id = intval($_GET['booking_id']);

// Fetch booking and review details
$stmt = $conn->prepare("
    SELECT 
        b.id,
        b.guest_id,
        b.status,
        b.check_out_date,
        br.id as review_id,
        br.status as review_status,
        br.review_eligible_date,
        br.can_review
    FROM bookings b
    LEFT JOIN booking_reviews br ON b.id = br.booking_id
    WHERE b.id = ? AND b.guest_id = ?
");

if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendJSON([
        'success' => false,
        'message' => 'Booking not found'
    ]);
}

$booking = $result->fetch_assoc();
$stmt->close();

// Determine eligibility
$can_review = false;
$reason = '';

// Check 1: Booking must be confirmed
if ($booking['status'] !== 'confirmed') {
    $reason = 'Booking not confirmed yet';
} 
// Check 2: Review must not already exist and be published
else if ($booking['review_id'] && $booking['review_status'] === 'published') {
    $reason = 'Review already published';
}
// Check 3: Checkout date must have passed
else if (strtotime($booking['check_out_date']) >= time()) {
    $days_remaining = ceil((strtotime($booking['check_out_date']) - time()) / 86400);
    $reason = "Eligible after checkout. Days remaining: $days_remaining";
} 
// Check 4: If all checks pass, user can review
else {
    $can_review = true;
    $reason = 'Booking completed and eligible for review';
}

$days_until_eligible = 0;
if (!$can_review && strtotime($booking['check_out_date']) > time()) {
    $days_until_eligible = ceil((strtotime($booking['check_out_date']) - time()) / 86400);
}

$conn->close();

sendJSON([
    'success' => true,
    'can_review' => $can_review,
    'booking_id' => $booking_id,
    'booking_status' => $booking['status'],
    'checkout_date' => $booking['check_out_date'],
    'review_status' => $booking['review_status'] ?? 'none',
    'days_until_eligible' => $days_until_eligible,
    'reason' => $reason
]);
?>
