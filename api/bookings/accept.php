<?php
// ========================
// ACCEPT BOOKING ENDPOINT
// ========================
// Host accepts a pending booking

header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';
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

// Check authentication - must be host
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'host') {
    sendJSON([
        'success' => false,
        'message' => 'Unauthorized. Only hosts can accept bookings.'
    ]);
}

$host_id = $_SESSION['user_id'];

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['booking_id'])) {
    sendJSON([
        'success' => false,
        'message' => 'Missing booking_id'
    ]);
}

$booking_id = intval($input['booking_id']);

// Verify this booking belongs to the host and is pending
$stmt = $conn->prepare("
    SELECT b.*, u.email as guest_email, u.full_name as guest_name, p.title as property_name
    FROM bookings b
    JOIN users u ON b.guest_id = u.id
    JOIN properties p ON b.property_id = p.id
    WHERE b.id = ? AND b.host_id = ? AND b.status = 'pending'
");

if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("ii", $booking_id, $host_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    sendJSON([
        'success' => false,
        'message' => 'Booking not found or not authorized'
    ]);
}

// Update booking status to confirmed
$stmt = $conn->prepare("UPDATE bookings SET status = 'confirmed', updated_at = NOW() WHERE id = ?");

if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("i", $booking_id);

if (!$stmt->execute()) {
    sendJSON([
        'success' => false,
        'message' => 'Failed to accept booking: ' . $stmt->error
    ]);
}

$stmt->close();

// Update booking JSON with new status
$bookingData = BookingJsonManager::buildBookingDataFromDB($conn, $booking_id);
if ($bookingData) {
    BookingJsonManager::saveBookingJson($booking_id, $bookingData);
}

// Update JSON booked_dates
$property_id = $booking['property_id'];
$stmt = $conn->prepare("SELECT check_in_date, check_out_date FROM bookings WHERE property_id = ? AND status IN ('confirmed', 'completed') ORDER BY check_in_date ASC");
$stmt->bind_param('i', $property_id);
$stmt->execute();
$bookedDates = [];
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $startDate = new DateTime($row['check_in_date']);
    $endDate = new DateTime($row['check_out_date']);
    $currentDate = clone $startDate;
    while ($currentDate < $endDate) {
        $bookedDates[] = $currentDate->format('Y-m-d');
        $currentDate->modify('+1 day');
    }
}
$stmt->close();
PropertyJsonManager::updatePropertyJson($property_id, ['booked_dates' => array_values(array_unique($bookedDates))]);

// Send email to guest
$guest_email = $booking['guest_email'];
$guest_name = $booking['guest_name'];
$property_name = $booking['property_name'];
$check_in = $booking['check_in_date'];
$check_out = $booking['check_out_date'];
$host_name = $_SESSION['full_name'] ?? 'Host';
$host_email = $_SESSION['email'] ?? '';

EmailSender::sendGuestBookingApprovedEmail(
    $guest_email,
    $guest_name,
    $booking_id,
    $property_name,
    $check_in,
    $check_out,
    $host_name,
    $host_email
);

$conn->close();

sendJSON([
    'success' => true,
    'message' => 'Booking accepted successfully',
    'booking_id' => $booking_id
]);
?>
