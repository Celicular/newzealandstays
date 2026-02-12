<?php
header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

session_start();

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get request data
$data = json_decode(file_get_contents("php://input"), true);

$host_id = intval($data['host_id'] ?? 0);
$is_paid = intval($data['is_paid'] ?? 0);
$notes = $data['notes'] ?? '';

if (!$host_id) {
    echo json_encode(['success' => false, 'message' => 'Host ID is required']);
    exit;
}

try {
    // Verify host exists
    $stmt = $conn->prepare("SELECT id, full_name, email FROM users WHERE id = ? AND role = 'host'");
    $stmt->bind_param("i", $host_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Host not found']);
        exit;
    }

    $host = $result->fetch_assoc();

    // Common fields
    $package_type = 'basic';
    $package_name = 'Basic Package';

    // CASE 1: Host PAID
    if ($is_paid == 1) {

        $payment_date = date('Y-m-d H:i:s');

        $stmt = $conn->prepare("
            INSERT INTO host_packages (
                host_id, package_type, package_name, is_paid, payment_date, notes, updated_at
            )
            VALUES (?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                package_type = ?, 
                package_name = ?, 
                is_paid = ?, 
                payment_date = ?, 
                notes = ?, 
                updated_at = NOW()
        ");

        $stmt->bind_param(
            "ississsisss",
            // INSERT
            $host_id, $package_type, $package_name, $is_paid, $payment_date, $notes,
            // UPDATE
            $package_type, $package_name, $is_paid, $payment_date, $notes
        );

    } 
    // CASE 2: Host NOT PAID
    else {

        $stmt = $conn->prepare("
            INSERT INTO host_packages (
                host_id, package_type, package_name, is_paid, notes, updated_at
            )
            VALUES (?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                package_type = ?, 
                package_name = ?, 
                is_paid = ?, 
                notes = ?, 
                updated_at = NOW()
        ");

        $stmt->bind_param(
            "ississsiss",
            // INSERT
            $host_id, $package_type, $package_name, $is_paid, $notes,
            // UPDATE
            $package_type, $package_name, $is_paid, $notes
        );
    }

    // Execute query
    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Payment status updated successfully',
        'host' => $host,
        'is_paid' => $is_paid
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>
