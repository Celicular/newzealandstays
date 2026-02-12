<?php
header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$propertyId = intval($_GET['id'] ?? 1);

// Get booked dates for this property
$bookedDates = [];
$query = "SELECT check_in_date, check_out_date, status FROM bookings WHERE property_id = ? ORDER BY check_in_date ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();

$bookings = [];
while ($row = $result->fetch_assoc()) {
    $bookings[] = $row;
    // Generate array of all dates between check-in and check-out
    $startDate = new DateTime($row['check_in_date']);
    $endDate = new DateTime($row['check_out_date']);
    $currentDate = clone $startDate;
    
    while ($currentDate < $endDate) {
        $bookedDates[] = $currentDate->format('Y-m-d');
        $currentDate->modify('+1 day');
    }
}
$stmt->close();

$finalBookedDates = array_values(array_unique($bookedDates));

echo json_encode([
    'property_id' => $propertyId,
    'raw_bookings' => $bookings,
    'booked_dates' => $finalBookedDates,
    'count' => count($finalBookedDates),
    'debug_info' => [
        'bookings_found' => count($bookings),
        'total_booked_dates' => count($finalBookedDates),
        'first_booked' => $finalBookedDates[0] ?? null,
        'last_booked' => end($finalBookedDates) ?: null
    ]
], JSON_PRETTY_PRINT);
?>
