<?php
// ========================
// SAVE PROPERTY EXTRAS
// ========================

header('Content-Type: application/json');

// Include database config
require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';

$conn = getDBConnection();
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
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
    // Check if host is logged in
    if (!isset($_SESSION['host_id'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized - Host not logged in'
        ]);
        exit;
    }

    // Decode JSON body
    $input = json_decode(file_get_contents('php://input'), true);

    $host_id = intval($_SESSION['host_id']);
    $property_id = intval($input['property_id'] ?? 0);
    $video_url_1 = $input['video_url_1'] ?? null;
    $video_url_2 = $input['video_url_2'] ?? null;
    $video_file_name_1 = $input['video_file_name_1'] ?? null;
    $video_file_name_2 = $input['video_file_name_2'] ?? null;
    $seasonal_pricing_spring = isset($input['seasonal_pricing_spring']) ? floatval($input['seasonal_pricing_spring']) : null;
    $seasonal_pricing_summer = isset($input['seasonal_pricing_summer']) ? floatval($input['seasonal_pricing_summer']) : null;
    $seasonal_pricing_fall = isset($input['seasonal_pricing_fall']) ? floatval($input['seasonal_pricing_fall']) : null;
    $seasonal_pricing_winter = isset($input['seasonal_pricing_winter']) ? floatval($input['seasonal_pricing_winter']) : null;
    $near_beach = intval($input['near_beach'] ?? 0);
    $near_lake = intval($input['near_lake'] ?? 0);
    $near_mountain = intval($input['near_mountain'] ?? 0);

    // Validate inputs
    if (!$host_id || !$property_id) {
        echo json_encode([
            'success' => false,
            'message' => 'Missing required fields'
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

    // Check if property_extras record exists
    $check_stmt = $conn->prepare("SELECT id FROM property_extras WHERE property_id = ?");
    $check_stmt->bind_param("i", $property_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $exists = $check_result->num_rows > 0;

    if ($exists) {
        // Update existing record
        $update_stmt = $conn->prepare("
            UPDATE property_extras 
            SET 
                video_url_1 = ?,
                video_url_2 = ?,
                video_file_name_1 = ?,
                video_file_name_2 = ?,
                seasonal_pricing_spring = ?,
                seasonal_pricing_summer = ?,
                seasonal_pricing_fall = ?,
                seasonal_pricing_winter = ?,
                near_beach = ?,
                near_lake = ?,
                near_mountain = ?
            WHERE property_id = ?
        ");

        $update_stmt->bind_param(
            "ssssddddiiii",
            $video_url_1,
            $video_url_2,
            $video_file_name_1,
            $video_file_name_2,
            $seasonal_pricing_spring,
            $seasonal_pricing_summer,
            $seasonal_pricing_fall,
            $seasonal_pricing_winter,
            $near_beach,
            $near_lake,
            $near_mountain,
            $property_id
        );

        if (!$update_stmt->execute()) {
            throw new Exception("Database error: " . $update_stmt->error);
        }
    } else {
        // Insert new record
        $insert_stmt = $conn->prepare("
            INSERT INTO property_extras (
                property_id,
                video_url_1,
                video_url_2,
                video_file_name_1,
                video_file_name_2,
                seasonal_pricing_spring,
                seasonal_pricing_summer,
                seasonal_pricing_fall,
                seasonal_pricing_winter,
                near_beach,
                near_lake,
                near_mountain
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $insert_stmt->bind_param(
            "issssddddiii",
            $property_id,
            $video_url_1,
            $video_url_2,
            $video_file_name_1,
            $video_file_name_2,
            $seasonal_pricing_spring,
            $seasonal_pricing_summer,
            $seasonal_pricing_fall,
            $seasonal_pricing_winter,
            $near_beach,
            $near_lake,
            $near_mountain
        );

        if (!$insert_stmt->execute()) {
            throw new Exception("Database error: " . $insert_stmt->error);
        }
    }

    // Update JSON extras section
    $extrasData = [
        'video_url_1' => $video_url_1,
        'video_url_2' => $video_url_2,
        'video_file_name_1' => $video_file_name_1,
        'video_file_name_2' => $video_file_name_2,
        'seasonal_pricing_spring' => floatval($seasonal_pricing_spring ?? 0),
        'seasonal_pricing_summer' => floatval($seasonal_pricing_summer ?? 0),
        'seasonal_pricing_fall' => floatval($seasonal_pricing_fall ?? 0),
        'seasonal_pricing_winter' => floatval($seasonal_pricing_winter ?? 0),
        'near_beach' => intval($near_beach),
        'near_lake' => intval($near_lake),
        'near_mountain' => intval($near_mountain)
    ];
    PropertyJsonManager::updatePropertyJson($property_id, ['extras' => $extrasData]);

    // Invalidate cache for this property's extras
    $cacheFile = __DIR__ . '/../cache/extras_' . $property_id . '.json';
    if (file_exists($cacheFile)) {
        unlink($cacheFile);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Property extras saved successfully',
        'data' => $extrasData
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
