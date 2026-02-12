<?php
header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Check admin authentication
session_start();
if (!isset($_SESSION['admin_id'])) {
    sendJSON(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $query = "SELECT b.id, b.guest_id, b.property_id, b.status, b.check_in_date, b.check_out_date,
                     b.total_price, b.created_at,
                     u.full_name as guest_name, u.email as guest_email,
                     p.title as property_name
              FROM bookings b
              JOIN users u ON b.guest_id = u.id
              JOIN properties p ON b.property_id = p.id
              ORDER BY b.created_at DESC";

    $result = $conn->query($query);
    $bookings = [];
    
    while ($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }

    sendJSON([
        'success' => true,
        'data' => $bookings,
        'total' => count($bookings),
        'by_status' => getStatusBreakdown($conn)
    ]);
} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => $e->getMessage()]);
}

function getStatusBreakdown($conn) {
    $result = $conn->query("SELECT status, COUNT(*) as count FROM bookings GROUP BY status");
    $breakdown = [];
    while ($row = $result->fetch_assoc()) {
        $breakdown[$row['status']] = (int)$row['count'];
    }
    return $breakdown;
}


?>
