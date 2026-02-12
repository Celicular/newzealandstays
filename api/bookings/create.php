<?php
// ========================
// CREATE BOOKING ENDPOINT
// ========================
// Creates a new booking with guest details and payment info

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

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'guest') {
    sendJSON([
        'success' => false,
        'message' => 'Unauthorized. Please login as guest.'
    ]);
}

$guest_id = $_SESSION['user_id'];

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid JSON input'
    ]);
}

// Extract required fields
$property_id = isset($input['property_id']) ? intval($input['property_id']) : null;
$check_in_date = isset($input['check_in_date']) ? sanitizeInput($input['check_in_date']) : null;
$check_out_date = isset($input['check_out_date']) ? sanitizeInput($input['check_out_date']) : null;
$total_guests = isset($input['total_guests']) ? intval($input['total_guests']) : null;
$total_price = isset($input['total_price']) ? floatval($input['total_price']) : null;
$payment_method = isset($input['payment_method']) ? sanitizeInput($input['payment_method']) : null;

// Validate required fields
if (!$property_id || !$check_in_date || !$check_out_date || !$total_guests || !$total_price || !$payment_method) {
    sendJSON([
        'success' => false,
        'message' => 'Missing required fields'
    ]);
}

// Validate payment method
$valid_methods = ['card', 'upi', 'paypal', 'bank_transfer', 'apple_pay', 'google_pay'];
if (!in_array($payment_method, $valid_methods)) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid payment method'
    ]);
}

// Validate dates
$checkin_ts = strtotime($check_in_date);
$checkout_ts = strtotime($check_out_date);

if (!$checkin_ts || !$checkout_ts || $checkout_ts <= $checkin_ts) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid dates. Check-out must be after check-in.'
    ]);
}

// Validate guest count is positive
if ($total_guests < 1) {
    sendJSON([
        'success' => false,
        'message' => 'Total guests must be at least 1'
    ]);
}

// Check if property exists and is approved
$stmt = $conn->prepare("
    SELECT p.id, p.host_id, pd.guests_max 
    FROM properties p 
    JOIN property_details pd ON p.id = pd.property_id 
    WHERE p.id = ? AND p.status = 'approved'
");
if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("i", $property_id);
$stmt->execute();
$property = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$property) {
    sendJSON([
        'success' => false,
        'message' => 'Property not found or not approved'
    ]);
}

$host_id = $property['host_id'];
$max_guests = $property['guests_max'];

// Validate guest count doesn't exceed max
if ($total_guests > $max_guests) {
    sendJSON([
        'success' => false,
        'message' => "Total guests ($total_guests) exceeds property maximum ($max_guests)"
    ]);
}

