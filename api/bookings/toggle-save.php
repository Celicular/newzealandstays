<?php
/**
 * Toggle Save Property API
 * POST: property_id (required)
 */

header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

try {
    if (empty($_POST['property_id'])) {
        throw new Exception("Property ID is required");
    }

    $user_id = $_SESSION['user_id'];
    $property_id = intval($_POST['property_id']);

    // Check if property is already saved
    $checkSql = "SELECT id FROM saved_properties WHERE user_id = ? AND property_id = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("ii", $user_id, $property_id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    $isSaved = $result->num_rows > 0;

    if ($isSaved) {
        // Remove save
        $deleteSql = "DELETE FROM saved_properties WHERE user_id = ? AND property_id = ?";
        $deleteStmt = $conn->prepare($deleteSql);
        $deleteStmt->bind_param("ii", $user_id, $property_id);
        $deleteStmt->execute();

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Property removed from saved',
            'saved' => false
        ]);
    } else {
        // Add save
        $insertSql = "INSERT INTO saved_properties (user_id, property_id) VALUES (?, ?)";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bind_param("ii", $user_id, $property_id);
        $insertStmt->execute();

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Property saved successfully',
            'saved' => true
        ]);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
