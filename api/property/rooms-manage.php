<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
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

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

// Authenticate
$hostId = $_SESSION['host_id'] ?? 0;
if (!$hostId) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: host_id required']);
}

$propertyId = intval($data['property_id'] ?? 0);
if (!$propertyId) {
    sendJSON(['success' => false, 'message' => 'Property ID is required']);
}

$action = sanitizeInput($data['action'] ?? '');
if (!$action) {
    sendJSON(['success' => false, 'message' => 'Action is required']);
}

// Verify property exists and host owns it
$stmt = $conn->prepare("SELECT id, host_id FROM properties WHERE id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Property not found']);
}
$property = $result->fetch_assoc();
if ($property['host_id'] !== $hostId) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: You do not own this property']);
}
$stmt->close();

// Get current rooms data - Load from JSON first, fallback to database
function getRoomsData($propertyId, $conn) {
    // Try to load from JSON file first
    $jsonData = PropertyJsonManager::loadPropertyJson($propertyId);
    
    if ($jsonData && isset($jsonData['rooms'])) {
        return [
            'bedrooms' => $jsonData['rooms']['bedrooms']['items'] ?? [],
            'bathrooms' => $jsonData['rooms']['bathrooms']['items'] ?? []
        ];
    }
    
    // Fallback to database
    $stmt = $conn->prepare("SELECT bedrooms_json, bathrooms_json FROM property_rooms WHERE property_id = ?");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    
    if ($result->num_rows === 0) {
        return ['bedrooms' => [], 'bathrooms' => []];
    }
    
    $row = $result->fetch_assoc();
    return [
        'bedrooms' => json_decode($row['bedrooms_json'] ?? '[]', true) ?: [],
        'bathrooms' => json_decode($row['bathrooms_json'] ?? '[]', true) ?: []
    ];
}

// Save rooms data back to database AND JSON file
function saveRoomsData($propertyId, $bedrooms, $bathrooms, $conn) {
    $bedroomsJson = json_encode($bedrooms);
    $bathroomsJson = json_encode($bathrooms);
    
    // Update database
    $stmt = $conn->prepare("UPDATE property_rooms SET bedrooms_json = ?, bathrooms_json = ?, updated_at = NOW() WHERE property_id = ?");
    $stmt->bind_param('ssi', $bedroomsJson, $bathroomsJson, $propertyId);
    $dbResult = $stmt->execute();
    $stmt->close();
    
    // Update JSON file
    $propertyComplete = PropertyJsonManager::getPropertyComplete($propertyId, $conn);
    if ($propertyComplete) {
        PropertyJsonManager::savePropertyJson($propertyId, $propertyComplete);
    }
    
    return $dbResult;
}

