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

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

$propertyId = intval($_GET['id'] ?? 0);
if (!$propertyId) {
    sendJSON(['success' => false, 'message' => 'Property ID is required']);
}

try {
    // Try to load from JSON file first (faster and more reliable)
    $propertyJson = PropertyJsonManager::loadPropertyJson($propertyId);
    
    if ($propertyJson) {
        // Return data from JSON with rooms information
        $responseData = [
            'id' => $propertyJson['id'],
            'title' => $propertyJson['title'],
            'description' => $propertyJson['description'],
            'property_type' => $propertyJson['property_type'],
            'host_id' => $propertyJson['host_id'],
            'property_details' => [
                'bedrooms' => intval($propertyJson['property_details']['bedrooms'] ?? 0),
                'bathrooms' => intval($propertyJson['property_details']['bathrooms'] ?? 0),
                'guests_max' => intval($propertyJson['property_details']['guests_max'] ?? 0)
            ],
            'rooms' => $propertyJson['rooms'] ?? []
        ];
        
        sendJSON(['success' => true, 'data' => $responseData, 'source' => 'json']);
        return;
    }
    
    // Fallback to database if JSON not found
    $stmt = $conn->prepare("
        SELECT p.id, p.title, p.description, p.property_type, p.host_id,
               pd.bedrooms, pd.bathrooms, pd.guests_max,
               pr.bedrooms_json, pr.bathrooms_json, pr.halls_count, pr.kitchens_count,
               pr.halls_content, pr.kitchens_content, pr.custom_room_names
        FROM properties p
        LEFT JOIN property_details pd ON p.id = pd.property_id
        LEFT JOIN property_rooms pr ON p.id = pr.property_id
        WHERE p.id = ?
    ");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendJSON(['success' => false, 'message' => 'Property not found']);
    }
    
    $property = $result->fetch_assoc();
    $stmt->close();
    
    // Parse dynamic room data
    $bedrooms = json_decode($property['bedrooms_json'] ?? '[]', true) ?: [];
    $bathrooms = json_decode($property['bathrooms_json'] ?? '[]', true) ?: [];
    
    // Parse custom room names if any
    $customRooms = [];
    if ($property['custom_room_names']) {
        $customRooms = array_filter(array_map('trim', explode(';', $property['custom_room_names'])));
    }

    $roomsData = [
        'bedrooms' => [
            'count' => count($bedrooms),
            'items' => $bedrooms
        ],
        'bathrooms' => [
            'count' => count($bathrooms),
            'items' => $bathrooms
        ],
        'halls' => [
            'count' => intval($property['halls_count']),
            'description' => $property['halls_content']
        ],
        'kitchens' => [
            'count' => intval($property['kitchens_count']),
            'description' => $property['kitchens_content']
        ],
        'custom' => $customRooms
    ];

    $responseData = [
        'id' => $property['id'],
        'title' => $property['title'],
        'description' => $property['description'],
        'property_type' => $property['property_type'],
        'host_id' => $property['host_id'],
        'property_details' => [
            'bedrooms' => intval($property['bedrooms']),
            'bathrooms' => intval($property['bathrooms']),
            'guests_max' => intval($property['guests_max'])
        ],
        'rooms' => $roomsData
    ];

    sendJSON(['success' => true, 'data' => $responseData, 'source' => 'database']);

} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

?>
