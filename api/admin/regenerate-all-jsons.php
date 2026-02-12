<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';

session_start();

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Check admin authentication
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

// Get all property IDs
$stmt = $conn->prepare("SELECT id FROM properties ORDER BY id ASC");
$stmt->execute();
$result = $stmt->get_result();
$propertyIds = [];
while ($row = $result->fetch_assoc()) {
    $propertyIds[] = intval($row['id']);
}
$stmt->close();

if (empty($propertyIds)) {
    sendJSON([
        'success' => true,
        'message' => 'No properties found to regenerate',
        'data' => [
            'total_properties' => 0,
            'regenerated' => 0,
            'failed' => 0
        ]
    ]);
}

// Regenerate JSON for each property
$regeneratedCount = 0;
$failedCount = 0;
$failedIds = [];

foreach ($propertyIds as $propertyId) {
    try {
        $propertyComplete = PropertyJsonManager::getPropertyComplete($propertyId, $conn);
        
        if ($propertyComplete && PropertyJsonManager::savePropertyJson($propertyId, $propertyComplete)) {
            $regeneratedCount++;
        } else {
            $failedCount++;
            $failedIds[] = $propertyId;
        }
    } catch (Exception $e) {
        error_log("Error regenerating property {$propertyId}: " . $e->getMessage());
        $failedCount++;
        $failedIds[] = $propertyId;
    }
}

sendJSON([
    'success' => true,
    'message' => "Successfully regenerated all property JSONs. {$regeneratedCount} updated, {$failedCount} failed.",
    'data' => [
        'total_properties' => count($propertyIds),
        'regenerated' => $regeneratedCount,
        'failed' => $failedCount,
        'failed_ids' => !empty($failedIds) ? $failedIds : null
    ]
]);
?>
