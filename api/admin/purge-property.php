<?php
/**
 * Purge Property JSON
 * Refetches all property data from database and regenerates the JSON file
 */

header('Content-Type: application/json');
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';

$propertyId = $_POST['property_id'] ?? null;

if (!$propertyId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Property ID is required']);
    exit;
}

try {
    // Get database connection
    $conn = getDBConnection();
    if (!$conn) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit;
    }
    
    // Initialize PropertyJsonManager to regenerate the complete property JSON
    $manager = new PropertyJsonManager();
    
    // Get the complete property data from database (pass both propertyId and $conn)
    $propertyData = PropertyJsonManager::getPropertyComplete($propertyId, $conn);
    
    if (!$propertyData) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Property not found']);
        exit;
    }
    
    // Save/regenerate the property JSON file
    $manager->savePropertyJson($propertyId, $propertyData);
    
    echo json_encode([
        'success' => true,
        'message' => 'Property JSON purged and regenerated successfully',
        'property_id' => $propertyId,
        'data' => [
            'title' => $propertyData['title'],
            'host_name' => $propertyData['host_name'],
            'status' => $propertyData['status']
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error purging property: ' . $e->getMessage()
    ]);
}
?>
