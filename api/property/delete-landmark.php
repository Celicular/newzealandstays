<?php
// ========================
// DELETE LANDMARK FROM PROPERTY
// ========================

header('Content-Type: application/json');

// Include database config
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

try {
    // Get host_id from session
    $host_id = intval($_SESSION['host_id'] ?? 0);
    if (!$host_id) {
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized: Please log in'
        ]);
        exit;
    }

    // Get JSON data
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    $landmark_id = intval($data['landmark_id'] ?? 0);
    $property_id = intval($data['property_id'] ?? 0);

    // Validate inputs
    if (!$landmark_id || !$property_id) {
        echo json_encode([
            'success' => false,
            'message' => 'Missing landmark or property ID'
        ]);
        exit;
    }

    // Check if property belongs to host
    $stmt = $conn->prepare("SELECT host_id FROM properties WHERE id = ?");
    $stmt->bind_param("i", $property_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $property = $result->fetch_assoc();
    $stmt->close();

    if (!$property || $property['host_id'] != $host_id) {
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized: You do not have permission to modify this property'
        ]);
        exit;
    }

    // Check if landmark exists and belongs to this property
    $stmt = $conn->prepare("SELECT id FROM nearby_landmarks WHERE id = ? AND property_id = ?");
    $stmt->bind_param("ii", $landmark_id, $property_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        $stmt->close();
        echo json_encode([
            'success' => false,
            'message' => 'Landmark not found'
        ]);
        exit;
    }
    $stmt->close();

    // Delete the landmark
    $stmt = $conn->prepare("DELETE FROM nearby_landmarks WHERE id = ? AND property_id = ?");
    $stmt->bind_param("ii", $landmark_id, $property_id);
    
    if ($stmt->execute()) {
        $stmt->close();
        
        // Fetch updated landmarks list
        $stmt = $conn->prepare("SELECT id, name, distance, icon_type, description FROM nearby_landmarks WHERE property_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $property_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $landmarks = [];
        while ($row = $result->fetch_assoc()) {
            $landmarks[] = $row;
        }
        $stmt->close();

        // Update JSON cache with new landmarks list
        require_once '../property/PropertyJsonManager.php';
        PropertyJsonManager::updatePropertyJson($property_id, ['landmarks' => $landmarks]);

        echo json_encode([
            'success' => true,
            'message' => 'Landmark deleted successfully'
        ]);
    } else {
        $stmt->close();
        echo json_encode([
            'success' => false,
            'message' => 'Failed to delete landmark'
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
