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
    $query = "SELECT hp.id, hp.host_id, hp.package_type, hp.is_paid, hp.price,
                     hp.transaction_id, hp.payment_method, hp.created_at,
                     u.full_name as host_name, u.email as host_email
              FROM host_packages hp
              JOIN users u ON hp.host_id = u.id
              ORDER BY hp.created_at DESC";

    $result = $conn->query($query);
    $payments = [];
    
    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
    }

    // Calculate totals
    $resultTotals = $conn->query("SELECT 
                                   SUM(CASE WHEN is_paid = 1 THEN 1 ELSE 0 END) as paid_count,
                                   SUM(CASE WHEN is_paid = 0 THEN 1 ELSE 0 END) as unpaid_count,
                                   SUM(CASE WHEN is_paid = 1 THEN price ELSE 0 END) as total_amount
                                   FROM host_packages");
    $totals = $resultTotals->fetch_assoc();

    sendJSON([
        'success' => true,
        'data' => $payments,
        'total' => count($payments),
        'summary' => [
            'paid_count' => (int)$totals['paid_count'],
            'unpaid_count' => (int)$totals['unpaid_count'],
            'total_revenue' => (float)$totals['total_amount']
        ]
    ]);
} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => $e->getMessage()]);
}


?>
