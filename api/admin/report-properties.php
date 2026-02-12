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
    $query = "SELECT 
        p.id,
        p.title,
        p.status,
        pp.base_price,
        pp.currency,
        pp.weekly_discount,
        pp.monthly_discount,
        pp.cancellation_policy,
        p.created_at,
        
        u.full_name AS host_name,
        u.email AS host_email,

        COUNT(b.id) AS total_bookings,
        SUM(CASE WHEN b.status = 'completed' THEN 1 ELSE 0 END) AS completed_bookings

    FROM properties p
    JOIN users u 
        ON p.host_id = u.id
    LEFT JOIN bookings b 
        ON p.id = b.property_id
    LEFT JOIN property_pricing pp 
        ON pp.property_id = p.id

    GROUP BY p.id
    ORDER BY p.created_at DESC;";

    $result = $conn->query($query);
    $properties = [];
    
    while ($row = $result->fetch_assoc()) {
        $properties[] = $row;
    }

    sendJSON([
        'success' => true,
        'data' => $properties,
        'total' => count($properties),
        'by_status' => getStatusBreakdown($conn)
    ]);
} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => $e->getMessage()]);
}

function getStatusBreakdown($conn) {
    $result = $conn->query("SELECT status, COUNT(*) as count FROM properties GROUP BY status");
    $breakdown = [];
    while ($row = $result->fetch_assoc()) {
        $breakdown[$row['status']] = (int)$row['count'];
    }
    return $breakdown;
}


?>