try {
    $roomsData = getRoomsData($propertyId, $conn);
    
    switch ($action) {
        case 'add_bedroom':
            $type = sanitizeInput($data['type'] ?? 'Standard Bedroom');
            $description = sanitizeInput($data['description'] ?? '');
            
            if (!$description) {
                sendJSON(['success' => false, 'message' => 'Bedroom description is required']);
            }
            
            $newBedroom = [
                'id' => time() . '_' . rand(1000, 9999),
                'type' => $type,
                'description' => $description,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $roomsData['bedrooms'][] = $newBedroom;
            saveRoomsData($propertyId, $roomsData['bedrooms'], $roomsData['bathrooms'], $conn);
            
            sendJSON(['success' => true, 'message' => 'Bedroom added successfully', 'data' => $newBedroom]);
            break;

        case 'update_bedroom':
            $bedroomId = sanitizeInput($data['bedroom_id'] ?? '');
            $type = sanitizeInput($data['type'] ?? 'Standard Bedroom');
            $description = sanitizeInput($data['description'] ?? '');
            
            if (!$bedroomId) {
                sendJSON(['success' => false, 'message' => 'Bedroom ID is required']);
            }
            if (!$description) {
                sendJSON(['success' => false, 'message' => 'Bedroom description is required']);
            }
            
            $found = false;
            foreach ($roomsData['bedrooms'] as &$br) {
                if ($br['id'] === $bedroomId) {
                    $br['type'] = $type;
                    $br['description'] = $description;
                    $br['updated_at'] = date('Y-m-d H:i:s');
                    $found = true;
                    break;
                }
            }
            
            if (!$found) {
                sendJSON(['success' => false, 'message' => 'Bedroom not found']);
            }
            
            saveRoomsData($propertyId, $roomsData['bedrooms'], $roomsData['bathrooms'], $conn);
            sendJSON(['success' => true, 'message' => 'Bedroom updated successfully']);
            break;

        case 'delete_bedroom':
            $bedroomId = sanitizeInput($data['bedroom_id'] ?? '');
            
            if (!$bedroomId) {
                sendJSON(['success' => false, 'message' => 'Bedroom ID is required']);
            }
            
            $roomsData['bedrooms'] = array_filter($roomsData['bedrooms'], function($b) use ($bedroomId) {
                return $b['id'] !== $bedroomId;
            });
            
            saveRoomsData($propertyId, array_values($roomsData['bedrooms']), $roomsData['bathrooms'], $conn);
            sendJSON(['success' => true, 'message' => 'Bedroom deleted successfully']);
            break;

        case 'add_bathroom':
            $type = sanitizeInput($data['type'] ?? 'Standard Bathroom');
            $description = sanitizeInput($data['description'] ?? '');
            
            if (!$description) {
                sendJSON(['success' => false, 'message' => 'Bathroom description is required']);
            }
            
            $newBathroom = [
                'id' => time() . '_' . rand(1000, 9999),
                'type' => $type,
                'description' => $description,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $roomsData['bathrooms'][] = $newBathroom;
            saveRoomsData($propertyId, $roomsData['bedrooms'], $roomsData['bathrooms'], $conn);
            
            sendJSON(['success' => true, 'message' => 'Bathroom added successfully', 'data' => $newBathroom]);
            break;

        case 'update_bathroom':
            $bathroomId = sanitizeInput($data['bathroom_id'] ?? '');
            $type = sanitizeInput($data['type'] ?? 'Standard Bathroom');
            $description = sanitizeInput($data['description'] ?? '');
            
            if (!$bathroomId) {
                sendJSON(['success' => false, 'message' => 'Bathroom ID is required']);
            }
            if (!$description) {
                sendJSON(['success' => false, 'message' => 'Bathroom description is required']);
            }
            
            $found = false;
            foreach ($roomsData['bathrooms'] as &$br) {
                if ($br['id'] === $bathroomId) {
                    $br['type'] = $type;
                    $br['description'] = $description;
                    $br['updated_at'] = date('Y-m-d H:i:s');
                    $found = true;
                    break;
                }
            }
            
            if (!$found) {
                sendJSON(['success' => false, 'message' => 'Bathroom not found']);
            }
            
            saveRoomsData($propertyId, $roomsData['bedrooms'], $roomsData['bathrooms'], $conn);
            sendJSON(['success' => true, 'message' => 'Bathroom updated successfully']);
            break;

        case 'delete_bathroom':
            $bathroomId = sanitizeInput($data['bathroom_id'] ?? '');
            
            if (!$bathroomId) {
                sendJSON(['success' => false, 'message' => 'Bathroom ID is required']);
            }
            
            $roomsData['bathrooms'] = array_filter($roomsData['bathrooms'], function($b) use ($bathroomId) {
                return $b['id'] !== $bathroomId;
            });
            
            saveRoomsData($propertyId, $roomsData['bedrooms'], array_values($roomsData['bathrooms']), $conn);
            sendJSON(['success' => true, 'message' => 'Bathroom deleted successfully']);
            break;

        case 'get_all':
            // Return all rooms data
            sendJSON(['success' => true, 'data' => $roomsData]);
            break;

        default:
            sendJSON(['success' => false, 'message' => 'Unknown action: ' . $action]);
    }

} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

?>
