<?php
// ========================
// UPDATE PAYMENT DETAILS ENDPOINT
// ========================
// Updates transaction details and payment status for a booking

header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/BookingJsonManager.php';
require_once '../helpers/PropertyJsonManager.php';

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
        'message' => 'Only POST method allowed'
    ]);
}

// Check authentication - host only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'host') {
    sendJSON([
        'success' => false,
        'message' => 'Unauthorized. Host authentication required'
    ]);
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid JSON input'
    ]);
}

$booking_id = isset($input['booking_id']) ? intval($input['booking_id']) : null;
$transaction_id = isset($input['transaction_id']) ? sanitizeInput($input['transaction_id']) : null;
$payment_status = isset($input['payment_status']) ? sanitizeInput($input['payment_status']) : 'completed';
$action = isset($input['action']) ? sanitizeInput($input['action']) : 'update'; // 'update' or 'refund'

// Validate booking_id
if (!$booking_id) {
    sendJSON([
        'success' => false,
        'message' => 'Booking ID required'
    ]);
}

// Validate payment status
$valid_statuses = ['pending', 'completed', 'failed', 'refunded'];
if (!in_array($payment_status, $valid_statuses)) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid payment status'
    ]);
}

// Verify booking belongs to this host
$stmt = $conn->prepare("
    SELECT b.host_id, b.status
    FROM bookings b
    WHERE b.id = ?
");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    sendJSON([
        'success' => false,
        'message' => 'Booking not found'
    ]);
}

if ($booking['host_id'] != $_SESSION['user_id']) {
    sendJSON([
        'success' => false,
        'message' => 'Unauthorized. You can only update payments for your own bookings'
    ]);
}

// Prepare update query
if ($action === 'refund') {
    // Refund action - set status to refunded and set refund_date
    $stmt = $conn->prepare("
        UPDATE booking_payment 
        SET payment_status = 'refunded', 
            refund_date = NOW()
        WHERE booking_id = ?
    ");
    $stmt->bind_param("i", $booking_id);
} else {
    // Regular update - can include transaction_id and set payment_date if completing
    if ($payment_status === 'completed') {
        $stmt = $conn->prepare("
            UPDATE booking_payment 
            SET payment_status = ?, 
                transaction_id = ?,
                payment_date = NOW()
            WHERE booking_id = ?
        ");
        $stmt->bind_param("ssi", $payment_status, $transaction_id, $booking_id);
    } else {
        $stmt = $conn->prepare("
            UPDATE booking_payment 
            SET payment_status = ?, 
                transaction_id = ?
            WHERE booking_id = ?
        ");
        $stmt->bind_param("ssi", $payment_status, $transaction_id, $booking_id);
    }
}

if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

if (!$stmt->execute()) {
    sendJSON([
        'success' => false,
        'message' => 'Failed to update payment: ' . $stmt->error
    ]);
}

$stmt->close();

// Fetch updated payment details
$stmt = $conn->prepare("SELECT * FROM booking_payment WHERE booking_id = ?");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$payment = $stmt->get_result()->fetch_assoc();
$stmt->close();

// If refunding, also update booking status to rejected and remove blocked dates
if ($action === 'refund') {
    // Update booking status to rejected
    $stmt = $conn->prepare("UPDATE bookings SET status = 'rejected', updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $stmt->close();
    
    // Get full booking details for property and date information
    $stmt = $conn->prepare("
        SELECT b.property_id, b.check_in_date, b.check_out_date
        FROM bookings b
        WHERE b.id = ?
    ");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $bookingDetails = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($bookingDetails) {
        $property_id = $bookingDetails['property_id'];
        
        // Update JSON booked_dates (remove this booking from booked dates)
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
    }
}

// Update booking JSON with new payment status
$bookingData = BookingJsonManager::buildBookingDataFromDB($conn, $booking_id);
if ($bookingData) {
    BookingJsonManager::saveBookingJson($booking_id, $bookingData);
}

$conn->close();

sendJSON([
    'success' => true,
    'message' => $action === 'refund' ? 'Payment refunded successfully' : 'Payment details updated successfully',
    'payment' => $payment
]);
?>