// Check for overlapping bookings
$stmt = $conn->prepare("
    SELECT id FROM bookings 
    WHERE property_id = ? 
    AND status IN ('confirmed', 'pending')
    AND (
        (check_in_date < ? AND check_out_date > ?)
    )
    LIMIT 1
");
if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->bind_param("iss", $property_id, $check_out_date, $check_in_date);
$stmt->execute();
$overlap = $stmt->get_result()->num_rows > 0;
$stmt->close();

if ($overlap) {
    sendJSON([
        'success' => false,
        'message' => 'Property is not available for these dates'
    ]);
}

// Extract guest composition
$adults = isset($input['guests_composition']['adults']) ? intval($input['guests_composition']['adults']) : 1;
$children = isset($input['guests_composition']['children']) ? intval($input['guests_composition']['children']) : 0;
$infants = isset($input['guests_composition']['infants']) ? intval($input['guests_composition']['infants']) : 0;
$pets = isset($input['guests_composition']['pets']) ? intval($input['guests_composition']['pets']) : 0;

// Extract gender distribution
$male_guests = isset($input['gender_distribution']['male']) ? intval($input['gender_distribution']['male']) : 0;
$female_guests = isset($input['gender_distribution']['female']) ? intval($input['gender_distribution']['female']) : 0;

// Extract optional fields
$special_requests = isset($input['special_requests']) ? sanitizeInput($input['special_requests']) : '';
$guest_notes = isset($input['guest_notes']) ? sanitizeInput($input['guest_notes']) : '';

// Validate adults >= 1
if ($adults < 1) {
    sendJSON([
        'success' => false,
        'message' => 'Must have at least 1 adult'
    ]);
}

// Validate male + female = total guests (warning, not error)
$gender_sum = $male_guests + $female_guests;
if ($gender_sum != $total_guests) {
    // Log warning but continue
    error_log("Gender distribution sum ($gender_sum) doesn't match total guests ($total_guests) for booking by guest $guest_id");
}

// Start transaction
$conn->begin_transaction();

try {
    // Create booking record
    $stmt = $conn->prepare("
        INSERT INTO bookings 
        (property_id, guest_id, host_id, check_in_date, check_out_date, total_guests, total_price, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    
    $stmt->bind_param("iiissid", $property_id, $guest_id, $host_id, $check_in_date, $check_out_date, $total_guests, $total_price);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to create booking: " . $stmt->error);
    }
    
    $booking_id = $conn->insert_id;
    $stmt->close();

    // Create booking_details record
    $stmt = $conn->prepare("
        INSERT INTO booking_details 
        (booking_id, adults_count, children_count, infants_count, pets_count, male_guests, female_guests, special_requests, guest_notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->bind_param("iiiiiiiss", $booking_id, $adults, $children, $infants, $pets, $male_guests, $female_guests, $special_requests, $guest_notes);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to create booking details: " . $stmt->error);
    }
    
    $stmt->close();

    // Create booking_payment record
    $stmt = $conn->prepare("
        INSERT INTO booking_payment 
        (booking_id, payment_method, payment_status)
        VALUES (?, ?, 'pending')
    ");
    
    $stmt->bind_param("is", $booking_id, $payment_method);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to create payment record: " . $stmt->error);
    }
    
    $stmt->close();

    // Calculate review eligible date (checkout date + 1 day)
    $review_eligible_date = date('Y-m-d', strtotime($check_out_date . ' +1 day'));

    // Create booking_reviews record
    $stmt = $conn->prepare("
        INSERT INTO booking_reviews 
        (booking_id, guest_id, host_id, status, review_eligible_date, can_review)
        VALUES (?, ?, ?, 'pending', ?, 1)
    ");
    
    $stmt->bind_param("iiss", $booking_id, $guest_id, $host_id, $review_eligible_date);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to create review record: " . $stmt->error);
    }
    
    $stmt->close();

    // Commit transaction
    $conn->commit();
    
    // Build and save complete booking JSON
    $bookingData = BookingJsonManager::buildBookingDataFromDB($conn, $booking_id);
    if ($bookingData) {
        BookingJsonManager::saveBookingJson($booking_id, $bookingData);
    }
    
    // Update JSON booked_dates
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

    // Send mock emails
    $guest_email = $_SESSION['email'] ?? 'guest@example.com';
    $guest_name = $_SESSION['full_name'] ?? 'Guest';
    $property_name = "Property ID: $property_id";
    
    // Get property details
    $propStmt = $conn->prepare("SELECT p.title, u.full_name as host_name, u.email as host_email FROM properties p JOIN users u ON p.host_id = u.id WHERE p.id = ?");
    $propStmt->bind_param('i', $property_id);
    $propStmt->execute();
    $propResult = $propStmt->get_result();
    if ($propData = $propResult->fetch_assoc()) {
        $property_name = $propData['title'];
        $host_name = $propData['host_name'];
        $host_email = $propData['host_email'];
    }
    $propStmt->close();
    
    // Send guest confirmation email
    EmailSender::sendGuestBookingConfirmation(
        $guest_email,
        $guest_name,
        $booking_id,
        $property_name,
        $check_in_date,
        $check_out_date,
        $total_price,
        'USD',
        $host_name ?? '',
        $host_email ?? ''
    );
    
    // Send host notification email
    EmailSender::sendHostBookingNotification(
        $host_email ?? $admin_email,
        $host_name ?? 'Host',
        $booking_id,
        $guest_name,
        $guest_email,
        $property_name,
        $check_in_date,
        $check_out_date,
        $total_guests,
        $total_price,
        'USD'
    );

    sendJSON([
        'success' => true,
        'message' => 'Booking created successfully',
        'booking_id' => $booking_id,
        'status' => 'pending'
    ]);

} catch (Exception $e) {
    // Rollback transaction
    $conn->rollback();
    
    sendJSON([
        'success' => false,
        'message' => 'Booking failed: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
