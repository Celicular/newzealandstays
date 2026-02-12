<?php
// ========================
// DEBUG BOOKING DETAILS
// ========================
// Temporarily check what data exists for a specific booking

header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if (!isset($_GET['booking_id'])) {
    sendJSON(['success' => false, 'message' => 'booking_id required']);
}

$booking_id = intval($_GET['booking_id']);

// Get all booking data
$query = "
    SELECT 
        b.*,
        p.title as property_name,
        g.id as guest_id, g.full_name, g.email, g.is_verified,
        gd.id as gd_id, gd.phone, gd.address, gd.city, gd.pin_code, gd.country, gd.bio,
        bd.id as bd_id, bd.adults_count, bd.children_count, bd.infants_count, bd.pets_count, bd.male_guests, bd.female_guests, bd.special_requests, bd.guest_notes,
        bp.id as bp_id, bp.payment_method, bp.payment_status, bp.transaction_id
    FROM bookings b
    JOIN properties p ON b.property_id = p.id
    JOIN users g ON b.guest_id = g.id
    LEFT JOIN guest_details gd ON g.id = gd.user_id
    LEFT JOIN booking_details bd ON b.id = bd.booking_id
    LEFT JOIN booking_payment bp ON b.id = bp.booking_id
    WHERE b.id = ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if (!$row) {
    sendJSON(['success' => false, 'message' => 'Booking not found']);
}

// Check each table independently
$debug = [
    'booking' => $row,
    'tables_with_data' => [
        'bookings' => $row['b.id'] ? 'YES' : 'NO',
        'guest_details_record_exists' => $row['gd_id'] ? 'YES' : 'NO',
        'booking_details_record_exists' => $row['bd_id'] ? 'YES' : 'NO',
        'booking_payment_record_exists' => $row['bp_id'] ? 'YES' : 'NO',
    ],
    'null_fields' => []
];

// Check which fields are NULL
$nullFields = [];
foreach ($row as $key => $value) {
    if ($value === null) {
        $nullFields[] = $key;
    }
}
$debug['null_fields'] = $nullFields;

sendJSON([
    'success' => true,
    'debug' => $debug
]);

$conn->close();
?>
