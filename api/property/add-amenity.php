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

if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'DELETE'])) {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

$data = json_decode(file_get_contents('php://input'), true);
$hostId = $_SESSION['host_id'] ?? 0;
$propertyId = intval($data['property_id'] ?? 0);
$amenityId = intval($data['amenity_id'] ?? 0);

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($amenityId <= 0) {
        sendJSON(['success' => false, 'message' => 'Amenity ID is required']);
    }

    // Check if already added
    $stmt = $conn->prepare("SELECT id FROM property_amenities WHERE property_id = ? AND amenity_id = ?");
    $stmt->bind_param('ii', $propertyId, $amenityId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        sendJSON(['success' => false, 'message' => 'Amenity already added']);
    }
    $stmt->close();
    
    // Check amenity limits based on package
    $stmt = $conn->prepare("SELECT u.current_package FROM users u WHERE u.id = ?");
    $stmt->bind_param('i', $hostId);
    $stmt->execute();
    $result = $stmt->get_result();
    $userData = $result->fetch_assoc();
    $package = $userData['current_package'] ?? 'basic';
    $stmt->close();
    
    if ($package === 'basic') {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM property_amenities WHERE property_id = ?");
        $stmt->bind_param('i', $propertyId);
        $stmt->execute();
        $result = $stmt->get_result();
        $countResult = $result->fetch_assoc();
        $amenityCount = $countResult['count'];
        $stmt->close();
        
        if ($amenityCount >= 15) {
            sendJSON(['success' => false, 'message' => 'Basic package allows maximum 15 amenities. Upgrade to Premium for unlimited amenities.', 'code' => 'amenity_limit', 'limit' => 15, 'current' => $amenityCount]);
        }
    }

    $stmt = $conn->prepare("INSERT INTO property_amenities (property_id, amenity_id) VALUES (?, ?)");
    $stmt->bind_param('ii', $propertyId, $amenityId);
    $stmt->execute();
    $stmt->close();

    // Update JSON amenities list
    $stmt = $conn->prepare("SELECT a.id as amenity_id, a.name, a.icon FROM amenities a JOIN property_amenities pa ON a.id = pa.amenity_id WHERE pa.property_id = ? ORDER BY a.name ASC");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $amenities = [];
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $amenities[] = [
            'amenity_id' => intval($row['amenity_id']),
            'name' => $row['name'],
            'icon' => $row['icon']
        ];
    }
    $stmt->close();
    PropertyJsonManager::updatePropertyJson($propertyId, ['amenities' => $amenities]);

    sendJSON(['success' => true, 'message' => 'Amenity added successfully']);
} else {
    $stmt = $conn->prepare("DELETE FROM property_amenities WHERE property_id = ? AND amenity_id = ?");
    $stmt->bind_param('ii', $propertyId, $amenityId);
    $stmt->execute();
    $stmt->close();

    // Update JSON amenities list
    $stmt = $conn->prepare("SELECT a.id as amenity_id, a.name, a.icon FROM amenities a JOIN property_amenities pa ON a.id = pa.amenity_id WHERE pa.property_id = ? ORDER BY a.name ASC");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $amenities = [];
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $amenities[] = [
            'amenity_id' => intval($row['amenity_id']),
            'name' => $row['name'],
            'icon' => $row['icon']
        ];
    }
    $stmt->close();
    PropertyJsonManager::updatePropertyJson($propertyId, ['amenities' => $amenities]);

    sendJSON(['success' => true, 'message' => 'Amenity removed successfully']);
}
?>