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
$propertyId = intval($data['property_id'] ?? 0);
$name = sanitizeInput($data['name'] ?? '');
$description = sanitizeInput($data['description'] ?? '');
$distance = sanitizeInput($data['distance'] ?? '');
// Don't use sanitizeInput for icon_type as it contains Font Awesome classes with spaces/hyphens
// Instead, validate it against known icon types
$iconType = trim($data['icon_type'] ?? 'fas fa-map-marker-alt');

if ($hostId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: host_id required']);
}

if ($propertyId <= 0) {
    sendJSON(['success' => false, 'message' => 'Property ID is required']);
}

if (!$name) {
    sendJSON(['success' => false, 'message' => 'Landmark name is required']);
}

// Verify host exists and get package
$stmt = $conn->prepare("SELECT id, current_package FROM users WHERE id = ? AND role = 'host'");
$stmt->bind_param('i', $hostId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Invalid host']);
}
$hostUser = $result->fetch_assoc();
$package = $hostUser['current_package'] ?? 'basic';
$stmt->close();

// Basic users cannot add landmarks
if ($package === 'basic' || !$package) {
    sendJSON(['success' => false, 'message' => 'Landmarks are only available with Premium package. Please upgrade to add nearby landmarks.', 'code' => 'premium_feature', 'feature' => 'landmarks']);
}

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

// Get max order
$stmt = $conn->prepare("SELECT MAX(landmark_order) as max_order FROM nearby_landmarks WHERE property_id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$landmarkOrder = ($row['max_order'] ?? 0) + 1;
$stmt->close();

$stmt = $conn->prepare("INSERT INTO nearby_landmarks (property_id, name, description, distance, icon_type, landmark_order) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param('issssi', $propertyId, $name, $description, $distance, $iconType, $landmarkOrder);
$stmt->execute();
$landmarkId = $conn->insert_id;
$stmt->close();

// Update JSON landmarks list
$stmt = $conn->prepare("SELECT id, name, description, distance, icon_type, landmark_order FROM nearby_landmarks WHERE property_id = ? ORDER BY landmark_order ASC");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$landmarks = [];
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $landmarks[] = [
        'id' => intval($row['id']),
        'name' => $row['name'],
        'description' => $row['description'],
        'distance' => $row['distance'],
        'icon_type' => $row['icon_type'],
        'landmark_order' => intval($row['landmark_order'])
    ];
}
$stmt->close();
PropertyJsonManager::updatePropertyJson($propertyId, ['landmarks' => $landmarks]);

sendJSON(['success' => true, 'message' => 'Landmark added successfully', 'landmark_id' => $landmarkId]);
?>