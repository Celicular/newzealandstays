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
$title = sanitizeInput($data['title'] ?? '');
$description = sanitizeInput($data['description'] ?? '');
$iconType = sanitizeInput($data['icon_type'] ?? 'star');

if ($hostId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: host_id required']);
}

if ($propertyId <= 0) {
    sendJSON(['success' => false, 'message' => 'Property ID is required']);
}

if (!$title) {
    sendJSON(['success' => false, 'message' => 'Title is required']);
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

// Get max order
$stmt = $conn->prepare("SELECT MAX(highlight_order) as max_order FROM property_highlights WHERE property_id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$highlightOrder = ($row['max_order'] ?? 0) + 1;
$stmt->close();

$stmt = $conn->prepare("INSERT INTO property_highlights (property_id, title, description, icon_type, highlight_order) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param('isssi', $propertyId, $title, $description, $iconType, $highlightOrder);
$stmt->execute();
$highlightId = $conn->insert_id;
$stmt->close();

// Update JSON highlights list
$stmt = $conn->prepare("SELECT id, title, description, icon_type, highlight_order FROM property_highlights WHERE property_id = ? ORDER BY highlight_order ASC");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$highlights = [];
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $highlights[] = [
        'id' => intval($row['id']),
        'title' => $row['title'],
        'description' => $row['description'],
        'icon_type' => $row['icon_type'],
        'highlight_order' => intval($row['highlight_order'])
    ];
}
$stmt->close();
PropertyJsonManager::updatePropertyJson($propertyId, ['highlights' => $highlights]);

sendJSON(['success' => true, 'message' => 'Highlight added successfully', 'highlight_id' => $highlightId]);
?>