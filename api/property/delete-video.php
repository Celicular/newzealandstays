<?php
// ========================
// DELETE PROPERTY VIDEO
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
    $property_id = intval($_POST['property_id'] ?? 0);
    $video_number = intval($_POST['video_number'] ?? 1);

    // Validate inputs
    if (!$host_id) {
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized: Please log in'
        ]);
        exit;
    }

    if (!$property_id || !$video_number) {
        echo json_encode([
            'success' => false,
            'message' => 'Missing required parameters'
        ]);
        exit;
    }

    // Check if property belongs to host
    $stmt = $conn->prepare("SELECT host_id FROM properties WHERE id = ?");
    $stmt->bind_param("i", $property_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $property = $result->fetch_assoc();

    if (!$property || $property['host_id'] != $host_id) {
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized'
        ]);
        exit;
    }
    $stmt->close();

    // Get video file name from database
    $video_file_column = 'video_file_name_' . $video_number;
    $video_url_column = 'video_url_' . $video_number;
    
    $stmt = $conn->prepare("SELECT " . $video_file_column . " as video_file FROM property_extras WHERE property_id = ?");
    $stmt->bind_param("i", $property_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $extras = $result->fetch_assoc();
    $stmt->close();

    if (!$extras || !$extras['video_file']) {
        echo json_encode([
            'success' => false,
            'message' => 'Video not found'
        ]);
        exit;
    }

    // Delete video file from uploads directory
    $upload_dir = '../../uploads/properties/' . $property_id;
    $video_path = $upload_dir . '/' . $extras['video_file'];

    if (file_exists($video_path)) {
        if (!unlink($video_path)) {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to delete video file'
            ]);
            exit;
        }
    }

    // Delete from database
    $updateQuery = "UPDATE property_extras SET " . $video_file_column . " = NULL, " . $video_url_column . " = NULL, updated_at = NOW() WHERE property_id = ?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("i", $property_id);
    if (!$stmt->execute()) {
        echo json_encode([
            'success' => false,
            'message' => 'Database update failed: ' . $stmt->error
        ]);
        exit;
    }
    $stmt->close();

    // Invalidate extras cache
    $cacheFile = __DIR__ . '/../cache/extras_' . $property_id . '.json';
    if (file_exists($cacheFile)) {
        unlink($cacheFile);
    }

    // Update JSON cache with full property data
    require_once '../helpers/PropertyJsonManager.php';
    $manager = new PropertyJsonManager();
    $propertyData = $manager->getPropertyComplete($property_id, $conn);
    if ($propertyData) {
        $manager->savePropertyJson($property_id, $propertyData);
    }

    // Return success
    echo json_encode([
        'success' => true,
        'message' => 'Video deleted successfully',
        'data' => [
            'video_number' => $video_number
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
