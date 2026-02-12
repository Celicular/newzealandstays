<?php
// ========================
// LIST BOOKINGS ENDPOINT
// ========================
// Lists bookings filtered by status and user role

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
$user_role = $_SESSION['user_role'] ?? 'guest';

// Try to load bookings from JSON first
if ($user_role === 'guest') {
    $bookings = BookingJsonManager::loadUserBookingsJson($user_id, 'guest');
    if (!empty($bookings)) {
        sendJSON([
            'success' => true,
            'data' => $bookings,
            'source' => 'json'
        ]);
    }
} elseif ($user_role === 'host') {
    $bookings = BookingJsonManager::loadUserBookingsJson($user_id, 'host');
    if (!empty($bookings)) {
        sendJSON([
            'success' => true,
            'data' => $bookings,
            'source' => 'json'
        ]);
    }
}

// If no JSON found or database needed, proceed with DB query
// Log session info for debugging
error_log("=== SESSION DEBUG ===");
error_log("User ID: " . $user_id);
error_log("User Role from SESSION: " . $user_role);
error_log("Full SESSION: " . json_encode($_SESSION, JSON_PRETTY_PRINT));
error_log("=== END SESSION DEBUG ===");

// Get query parameters
$type = isset($_GET['type']) ? sanitizeInput($_GET['type']) : 'all';
$valid_types = ['all', 'pending', 'confirmed', 'rejected', 'completed'];

if (!in_array($type, $valid_types)) {
    $type = 'all';
}

// Build query based on user role
if ($user_role === 'guest') {
    // Guests see their own bookings
    $query = "
        SELECT 
            b.id,
            b.property_id,
            p.title as property_name,
            b.check_in_date,
            b.check_out_date,
            b.total_guests,
            b.total_price,
            b.status,
            b.created_at,
            u.full_name as host_name,
            br.can_review,
            br.review_eligible_date,
            br.rating as review_rating,
            br.title as review_title,
            br.comment as review_comment,
            br.status as review_status,
            br.review_date
        FROM bookings b
        JOIN properties p ON b.property_id = p.id
        JOIN users u ON b.host_id = u.id
        LEFT JOIN booking_reviews br ON b.id = br.booking_id
        WHERE b.guest_id = ?
    ";
    
    $params = [$user_id];
    $param_types = "i";
    
} else if ($user_role === 'host') {
    // Hosts see bookings for their properties with comprehensive guest and booking details
    $query = "
        SELECT 
            b.id,
            b.property_id,
            p.title as property_name,
            b.guest_id,
            g.full_name as guest_name,
            g.email as guest_email,
            gd.phone as guest_phone,
            gd.address as guest_address,
            gd.city as guest_city,
            gd.pin_code as guest_pin_code,
            gd.country as guest_country,
            gd.bio as guest_bio,
            b.check_in_date,
            b.check_out_date,
            b.total_guests,
            b.total_price,
            b.currency,
            b.status,
            b.created_at,
            bd.adults_count,
            bd.children_count,
            bd.infants_count,
            bd.pets_count,
            bd.male_guests,
            bd.female_guests,
            bd.special_requests,
            bd.guest_notes,
            bp.payment_method,
            bp.payment_status,
            bp.transaction_id,
            bp.payment_date,
            bp.refund_date,
            br.can_review
        FROM bookings b
        JOIN properties p ON b.property_id = p.id
        JOIN users g ON b.guest_id = g.id
        LEFT JOIN guest_details gd ON g.id = gd.user_id
        LEFT JOIN booking_details bd ON b.id = bd.booking_id
        LEFT JOIN booking_payment bp ON b.id = bp.booking_id
        LEFT JOIN booking_reviews br ON b.id = br.booking_id
        WHERE b.host_id = ?
    ";
    
    $params = [$user_id];
    $param_types = "i";
    
} else if ($user_role === 'admin') {
    // Admins see all bookings
    $query = "
        SELECT 
            b.id,
            b.property_id,
            p.title as property_name,
            b.guest_id,
            g.full_name as guest_name,
            b.host_id,
            h.full_name as host_name,
            b.check_in_date,
            b.check_out_date,
            b.total_guests,
            b.total_price,
            b.status,
            b.created_at,
            br.can_review
        FROM bookings b
        JOIN properties p ON b.property_id = p.id
        JOIN users g ON b.guest_id = g.id
        JOIN users h ON b.host_id = h.id
        LEFT JOIN booking_reviews br ON b.id = br.booking_id
    ";
    
    $params = [];
    $param_types = "";
} else {
    sendJSON([
        'success' => false,
        'message' => 'Invalid user role'
    ]);
}

// Add status filter if not 'all'
if ($type !== 'all') {
    $query .= " AND b.status = ?";
    $params[] = $type;
    $param_types .= "s";
}

// Order by created date descending
$query .= " ORDER BY b.created_at DESC";

// Prepare and execute query
$stmt = $conn->prepare($query);

if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

if ($params) {
    $stmt->bind_param($param_types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$bookings = [];
while ($row = $result->fetch_assoc()) {
    $bookings[] = $row;
}

$stmt->close();

// For guest role, verify can_review status based on checkout date
if ($user_role === 'guest') {
    foreach ($bookings as &$booking) {
        // Only allow review if booking is confirmed, can_review is 1, and checkout date has passed
        if ($booking['status'] === 'confirmed' && $booking['can_review'] == 1 && strtotime($booking['check_out_date']) < time()) {
            $booking['can_review'] = 1;
        } else {
            $booking['can_review'] = 0;
        }
    }
}

// Log the raw data for debugging
error_log("=== BOOKINGS LIST DEBUG ===");
error_log("User ID: " . $user_id);
error_log("User Role: " . $user_role);
error_log("Total bookings: " . count($bookings));
if (count($bookings) > 0) {
    error_log("First booking data: " . json_encode($bookings[0], JSON_PRETTY_PRINT));
    error_log("First booking field names: " . implode(", ", array_keys($bookings[0])));
}
error_log("=== END DEBUG ===");

$conn->close();

sendJSON([
    'success' => true,
    'count' => count($bookings),
    'bookings' => $bookings,
    'debug_info' => [
        'user_id' => $user_id,
        'user_role' => $user_role,
        'session_role' => $_SESSION['user_role'] ?? 'NOT SET',
        'all_session_keys' => array_keys($_SESSION)
    ]
]);
?>
