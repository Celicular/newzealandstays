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
    // Total bookings
    $result = $conn->query("SELECT COUNT(*) as count FROM bookings");
    $totalBookings = $result->fetch_assoc()['count'];

    // Total properties
    $result = $conn->query("SELECT COUNT(*) as count FROM properties");
    $totalProperties = $result->fetch_assoc()['count'];

    // Total users
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role IN ('host', 'guest')");
    $totalUsers = $result->fetch_assoc()['count'];

    // Total revenue (sum of all payments)
    $result = $conn->query("SELECT COALESCE(SUM(price), 0) as total FROM host_packages WHERE is_paid = 1");
    $totalRevenue = $result->fetch_assoc()['total'];

    sendJSON([
        'success' => true,
        'data' => [
            'total_bookings' => (int)$totalBookings,
            'total_properties' => (int)$totalProperties,
            'total_users' => (int)$totalUsers,
            'total_revenue' => (float)$totalRevenue
        ]
    ]);
} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => $e->getMessage()]);
}


?>
