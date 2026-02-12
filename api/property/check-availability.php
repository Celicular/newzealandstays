<?php
// ========================
// PROPERTY AVAILABILITY CHECK ENDPOINT
// ========================
// Returns unavailable dates and properties for date ranges

header('Content-Type: application/json');
require_once '../config.php';

try {
    $check_in = isset($_GET['check_in']) ? sanitizeInput($_GET['check_in']) : null;
    $check_out = isset($_GET['check_out']) ? sanitizeInput($_GET['check_out']) : null;

    if (!$check_in || !$check_out) {
        sendJSON([
            'success' => false,
            'message' => 'Check-in and check-out dates are required'
        ]);
    }

    // Get database connection (lazy - only when needed)
    $conn = getDBConnection();
    if (!$conn) {
        sendJSON([
            'success' => false,
            'message' => 'Database connection failed'
        ]);
    }

    // Get all properties with booked dates during this period
    $query = "
        SELECT 
            p.id,
            p.title,
            b.check_in_date,
            b.check_out_date,
            b.status
        FROM properties p
        LEFT JOIN bookings b ON p.id = b.property_id 
            AND b.status IN ('confirmed', 'pending')
            AND (
                (b.check_in_date <= ? AND b.check_out_date > ?)
                OR (b.check_in_date < ? AND b.check_out_date >= ?)
                OR (b.check_in_date >= ? AND b.check_out_date <= ?)
            )
        WHERE p.status = 'approved'
        ORDER BY p.id, b.check_in_date
    ";

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        throw new Exception("Database error: " . $conn->error);
    }

    $stmt->bind_param("ssssss", $check_out, $check_in, $check_out, $check_in, $check_in, $check_out);
    $stmt->execute();
    $result = $stmt->get_result();

    $unavailable_properties = [];
    $available_properties = [];
    $properties_with_conflicts = [];

    while ($row = $result->fetch_assoc()) {
        if ($row['check_in_date'] !== null) {
            // This property has a booking conflict
            if (!isset($properties_with_conflicts[$row['id']])) {
                $properties_with_conflicts[$row['id']] = [];
            }
            $properties_with_conflicts[$row['id']][] = [
                'check_in' => $row['check_in_date'],
                'check_out' => $row['check_out_date'],
                'status' => $row['status']
            ];
        } else {
            // Property is available
            $available_properties[$row['id']] = $row['title'];
        }
    }

    $stmt->close();

    sendJSON([
        'success' => true,
        'check_in' => $check_in,
        'check_out' => $check_out,
        'available_properties' => count($available_properties),
        'unavailable_properties' => count($properties_with_conflicts),
        'properties_with_conflicts' => $properties_with_conflicts
    ]);

} catch (Exception $e) {
    error_log("Error in check-availability.php: " . $e->getMessage());
    http_response_code(500);
    sendJSON([
        'success' => false,
        'message' => 'Error checking availability'
    ]);
}
?>
