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
$imageId = intval($data['image_id'] ?? 0);

if ($hostId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: host_id required']);
}

if ($imageId <= 0) {
    sendJSON(['success' => false, 'message' => 'Image ID is required']);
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

// Get image details
$stmt = $conn->prepare("
    SELECT pi.file_name, pi.property_id, p.host_id 
    FROM property_images pi
    JOIN properties p ON pi.property_id = p.id
    WHERE pi.id = ?
");
$stmt->bind_param('i', $imageId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Image not found']);
}

$image = $result->fetch_assoc();
if ($image['host_id'] !== $hostId) {
    sendJSON(['success' => false, 'message' => 'Unauthorized']);
}
$stmt->close();

// Delete file
$filepath = UPLOADS_DIR . $image['file_name'];
if (file_exists($filepath)) {
    unlink($filepath);
}

// Delete record
$stmt = $conn->prepare("DELETE FROM property_images WHERE id = ?");
$stmt->bind_param('i', $imageId);
$stmt->execute();
$stmt->close();

// Update JSON images list
$stmt = $conn->prepare("SELECT id, image_url, file_name, alt_text, is_primary, image_order FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, image_order ASC");
$stmt->bind_param('i', $image['property_id']);
$stmt->execute();
$images = [];
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $images[] = [
        'id' => intval($row['id']),
        'image_url' => $row['image_url'],
        'file_name' => $row['file_name'],
        'alt_text' => $row['alt_text'],
        'is_primary' => intval($row['is_primary']),
        'image_order' => intval($row['image_order'])
    ];
}
$stmt->close();
PropertyJsonManager::updatePropertyJson($image['property_id'], ['images' => $images]);

sendJSON(['success' => true, 'message' => 'Image deleted successfully']);
?>