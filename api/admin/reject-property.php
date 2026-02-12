<?php
header('Content-Type: application/json');
session_start();
require_once '../config.php';
require_once '../helpers/EmailSender.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

$adminId = $_SESSION['admin_id'] ?? 0;
if ($adminId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Admin login required']);
}

// Verify admin exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'admin'");
$stmt->bind_param('i', $adminId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Invalid admin']);
}
$stmt->close();

$data = json_decode(file_get_contents('php://input'), true);
$reason = sanitizeInput($data['rejection_reason'] ?? '');

if (!$reason) {
    sendJSON(['success' => false, 'message' => 'Rejection reason is required']);
}

// Handle both single and bulk rejection
$propertyIds = [];
if (isset($data['property_ids']) && is_array($data['property_ids'])) {
    // Bulk rejection
    $propertyIds = array_map('intval', $data['property_ids']);
} elseif (isset($data['property_id'])) {
    // Single rejection (backward compatibility)
    $propertyIds = [intval($data['property_id'])];
}

if (empty($propertyIds)) {
    sendJSON(['success' => false, 'message' => 'Property ID(s) required']);
}

$rejectedCount = 0;
$failedCount = 0;

foreach ($propertyIds as $propertyId) {
    if ($propertyId <= 0) {
        $failedCount++;
        continue;
    }

    // Check if property exists
    $stmt = $conn->prepare("SELECT id, status FROM properties WHERE id = ?");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        $stmt->close();
        $failedCount++;
        continue;
    }
    $stmt->close();

    // Get property and host details
    $stmt = $conn->prepare("
        SELECT 
            p.title,
            pd.property_type,
            pd.location_city,
            pd.location_address,
            u.email,
            u.full_name
        FROM properties p
        JOIN property_details pd ON pd.property_id = p.id
        JOIN users u ON p.host_id = u.id
        WHERE p.id = ?
    ");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $propertyData = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Update property status to rejected with reason
    $stmt = $conn->prepare("
        UPDATE properties 
        SET status = 'rejected', rejection_reason = ?, approved_by_admin_id = ?
        WHERE id = ?
    ");
    $stmt->bind_param('sii', $reason, $adminId, $propertyId);

    if ($stmt->execute()) {
        $stmt->close();
        $rejectedCount++;
        
        // Send host rejection email
        if ($propertyData) {
            EmailSender::sendPropertyRejectedEmail(
                $propertyData['email'],
                $propertyData['full_name'],
                $propertyData['title'],
                $reason,
                $propertyId
            );
        }
    } else {
        $stmt->close();
        $failedCount++;
    }
}

sendJSON([
    'success' => $rejectedCount > 0,
    'message' => $rejectedCount > 0 ? "Rejected $rejectedCount propert" . ($rejectedCount > 1 ? "ies" : "y") . ". Host notifications sent." : 'Failed to reject properties',
    'rejected_count' => $rejectedCount,
    'failed_count' => $failedCount
]);
?>
