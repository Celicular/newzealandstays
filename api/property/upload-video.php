<?php
// ========================
// UPLOAD PROPERTY VIDEO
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
    $rawInput = file_get_contents("php://input");
    $data = json_decode($rawInput, true);
    
    $property_id  = isset($data['property_id']) ? (int)$data['property_id'] : 0;
    $video_number = isset($data['video_number']) ? (int)$data['video_number'] : 1;

    // Validate inputs
    if (!$host_id) {
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized: Please log in'
        ]);
        exit;
    }

    if (!$property_id) {
        echo json_encode([
            'success' => false,
            'message' => 'Missing property ID'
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

    // Check if video file was uploaded
    if (!isset($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode([
            'success' => false,
            'message' => 'No video file uploaded'
        ]);
        exit;
    }

    $video = $_FILES['video'];
    $file_name = $video['name'];
    $file_size = $video['size'];
    $file_tmp = $video['tmp_name'];
    $file_type = mime_content_type($file_tmp);

    // Validate video file
    $allowed_types = ['video/mp4', 'video/webm', 'video/quicktime'];
    if (!in_array($file_type, $allowed_types)) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid video format. Only MP4 and WebM are allowed.'
        ]);
        exit;
    }

    // Check file size (max 100MB)
    if ($file_size > 100 * 1024 * 1024) {
        echo json_encode([
            'success' => false,
            'message' => 'Video file too large. Maximum size is 100MB.'
        ]);
        exit;
    }

    // Create uploads directory if it doesn't exist
    $upload_dir = '../../uploads/properties/' . $property_id;
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    // Generate unique filename
    $extension = pathinfo($file_name, PATHINFO_EXTENSION);
    $unique_name = 'video_' . $video_number . '_' . time() . '.' . $extension;
    $upload_path = $upload_dir . '/' . $unique_name;

    // Move uploaded file
    if (!move_uploaded_file($file_tmp, $upload_path)) {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to save video file'
        ]);
        exit;
    }

    // Update database with video file name and URL
    $video_column = 'video_file_name_' . $video_number;
    $video_url_column = 'video_url_' . $video_number;
    $video_url = 'uploads/properties/' . $property_id . '/' . $unique_name;
    
    // First, check if property_extras row exists, if not create it
    $checkStmt = $conn->prepare("SELECT id FROM property_extras WHERE property_id = ?");
    $checkStmt->bind_param("i", $property_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        // Create new property_extras row
        $insertStmt = $conn->prepare("INSERT INTO property_extras (property_id, created_at, updated_at) VALUES (?, NOW(), NOW())");
        $insertStmt->bind_param("i", $property_id);
        $insertStmt->execute();
        $insertStmt->close();
    }
    $checkStmt->close();
    
    // Now update with video data
    $updateQuery = "UPDATE property_extras SET " . $video_column . " = ?, " . $video_url_column . " = ?, updated_at = NOW() WHERE property_id = ?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("ssi", $unique_name, $video_url, $property_id);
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

    // Update JSON cache with full property data including new video
    require_once '../helpers/PropertyJsonManager.php';
    $manager = new PropertyJsonManager();
    $propertyData = $manager->getPropertyComplete($property_id, $conn);
    if ($propertyData) {
        $manager->savePropertyJson($property_id, $propertyData);
    }

    // Return success with video data
    echo json_encode([
        'success' => true,
        'message' => 'Video uploaded successfully',
        'data' => [
            'url' => 'uploads/properties/' . $property_id . '/' . $unique_name,
            'file_name' => $unique_name,
            'file_size' => $file_size,
            'mime_type' => $file_type,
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
