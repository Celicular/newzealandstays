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

$role = $_GET['role'] ?? '';
$search = $_GET['search'] ?? '';
$payment_status = $_GET['payment_status'] ?? '';

// Build query
$query = "SELECT u.id, u.full_name, u.email, u.phone, u.role, u.current_package, u.is_verified, u.otp, u.otp_created_at, u.created_at,
                 COALESCE(hp.is_paid, 0) as is_paid
          FROM users u
          LEFT JOIN host_packages hp ON u.id = hp.host_id
          WHERE 1=1";

// Add role filter
if ($role && in_array($role, ['host', 'guest', 'admin'])) {
    $query .= " AND u.role = '" . $conn->real_escape_string($role) . "'";
}

// Add payment status filter (only for hosts)
if ($payment_status) {
    if ($payment_status === 'paid') {
        $query .= " AND COALESCE(hp.is_paid, 0) = 1";
    } else if ($payment_status === 'unpaid') {
        $query .= " AND COALESCE(hp.is_paid, 0) = 0";
    }
}

// Add search filter
if ($search) {
    $searchTerm = $conn->real_escape_string($search);
    $query .= " AND (u.full_name LIKE '%$searchTerm%' 
               OR u.email LIKE '%$searchTerm%' 
               OR u.phone LIKE '%$searchTerm%')";
}

$query .= " ORDER BY u.created_at DESC";

try {
    $result = $conn->query($query);
    
    if (!$result) {
        sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit;
    }

    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }

    sendJSON([
        'success' => true,
        'data' => $users,
        'total' => count($users)
    ]);
} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => $e->getMessage()]);
}

?>
