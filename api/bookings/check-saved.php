<?php
header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'saved' => false,
            'message' => 'User not logged in'
        ]);
        exit;
    }

    $user_id = $_SESSION['user_id'];

    // Get property_id from query parameters
    $property_id = isset($_GET['property_id']) ? intval($_GET['property_id']) : null;

    if (!$property_id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Property ID is required'
        ]);
        exit;
    }

    // Check if property is saved by this user
    $query = "SELECT id FROM saved_properties WHERE user_id = ? AND property_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $user_id, $property_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $saved = $result->num_rows > 0;

    echo json_encode([
        'success' => true,
        'saved' => $saved
    ]);

} catch (Exception $e) {
    error_log("Error in check-saved.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error checking saved status'
    ]);
}
?>
