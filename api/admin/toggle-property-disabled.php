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
$propertyId = intval($data['property_id'] ?? 0);
$action = strtolower(trim($data['action'] ?? ''));

if ($propertyId <= 0) {
    sendJSON(['success' => false, 'message' => 'Property ID required']);
}

if (!in_array($action, ['disable', 'enable'])) {
    sendJSON(['success' => false, 'message' => 'Invalid action. Must be "disable" or "enable"']);
}

// Check if property exists
$stmt = $conn->prepare("SELECT id, is_disabled FROM properties WHERE id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Property not found']);
}
$propertyRow = $result->fetch_assoc();
$stmt->close();

// Determine new disabled state
$newDisabledState = ($action === 'disable') ? 1 : 0;

// Update property status in database
$stmt = $conn->prepare("
    UPDATE properties 
    SET is_disabled = ?, updated_at = NOW()
    WHERE id = ?
");
$stmt->bind_param('ii', $newDisabledState, $propertyId);

if ($stmt->execute()) {
    $stmt->close();
    
    // Regenerate and save JSON file with updated status
    $propertyComplete = PropertyJsonManager::getPropertyComplete($propertyId, $conn);
    if ($propertyComplete) {
        PropertyJsonManager::savePropertyJson($propertyId, $propertyComplete);
    }
    
    $actionText = $action === 'disable' ? 'disabled' : 'enabled';
    sendJSON([
        'success' => true, 
        'message' => "Property {$actionText} successfully",
        'data' => [
            'property_id' => $propertyId,
            'is_disabled' => $newDisabledState,
            'action' => $action
        ]
    ]);
} else {
    sendJSON(['success' => false, 'message' => 'Failed to update property']);
}
?>
