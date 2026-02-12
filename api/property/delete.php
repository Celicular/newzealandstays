<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

$data = json_decode(file_get_contents('php://input'), true);
$hostId = $_SESSION['host_id'] ?? 0;
$propertyId = intval($data['id'] ?? 0);

if ($hostId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: host_id required']);
}

if ($propertyId <= 0) {
    sendJSON(['success' => false, 'message' => 'Property ID is required']);
}

// Verify host exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'host'");
$stmt->bind_param('i', $hostId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Invalid host']);
}
$stmt->close();

// Verify ownership
$stmt = $conn->prepare("SELECT host_id FROM properties WHERE id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Property not found']);
}

$prop = $result->fetch_assoc();
if ($prop['host_id'] !== $hostId) {
    sendJSON(['success' => false, 'message' => 'Unauthorized']);
}
$stmt->close();

$conn->begin_transaction();

try {
    // Get images to delete files
    $stmt = $conn->prepare("SELECT file_name FROM property_images WHERE property_id = ?");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $filepath = UPLOADS_DIR . $row['file_name'];
        if (file_exists($filepath)) {
            unlink($filepath);
        }
    }
    $stmt->close();

    // Delete related records
    $stmt = $conn->prepare("DELETE FROM property_images WHERE property_id = ?");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM property_amenities WHERE property_id = ?");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM property_highlights WHERE property_id = ?");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM nearby_landmarks WHERE property_id = ?");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM property_reviews WHERE property_id = ?");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM property_details WHERE property_id = ?");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM property_pricing WHERE property_id = ?");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $stmt->close();

    // Delete property
    $stmt = $conn->prepare("DELETE FROM properties WHERE id = ?");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $stmt->close();

    $conn->commit();
    
    // Delete JSON file
    PropertyJsonManager::deletePropertyJson($propertyId);
    
    sendJSON(['success' => true, 'message' => 'Property deleted successfully']);
} catch (Exception $e) {
    $conn->rollback();
    sendJSON(['success' => false, 'message' => 'Error deleting property: ' . $e->getMessage()]);
}
?>