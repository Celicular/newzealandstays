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
    $query = "SELECT u.id, u.full_name, u.email, u.phone, u.role, u.current_package,
                     u.is_verified, u.created_at,
                     COALESCE(hp.is_paid, 0) as is_paid,
                     COUNT(DISTINCT CASE WHEN u.role = 'host' THEN p.id END) as properties_count,
                     COUNT(DISTINCT CASE WHEN u.role = 'guest' THEN b.id END) as bookings_count
              FROM users u
              LEFT JOIN properties p ON u.id = p.host_id
              LEFT JOIN bookings b ON u.id = b.guest_id
              LEFT JOIN host_packages hp ON u.id = hp.host_id
              WHERE u.role IN ('host', 'guest')
              GROUP BY u.id
              ORDER BY u.created_at DESC";

    $result = $conn->query($query);
    $users = [];
    
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }

    // Get breakdowns
    $resultByRole = $conn->query("SELECT role, COUNT(*) as count FROM users WHERE role IN ('host', 'guest') GROUP BY role");
    $byRole = [];
    while ($row = $resultByRole->fetch_assoc()) {
        $byRole[$row['role']] = (int)$row['count'];
    }

    sendJSON([
        'success' => true,
        'data' => $users,
        'total' => count($users),
        'by_role' => $byRole
    ]);
} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => $e->getMessage()]);
}


?>
